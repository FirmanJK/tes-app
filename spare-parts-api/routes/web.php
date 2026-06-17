<?php

use Illuminate\Support\Facades\Route;

// Redirect root ke dashboard
Route::get('/', function () {
    return redirect('/dashboard.html');
});

// Route untuk dashboard (opsional, bisa langsung akses file di public)
Route::get('/dashboard', function () {
    return redirect('/dashboard.html');
});
