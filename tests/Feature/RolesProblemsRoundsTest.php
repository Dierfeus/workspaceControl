<?php

namespace Tests\Feature;

use App\Models\DeviceCategory;
use App\Models\Problem;
use App\Models\Room;
use App\Models\Round;
use App\Models\User;
use App\Models\Workplace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RolesProblemsRoundsTest extends TestCase
{
    use RefreshDatabase;

    private User $engineer;
    private User $technician;
    private User $teacher;
    private Room $room;
    private Workplace $workplace;

    protected function setUp(): void
    {
        parent::setUp();

        $this->engineer = $this->makeUser('eng', 'engineer');
        $this->technician = $this->makeUser('tech', 'technician');
        $this->teacher = $this->makeUser('teach', 'teacher');

        $this->room = Room::create(['name' => '101']);
        $this->workplace = $this->room->workplaces()->create(['name' => 'РМ-1']);
        $this->workplace->computer()->create(['name' => 'PC-101', 'inventory_number' => 'C-1']);
        DB::table('room_user')->insert(['room_id' => $this->room->id, 'user_id' => $this->teacher->id]);
    }

    private function makeUser(string $login, string $role): User
    {
        $user = new User();
        $user->forceFill(['name' => $login, 'login' => $login, 'password' => 'secret123', 'role' => $role])->save();

        return $user;
    }

    public function test_roles_limit_access(): void
    {
        $this->actingAs($this->teacher)->get('/rounds')->assertForbidden();
        $this->get('/rooms')->assertForbidden();
        $this->get('/workplaces/create')->assertForbidden();
        $this->get('/problems')->assertOk();
        $this->get("/workplaces/{$this->workplace->id}")->assertOk()->assertDontSee('Удалить');

        $this->actingAs($this->technician)->get('/rooms')->assertForbidden();
        $this->post('/rounds', [])->assertForbidden();

        $this->actingAs($this->engineer)->get('/rounds')->assertOk();
        $this->get('/rooms')->assertOk();
    }

    public function test_teacher_sees_only_own_rooms(): void
    {
        $other = Room::create(['name' => '202']);
        $otherWorkplace = $other->workplaces()->create(['name' => 'РМ-9']);

        $this->actingAs($this->teacher)->get("/workplaces/{$otherWorkplace->id}")->assertForbidden();
        $this->post('/problems', ['workplace_id' => $otherWorkplace->id, 'description' => 'x'])->assertForbidden();
    }

    public function test_full_cycle_problem_and_round(): void
    {
        // Преподаватель создает заявку.
        $this->actingAs($this->teacher)->post('/problems', [
            'workplace_id' => $this->workplace->id, 'description' => 'Не включается', 'comment' => 'С утра',
        ])->assertSessionHasNoErrors();
        $problem = Problem::firstOrFail();
        $this->assertSame('new', $problem->status);

        // Инженер видит счетчик и назначает техника.
        $this->actingAs($this->engineer)->get('/rounds')->assertOk()->assertSee('Не включается');
        $this->post("/problems/{$problem->id}/assign", ['technician_id' => $this->technician->id]);
        $this->assertSame('assigned', $problem->fresh()->status);

        // Инженер назначает обход; дубль блокируется.
        $payload = ['date' => today()->toDateString(), 'technician_id' => $this->technician->id, 'rooms' => [$this->room->id]];
        $this->post('/rounds', $payload)->assertSessionHasNoErrors();
        $this->post('/rounds', $payload)->assertSessionHasErrors('rooms');
        $this->assertSame(1, Round::count());
        $round = Round::firstOrFail();

        // Техник видит задачу в графике и берет ее в работу.
        $this->actingAs($this->technician)->get('/rounds')->assertOk()->assertSee('Не включается');
        $this->post("/problems/{$problem->id}/status", ['status' => 'in_progress', 'comment' => 'Смотрю']);
        $this->assertSame('in_progress', $problem->fresh()->status);

        // Выполнение обхода: проверка, неисправность, завершение.
        $this->get("/rounds/{$round->id}")->assertOk()->assertSee('PC-101');
        $this->post("/rounds/{$round->id}/workplaces/{$this->workplace->id}/check", [
            'result' => 'fault', 'description' => 'Шумит кулер',
        ])->assertSessionHasNoErrors();
        $this->assertSame('in_progress', $round->fresh()->status);
        $this->assertDatabaseHas('problems', ['description' => 'Шумит кулер', 'source' => 'round']);
        $this->assertDatabaseHas('workplace_checks', ['round_id' => $round->id, 'result' => 'fault']);

        $this->post("/problems/{$problem->id}/status", ['status' => 'resolved']);
        $this->post("/rounds/{$round->id}/finish");
        $this->assertSame('completed', $round->fresh()->status);
        $this->assertNotNull($round->fresh()->finished_at);

        // После завершения отмечать места нельзя.
        $this->post("/rounds/{$round->id}/workplaces/{$this->workplace->id}/check", ['result' => 'ok'])->assertForbidden();

        // Преподаватель видит изменение статуса и не может менять его сам.
        $this->actingAs($this->teacher)->get('/problems')->assertOk()->assertSee('Решена');
        $this->post("/problems/{$problem->id}/status", ['status' => 'closed'])->assertForbidden();
        $this->get("/problems/{$problem->id}")->assertOk()->assertSee('Смотрю');
    }

    public function test_technician_cannot_touch_foreign_round(): void
    {
        $another = $this->makeUser('tech2', 'technician');
        $round = Round::create(['technician_id' => $another->id, 'date' => today()]);
        $round->rooms()->sync([$this->room->id]);

        $this->actingAs($this->technician)->get("/rounds/{$round->id}")->assertForbidden();
    }

    public function test_device_must_belong_to_workplace(): void
    {
        $other = Room::create(['name' => '102'])->workplaces()->create(['name' => 'РМ-2']);
        $device = $other->devices()->create([
            'device_category_id' => DeviceCategory::where('code', 'mouse')->value('id'), 'name' => 'M',
        ]);

        $this->actingAs($this->teacher)->post('/problems', [
            'workplace_id' => $this->workplace->id, 'device_id' => $device->id, 'description' => 'x',
        ])->assertSessionHasErrors('device_id');
    }
}
