<?php

declare(strict_types=1);

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DataController;
use App\Http\Controllers\GuildController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SeasonController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\TaskController;
use App\Http\Middleware\EnsureLoggedIn;
use App\Http\Middleware\RequireJson;
use App\Rewards\RewardCatalog;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]+');
Route::pattern('member', '[0-9]+');

Route::get('/', fn () => view('app', ['catalog' => RewardCatalog::toArray()]));

Route::prefix('api')->middleware(RequireJson::class)->group(function () {
    Route::post('sesje', [AuthController::class, 'login']);
    Route::delete('sesje', [AuthController::class, 'logout']);
    Route::get('konta-testowe', [AuthController::class, 'testAccounts']);
    Route::post('uzytkownicy', [AuthController::class, 'register']);
    Route::post('haslo/reset', [AccountController::class, 'requestReset']);
    Route::post('haslo/ustaw', [AccountController::class, 'resetPassword']);

    Route::middleware(EnsureLoggedIn::class)->group(function () {
        Route::patch('profil', [AuthController::class, 'updateClass']);
        Route::patch('konto', [AccountController::class, 'updateProfile']);
        Route::patch('konto/haslo', [AccountController::class, 'changePassword']);
        Route::post('powiadomienia/przeczytane', [NotificationController::class, 'markRead']);
        Route::get('dane', [DataController::class, 'index']);
        Route::get('opisy', [DataController::class, 'descriptions']);

        Route::post('gildie', [GuildController::class, 'create']);
        Route::post('gildie/dolacz', [GuildController::class, 'join']);
        Route::post('gildie/{id}/kod', [GuildController::class, 'newCode']);
        Route::patch('czlonkowie/{id}', [GuildController::class, 'changeRole']);
        Route::delete('czlonkowie/{id}', [GuildController::class, 'removeMember']);

        Route::post('gildie/{id}/zadania', [TaskController::class, 'create']);
        Route::patch('zadania/{id}', [TaskController::class, 'edit']);
        Route::delete('zadania/{id}', [TaskController::class, 'delete']);
        Route::patch('zadania/{id}/status', [TaskController::class, 'updateStatus']);
        Route::patch('zadania/{id}/przypisania/{member}', [TaskController::class, 'updateSubtask']);
        Route::post('zadania/{id}/zatwierdzenie', [TaskController::class, 'complete']);
        Route::post('zadania/{id}/archiwum', [TaskController::class, 'archive']);
        Route::post('gildie/{id}/archiwum', [TaskController::class, 'archiveCompleted']);
        Route::post('zadania/{id}/komentarze', [CommentController::class, 'add']);
        Route::delete('komentarze/{id}', [CommentController::class, 'delete']);

        Route::get('ranking', [SeasonController::class, 'overview']);
        Route::post('sezony', [SeasonController::class, 'start']);
        Route::post('sezony/opis', [SeasonController::class, 'describe']);
        Route::post('sezony/{id}/zakonczenie', [SeasonController::class, 'finish']);

        Route::post('gildie/{id}/zakupy', [ShopController::class, 'buy']);
        Route::delete('gildie/{id}/zakupy', [ShopController::class, 'resetLook']);
        Route::post('gildie/{id}/opisy', [ShopController::class, 'refreshDescriptions']);
        Route::post('gildie/{id}/fabula', [ShopController::class, 'story']);
    });
});
