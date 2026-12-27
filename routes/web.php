<?php

use App\Http\Controllers\ClinicController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\DeskController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PosterController;
use App\Http\Controllers\ScreenController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// What the patient opens from the QR code
Route::get('/', [ClinicController::class, 'index'])->name('home');

Route::post('/clinics/{clinic}/tickets', [TicketController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('tickets.store');

Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');

Route::get('/language/{language}', LanguageController::class)->name('language');

// The page to print and hang at the entrance
Route::get('/poster', PosterController::class)->name('poster');

// The TV in the waiting room
Route::get('/screen', ScreenController::class)->name('screen');

// Employees
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware('can:call-patients')->group(function () {
        Route::get('/desk', [DeskController::class, 'show'])->name('desk');
        Route::post('/desk/next', [DeskController::class, 'next'])->name('desk.next');
        Route::post('/desk/again', [DeskController::class, 'again'])->name('desk.again');
        Route::post('/desk/no-show', [DeskController::class, 'noShow'])->name('desk.no-show');
        Route::post('/desk/toggle', [DeskController::class, 'toggle'])->name('desk.toggle');
    });

    Route::get('/statistics', StatisticsController::class)->middleware('can:see-statistics')->name('statistics');
});

// The online demo. Without DEMO=true in .env, these pages do not exist.
Route::get('/demo', [DemoController::class, 'show'])->name('demo');
Route::post('/demo', [DemoController::class, 'start'])->middleware('throttle:60,1');
Route::post('/demo/employee', [DemoController::class, 'employee'])->name('demo.employee');
