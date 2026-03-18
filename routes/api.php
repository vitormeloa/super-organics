<?php

use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\LeadNoteController;
use Illuminate\Support\Facades\Route;

Route::get('/leads', [LeadController::class, 'index']);
Route::post('/leads/{lead}/notes', [LeadNoteController::class, 'store']);
