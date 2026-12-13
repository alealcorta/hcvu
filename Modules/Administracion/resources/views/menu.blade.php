{{-- Entradas del módulo Administración en el menú lateral (ver resources/views/layouts/menu.blade.php) --}}
@canany(['catalogos.gestionar', 'logs.ver'])
    <v-list-subheader>Administración</v-list-subheader>
@endcanany

@can('catalogos.gestionar')
    <v-list-item prepend-icon="mdi-map-marker-outline" title="Provincias" href="{{ route('administracion.provincias.index') }}"
                 :active="{{ request()->routeIs('administracion.provincias.*') ? 'true' : 'false' }}"></v-list-item>
@endcan

@can('logs.ver')
    <v-list-item prepend-icon="mdi-text-box-search-outline" title="Logs del sistema" href="{{ route('logs') }}"
                 :active="{{ request()->routeIs('logs') ? 'true' : 'false' }}"></v-list-item>
@endcan
