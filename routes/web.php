<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\FactController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\GenerationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\PublishController;
use App\Http\Controllers\ResearchController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

// Public websites: no login, published content only.
Route::middleware('throttle:public')->group(function () {
    Route::get('/sites/{slug}', [PublicSiteController::class, 'show'])->name('sites.show');
    Route::get('/sites/{slug}/photos/{photo}', [PublicSiteController::class, 'photo'])->whereNumber('photo')->name('sites.photo');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');

    // Every route below checks ownership, and nested IDs must belong to {project}.
    Route::prefix('/projects/{project}')->middleware('can:manage,project')->scopeBindings()->group(function () {
        Route::delete('/', [ProjectController::class, 'destroy'])->name('projects.destroy');
        Route::get('/details', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/details', [ProjectController::class, 'update'])->name('projects.update');

        Route::get('/files', [FileController::class, 'index'])->name('files.index');
        Route::post('/files', [FileController::class, 'store'])->middleware('throttle:uploads')->name('files.store');
        Route::get('/files/{file}', [FileController::class, 'show'])->name('files.show');
        Route::patch('/files/{file}', [FileController::class, 'update'])->name('files.update');
        Route::delete('/files/{file}', [FileController::class, 'destroy'])->name('files.destroy');

        Route::get('/research', [ResearchController::class, 'index'])->name('research.index');
        Route::post('/research', [ResearchController::class, 'run'])->middleware('throttle:research')->name('research.run');
        Route::post('/sources/{source}/paste', [ResearchController::class, 'paste'])->middleware('throttle:ai')->name('sources.paste');
        Route::post('/sources/{source}/match', [ResearchController::class, 'match'])->name('sources.match');

        Route::get('/facts', [FactController::class, 'index'])->name('facts.index');
        Route::post('/facts', [FactController::class, 'store'])->name('facts.store');
        Route::post('/facts/bulk', [FactController::class, 'bulk'])->name('facts.bulk');
        Route::patch('/facts/{fact}', [FactController::class, 'update'])->name('facts.update');
        Route::post('/conflicts/{conflict}', [FactController::class, 'resolve'])->name('conflicts.resolve');

        Route::get('/generate', [GenerationController::class, 'create'])->name('generate.create');
        Route::post('/generate', [GenerationController::class, 'store'])->middleware('throttle:ai')->name('generate.store');

        Route::get('/editor', [EditorController::class, 'show'])->name('editor.show');
        Route::put('/editor/theme', [EditorController::class, 'theme'])->name('editor.theme');
        Route::post('/sections', [EditorController::class, 'add'])->name('sections.store');
        Route::put('/sections/{section}', [EditorController::class, 'update'])->name('sections.update');
        Route::delete('/sections/{section}', [EditorController::class, 'destroy'])->name('sections.destroy');
        Route::post('/sections/{section}/move', [EditorController::class, 'move'])->name('sections.move');
        Route::post('/sections/{section}/regenerate', [EditorController::class, 'regenerate'])->middleware('throttle:ai')->name('sections.regenerate');
        Route::post('/versions/{version}', [EditorController::class, 'decide'])->name('versions.decide');

        Route::get('/preview', [PublishController::class, 'preview'])->name('preview.show');
        Route::get('/preview/frame', [PublishController::class, 'frame'])->name('preview.frame');
        Route::post('/publish', [PublishController::class, 'publish'])->name('publish.store');
        Route::delete('/publish', [PublishController::class, 'unpublish'])->name('publish.destroy');
    });
});
