<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Administrativo;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdministrativoController extends Controller
{
    /**
     * 1. READ ALL - Listar todos los administrativos
     */
    public function index()
    {
        $administrativos = Administrativo::with(['user:id_user,username,email', 'permisos:id_permiso,nombre,modulo'])->get();

        return response()->json([
            'status' => true,
            'data' => $administrativos
        ], 200);
    }

    /**
     * 2. READ ONE - Mostrar un administrativo por su ID
     */
    public function show($id)
    {
        $administrativo = Administrativo::with(['user:id_user,username,email', 'permisos:id_permiso,nombre,modulo'])->find($id);

        if (!$administrativo) {
            return response()->json([
                'status' => false,
                'message' => 'Administrativo no encontrado.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $administrativo
        ], 200);
    }

    /**
     * 3. CREATE - Registrar un nuevo administrativo y su cuenta de usuario
     */
    public function store(Request $request)
    {
        $request->validate([
            'username' => 'required|string|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'nombre' => 'required|string|max:150',
            'apellido' => 'required|string|max:150',
            'cargo' => 'required|string|max:150',
            'tel' => 'required|string|max:10',
            'es_superadmin' => 'nullable|boolean',
            'permisos' => 'nullable|array',
            'permisos.*' => 'exists:permisos,id_permiso'
        ]);

        $admin = DB::transaction(function () use ($request) {
            // Crear registro en la tabla users
            $user = User::create([
                'username' => $request->username,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'ADMIN',
            ]);

            // Crear registro en la tabla administrativos
            $administrativo = Administrativo::create([
                'user_id' => $user->id_user,
                'nombre' => $request->nombre,
                'apellido' => $request->apellido,
                'cargo' => $request->cargo,
                'tel' => $request->tel,
                'es_superadmin' => $request->es_superadmin ?? false,
                'estado' => 'ACTIVO'
            ]);

            // Asignar permisos opcionales desde el inicio
            if ($request->has('permisos')) {
                $administrativo->permisos()->sync($request->permisos);
            }

            // Auditoría
            AuditService::registrar(
                request: $request,
                tablaAfectada: 'administrativos',
                registroId: $administrativo->id_administrativo,
                tipoAccion: 'CREAR_ADMINISTRATIVO',
                datosNuevos: [
                    'nombre' => $administrativo->nombre,
                    'cargo' => $administrativo->cargo,
                    'username' => $user->username,
                    'permisos' => $request->permisos ?? []
                ]
            );

            return $administrativo;
        });

        return response()->json([
            'status' => true,
            'message' => 'Administrativo creado exitosamente.',
            'data' => $admin->load(['user:id_user,username,email', 'permisos:id_permiso,nombre,modulo'])
        ], 201);
    }

    /**
     * 4. UPDATE - Actualizar datos del administrativo y su usuario
     */
    public function update(Request $request, $id)
    {
        $administrativo = Administrativo::with('user')->find($id);

        if (!$administrativo) {
            return response()->json([
                'status' => false,
                'message' => 'Administrativo no encontrado.'
            ], 404);
        }

        $request->validate([
            'username' => 'required|string|unique:users,username,' . $administrativo->user_id . ',id_user',
            'email' => 'required|email|unique:users,email,' . $administrativo->user_id . ',id_user',
            'password' => 'nullable|string|min:6',
            'nombre' => 'required|string|max:150',
            'apellido' => 'required|string|max:150',
            'cargo' => 'required|string|max:150',
            'tel' => 'required|string|max:10',
            'es_superadmin' => 'nullable|boolean',
            'estado' => 'required|in:ACTIVO,INACTIVO',
            'permisos' => 'nullable|array',
            'permisos.*' => 'exists:permisos,id_permiso'
        ]);

        $datosAnteriores = $administrativo->toArray();

        DB::transaction(function () use ($administrativo, $request, $datosAnteriores) {
            // Actualizar datos del User
            $userData = [
                'username' => $request->username,
                'email' => $request->email,
            ];
            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }
            $administrativo->user()->update($userData);

            // Actualizar datos del Administrativo
            $administrativo->update([
                'nombre' => $request->nombre,
                'apellido' => $request->apellido,
                'cargo' => $request->cargo,
                'tel' => $request->tel,
                'es_superadmin' => $request->es_superadmin ?? $administrativo->es_superadmin,
                'estado' => $request->estado,
            ]);

            // Actualizar permisos si vienen en la petición
            if ($request->has('permisos')) {
                $administrativo->permisos()->sync($request->permisos);
            }

            // Auditoría
            AuditService::registrar(
                request: $request,
                tablaAfectada: 'administrativos',
                registroId: $administrativo->id_administrativo,
                tipoAccion: 'ACTUALIZAR_ADMINISTRATIVO',
                datosAnteriores: $datosAnteriores,
                datosNuevos: $administrativo->fresh()->toArray()
            );
        });

        return response()->json([
            'status' => true,
            'message' => 'Administrativo actualizado correctamente.',
            'data' => $administrativo->fresh()->load(['user:id_user,username,email', 'permisos:id_permiso,nombre,modulo'])
        ], 200);
    }

    /**
     * 5. DELETE / TOGGLE STATUS - Cambiar estado a INACTIVO (o eliminar)
     */
    public function destroy(Request $request, $id)
    {
        $administrativo = Administrativo::find($id);

        if (!$administrativo) {
            return response()->json([
                'status' => false,
                'message' => 'Administrativo no encontrado.'
            ], 404);
        }

        // Recomendado: Inactivar en lugar de borrar físicamente para conservar integridad de auditorías
        $administrativo->update(['estado' => 'INACTIVO']);

        // Auditoría
        AuditService::registrar(
            request: $request,
            tablaAfectada: 'administrativos',
            registroId: $administrativo->id_administrativo,
            tipoAccion: 'INACTIVAR_ADMINISTRATIVO',
            datosAnteriores: ['estado' => 'ACTIVO'],
            datosNuevos: ['estado' => 'INACTIVO']
        );

        return response()->json([
            'status' => true,
            'message' => 'Administrativo inactivado correctamente.'
        ], 200);
    }

    /**
     * Sincronizar permisos de forma independiente (opcional)
     */
    public function syncPermisos(Request $request, $id)
    {
        $request->validate([
            'permisos' => 'present|array',
            'permisos.*' => 'exists:permisos,id_permiso',
        ]);

        $administrativo = Administrativo::findOrFail($id);
        $permisosAnteriores = $administrativo->permisos()->pluck('permisos.id_permiso')->toArray();

        $administrativo->permisos()->sync($request->permisos);

        AuditService::registrar(
            request: $request,
            tablaAfectada: 'administrativos_permisos',
            registroId: $administrativo->id_administrativo,
            tipoAccion: 'ASIGNAR_PERMISOS',
            datosAnteriores: ['permisos_ids' => $permisosAnteriores],
            datosNuevos: ['permisos_ids' => $request->permisos]
        );

        return response()->json([
            'status' => true,
            'message' => 'Permisos actualizados correctamente.',
            'data' => $administrativo->load('permisos')
        ], 200);
    }
}