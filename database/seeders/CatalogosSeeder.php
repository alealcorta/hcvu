<?php

namespace Database\Seeders;

use App\Models\Especie;
use App\Models\Provincia;
use App\Models\Raza;
use App\Models\Vacuna;
use Illuminate\Database\Seeder;

/**
 * Catálogos: provincias, especies, razas y vacunas. Se puede correr más de una vez (no duplica).
 * Cada especie tiene la raza "Mestizo / sin definir" (regla 7 de integridad).
 */
class CatalogosSeeder extends Seeder
{
    public const PROVINCIAS = [
        'Buenos Aires', 'Ciudad Autónoma de Buenos Aires', 'Catamarca', 'Chaco', 'Chubut', 'Córdoba',
        'Corrientes', 'Entre Ríos', 'Formosa', 'Jujuy', 'La Pampa', 'La Rioja', 'Mendoza', 'Misiones',
        'Neuquén', 'Río Negro', 'Salta', 'San Juan', 'San Luis', 'Santa Cruz', 'Santa Fe',
        'Santiago del Estero', 'Tierra del Fuego', 'Tucumán',
    ];

    /** especie => razas (además de "Mestizo / sin definir") */
    public const ESPECIES = [
        'Perro' => [
            'Labrador Retriever', 'Golden Retriever', 'Ovejero Alemán', 'Caniche', 'Bulldog Francés',
            'Beagle', 'Dogo Argentino', 'Border Collie', 'Yorkshire Terrier', 'Boxer', 'Chihuahua', 'Pitbull',
        ],
        'Gato' => ['Europeo de pelo corto', 'Siamés', 'Persa', 'Maine Coon', 'Angora', 'Bengalí'],
        'Conejo' => ['Enano holandés', 'Belier', 'Rex', 'Cabeza de león'],
        'Hurón' => ['Estándar', 'Angora'],
        'Ave' => ['Canario', 'Periquito', 'Cotorra', 'Cacatúa', 'Loro'],
    ];

    /** vacuna => especies a las que aplica */
    public const VACUNAS = [
        'Antirrábica' => ['Perro', 'Gato', 'Hurón'],
        'Séxtuple canina' => ['Perro'],
        'Óctuple canina' => ['Perro'],
        'Tos de las perreras' => ['Perro'],
        'Giardia' => ['Perro'],
        'Triple felina' => ['Gato'],
        'Leucemia felina' => ['Gato'],
        'Moquillo' => ['Perro', 'Hurón'],
        'Mixomatosis' => ['Conejo'],
        'Enfermedad hemorrágica del conejo' => ['Conejo'],
    ];

    public function run(): void
    {
        foreach (self::PROVINCIAS as $nombre) {
            Provincia::firstOrCreate(['nombre' => $nombre]);
        }

        foreach (self::ESPECIES as $nombreEspecie => $razas) {
            $especie = Especie::firstOrCreate(['nombre' => $nombreEspecie]);

            foreach ([Raza::MESTIZO, ...$razas] as $nombreRaza) {
                Raza::firstOrCreate(['especie_id' => $especie->id, 'nombre' => $nombreRaza]);
            }
        }

        foreach (self::VACUNAS as $nombreVacuna => $especies) {
            $vacuna = Vacuna::firstOrCreate(['nombre' => $nombreVacuna]);
            $vacuna->especies()->syncWithoutDetaching(Especie::whereIn('nombre', $especies)->pluck('id'));
        }
    }
}
