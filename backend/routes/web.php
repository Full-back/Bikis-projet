<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/http://localhost:5173/', function (){
    return view ('HomeView.vue');
});
