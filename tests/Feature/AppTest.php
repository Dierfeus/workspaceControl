<?php

namespace Tests\Feature;

use App\Models\Problem;
use App\Models\Round;
use App\Models\User;
use App\Support\Aida64parserVersion2;
use Database\Seeders\DatabaseSeeder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Понедельник: по кругу дежурит первый техник (tech1), во вторник – второй.
        Carbon::setTestNow('2026-12-14 10:00:00');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/rooms')->assertRedirect('/login');
    }

    public function test_engineer_sees_all_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('login', 'admin')->first());

        foreach (['/rounds', '/rounds/history', '/problems', '/problems/create', '/rooms', '/workplaces', '/reports', '/scan', '/users', '/reports/inventory', '/reports/problems', '/reports/rounds'] as $url) {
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

    public function test_duty_technician_marks_stages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $tech = User::where('login', 'tech1')->first();
        $other = User::where('login', 'tech2')->first();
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

        // Техник, у которого сегодня нет обхода, заявки не меняет.
        $this->actingAs($other)->post("/problems/{$problem->id}/status", ['status' => 'waiting'])->assertForbidden();
    }

    public function test_rounds_are_assigned_by_week_cycle(): void
    {
        $this->seed(DatabaseSeeder::class);
        $tech1 = User::where('login', 'tech1')->first();
        $tech2 = User::where('login', 'tech2')->first();

        $this->assertSame(5, Round::count());
        $this->assertSame($tech1->id, Round::whereDate('date', '2026-12-14')->first()->technician_id);
        $this->assertSame($tech2->id, Round::whereDate('date', '2026-12-15')->first()->technician_id);
        $this->assertSame($tech1->id, Round::whereDate('date', '2026-12-16')->first()->technician_id);
    }

    public function test_round_cycle(): void
    {
        $this->seed(DatabaseSeeder::class);
        $engineer = User::where('login', 'admin')->first();
        $tech = User::where('login', 'tech1')->first();
        $round = Round::whereDate('date', today())->first();
        $room = \App\Models\Room::where('name', '205')->first();
        $workplace = $room->workplaces()->first();

        // Инженер может изменить только аудитории обхода.
        $this->actingAs($engineer)->put("/rounds/{$round->id}", ['rooms' => [$room->id]])->assertSessionHasNoErrors();
        $this->assertSame(1, $round->rooms()->count());

        $this->actingAs($tech)->get("/rounds/{$round->id}")->assertOk();
        $this->post("/rounds/{$round->id}/workplaces/{$workplace->id}", ['result' => 'ok'])->assertSessionHasNoErrors();
        $this->post("/rounds/{$round->id}/workplaces/{$workplace->id}", ['result' => 'fault', 'description' => 'Шумит кулер']);
        $this->assertDatabaseHas('problems', ['description' => 'Шумит кулер', 'status' => 'in_progress']);

        $this->post("/rounds/{$round->id}/finish");
        $this->assertSame('completed', $round->fresh()->status);
        $this->post("/rounds/{$round->id}/workplaces/{$workplace->id}", ['result' => 'ok'])->assertForbidden();

        // Чужой обход техник открыть не может.
        $other = Round::whereDate('date', '2026-12-15')->first();
        $this->get("/rounds/{$other->id}")->assertForbidden();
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

    public function test_parser_reads_english_report(): void
    {
        $parsed = Aida64parserVersion2::parse(
            "Motherboard:\n  CPU Type   QuadCore AMD Ryzen 3 3200G, 3900 MHz (39 x 100)\n"
            . "  Motherboard Name   MSI B450M-A Pro Max II (MS-7C52)\n  System Memory   14261 MB\n"
            . "Computer:\n  Computer Name   DESKTOP-1\n  Operating System   Microsoft Windows 11 Pro\n"
            . "Display:\n  Video Adapter   AMD Radeon Vega 8 (2 GB)\n  Video Adapter   AMD Radeon Vega 8 (2 GB)\n"
            . "Storage:\n  Disk Drive   FORESEE XP1000F256G  (238 GB)\n"
        );

        $this->assertSame('DESKTOP-1', $parsed['name']);
        $this->assertSame('QuadCore AMD Ryzen 3 3200G', $parsed['cpu']);
        $this->assertSame('MSI B450M-A Pro Max II (MS-7C52)', $parsed['motherboard']);
        $this->assertSame(14, $parsed['ram_gb']);
        $this->assertSame('AMD Radeon Vega 8 (2 GB)', $parsed['gpu']);
        $this->assertSame('FORESEE XP1000F256G  (238 GB)', $parsed['storage']);
    }
}
