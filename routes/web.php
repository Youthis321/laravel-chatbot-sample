<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ChatBot Frontend Route
Route::get('/chat', function () {
    return view('chat');
});
