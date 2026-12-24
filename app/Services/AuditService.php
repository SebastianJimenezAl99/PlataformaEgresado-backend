<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuditService
{
    /**
     * Registra un evento en la tabla auditoria_cambios
     */
    public static function registrar(
        Request $request,
        string $tablaAfectada,
        ?int $registroId,
        string $tipoAccion,
        ?array $datosAnteriores = null,
        ?array $datosNuevos = null,
        ?int $userId = null // Permite pasar el ID manualmente si no está autenticado aún
    ): void {
        DB::table('auditoria_cambios')->insert([
            'user_id' => $userId ?? $request->user()?->id_user ?? Auth::user()?->id_user,
            'tabla_afectada' => $tablaAfectada,
            'registro_id' => $registroId,
            'tipo_accion' => $tipoAccion,
            'datos_anteriores' => $datosAnteriores ? json_encode($datosAnteriores) : null,
            'datos_nuevos' => $datosNuevos ? json_encode($datosNuevos) : null,
            'ip_origen' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);
    }
}