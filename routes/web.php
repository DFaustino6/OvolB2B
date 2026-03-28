<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('orders');
});

Route::get('/orders', function () {
    return view('orders');
});
