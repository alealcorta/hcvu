<?php

namespace Modules\Accesos\Listeners;

use App\Enums\Rol;
use App\Models\AccesoHistoria;
use App\Models\Veterinario;
use Illuminate\Http\Request;
use Modules\Accesos\Events\AccesoAHistoria;

/**
 * Guarda cada acceso de un veterinario a una historia (tabla accesos_historia).
 *
 * Es sincrónico a propósito (no implementa ShouldQueue): si el acceso no se puede guardar,
 * la excepción corta el pedido y la historia no se muestra. Además, en una cola no estarían
 * la sesión ni la IP.
 */
class RegistrarAcceso
{
    public function __construct(private readonly Request $request) {}

    public function handle(AccesoAHistoria $evento): void
    {
        $veterinario = $evento->user->veterinario;

        // Solo se registran los accesos de veterinarios (el tutor que mira su mascota no se registra)
        if ($veterinario === null || ! $evento->user->hasRole(Rol::Veterinario->value)) {
            return;
        }

        AccesoHistoria::create([
            'mascota_id' => $evento->mascota->id,
            'veterinario_id' => $veterinario->id,
            'clinica_id' => $this->lugarDeAtencion($veterinario),
            'accion' => $evento->accion,
            'adjunto_id' => $evento->adjunto?->id,
            'ip' => $this->request->ip(),
        ]);
    }

    /**
     * La clínica que eligió el veterinario en la búsqueda (módulo 4, sesión lugar_atencion_id).
     * Queda vacía si no eligió ninguna, si el pedido no tiene sesión (API con token) o si ya no
     * atiende en esa clínica: la base no lo controla.
     */
    private function lugarDeAtencion(Veterinario $veterinario): ?int
    {
        if (! $this->request->hasSession()) {
            return null;
        }

        $clinicaId = $this->request->session()->get('lugar_atencion_id');

        if ($clinicaId === null || ! $veterinario->lugaresDeAtencion()->whereKey($clinicaId)->exists()) {
            return null;
        }

        return (int) $clinicaId;
    }
}
