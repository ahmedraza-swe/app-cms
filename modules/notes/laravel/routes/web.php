<?php

use Illuminate\Support\Facades\Route;

Route::middleware('web')->prefix('modules/notes')->group(function () {
    Route::get('/', function () {
        return view('notes::index');
    })->name('modules.notes.index');

    Route::get('/ping', function () {
        return response()->json([
            'module' => 'Acme/Notes',
            'status' => 'ok',
            'time' => now()->toDateTimeString(),
        ]);
    })->name('modules.notes.ping');
});
