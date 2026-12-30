<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Inicio de Sesión (Login con username)
     */
    public function login(Request $request)
    {
        
        // 1. Validar username y password
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // 2. Buscar al usuario por username
        $user = User::where('username', $request->username)->first();

        // 3. Verificar credenciales
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Las credenciales proporcionadas son incorrectas.'
            ], 401);
        }
        //Verificamios que su estado no sea ignactivo
        $estado = $this->obtenerEstadoPerfil($user);
        if ($estado === 'INACTIVO') {
            return response()->json([
                'status' => false,
                'message' => 'Tu cuenta se encuentra inactiva. Contacta al administrador.',
            ], 403);
        }

        // 1. Eliminar TODOS los tokens anteriores de este usuario
        $user->tokens()->delete();

        // 4. Generar Token con Sanctum
        $token = $user->createToken('auth_token')->plainTextToken;

        //registar en auditoria 
        AuditService::registrar(
            userId: $user->id_user,
            request: $request,
            tablaAfectada: 'users',
            registroId: $user->id_user,
            tipoAccion: 'LOGIN',
            datosNuevos: ['username' => $user->username, 'evento' => 'Inicio de sesión exitoso']
        );
        
        // 5. Responder con token y datos de usuario
        return response()->json([
            'message' => 'Inicio de sesión exitoso',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id_user' => $user->id_user,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
            ]
        ], 200);
    }

    /**
     * Cierre de Sesión (Logout)
     */
    public function logout(Request $request)
    {
        // REGISTRO EN AUDITORÍA (LOGOUT)
        // Se registra ANTES de eliminar el token para mantener el contexto del usuario activo
        AuditService::registrar(
            userId: $request->user()->id_user,
            request: $request,
            tablaAfectada: 'users',
            registroId: $request->user()->id_user,
            tipoAccion: 'LOGOUT',
            datosAnteriores: ['evento' => 'Cierre de sesión manual']
        );

        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente'
        ], 200);
    }

    /**
     * consultar (me) solo para pruebas de backend
     */
    public function me(Request $request)
    {
        // REGISTRO EN AUDITORÍA (CONSULTA / ME)
        AuditService::registrar(
            request: $request,
            tablaAfectada: 'users',
            registroId: $request->user()->id_user,
            tipoAccion: 'CONSULTAR_PERFIL',
            datosNuevos: ['evento' => 'Consulta de datos de usuario en /me'],
            userId: $request->user()->id_user
        );

        return response()->json([
            'status' => true,
            'message' => 'Usuario autenticado obtenido correctamente.',
            'user' => [
                'id_user' => $request->user()->id_user,
                'username' => $request->user()->username,
                'email' => $request->user()->email,
                'role' => $request->user()->role,
            ]
        ], 200);
    }

    private function obtenerEstadoPerfil(User $user): ?string
    {
        $role = strtolower((string) $user->role);

        $perfil = match ($role) {
            'administrativo' => $user->administrativo,
            'egresado' => $user->egresado,
            'empresa' => $user->empresa,
            default => null,
        };

        return $perfil?->estado;
    }
}