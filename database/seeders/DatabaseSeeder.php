<?php

namespace Database\Seeders;

use App\Models\DeviceCategory;
use App\Models\Problem;
use App\Models\Room;
use App\Models\Round;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Демо-данные: три роли, аудитории, рабочие места, заявки и обход на сегодня. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::exists()) {
            return; // не трогаем уже заполненную базу
        }

        $engineer = $this->user('Главный инженер', 'admin', 'admin123', 'engineer');
        $tech1 = $this->user('Иванов И. (техник)', 'tech1', 'tech123', 'technician');
        $this->user('Сидоров С. (техник)', 'tech2', 'tech123', 'technician');
        $teacher = $this->user('Петрова А. (преподаватель)', 'teacher1', 'teacher123', 'teacher');

        $categories = DeviceCategory::pluck('id', 'code');
        $rooms = [];

        foreach (['101' => 4, '102' => 3, '205' => 3] as $roomName => $count) {
            $room = Room::create(['name' => $roomName]);
            $rooms[$roomName] = $room;

            for ($i = 1; $i <= $count; $i++) {
                $workplace = $room->workplaces()->create(['name' => "РМ-{$i}", 'inventoried_at' => today()->subMonths(2)]);
                $workplace->computer()->create([
                    'name' => "PC-{$roomName}-{$i}",
                    'inventory_number' => "К-{$roomName}{$i}",
                    'manufacturer' => 'Lenovo',
                    'model' => 'ThinkCentre M720',
                    'cpu' => 'Intel Core i5-9400',
                    'ram_gb' => 8,
                    'gpu' => 'Intel UHD Graphics 630',
                    'storage' => 'SSD 240 ГБ',
                    'os' => 'Windows 10 Pro',
                ]);
                foreach (['monitor' => 'Монитор Acer', 'keyboard' => 'Клавиатура Logitech', 'mouse' => 'Мышь Logitech'] as $code => $name) {
                    $workplace->devices()->create([
                        'device_category_id' => $categories[$code],
                        'name' => $name,
                        'inventory_number' => strtoupper(substr($code, 0, 1)) . "-{$roomName}{$i}",
                    ]);
                }
            }
        }

        DB::table('room_user')->insert([
            ['room_id' => $rooms['101']->id, 'user_id' => $teacher->id],
            ['room_id' => $rooms['102']->id, 'user_id' => $teacher->id],
        ]);

        // Заявки: новая от преподавателя и назначенная технику.
        $first = $rooms['101']->workplaces()->where('name', 'РМ-1')->first();
        $second = $rooms['102']->workplaces()->where('name', 'РМ-2')->first();

        $this->problem($first, $teacher, null, 'new', 'Компьютер не включается, нет индикации на мониторе.');
        $this->problem($second, $teacher, $tech1, 'assigned', 'Не работает мышь.', $engineer);

        // Обход на сегодня.
        $round = Round::create([
            'technician_id' => $tech1->id, 'date' => today()->toDateString(),
            'comment' => 'Плановая проверка аудиторий.', 'created_by' => $engineer->id,
        ]);
        $round->rooms()->sync([$rooms['101']->id, $rooms['102']->id]);
        $round->log('Обход назначен (демо-данные).', $engineer);
    }

    private function user(string $name, string $login, string $password, string $role): User
    {
        $user = new User();
        $user->forceFill(['name' => $name, 'login' => $login, 'password' => Hash::make($password), 'role_id' => \App\Models\Role::idOf($role)])->save();

        return $user;
    }

    private function problem($workplace, User $author, ?User $technician, string $status, string $text, ?User $by = null): void
    {
        $problem = Problem::create([
            'workplace_id' => $workplace->id, 'author_id' => $author->id,
            'description' => $text, 'status' => 'new', 'source' => 'teacher',
        ]);
        $problem->statusHistories()->create(['user_id' => $author->id, 'to_status' => 'new', 'note' => 'Заявка создана']);

        if ($technician) {
            $problem->assign($technician, $by ?? $author);
        }
    }
}
