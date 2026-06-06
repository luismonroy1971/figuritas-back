<?php



use App\Http\Controllers\Api\Admin\AlbumController as AdminAlbumController;

use App\Http\Controllers\Api\Admin\StickerController as AdminStickerController;

use App\Http\Controllers\Api\AuthController;

use App\Http\Controllers\Api\CatalogController;

use App\Http\Controllers\Api\ContactController;

use App\Http\Controllers\Api\MatchController;
use App\Http\Controllers\Api\ShareController;

use App\Http\Controllers\Api\MyAlbumController;
use App\Http\Controllers\Api\StickerStateController;
use Illuminate\Support\Facades\Route;



Route::post('/register', [AuthController::class, 'register']);

Route::post('/login', [AuthController::class, 'login']);

Route::get('/compartir/{shareKey}/albumes/{album}', [ShareController::class, 'show']);



Route::middleware('auth:sanctum')->group(function () {

    Route::get('/me', [AuthController::class, 'me']);

    Route::put('/perfil', [AuthController::class, 'updateProfile']);
    Route::put('/perfil/password', [AuthController::class, 'updatePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);



    Route::get('/albumes', [CatalogController::class, 'index']);



    Route::get('/mis-albumes', [MyAlbumController::class, 'index']);

    Route::post('/mis-albumes/{album}', [MyAlbumController::class, 'store']);

    Route::post('/mis-albumes/{album}/importar-csv', [MyAlbumController::class, 'importCsv']);
    Route::get('/mis-albumes/{album}/compartir', [ShareController::class, 'link']);

    Route::get('/mis-albumes/{album}/figuritas', [MyAlbumController::class, 'stickers']);

    Route::patch('/figuritas/{sticker}/estado', [StickerStateController::class, 'update']);



    Route::get('/albumes/{album}/matches', [MatchController::class, 'index']);

    Route::get('/usuarios/{user}/contacto', [ContactController::class, 'show']);



    Route::prefix('/admin')->middleware('admin')->group(function () {

        Route::get('/stats', [AdminAlbumController::class, 'stats']);

        Route::apiResource('/albumes', AdminAlbumController::class);

        Route::get('/albumes/{album}/figuritas', [AdminStickerController::class, 'index']);

        Route::post('/albumes/{album}/figuritas', [AdminStickerController::class, 'store']);

        Route::post('/albumes/{album}/figuritas/generar', [AdminStickerController::class, 'bulkGenerate']);

        Route::put('/albumes/{album}/figuritas/{sticker}', [AdminStickerController::class, 'update']);

        Route::delete('/albumes/{album}/figuritas/{sticker}', [AdminStickerController::class, 'destroy']);

    });

});
