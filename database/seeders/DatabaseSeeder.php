<?php

namespace Database\Seeders;

use App\Models\DeviceCategory;
use App\Models\Problem;
use App\Models\Role;
use App\Models\Room;
use App\Models\Round;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Демо-данные: пользователи, аудитории, рабочие места, заявки и обход на сегодня. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $engineer = $this->user('Главный инженер', 'admin', 'admin123', 'engineer');
        $tech1 = $this->user('Иванов И.', 'tech1', 'tech123', 'technician');
        $tech2 = $this->user('Сидоров С.', 'tech2', 'tech123', 'technician');

        // Аудитории и количество рабочих мест в них
        $rooms = [];
        foreach (['101' => 4, '102' => 3, '205' => 3] as $roomName => $count) {
            $room = Room::create(['name' => $roomName]);
            $rooms[$roomName] = $room;

            for ($i = 1; $i <= $count; $i++) {
                $workplace = $room->workplaces()->create(['name' => 'РМ-' . $i, 'inventoried_at' => today()->subMonths(2)]);
                $workplace->computer()->create([
                    'name' => 'PC-' . $roomName . '-' . $i,
                    'inventory_number' => 'К-' . $roomName . $i,
                    'manufacturer' => 'Lenovo',
                    'model' => 'ThinkCentre M720',
                    'cpu' => 'Intel Core i5-9400',
                    'ram_gb' => 8,
                    'gpu' => 'Intel UHD Graphics 630',
                    'storage' => 'SSD 240 ГБ',
                    'os' => 'Windows 10 Pro',
                ]);

                // Монитор, клавиатура, мышь — первые три категории
                foreach (DeviceCategory::where('is_required', true)->get() as $category) {
                    $workplace->devices()->create([
                        'device_category_id' => $category->id,
                        'name' => $category->name . ' ' . $roomName . '-' . $i,
                        'inventory_number' => 'И-' . $category->id . $roomName . $i,
                    ]);
                }
            }
        }

        // Две новые заявки
        $first = $rooms['101']->workplaces()->where('name', 'РМ-1')->first();
        $second = $rooms['102']->workplaces()->where('name', 'РМ-2')->first();

        $this->problem($first, $engineer, 'Компьютер не включается, нет индикации на мониторе.');
        $this->problem($second, $engineer, 'Не работает мышь.');

        // Обходы текущей недели: техники назначаются по кругу
        Round::createWeek();
    }

    private function user(string $name, string $login, string $password, string $role): User
    {
        return User::create([
            'name' => $name,
            'login' => $login,
            'password' => $password,
            'role_id' => Role::where('code', $role)->value('id'),
        ]);
    }

    private function problem($workplace, User $author, string $text): void
    {
        $problem = Problem::create([
            'workplace_id' => $workplace->id,
            'author_id' => $author->id,
            'description' => $text,
            'status' => 'new',
        ]);

        $problem->statusHistories()->create(['user_id' => $author->id, 'to_status' => $problem->status, 'note' => 'Заявка создана']);
    }
}
