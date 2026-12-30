<?php

use App\Http\Controllers\Api\AdministrativoController;
use App\Http\Controllers\Api\AuditoriaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PermisoController;

/*
|--------------------------------------------------------------------------
| API Unicolombo Egresados - Endpoints
|--------------------------------------------------------------------------
*/

Route::prefix('unicolombo_egresados')->group(function () {

    // Rutas Públicas (Autenticación)
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        // Catálogo de permisos
        Route::get('/permisos', [PermisoController::class, 'index']);

        Route::get('/administrativos/auditoria', [AuditoriaController::class, 'index']);
        Route::get('/administrativos/auditoria/{id}', [AuditoriaController::class, 'show']);

        // CRUD Completo de Administrativos
        Route::get('/administrativos', [AdministrativoController::class, 'index']);          // Listar
        Route::get('/administrativos/{id}', [AdministrativoController::class, 'show']);      // Ver uno
        Route::post('/administrativos', [AdministrativoController::class, 'store']);         // Crear
        Route::put('/administrativos/{id}', [AdministrativoController::class, 'update']);     // Actualizar
        Route::delete('/administrativos/{id}', [AdministrativoController::class, 'destroy']); // Inactivar
        Route::patch('/administrativos/{id}/activar', [AdministrativoController::class, 'activar']); // Reactivar

        
    });

});