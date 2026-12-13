<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ProblemController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\RoundController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkplaceController;
use Illuminate\Support\Facades\Route;

// Вход
Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:10,1']);

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('rounds.index'));
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Инженер и техник
    Route::middleware('role:engineer,technician')->group(function () {
        // График обходов
        Route::get('/rounds', [RoundController::class, 'index'])->name('rounds.index');
        Route::get('/rounds/history', [RoundController::class, 'history'])->name('rounds.history');
        Route::get('/rounds/{round}', [RoundController::class, 'show'])->name('rounds.show')->whereNumber('round');
        Route::post('/rounds/{round}/start', [RoundController::class, 'start'])->name('rounds.start');
        Route::post('/rounds/{round}/finish', [RoundController::class, 'finish'])->name('rounds.finish');
        Route::post('/rounds/{round}/reopen', [RoundController::class, 'reopen'])->name('rounds.reopen');
        Route::post('/rounds/{round}/workplaces/{workplace}', [RoundController::class, 'check'])->name('rounds.check');

        // Заявки
        Route::get('/problems', [ProblemController::class, 'index'])->name('problems.index');
        Route::get('/problems/create', [ProblemController::class, 'create'])->name('problems.create');
        Route::post('/problems', [ProblemController::class, 'store'])->name('problems.store');
        Route::get('/problems/{problem}', [ProblemController::class, 'show'])->name('problems.show');
        Route::post('/problems/{problem}/comments', [ProblemController::class, 'comment'])->name('problems.comment');
        Route::post('/problems/{problem}/status', [ProblemController::class, 'status'])->name('problems.status');

        // Просмотр аудиторий и карточки рабочего места
        Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
        Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show')->whereNumber('room');
        Route::get('/workplaces/{workplace}', [WorkplaceController::class, 'show'])->name('workplaces.show')->whereNumber('workplace');
    });

    // Только инженер
    Route::middleware('role:engineer')->group(function () {
        Route::get('/rounds/create', [RoundController::class, 'create'])->name('rounds.create');
        Route::post('/rounds', [RoundController::class, 'store'])->name('rounds.store');
        Route::get('/rounds/{round}/edit', [RoundController::class, 'edit'])->name('rounds.edit');
        Route::put('/rounds/{round}', [RoundController::class, 'update'])->name('rounds.update');
        Route::post('/rounds/{round}/cancel', [RoundController::class, 'cancel'])->name('rounds.cancel');

        Route::post('/problems/{problem}/assign', [ProblemController::class, 'assign'])->name('problems.assign');

        Route::resource('rooms', RoomController::class)->except(['index', 'show']);
        Route::resource('workplaces', WorkplaceController::class)->except(['show']);
        Route::get('/workplaces/{workplace}/devices/create', [DeviceController::class, 'create'])->name('devices.create');
        Route::post('/workplaces/{workplace}/devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::get('/devices/{device}/edit', [DeviceController::class, 'edit'])->name('devices.edit');
        Route::put('/devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
        Route::delete('/devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');

        Route::resource('users', UserController::class)->except(['show', 'destroy']);

        Route::get('/search', [SearchController::class, 'index'])->name('search');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{type}', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/scan', [ScanController::class, 'index'])->name('scan.index');
        Route::post('/scan', [ScanController::class, 'preview'])->name('scan.preview');
        Route::post('/scan/{workplace}', [ScanController::class, 'apply'])->name('scan.apply');
    });
});
