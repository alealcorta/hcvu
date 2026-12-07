{{--
    Menú lateral. Cada módulo agrega sus entradas en Modules/<Modulo>/resources/views/menu.blade.php
    (si no tiene, no aparece nada). Se incluyen en el orden de la entrega ("priority" en module.json).
    En ese archivo cada módulo muestra sus entradas según los permisos del usuario (@can).
--}}
<v-list nav density="comfortable">
    <v-list-item prepend-icon="mdi-home-outline" title="Inicio" href="{{ route('inicio') }}"
                 :active="{{ request()->routeIs('inicio') ? 'true' : 'false' }}"></v-list-item>

    @auth
        @foreach (\Nwidart\Modules\Facades\Module::getOrdered() as $modulo)
            @includeIf($modulo->getLowerName().'::menu')
        @endforeach
    @endauth
</v-list>
