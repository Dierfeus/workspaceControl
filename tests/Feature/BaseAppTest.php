<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use App\Support\Aida64parserVersion2;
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
        $parsed = Aida64parserVersion2::parse("Имя компьютера   PC-1\nСистемная память   7100 МБ\nТип ЦП   Intel Core i5\n");

        $this->assertSame('PC-1', $parsed['name']);
        $this->assertSame(8, $parsed['ram_gb']);

        $parsed = Aida64parserVersion2::parse("DIMM1: Kingston  8 ГБ DDR4\nDIMM2: Kingston  8 ГБ DDR4\nСистемная память  15800 МБ\n");
        $this->assertSame(16, $parsed['ram_gb']);
    }

    public function test_aida64_parser_reads_english_summary_report(): void
    {
        $report = "--------[ AIDA64 Business ]-----\r\n\r\n    Operating System   Microsoft Windows 11 Pro 10.0.28000.3501\r\n\r\n"
            . "--------[ Summary ]-----\r\n\r\n    Computer:\r\n      Operating System   Microsoft Windows 11 Pro\r\n      Computer Name   DESKTOP-1\r\n\r\n"
            . "    Motherboard:\r\n      CPU Type   HexaCore AMD Ryzen 5 5600G, 4376 MHz (44.5 x 98)\r\n"
            . "      Motherboard Name   MSI B550M Pro-VDH WiFi (MS-7C95)  (2 PCI-E x1, 4 DDR4 DIMM, Audio)\r\n"
            . "      System Memory   28565 MB\r\n\r\n    Storage:\r\n      Disk Drive   FORESEE XP1000F256G  (238 GB)\r\n\r\n"
            . "--------[ Overclock ]-----\r\n\r\n      DIMM3: A-Data DDR4 3200   16 GB DDR4-3200 DDR4 SDRAM  (18-20-20-38 @ 1600 MHz)\r\n"
            . "      DIMM4: A-Data DDR4 3200   16 GB DDR4-3200 DDR4 SDRAM  (18-20-20-38 @ 1600 MHz)\r\n";

        $parsed = Aida64parserVersion2::parse($report);

        $this->assertSame('Microsoft Windows 11 Pro', $parsed['os']);
        $this->assertSame('HexaCore AMD Ryzen 5 5600G', $parsed['cpu']);
        $this->assertSame('MSI B550M Pro-VDH WiFi (MS-7C95)', $parsed['motherboard']);
        $this->assertSame(32, $parsed['ram_gb']);
        $this->assertSame('FORESEE XP1000F256G (238 GB)', $parsed['storage']);
    }
}
