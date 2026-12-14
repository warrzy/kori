<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Les routes métier sont déclarées par module (app/Modules/*/routes.php).

Route::get('/', fn () => auth()->check() ? to_route('dashboard') : to_route('login'))->name('home');
