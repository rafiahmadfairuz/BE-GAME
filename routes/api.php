<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::group(["prefix" => "v1"], function () {
    Route::group(["prefix" => "auth"], function () {
        Route::post("signup", [AuthController::class, "signup"]);
        Route::post("signin", [AuthController::class, "signin"]);
        Route::post("signout", [AuthController::class, "signout"])->middleware("auth:sanctum");
    });
    Route::group(["middleware" => "auth:sanctum"], function () {
        Route::group(["middleware" => "adminMiddleware"], function () {
            Route::get("admins", [AdminController::class, "getAllDataAdmin"]);
            Route::group(['prefix' => "users"], function () {
                Route::post("", [AdminController::class, "createUser"]);
                Route::get("", [AdminController::class, "getAllUser"]);
                Route::put("{id}", [AdminController::class, "updateUser"]);
                Route::delete("{id}", [AdminController::class, "deleteUser"]);
            });
        });
        Route::get("users/{username}", [GameController::class, "getDetailUser"]);

        Route::group(['prefix' => "games"], function () {
            Route::get("", [GameController::class, "getAllGame"]);
            Route::get("/{slug}", [GameController::class, "getDetailGame"]);
            Route::post("", [GameController::class, "createGame"]);
            Route::post("/{slug}/upload", [GameController::class, "gameFileUpload"]);
            Route::get("/{slug}/scores", [GameController::class, "leaderboardScore"]);
            Route::post("/{slug}/score", [GameController::class, "uploadScore"]);
            Route::get("/{slug}/{version}", [GameController::class, "serveGame"]);
            Route::put("/{slug}", [GameController::class, "updateGame"]);
            Route::delete("/{slug}", [GameController::class, "deleteGame"]);
        });
    });
});
