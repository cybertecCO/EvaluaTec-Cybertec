<?php

namespace Database\Seeders;

use App\Models\Administrador;
use App\Models\Rol;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Crea el primer administrador general si no existe ninguno todavía.
 *
 * El correo y la contraseña se toman de variables de entorno para no dejar
 * credenciales en el código fuente. Si no se definen, se genera una
 * contraseña aleatoria que se imprime UNA sola vez en consola: cámbiala
 * inmediatamente después del primer inicio de sesión.
 *
 *   ADMIN_INICIAL_EMAIL=admin@cybertec.com.co
 *   ADMIN_INICIAL_PASSWORD=algo-seguro
 */
class AdministradorInicialSeeder extends Seeder
{
    public function run(): void
    {
        if (Administrador::query()->exists()) {
            $this->command?->info('Ya existe al menos un administrador; no se crea uno nuevo.');

            return;
        }

        $rolGeneral = Rol::query()->where('nombre', Rol::GENERAL)->firstOrFail();

        $email = env('ADMIN_INICIAL_EMAIL', 'admin@cybertec.com.co');
        $password = env('ADMIN_INICIAL_PASSWORD');
        $generada = false;

        if (! $password) {
            $password = Str::password(16);
            $generada = true;
        }

        Administrador::create([
            'nombre' => 'Administrador General',
            'email' => $email,
            'password' => $password, // el cast 'hashed' del modelo lo cifra
            'rol_id' => $rolGeneral->id,
            'empresa_id' => null,
            'estado' => Administrador::ESTADO_ACTIVO,
        ]);

        $this->command?->info("Administrador general creado: {$email}");

        if ($generada) {
            $this->command?->warn("Contraseña generada (cámbiala de inmediato): {$password}");
        }
    }
}
