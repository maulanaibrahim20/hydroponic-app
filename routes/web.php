<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('layouts.landing.main');
});
Route::get('/login', function () {
    return view('layouts.login.index');
});
Route::get('/dashboard', function () {
    return view('layouts.admin.main');
});
