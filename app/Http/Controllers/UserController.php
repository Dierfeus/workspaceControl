<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('role')->orderBy('name')->get();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User(), 'roles' => Role::all()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|max:255',
            'login' => 'required|max:255|unique:users,login',
            'password' => 'required|min:6|max:255',
            'role_id' => 'required|exists:roles,id',
        ], [
            'name.required' => 'Введите имя.',
            'login.required' => 'Введите логин.',
            'login.unique' => 'Такой логин уже занят.',
            'password.required' => 'Введите пароль.',
            'password.min' => 'Пароль должен быть не короче 6 символов.',
            'role_id.required' => 'Выберите роль.',
        ]);

        User::create($data);

        return redirect()->route('users.index')->with('success', 'Пользователь создан.');
    }

    public function edit(User $user)
    {
        return view('users.form', ['user' => $user, 'roles' => Role::all()]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|max:255',
            'login' => 'required|max:255|unique:users,login,' . $user->id,
            'password' => 'nullable|min:6|max:255',
            'role_id' => 'required|exists:roles,id',
        ], [
            'name.required' => 'Введите имя.',
            'login.required' => 'Введите логин.',
            'login.unique' => 'Такой логин уже занят.',
            'password.min' => 'Пароль должен быть не короче 6 символов.',
            'role_id.required' => 'Выберите роль.',
        ]);

        // Инженер не может снять роль инженера с самого себя.
        if ($user->id == $request->user()->id && $user->role_id != $data['role_id']) {
            return back()->withInput()->withErrors(['role_id' => 'Нельзя менять собственную роль.']);
        }

        // Пустой пароль — оставить прежний.
        if (! $data['password']) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'Изменения сохранены.');
    }
}
