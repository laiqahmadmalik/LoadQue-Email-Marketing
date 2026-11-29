<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\SenderProfileController;

Route::get('/login', [AuthController::class, 'showLogin'])
    ->middleware('guest')
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('guest');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {

    Route::get('/', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/contacts', function () {
        return view('contacts.index');
    })->name('contacts.index');

    Route::get('/contacts/deleted', function () {
        abort_unless(auth()->user()->isAdmin(), 403);

        return view('contacts.deleted');
    })->name('contacts.deleted');

    Route::get('/sender-profile', [SenderProfileController::class, 'show'])
    ->name('sender-profile.show');

    Route::get('/sender-profile/edit', [SenderProfileController::class, 'edit'])
    ->name('sender-profile.edit');

    Route::put('/sender-profile', [SenderProfileController::class, 'update'])
    ->name('sender-profile.update');

    Route::get('/sender-profile/verify/{senderProfile}', [
        SenderProfileController::class,
        'verifyReplyToEmail'
    ])->middleware('signed')->name('sender-profile.verify');


});
