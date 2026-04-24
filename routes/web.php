<?php

use Illuminate\Support\Facades\Route;

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/register', function () {
    return view('auth.register');
});

Route::get('/logout', function () {
    auth()->logout();
    return redirect('/login');
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    });

    Route::get('/bots', function () {
        return view('bots.index');
    });

    Route::get('/bots/{id}/intents', function ($id) {
        return view('bots.intents', ['botId' => $id]);
    });

    Route::get('/chats', function () {
        return view('chats.index');
    });

    Route::get('/analytics', function () {
        return view('analytics.index');
    });

    Route::get('/users', function () {
        return view('users.index');
    });

    Route::get('/profile', function () {
        return view('profile.index');
    });
});

Route::get('/', function () {
    return redirect('/login');
});