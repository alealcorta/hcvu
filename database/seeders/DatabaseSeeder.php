<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CatalogosSeeder::class,
            RolesYPermisosSeeder::class,
        ]);

        // Cuentas y pacientes de ejemplo: solo fuera de producción
        if (! app()->isProduction()) {
            $this->call(DatosDePruebaSeeder::class);
        }
    }
}
