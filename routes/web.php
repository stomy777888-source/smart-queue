<?php

use App\Http\Controllers\ClinicController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\PosterController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// What the patient opens from the QR code
Route::get('/', [ClinicController::class, 'index'])->name('home');

// block(): two quick presses on the same phone run one after the other, so they give one number
Route::post('/clinics/{clinic}/tickets', [TicketController::class, 'store'])
    ->middleware('throttle:60,1')
    ->block()
    ->name('tickets.store');

Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');

Route::get('/language/{language}', LanguageController::class)->name('language');

// The page to print and hang at the entrance
Route::get('/poster', PosterController::class)->name('poster');
