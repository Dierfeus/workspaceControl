<?php

namespace Tests\Feature;

use App\Models\DeviceCategory;
use App\Models\Room;
use App\Models\User;
use App\Models\Workplace;
use App\Models\WorkplaceHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistorySearchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::create(['name' => 'Тест', 'login' => 'test', 'password' => 'secret123']);
        $this->actingAs($this->user);
    }

    public function test_changes_are_recorded_with_old_values(): void
    {
        $first = Room::create(['name' => '101']);
        $second = Room::create(['name' => '102']);

        $this->post('/workplaces', [
            'room_id' => $first->id,
            'name' => 'РМ-1',
            'computer' => ['name' => 'PC-OLD', 'ram_gb' => 8],
        ]);
        $workplace = Workplace::firstOrFail();

        $this->put("/workplaces/{$workplace->id}", [
            'room_id' => $second->id,
            'name' => 'РМ-1',
            'computer' => ['name' => 'PC-NEW', 'ram_gb' => 16],
        ])->assertSessionHasNoErrors();

        foreach (['Создание', 'Перемещение', 'Изменение имени компьютера', 'Замена комплектующих'] as $type) {
            $this->assertDatabaseHas('workplace_histories', ['type' => $type, 'user_id' => $this->user->id]);
        }
        $this->assertSame('8', WorkplaceHistory::where('type', 'Замена комплектующих')->first()->old_values['ram_gb']);
        $this->get("/workplaces/{$workplace->id}")->assertOk()->assertSee('PC-OLD → PC-NEW');

        $this->delete("/workplaces/{$workplace->id}");
        $this->assertDatabaseHas('workplace_histories', ['type' => 'Удаление', 'workplace_id' => null]);
    }

    public function test_search_finds_computer_and_device(): void
    {
        $workplace = Room::create(['name' => '101'])->workplaces()->create(['name' => 'РМ-1']);
        $workplace->computer()->create(['name' => 'PC-101', 'inventory_number' => 'C-555']);
        $workplace->devices()->create([
            'device_category_id' => DeviceCategory::where('code', 'mouse')->value('id'),
            'name' => 'Logitech B100',
            'inventory_number' => 'M-777',
        ]);

        $this->get('/search?q=PC-101')->assertOk()->assertSee('C-555');
        $this->get('/search?q=M-777')->assertOk()->assertSee('Logitech B100')->assertSee('РМ-1');
        $this->get('/search?q=нет-такого')->assertOk()->assertSee('Ничего не найдено');
    }
}
