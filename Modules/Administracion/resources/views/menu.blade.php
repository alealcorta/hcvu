{{-- Entradas del módulo Administración en el menú lateral (ver resources/views/layouts/menu.blade.php) --}}
@can('logs.ver')
    <v-list-subheader>Administración</v-list-subheader>
    <v-list-item prepend-icon="mdi-text-box-search-outline" title="Logs del sistema" href="{{ route('logs') }}"
                 :active="{{ request()->routeIs('logs') ? 'true' : 'false' }}"></v-list-item>
@endcan
