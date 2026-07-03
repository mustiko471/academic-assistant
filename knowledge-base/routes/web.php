<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect(env('ROUTE_TO_DEFAULT')); // Redirect to Filament panel
});
