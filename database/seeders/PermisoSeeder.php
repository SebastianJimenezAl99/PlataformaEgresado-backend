<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermisoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $permisos = [
            // Administrativos y auditoría
            ['nombre' => 'admin.ver', 'modulo' => 'administrativos', 'descripcion' => 'Listar y consultar administrativos'],
            ['nombre' => 'admin.crear', 'modulo' => 'administrativos', 'descripcion' => 'Crear administrativos'],
            ['nombre' => 'admin.editar', 'modulo' => 'administrativos', 'descripcion' => 'Editar administrativos y asignar permisos'],
            ['nombre' => 'admin.inactivar', 'modulo' => 'administrativos', 'descripcion' => 'Inactivar administrativos'],
            ['nombre' => 'auditoria.ver', 'modulo' => 'auditoria', 'descripcion' => 'Consultar historial de auditoría'],
            ['nombre' => 'admin.reactivar', 'modulo' => 'administrativos','descripcion' => 'Reactivar administrativos inactivos'],

            // Egresados
            ['nombre' => 'egresado.ver', 'modulo' => 'egresados', 'descripcion' => 'Listar y consultar egresados'],
            ['nombre' => 'egresado.crear', 'modulo' => 'egresados', 'descripcion' => 'Registrar egresados o cargar base masiva'],
            ['nombre' => 'egresado.editar', 'modulo' => 'egresados', 'descripcion' => 'Editar cédula o correo de egresados'],

            // Encuestas
            ['nombre' => 'encuesta.ver', 'modulo' => 'encuestas', 'descripcion' => 'Ver encuestas y resultados'],
            ['nombre' => 'encuesta.crear', 'modulo' => 'encuestas', 'descripcion' => 'Crear encuestas'],
            ['nombre' => 'encuesta.editar', 'modulo' => 'encuestas', 'descripcion' => 'Editar encuestas sin respuestas'],
            ['nombre' => 'encuesta.estado', 'modulo' => 'encuestas', 'descripcion' => 'Cambiar estado de encuestas'],

            // Empresas, vacantes y postulaciones
            ['nombre' => 'empresa.aprobar', 'modulo' => 'empresas', 'descripcion' => 'Aprobar o gestionar empresas'],
            ['nombre' => 'vacante.aprobar', 'modulo' => 'vacantes', 'descripcion' => 'Aprobar o moderar vacantes'],
            ['nombre' => 'postulacion.aprobar', 'modulo' => 'postulaciones', 'descripcion' => 'Aprobar o revisar postulados'],

            // Reportes y boletines
            ['nombre' => 'reporte.ver', 'modulo' => 'reportes', 'descripcion' => 'Ver y exportar reportes'],
            ['nombre' => 'boletin.gestion', 'modulo' => 'boletines', 'descripcion' => 'Gestionar boletines y eventos'],
        ];

        foreach ($permisos as $permiso) {
            DB::table('permisos')->updateOrInsert(
                ['nombre' => $permiso['nombre']],
                [
                    'modulo' => $permiso['modulo'],
                    'descripcion' => $permiso['descripcion'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}