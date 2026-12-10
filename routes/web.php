<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ProblemController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\RoomViewController;
use App\Http\Controllers\RoundController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkplaceController;
use App\Http\Middleware\EnsureRole;
use App\Support\Access;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    // Главная: график обходов (инженер, техник) или свои заявки (преподаватель).
    Route::get('/', fn () => redirect()->route(
        auth()->user()->hasRole('teacher') ? 'problems.index' : 'rounds.index'
    ));
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Заявки: общие маршруты, права проверяются в контроллере.
    Route::get('/problems', [ProblemController::class, 'index'])->name('problems.index');
    Route::get('/problems/create', [ProblemController::class, 'create'])->name('problems.create');
    Route::post('/problems', [ProblemController::class, 'store'])->name('problems.store');
    Route::get('/problems/{problem}', [ProblemController::class, 'show'])->name('problems.show')->whereNumber('problem');
    Route::post('/problems/{problem}/comments', [ProblemController::class, 'comment'])->name('problems.comment');

    // Карточка рабочего места: инженер видит полную, остальные — read-only.
    Route::get('/workplaces/{workplace}', [WorkplaceController::class, 'show'])->name('workplaces.show')->whereNumber('workplace');

    // Аудитории для преподавателя и техника (только просмотр).
    Route::middleware(EnsureRole::class . ':teacher,technician')->group(function () {
        Route::get('/my-rooms', [RoomViewController::class, 'index'])->name('rooms.mine');
        Route::get('/rooms/{room}/view', [RoomViewController::class, 'show'])->name('rooms.view');
    });

    // Техник и инженер: график, выполнение обхода, статус заявок.
    Route::middleware(EnsureRole::class . ':engineer,technician')->group(function () {
        Route::get('/rounds', [RoundController::class, 'index'])->name('rounds.index');
        Route::get('/rounds/history', [RoundController::class, 'history'])->name('rounds.history');
        Route::get('/rounds/{round}', [RoundController::class, 'show'])->name('rounds.show')->whereNumber('round');
        Route::post('/rounds/{round}/start', [RoundController::class, 'start'])->name('rounds.start');
        Route::post('/rounds/{round}/finish', [RoundController::class, 'finish'])->name('rounds.finish');
        Route::post('/rounds/{round}/reopen', [RoundController::class, 'reopen'])->name('rounds.reopen');
        Route::post('/rounds/{round}/workplaces/{workplace}/check', [RoundController::class, 'check'])->name('rounds.check');
        Route::post('/problems/{problem}/status', [ProblemController::class, 'status'])->name('problems.status');
    });

    // Только инженер: назначения, переназначения, пользователи, весь прежний функционал редактирования.
    Route::middleware(EnsureRole::class . ':engineer')->group(function () {
        Route::get('/rounds/create', [RoundController::class, 'create'])->name('rounds.create');
        Route::post('/rounds', [RoundController::class, 'store'])->name('rounds.store');
        Route::get('/rounds/{round}/edit', [RoundController::class, 'edit'])->name('rounds.edit')->whereNumber('round');
        Route::put('/rounds/{round}', [RoundController::class, 'update'])->name('rounds.update')->whereNumber('round');
        Route::post('/rounds/{round}/cancel', [RoundController::class, 'cancel'])->name('rounds.cancel');
        Route::post('/problems/{problem}/assign', [ProblemController::class, 'assign'])->name('problems.assign');

        Route::resource('users', UserController::class)->except(['show', 'destroy']);

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export/{type}', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/scan', [ScanController::class, 'index'])->name('scan.index');
        Route::post('/scan', [ScanController::class, 'preview'])->name('scan.preview');
        Route::post('/scan/{workplace}', [ScanController::class, 'apply'])->name('scan.apply')->whereNumber('workplace');

        Route::get('/search', SearchController::class)->name('search');
        Route::resource('rooms', RoomController::class);
        Route::resource('workplaces', WorkplaceController::class)->except(['show']);
        Route::resource('workplaces.devices', DeviceController::class)->shallow()->except(['index', 'show']);
    });
});
