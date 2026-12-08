{{--
    Mientras Vue arma la página, el navegador no tiene nada para mostrar (toda la pantalla la dibuja Vue).
    Estos estilos van en el <head> para que se apliquen antes que nada:
    - el fondo del sistema en lugar del blanco;
    - #app oculto hasta que Vue lo monta (v-cloak), así no se ve el contenido sin estilos;
    - una huella que aparece solo si la carga tarda más de 0,3 s.
--}}
<style>
    html, body { margin: 0; background: #F4F7F6; }
    [v-cloak] { display: none !important; }
    .hcvu-cargando {
        position: fixed; inset: 0; display: flex; align-items: center; justify-content: center;
        background: #F4F7F6; color: #0F766E;
    }
    .hcvu-cargando svg { width: 56px; height: 56px; opacity: 0; animation: hcvu-latido 1.2s ease-in-out .3s infinite; }
    #app:not([v-cloak]) ~ .hcvu-cargando { display: none; }
    @keyframes hcvu-latido { 0%, 100% { opacity: .25; transform: scale(.92); } 50% { opacity: .9; transform: scale(1); } }
    @media (prefers-reduced-motion: reduce) { .hcvu-cargando svg { animation: none; opacity: .6; } }
</style>
