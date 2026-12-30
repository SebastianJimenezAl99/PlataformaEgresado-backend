<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermisoService
{
    public static function autorizar(Request $request, string $permiso): ?JsonResponse
    {
        $admin = $request->user()?->administrativo;

        if (!$admin || $admin->estado === 'INACTIVO') {
            return response()->json([
                'status' => false,
                'message' => 'No autorizado.',
            ], 403);
        }

        if ($admin->es_superadmin) {
            return null;
        }

        $tienePermiso = $admin->permisos()
            ->where('nombre', $permiso)
            ->exists();

        return $tienePermiso
            ? null
            : response()->json([
                'status' => false,
                'message' => 'No tienes permiso: ' . $permiso,
            ], 403);
    }
}