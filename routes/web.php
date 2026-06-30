<?php

use App\Http\Controllers\AttendeeController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventVisualController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/events')->name('home');

Route::get('events', [EventController::class, 'index'])->name('events.index');
Route::get('events/data', [EventController::class, 'data'])->name('events.data');
Route::get('events/{event}', [EventController::class, 'show'])->name('events.show');
Route::post('events/{event}/attendees', [AttendeeController::class, 'store'])->name('events.attendees.store');

Route::get('events-visual-1', [EventVisualController::class, 'visual1'])->name('events.visual1');
Route::get('events-visual-2', [EventVisualController::class, 'visual2'])->name('events.visual2');
Route::get('events-visual/data', [EventVisualController::class, 'data'])->name('events.visual.data');

Route::inertia('dashboard', 'Dashboard')->name('dashboard');

require __DIR__.'/settings.php';
