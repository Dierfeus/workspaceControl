<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Управление пользователями и ролями (только инженер). */
class UserController extends Controller
{
    public function index()
    {
        $roomCounts = DB::table('room_user')->selectRaw('user_id, count(*) as c')->groupBy('user_id')->pluck('c', 'user_id');

        return view('users.index', ['users' => User::with('role')->orderBy('name')->get(), 'roomCounts' => $roomCounts]);
    }

    public function create()
    {
        return view('users.form', $this->formData(new User(['name' => '']), []));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);

        $user = new User();
        $user->forceFill([
            'name' => $data['name'],
            'login' => $data['login'],
            'password' => Hash::make($data['password']),
            'role_id' => $data['role_id'],
        ])->save();
        $this->syncRooms($user, $data);

        return redirect()->route('users.index')->with('success', 'Пользователь создан.');
    }

    public function edit(User $user)
    {
        $rooms = DB::table('room_user')->where('user_id', $user->id)->pluck('room_id')->all();

        return view('users.form', $this->formData($user, $rooms));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);

        if ($user->id === $request->user()->id && (int) $data['role_id'] !== Role::idOf('engineer')) {
            return back()->withInput()->withErrors(['role_id' => 'Нельзя снять роль инженера с самого себя.']);
        }

        $user->forceFill([
            'name' => $data['name'],
            'login' => $data['login'],
            'role_id' => $data['role_id'],
        ] + (filled($data['password'] ?? null) ? ['password' => Hash::make($data['password'])] : []))->save();
        $this->syncRooms($user, $data);

        return redirect()->route('users.index')->with('success', 'Изменения сохранены.');
    }

    private function validated(Request $request, ?User $user): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'login' => ['required', 'string', 'max:255', Rule::unique('users', 'login')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:6', 'max:255'],
            'role_id' => ['required', Rule::exists('roles', 'id')],
            'rooms' => ['nullable', 'array'],
            'rooms.*' => ['integer', 'exists:rooms,id'],
        ], [
            'name.required' => 'Введите имя.',
            'login.required' => 'Введите логин.',
            'login.unique' => 'Такой логин уже занят.',
            'password.required' => 'Введите пароль.',
            'password.min' => 'Пароль должен быть не короче 6 символов.',
            'role_id.required' => 'Выберите роль.',
            'role_id.exists' => 'Такой роли нет.',
        ]);
    }

    /** Аудитории привязываются только к преподавателям. */
    private function syncRooms(User $user, array $data): void
    {
        DB::table('room_user')->where('user_id', $user->id)->delete();

        if ((int) $data['role_id'] === Role::idOf('teacher')) {
            DB::table('room_user')->insert(collect($data['rooms'] ?? [])->unique()
                ->map(fn ($roomId) => ['room_id' => $roomId, 'user_id' => $user->id])->values()->all());
        }
    }

    private function formData(User $user, array $selectedRooms): array
    {
        return [
            'user' => $user,
            'roles' => Role::all(),
            'rooms' => Room::all()->sortBy('name', SORT_NATURAL),
            'selectedRooms' => collect(old('rooms', $selectedRooms)),
        ];
    }
}
