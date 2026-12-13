<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Управление пользователями и ролями (только инженер). */
class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::with('role')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('users.form', $this->formData(new User(['name' => ''])));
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

        return redirect()->route('users.index')->with('success', 'Пользователь создан.');
    }

    public function edit(User $user)
    {
        return view('users.form', $this->formData($user));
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

        return redirect()->route('users.index')->with('success', 'Изменения сохранены.');
    }

    private function validated(Request $request, ?User $user): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'login' => ['required', 'string', 'max:255', Rule::unique('users', 'login')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:6', 'max:255'],
            'role_id' => ['required', Rule::exists('roles', 'id')],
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

    private function formData(User $user): array
    {
        return [
            'user' => $user,
            'roles' => Role::all(),
        ];
    }
}
