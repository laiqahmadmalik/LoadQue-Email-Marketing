<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\SenderProfileController;
use App\Http\Controllers\Web\ContactOrganizationController;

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

    Route::get('/campaigns', function () {
        return view('campaigns.email-campaign-index');
    })->name('campaigns.index');

    Route::get('/contacts/deleted', function (\Illuminate\Http\Request $request) {
        /** @var \App\Models\User|null $user */
        $user = $request->user();

        abort_unless(
            $user instanceof \App\Models\User &&
            ($user->isCompanyOwner() || $user->isCompanyAdmin()),
            403
        );

        return view('contacts.deleted');
    })->name('contacts.deleted');

    // Contact Organization
    Route::get('/contact-categories', [
        ContactOrganizationController::class,
        'categories'
    ])->name('contact-categories.index');

    Route::get('/contact-tags', [
        ContactOrganizationController::class,
        'tags'
    ])->name('contact-tags.index');

    Route::get('/contact-categories/{code}', [ContactOrganizationController::class, 'categoryDetails'])
    ->name('contact-categories.show');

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
