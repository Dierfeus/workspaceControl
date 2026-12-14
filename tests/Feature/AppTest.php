<?php

namespace Tests\Feature;

use App\Models\Problem;
use App\Models\Round;
use App\Models\User;
use App\Support\Aida64parserVersion2;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/rooms')->assertRedirect('/login');
    }

    public function test_engineer_sees_all_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('login', 'admin')->first());

        foreach (['/rounds', '/rounds/history', '/problems', '/problems/create', '/rooms', '/workplaces', '/reports', '/scan', '/users', '/rounds/create', '/reports/inventory', '/reports/problems', '/reports/rounds'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_technician_has_limited_access(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('login', 'tech1')->first());

        $this->get('/rounds')->assertOk()->assertSee('Мои обходы');
        $this->get('/problems')->assertOk();
        $this->get('/rooms')->assertOk();
        $this->get('/users')->assertForbidden();
        $this->get('/reports')->assertForbidden();
        $this->get('/scan')->assertForbidden();
    }

    public function test_technician_creates_problem_and_marks_stages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $tech = User::where('login', 'tech1')->first();
        $workplace = \App\Models\Workplace::first();

        $this->actingAs($tech)->post('/problems', ['workplace_id' => $workplace->id, 'description' => 'Не работает мышь 2'])
            ->assertSessionHasNoErrors();
        $problem = Problem::where('description', 'Не работает мышь 2')->first();
        $this->assertSame('in_progress', $problem->status);

        $this->post("/problems/{$problem->id}/status", ['status' => 'waiting']);
        $this->assertSame('waiting', $problem->fresh()->status);
        $this->post("/problems/{$problem->id}/status", ['status' => 'resolved']);
        $this->assertSame('resolved', $problem->fresh()->status);
        $this->post("/problems/{$problem->id}/status", ['status' => 'closed'])->assertSessionHasErrors('status');
    }

    public function test_round_cycle(): void
    {
        $this->seed(DatabaseSeeder::class);
        $engineer = User::where('login', 'admin')->first();
        $tech = User::where('login', 'tech2')->first();
        $room = \App\Models\Room::where('name', '205')->first();

        $data = ['date' => today()->toDateString(), 'technician_id' => $tech->id, 'rooms' => [$room->id]];
        $this->actingAs($engineer)->post('/rounds', $data)->assertSessionHasNoErrors();
        $this->post('/rounds', $data)->assertSessionHasErrors('rooms');

        $round = Round::where('technician_id', $tech->id)->first();
        $workplace = $room->workplaces()->first();

        $this->actingAs($tech)->get("/rounds/{$round->id}")->assertOk();
        $this->post("/rounds/{$round->id}/workplaces/{$workplace->id}", ['result' => 'ok'])->assertSessionHasNoErrors();
        $this->post("/rounds/{$round->id}/workplaces/{$workplace->id}", ['result' => 'fault', 'description' => 'Шумит кулер']);
        $this->assertDatabaseHas('problems', ['description' => 'Шумит кулер', 'status' => 'in_progress']);

        $this->post("/rounds/{$round->id}/finish");
        $this->assertSame('completed', $round->fresh()->status);
        $this->post("/rounds/{$round->id}/workplaces/{$workplace->id}", ['result' => 'ok'])->assertForbidden();
    }

    public function test_workplace_history_is_written(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('login', 'admin')->first());
        $workplace = \App\Models\Workplace::first();

        $this->put("/workplaces/{$workplace->id}", [
            'room_id' => $workplace->room_id, 'name' => 'РМ-новое', 'computer' => ['name' => 'PC-new'],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('workplace_histories', ['workplace_id' => $workplace->id, 'type' => 'Изменение сведений']);
        $this->assertDatabaseHas('workplace_histories', ['workplace_id' => $workplace->id, 'type' => 'Изменение характеристик компьютера']);
    }

    public function test_parser_reads_russian_report(): void
    {
        $parsed = Aida64parserVersion2::parse("Имя компьютера   PC-1\nСистемная память   8192 МБ\n");

        $this->assertSame('PC-1', $parsed['name']);
        $this->assertSame(8, $parsed['ram_gb']);
    }
}
