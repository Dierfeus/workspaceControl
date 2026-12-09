<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use App\Support\Aida64Parser;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BaseAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_users_can_log_in_and_land_on_their_pages(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/rooms')->assertRedirect('/login');

        $this->post('/login', ['login' => 'admin', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => 'admin', 'password' => 'admin123'])->assertRedirect('/');
        $this->get('/')->assertRedirect('/rounds');
        $this->get('/rounds')->assertOk()->assertSee('График')->assertSee('Иванов');
        $this->get('/reports')->assertOk();
        $this->get('/scan')->assertOk();
        $this->get('/rooms')->assertOk()->assertSee('101');
        $this->get('/workplaces')->assertOk();
        $this->get('/users')->assertOk();
        $this->get('/reports/export/inventory')->assertOk();
        $this->get('/reports/export/problems')->assertOk();
        $this->get('/reports/export/rounds')->assertOk();

        $this->post('/logout');
        $this->post('/login', ['login' => 'teacher1', 'password' => 'teacher123']);
        $this->get('/')->assertRedirect('/problems');
        $this->get('/problems')->assertOk()->assertSee('Не работает мышь');
        $this->get('/my-rooms')->assertOk()->assertSee('101');
        $this->get('/reports')->assertForbidden();

        $this->post('/logout');
        $this->post('/login', ['login' => 'tech1', 'password' => 'tech123']);
        $this->get('/rounds')->assertOk()->assertSee('Мои обходы');
    }

    public function test_room_and_device_crud(): void
    {
        $this->actingAs(User::create(['name' => 'A', 'login' => 'a', 'password' => 'secret123']));

        $this->post('/rooms', ['name' => '301'])->assertSessionHasNoErrors();
        $room = Room::firstOrFail();
        $this->post('/workplaces', ['room_id' => $room->id, 'name' => 'РМ-1'])->assertSessionHasNoErrors();
        $workplace = $room->workplaces()->firstOrFail();

        $this->get("/workplaces/{$workplace->id}")->assertOk();
        $this->get("/workplaces/{$workplace->id}/devices/create")->assertOk();
        $this->post("/workplaces/{$workplace->id}/devices", [
            'device_category_id' => 1, 'name' => 'Dell', 'inventory_number' => 'M-1',
        ])->assertSessionHasNoErrors();
        $this->get("/workplaces/{$workplace->id}")->assertOk()->assertSee('Dell');
    }

    public function test_aida64_parser_uses_physical_memory(): void
    {
        $parsed = Aida64Parser::parse("Имя компьютера   PC-1\nСистемная память   7100 МБ\nТип ЦП   Intel Core i5\n");

        $this->assertSame('PC-1', $parsed['name']);
        $this->assertSame(8, $parsed['ram_gb']);

        $parsed = Aida64Parser::parse("DIMM1: Kingston  8 ГБ DDR4\nDIMM2: Kingston  8 ГБ DDR4\nСистемная память  15800 МБ\n");
        $this->assertSame(16, $parsed['ram_gb']);
    }
}
