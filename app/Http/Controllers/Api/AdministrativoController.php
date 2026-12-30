<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Administrativo;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Services\PermisoService;

class AdministrativoController extends Controller
{
    /**
     * 1. READ ALL - Listar todos los administrativos
     */
    public function index(Request $request)
    {

        if ($resp = PermisoService::autorizar($request, 'admin.ver')) {
            return $resp;
        }

        $administrativos = Administrativo::with(['user:id_user,username,email', 'permisos:id_permiso,nombre,modulo'])->get();
        // Auditoría
        AuditService::registrar(
            request: $request,
            tablaAfectada: 'administrativos',
            registroId: 0,
            tipoAccion: 'LISTAR_ADMIN',
            datosNuevos: ['total_registros' => $administrativos->count()]
        );
        $administrativos = Administrativo::with(['user:id_user,username,email', 'permisos:id_permiso,nombre,modulo'])->get();

        return response()->json([
            'status' => true,
            'data' => $administrativos
        ], 200);
    }

    /**
     * 2. READ ONE - Mostrar un administrativo por su ID
     */
    public function show(Request $request, $id)
    {

        if ($resp = PermisoService::autorizar($request, 'admin.ver')) {
            return $resp;
        }

        $administrativo = Administrativo::with(['user:id_user,username,email', 'permisos:id_permiso,nombre,modulo'])->find($id);

        if (!$administrativo) {
            return response()->json([
                'status' => false,
                'message' => 'Administrativo no encontrado.'
            ], 404);
        }

        // Auditoría
        AuditService::registrar(
            request: $request,
            tablaAfectada: 'administrativos',
            registroId: $administrativo->id_administrativo,
            tipoAccion: 'CONSULTAR_ADMIN',
            datosNuevos: [
                'nombre' => $administrativo->nombre,
                'apellido' => $administrativo->apellido,
                'cargo' => $administrativo->cargo
            ]
        );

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

        if ($resp = PermisoService::autorizar($request, 'admin.crear')) {
            return $resp;
        }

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
                'role' => 'administrativo',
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
        if ($resp = PermisoService::autorizar($request, 'admin.editar')) {
            return $resp;
        }
    
        $administrativo = Administrativo::with(['user', 'permisos'])->find($id);

        if (!$administrativo) {
            return response()->json([
                'status' => false,
                'message' => 'Administrativo no encontrado.'
            ], 404);
        }

        $validated = $request->validate([
            'estado' => 'prohibited',
            'username' => 'sometimes|required|string|unique:users,username,' . $administrativo->user_id . ',id_user',
            'email' => 'sometimes|required|email|unique:users,email,' . $administrativo->user_id . ',id_user',
            'password' => 'nullable|string|min:6',
            'nombre' => 'sometimes|required|string|max:150',
            'apellido' => 'sometimes|required|string|max:150',
            'cargo' => 'sometimes|required|string|max:150',
            'tel' => 'sometimes|required|string|max:10',
            'es_superadmin' => 'sometimes|boolean',
            'permisos' => 'sometimes|array',
            'permisos.*' => 'exists:permisos,id_permiso',
        ], [
            'estado.prohibited' => 'No está permitido cambiar el estado desde esta ruta.',
        ]);

        $datosAnteriores = [
            'administrativo' => $administrativo->toArray(),
            'user' => $administrativo->user?->only(['id_user', 'username', 'email']),
            'permisos' => $administrativo->permisos->pluck('id_permiso')->toArray(),
        ];

        DB::transaction(function () use ($administrativo, $request, $validated, $datosAnteriores) {
            // 1. User (solo lo enviado)
            $userData = [];
            if (array_key_exists('username', $validated)) {
                $userData['username'] = $validated['username'];
            }
            if (array_key_exists('email', $validated)) {
                $userData['email'] = $validated['email'];
            }
            if ($request->filled('password')) {
                $userData['password'] = Hash::make($validated['password']);
            }
            if (!empty($userData)) {
                $administrativo->user()->update($userData);
            }

            // 2. Administrativo (solo lo enviado)
            $adminData = collect($validated)->only([
                'nombre',
                'apellido',
                'cargo',
                'tel',
                'es_superadmin'
            ])->toArray();

            if (!empty($adminData)) {
                $administrativo->update($adminData);
            }

            // 3. Permisos (solo si vino la clave en el JSON)
            if (array_key_exists('permisos', $validated)) {
                $administrativo->permisos()->sync($validated['permisos']);
            }

            $administrativo->refresh()->load(['user:id_user,username,email', 'permisos:id_permiso,nombre,modulo']);

            // 4. Auditoría
            AuditService::registrar(
                request: $request,
                tablaAfectada: 'administrativos',
                registroId: $administrativo->id_administrativo,
                tipoAccion: 'ACTUALIZAR_ADMIN',
                datosAnteriores: $datosAnteriores,
                datosNuevos: [
                    'administrativo' => $administrativo->toArray(),
                    'user' => $administrativo->user?->only(['id_user', 'username', 'email']),
                    'permisos' => $administrativo->permisos->pluck('id_permiso')->toArray(),
                ]
            );
        });

        $administrativo->load(['user:id_user,username,email', 'permisos:id_permiso,nombre,modulo']);

        return response()->json([
            'status' => true,
            'message' => 'Administrativo actualizado correctamente.',
            'data' => $administrativo
        ], 200);
    }

