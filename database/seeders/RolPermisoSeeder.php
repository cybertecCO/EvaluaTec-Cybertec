<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolPermisoSeeder extends Seeder
{
    public function run(): void
    {
        Rol::query()->firstOrCreate(
            ['nombre' => Rol::GENERAL],
            ['descripcion' => 'Súper administrador de Cybertec SAS — acceso total a todas las empresas y su contenido.']
        );

        Rol::query()->firstOrCreate(
            ['nombre' => Rol::EMPRESA],
            ['descripcion' => 'Súper administrador de su propia empresa: crea, edita y desactiva participantes y usuarios (empresa/supervisor) de su empresa; consulta el contenido de Cybertec asignado a ella.']
        );

        Rol::query()->firstOrCreate(
            ['nombre' => Rol::SUPERVISOR],
            ['descripcion' => 'Solo lectura dentro de su empresa: consulta participantes, capacitaciones/evaluaciones asignadas e informes/resultados, sin poder crear ni modificar nada.']
        );

        // El detalle fino de permisos por acción se amplía en fases
        // posteriores; por ahora la autorización se resuelve por rol
        // (ver app/Policies).
    }
}
