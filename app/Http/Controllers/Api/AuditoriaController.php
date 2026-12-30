<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditoriaCambio;
use App\Services\PermisoService;
use Illuminate\Http\Request;

class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        if ($resp = PermisoService::autorizar($request, 'auditoria.ver')) {
            return $resp;
        }

        $logs = AuditoriaCambio::query()
            ->when($request->tabla, fn ($q, $v) => $q->where('tabla_afectada', $v))
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->accion, fn ($q, $v) => $q->where('tipo_accion', $v))
            ->orderByDesc($request->get('order_by', 'created_at'))
            ->paginate(20);

        return response()->json([
            'status' => true,
            'data' => $logs,
        ]);
    }

    public function show(Request $request, $id)
    {
        if ($resp = PermisoService::autorizar($request, 'auditoria.ver')) {
            return $resp;
        }

        $log = AuditoriaCambio::find($id);

        if (!$log) {
            return response()->json([
                'status' => false,
                'message' => 'Registro de auditoría no encontrado.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $log,
        ]);
    }
}