    /**
     * 5. DELETE / TOGGLE STATUS - Cambiar estado a INACTIVO (o eliminar)
     */
    public function destroy(Request $request, $id)
    {
        if ($resp = PermisoService::autorizar($request, 'admin.inactivar')) {
            return $resp;
        }
        $administrativo = Administrativo::find($id);

        if (!$administrativo) {
            return response()->json([
                'status' => false,
                'message' => 'Administrativo no encontrado.'
            ], 404);
        }

        if ($administrativo->user_id === $request->user()?->id_user) {
            return response()->json([
                'status' => false,
                'message' => 'No puedes inactivar tu propio usuario.'
            ], 403);
        }

        $estadoAnterior = $administrativo->estado;

        if ($estadoAnterior === 'INACTIVO') {
            return response()->json([
                'status' => true,
                'message' => 'El administrativo ya estaba inactivo.'
            ], 200);
        }

        $administrativo->update(['estado' => 'INACTIVO']);

        AuditService::registrar(
            request: $request,
            tablaAfectada: 'administrativos',
            registroId: $administrativo->id_administrativo,
            tipoAccion: 'INACTIVAR_ADMIN',
            datosAnteriores: ['estado' => $estadoAnterior],
            datosNuevos: ['estado' => 'INACTIVO']
        );

        return response()->json([
            'status' => true,
            'message' => 'Administrativo inactivado correctamente.'
        ], 200);
    }

    /**
     * 6. REACTIVAR / TOGGLE STATUS - Cambiar estado a ACTIVO 
     */
    public function activar(Request $request, $id)
    {
        if ($resp = PermisoService::autorizar($request, 'admin.reactivar')) {
            return $resp;
        }
        $administrativo = Administrativo::find($id);

        if (!$administrativo) {
            return response()->json([
                'status' => false,
                'message' => 'Administrativo no encontrado.'
            ], 404);
        }

        $estadoAnterior = $administrativo->estado;

        if ($estadoAnterior === 'ACTIVO') {
            return response()->json([
                'status' => true,
                'message' => 'El administrativo ya estaba activo.'
            ], 200);
        }

        $administrativo->update(['estado' => 'ACTIVO']);

        AuditService::registrar(
            request: $request,
            tablaAfectada: 'administrativos',
            registroId: $administrativo->id_administrativo,
            tipoAccion: 'ACTIVAR_ADMIN',
            datosAnteriores: ['estado' => $estadoAnterior],
            datosNuevos: ['estado' => 'ACTIVO']
        );

        return response()->json([
            'status' => true,
            'message' => 'Administrativo activado correctamente.'
        ], 200);
    }
}