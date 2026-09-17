<?php

use App\Http\Controllers\Utils\FileManagerController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
	Route::get('/file-manager', [FileManagerController::class, 'index'])->name('file-manager.index');
	Route::post('/file-manager/upload', [FileManagerController::class, 'upload'])->name('file-manager.upload');
	Route::post('/file-manager/new-folder', [FileManagerController::class, 'createDirectory'])->name('file-manager.new-folder');
	Route::delete('/file-manager/delete', [FileManagerController::class, 'destroy'])->name('file-manager.delete');
});
