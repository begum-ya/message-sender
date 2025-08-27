<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MessageController;

Route::get('/messages/sent/ids', [MessageController::class, 'sentIds'])->name('messages.sent.ids');
Route::get('/messages/sent', [MessageController::class, 'sentFull'])->name('messages.sent.full');
Route::get('/messages/sent/ids/recent', [MessageController::class, 'recentSentIds'])->name('messages.sent.ids.recent');
