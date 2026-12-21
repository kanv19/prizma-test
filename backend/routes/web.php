<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['service' => 'test-cabinet API', 'docs' => '/api/v1/orders/853933']));
