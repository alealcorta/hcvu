<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\AccesoHistoria;
use App\Models\Alerta;
use App\Models\Clinica;
use App\Models\Consulta;
use App\Models\Especie;
use App\Models\Mascota;
use App\Models\Provincia;
use App\Models\Raza;
use App\Models\Tratamiento;
use App\Models\Tutor;
use App\Models\User;
use App\Models\Vacuna;
use App\Models\Vacunacion;
use App\Models\ValidacionVeterinario;
use App\Models\Veterinario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Datos para desarrollar y probar (no se cargan en producción). Contraseña de todos: password
 *
 *   admin@hcvu.test            administrador
 *   veterinaria@hcvu.test      veterinaria validada, atiende en Veterinaria San Martín
 *   veterinario@hcvu.test      veterinario validado, atiende en Clínica del Parque
 *   pendiente@hcvu.test        veterinario con matrícula sin validar (no puede operar)
 *   tutor@hcvu.test            tutora con dos mascotas; Luna tiene historia clínica
 *
 * También hay un tutor sin cuenta (Carlos López, DNI 28333444), cargado por un veterinario,
 * para probar la vinculación de la cuenta cuando se registre.
 */
class DatosDePruebaSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        if (User::where('email', 'admin@hcvu.test')->exists()) {
            return; // ya están cargados
        }

        DB::transaction(function () {
            // Permite guardar created_at en el pasado en el registro clínico (ver encabezado del esquema)
            DB::statement("SET LOCAL hcvu.carga_historica = 'on'");

            $buenosAires = Provincia::where('nombre', 'Buenos Aires')->value('id');

            // --- Cuentas ---------------------------------------------------------------
            $admin = $this->usuario('Administración HCVU', 'admin@hcvu.test', Rol::Administrador);

            $laura = $this->veterinario('Laura', 'Gómez', 'veterinaria@hcvu.test', 'MP-4521', $buenosAires);
            $diego = $this->veterinario('Diego', 'Fernández', 'veterinario@hcvu.test', 'MP-7830', $buenosAires);
            $this->veterinario('Martín', 'Ruiz', 'pendiente@hcvu.test', 'MP-9902', $buenosAires);

            // Matrículas validadas por el administrador (Martín queda pendiente)
            foreach ([$laura, $diego] as $vet) {
                ValidacionVeterinario::create(['veterinario_id' => $vet->id, 'accion' => 'validar', 'realizado_por' => $admin->id]);
            }

            // --- Clínicas ----------------------------------------------------------------
            $sanMartin = Clinica::create([
                'nombre' => 'Veterinaria San Martín', 'direccion' => 'Av. San Martín 1234',
                'localidad' => 'La Plata', 'provincia_id' => $buenosAires, 'telefono' => '221 455-1234',
            ]);
            $parque = Clinica::create([
                'nombre' => 'Clínica del Parque', 'direccion' => 'Calle 7 N° 890',
                'localidad' => 'La Plata', 'provincia_id' => $buenosAires, 'telefono' => '221 422-9876',
            ]);

            $hace2Anios = now()->subYears(2);
            $laura->clinicas()->attach($sanMartin->id, ['desde' => $hace2Anios]);
            $diego->clinicas()->attach($parque->id, ['desde' => $hace2Anios]);

            // --- Tutores y mascotas ------------------------------------------------------
            $ana = User::create(['name' => 'Ana Pérez', 'email' => 'tutor@hcvu.test', 'password' => self::PASSWORD]);
            $ana->assignRole(Rol::Tutor->value);

            $tutora = Tutor::create([
                'user_id' => $ana->id, 'nombre' => 'Ana', 'apellido' => 'Pérez',
                'tipo_documento' => 'DNI', 'numero_documento' => '30111222',
                'telefono' => '221 15 555-0101', 'email' => 'tutor@hcvu.test',
                'domicilio' => 'Calle 50 N° 456', 'localidad' => 'La Plata', 'provincia_id' => $buenosAires,
            ]);

            $sinCuenta = Tutor::create([
                'nombre' => 'Carlos', 'apellido' => 'López',
                'tipo_documento' => 'DNI', 'numero_documento' => '28333444',
                'telefono' => '221 15 555-0202', 'email' => 'carlos.lopez@example.com',
                'localidad' => 'Berisso', 'provincia_id' => $buenosAires,
            ]);

            $luna = Mascota::create([
                'tutor_id' => $tutora->id, 'nombre' => 'Luna', 'raza_id' => $this->raza('Perro', 'Labrador Retriever'),
                'sexo' => 'H', 'fecha_nacimiento' => now()->subYears(4)->toDateString(), 'castrado' => true,
                'microchip' => '032000000123456', 'created_by' => $ana->id,
            ]);
            Mascota::create([
                'tutor_id' => $tutora->id, 'nombre' => 'Michi', 'raza_id' => $this->raza('Gato', 'Europeo de pelo corto'),
                'sexo' => 'M', 'fecha_nacimiento' => now()->subYears(2)->toDateString(), 'created_by' => $ana->id,
            ]);
            Mascota::create([
                'tutor_id' => $sinCuenta->id, 'nombre' => 'Rocky', 'raza_id' => $this->raza('Perro', Raza::MESTIZO),
                'sexo' => 'M', 'fecha_nacimiento' => now()->subYears(6)->toDateString(), 'created_by' => $laura->user_id,
            ]);

            // --- Historia clínica de Luna ---------------------------------------------------
            // Control anual hace 8 meses, con vacunas
            $fecha = now()->subMonths(8)->setTime(10, 30);
            $control = $this->clinico(Consulta::class, [
                'mascota_id' => $luna->id, 'veterinario_id' => $laura->id, 'clinica_id' => $sanMartin->id,
                'fecha_atencion' => $fecha, 'motivo' => 'Control anual y vacunación',
                'peso_kg' => 27.5, 'temperatura_c' => 38.6, 'frecuencia_cardiaca' => 90, 'frecuencia_respiratoria' => 22,
                'examen_fisico' => 'Buen estado general. Mucosas rosadas, ganglios normales.',
                'diagnostico' => 'Paciente sano.', 'indicaciones' => 'Próximo control en un año.',
            ], $fecha);
            foreach (['Séxtuple canina' => 'SX-2291', 'Antirrábica' => 'AR-7710'] as $vacuna => $lote) {
                $this->clinico(Vacunacion::class, [
                    'consulta_id' => $control->id, 'cargado_por' => $laura->id, 'vacuna_id' => $this->vacuna($vacuna),
                    'fecha_aplicacion' => $fecha->toDateString(), 'lote' => $lote,
                    'fecha_proxima_dosis' => $fecha->copy()->addYear()->toDateString(),
                ], $fecha);
            }

            // Dermatitis hace 3 meses: tratamiento y alerta de alergia
            $fecha = now()->subMonths(3)->setTime(17, 15);
            $dermatitis = $this->clinico(Consulta::class, [
                'mascota_id' => $luna->id, 'veterinario_id' => $laura->id, 'clinica_id' => $sanMartin->id,
                'fecha_atencion' => $fecha, 'motivo' => 'Picazón y enrojecimiento en abdomen',
                'anamnesis' => 'Se rasca hace una semana. Cambió de alimento hace 15 días.',
                'peso_kg' => 28.1, 'temperatura_c' => 38.9,
                'examen_fisico' => 'Eritema y pápulas en región abdominal.',
                'diagnostico' => 'Dermatitis alérgica.', 'indicaciones' => 'Volver al alimento anterior. Control en 10 días.',
            ], $fecha);
            $this->clinico(Tratamiento::class, [
                'consulta_id' => $dermatitis->id, 'cargado_por' => $laura->id, 'medicamento' => 'Prednisolona',
                'dosis' => '10 mg', 'frecuencia' => 'Cada 24 horas', 'via' => 'Oral',
                'fecha_inicio' => $fecha->toDateString(), 'fecha_fin' => $fecha->copy()->addDays(10)->toDateString(),
            ], $fecha);
            $this->clinico(Alerta::class, [
                'consulta_id' => $dermatitis->id, 'cargado_por' => $laura->id,
                'tipo' => 'alergia', 'descripcion' => 'Alergia a la penicilina',
            ], $fecha);

            // Consulta con otro veterinario hace 2 semanas
            $fecha = now()->subWeeks(2)->setTime(11, 0);
            $this->clinico(Consulta::class, [
                'mascota_id' => $luna->id, 'veterinario_id' => $diego->id, 'clinica_id' => $parque->id,
                'fecha_atencion' => $fecha, 'motivo' => 'Vómitos desde ayer',
                'peso_kg' => 27.9, 'temperatura_c' => 39.1, 'frecuencia_cardiaca' => 100,
                'diagnostico' => 'Gastritis aguda.', 'indicaciones' => 'Dieta blanda 3 días. Volver si persiste.',
            ], $fecha);

            // Accesos a la ficha (los ve la tutora en el portal)
            foreach ([[$laura, $sanMartin, now()->subMonths(3)], [$diego, $parque, now()->subWeeks(2)]] as [$vet, $clinica, $cuando]) {
                $this->clinico(AccesoHistoria::class, [
                    'mascota_id' => $luna->id, 'veterinario_id' => $vet->id, 'clinica_id' => $clinica->id,
                    'accion' => AccesoHistoria::ACCION_VER_FICHA, 'ip' => '127.0.0.1',
                ], $cuando);
            }
        });
    }

    private function usuario(string $nombre, string $email, Rol $rol): User
    {
        $user = User::create(['name' => $nombre, 'email' => $email, 'password' => self::PASSWORD]);
        $user->assignRole($rol->value);

        return $user;
    }

    private function veterinario(string $nombre, string $apellido, string $email, string $matricula, int $provinciaId): Veterinario
    {
        $user = $this->usuario($nombre.' '.$apellido, $email, Rol::Veterinario);

        return Veterinario::create([
            'user_id' => $user->id, 'nombre' => $nombre, 'apellido' => $apellido,
            'matricula' => $matricula, 'provincia_matricula_id' => $provinciaId,
        ]);
    }

    /** Inserta un registro clínico con su created_at (carga histórica). */
    private function clinico(string $modelo, array $datos, Carbon $createdAt): Model
    {
        /** @var Model $registro */
        $registro = new $modelo($datos);
        $registro->created_at = $createdAt->copy()->addMinutes(20);
        $registro->save();

        return $registro;
    }

    private function raza(string $especie, string $raza): int
    {
        return Raza::where('nombre', $raza)
            ->where('especie_id', Especie::where('nombre', $especie)->value('id'))
            ->value('id');
    }

    private function vacuna(string $nombre): int
    {
        return Vacuna::where('nombre', $nombre)->value('id');
    }
}
