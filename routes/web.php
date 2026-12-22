<?php

use Illuminate\Support\Facades\Route;

// Single-page Vue app; everything else is served by the JSON API in routes/api.php.
Route::view('/', 'app');
