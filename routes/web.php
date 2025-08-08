<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/client', function () {
    return view('client');
});
Route::post('/api/live-upload', [App\Http\Controllers\TestController::class, 'upload']);


// Route::get('/broadcast/{roomId}', function ($roomId) {
//     return view('welcome', compact('roomId'));
// });

// Route::get('/watch/{roomId}', function ($roomId) {
//     return view('client', compact('roomId'));
// });

Route::get('/broadcast/{room}', function ($room) {
    return view('welcome', ['room' => $room]);
});

Route::get('/watch/{room}', function ($room) {
    return view('client', ['room' => $room]);
});
