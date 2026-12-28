# HCVU · Historia Clínica Veterinaria Unificada

Trabajo Final Integrador. Aplicación web en Laravel 13 organizada por módulos, con vistas Blade + Vue 3 + Vuetify y base de datos PostgreSQL 16.

## Requisitos

| Herramienta | Versión | Notas |
|---|---|---|
| PHP | **8.4** | Con las extensiones `pdo_pgsql`, `pgsql`, `gd` (PDF), `fileinfo` (adjuntos), `mbstring` y `openssl` habilitadas |
| Composer | 2.x | |
| Node.js | **24 LTS** (mínimo 22.12) | Trae `npm` |
| PostgreSQL | **16** | Tiene que ser la 16: el esquema usa sintaxis que las versiones viejas rechazan |
| Git | Cualquiera reciente | |

Formas fáciles de tener PHP, Composer y Node:

- **Laravel Herd** (Windows y Mac, gratis): trae todo junto.
- **WAMP o Laragon**: sirven si usan PHP 8.4 con las extensiones de arriba.

Para revisar las extensiones de PHP: `php -m`. Si falta alguna, se habilita en el `php.ini` (quitando el `;` de la línea `extension=...`).

Recomendado: **Navicat** o **DBeaver** para ver la base, y **VS Code** con las extensiones *PHP Intelephense*, *Laravel* y *Vue - Official*.

### PostgreSQL 16 si ya tenés otra versión instalada

Si ya tenés PostgreSQL instalado para otra cosa (por ejemplo, una versión vieja del trabajo en el puerto 5432), **no la desinstales**. Instalá la 16 al lado:

1. Descargá el instalador de EDB desde [postgresql.org/download/windows](https://www.postgresql.org/download/windows/): fila **16.x**, columna **Windows x86-64**.
2. Cuando pida el puerto, poné **5433**.
3. pgAdmin y Stack Builder se pueden destildar si usás Navicat o DBeaver.

Cada versión queda con su propio servicio, sus datos y su contraseña de `postgres`. Después, en el `.env` del proyecto, poné `DB_PORT=5433`.

## Instalación (primera vez)

### 1. Clonar el repositorio

```bash
git clone https://github.com/alealcorta/hcvu.git
cd hcvu
```

### 2. Crear las bases de datos

En Navicat, DBeaver o `psql`, conectado al PostgreSQL 16, creá dos bases vacías (encoding `UTF8`, owner `postgres`):

- `hcvu`: la de la aplicación.
- `hcvu_test`: la usan los tests, que la vacían y la vuelven a crear en cada corrida.

Con `psql`:

```bash
psql -U postgres -p 5432 -c "CREATE DATABASE hcvu ENCODING 'UTF8';"
psql -U postgres -p 5432 -c "CREATE DATABASE hcvu_test ENCODING 'UTF8';"
```

(Usá `-p 5433` si instalaste la 16 en ese puerto.)

### 3. Configurar el `.env`

```bash
cp .env.example .env
```

En Windows con PowerShell: `copy .env.example .env`.

Abrí `.env` y completá:

```
DB_PORT=5432          # 5433 si tu PostgreSQL 16 está en ese puerto
DB_PASSWORD=          # la contraseña de postgres de tu PostgreSQL 16
```

El resto ya viene configurado. El `.env` es personal: no se sube al repositorio.

### 4. Instalar dependencias y preparar la aplicación

```bash
composer install
php artisan key:generate
php artisan migrate:fresh --seed
npm install
```

`migrate:fresh --seed` carga el esquema completo (tablas, triggers, funciones y vistas) desde `database/sql/hcvu_schema.sql` y carga catálogos, roles y datos de prueba (ver [Cuentas de prueba](#cuentas-de-prueba)). Si cargó bien, en el esquema `public` quedan 39 tablas, 6 vistas, 27 funciones y 81 triggers.

## Cuentas de prueba

`migrate:fresh --seed` crea estas cuentas (contraseña de todas: `password`):

| Email | Rol | Para probar |
|---|---|---|
| `admin@hcvu.test` | administrador | Administración interna, logs. No ve historias clínicas |
| `veterinaria@hcvu.test` | veterinario | Laura Gómez, matrícula validada, atiende en Veterinaria San Martín |
| `veterinario@hcvu.test` | veterinario | Diego Fernández, matrícula validada, atiende en Clínica del Parque |
| `pendiente@hcvu.test` | veterinario | Martín Ruiz, matrícula sin validar: no puede cargar nada |
| `tutor@hcvu.test` | tutor | Ana Pérez (DNI 30111222), con Luna (perra, con historia clínica) y Michi (gato) |

También hay un tutor **sin cuenta**, Carlos López (DNI 28333444), cargado por un veterinario, con su perro Rocky: sirve para probar la vinculación cuando se registra. Los datos están en `database/seeders/DatosDePruebaSeeder.php` y no se cargan en producción.
## Levantar el proyecto (todos los días)

En dos terminales, dentro de la carpeta del proyecto:

```bash
php artisan serve     # http://localhost:8000
```

```bash
npm run dev           # Vite: recompila Vue/Vuetify y recarga al guardar
```

Con Herd no hace falta `php artisan serve`: el sitio queda en `http://hcvu.test`.

Después de un `git pull`, si alguien agregó paquetes o cambió el esquema:

```bash
composer install
npm install
php artisan migrate:fresh --seed   # borra y vuelve a crear la base local
```

## Comandos útiles

| Comando | Para qué |
|---|---|
| `php artisan test` | Correr los tests (usan la base `hcvu_test`) |
| `php artisan test --coverage` | Tests con cobertura (meta: 70 %) |
| `php artisan migrate:fresh --seed` | Volver a crear la base desde cero |
| `php artisan module:list` | Ver los módulos |
| `php artisan route:list` | Ver las rutas |
| `npm run build` | Compilar el frontend para producción |

Rutas de desarrollo:

- `/api/documentation`: documentación de la API (Swagger)
- `/logs`: visor de logs (pide iniciar sesión)

**Mails en desarrollo:** no se envían. Con `MAIL_MAILER=log` quedan escritos en `storage/logs/laravel.log`, también visibles en `/logs`. Por ejemplo, el enlace de "¿Olvidaste tu contraseña?" se copia de ahí.

## Estructura

El código se organiza en módulos con [nwidart/laravel-modules](https://laravelmodules.com/), uno por cada módulo de la entrega:

```
Modules/
  Auth/  Administracion/  TutoresMascotas/  Busqueda/  Accesos/
  HistoriaClinica/  TratamientosAlertas/  Vacunacion/  Adjuntos/
  PortalTutor/  Api/
```

Cada módulo tiene sus controladores, requests, servicios, policies, rutas (`routes/web.php` y `routes/api.php`), vistas Blade, componentes Vue (`resources/js/components/`) y tests.

Lo compartido queda fuera de los módulos:

- `app/Models/`: modelos Eloquent de todas las tablas, con sus relaciones (las tablas se cruzan entre módulos). Ver [Modelos](#modelos).
- `app/Enums/Rol.php` y `database/seeders/RolesYPermisosSeeder.php`: roles y permisos. Ver [Roles y permisos](#roles-y-permisos).
- `resources/views/layouts/`: layouts (`app` con menú lateral, `guest` para las pantallas sin sesión) y el menú.
- `database/seeders/`: catálogos (`CatalogosSeeder`), roles (`RolesYPermisosSeeder`) y datos de prueba (`DatosDePruebaSeeder`).
- `resources/js/app.js`: monta Vue + Vuetify una sola vez y registra automáticamente todos los `.vue` de `Modules/*/resources/js/components/`.
- `database/sql/hcvu_schema.sql`: el esquema de la base. Lo carga la migración `0001_01_01_000003_crear_esquema_hcvu.php`.

Para crear un módulo nuevo: `php artisan module:make Nombre` y después `composer dump-autoload`. Sale con las rutas vacías y protegidas (plantillas en `stubs/nwidart-stubs`).

### Menú lateral

Cada módulo agrega sus entradas en `Modules/<Modulo>/resources/views/menu.blade.php`; el layout las incluye solo, en el orden de la entrega (`priority` en `module.json`). Así nadie toca el menú de otro módulo. Las entradas se muestran según el permiso:

```blade
{{-- Modules/Vacunacion/resources/views/menu.blade.php --}}
@can('vacunaciones.crear')
    <v-list-subheader>Vacunación</v-list-subheader>
    <v-list-item prepend-icon="mdi-needle" title="Registrar vacuna" href="{{ route('vacunacion.create') }}"></v-list-item>
@endcan
```

Ejemplo real: `Modules/Administracion/resources/views/menu.blade.php`.

### Roles y permisos

Roles: `administrador`, `veterinario` y `tutor` (enum `App\Enums\Rol`). La matriz de quién puede hacer qué está en `RolesYPermisosSeeder::MATRIZ`. Si tu módulo necesita un permiso nuevo, agregalo ahí y corré `php artisan db:seed --class=RolesYPermisosSeeder`.

- En rutas: `->middleware('permission:vacunaciones.crear')` o `->middleware('role:veterinario')`.
- En Blade: `@can('vacunaciones.crear') ... @endcan`.
- En código: `$user->can('vacunaciones.crear')`, `$user->hasRole(Rol::Veterinario->value)`.

Los permisos dicen qué acción puede hacer un rol. Las reglas sobre un registro concreto van en las policies de `app/Policies` (Laravel las encuentra solas por el nombre del modelo):

- `MascotaPolicy`: el veterinario habilitado ve cualquier mascota; el tutor, solo las suyas; el administrador, ninguna. Acciones: `view`, `create`, `update`, `registrarFallecimiento`, `exportarPdf`, `verAccesos`.
- `TutorPolicy`: el tutor ve y edita sus datos; el veterinario ve cualquier tutor y edita solo los que todavía no tienen cuenta.
- `ConsultaPolicy`: carga consultas el veterinario habilitado, en mascotas que no estén dadas de baja (`Gate::authorize('create', [Consulta::class, $mascota])`). `corregir` y `anular`: solo quien la cargó, sobre la última versión y si no está anulada; corregir, además, hasta 7 días después de la atención.

Se usan así: `$this->authorize('view', $mascota)` en el controlador, `@can('update', $mascota)` en Blade o `->can('view', 'mascota')` en la ruta.

**Veterinario sin matrícula validada:** mientras su matrícula no esté validada (o si está suspendida, revocada o dado de baja), los permisos del rol veterinario no cuentan, en ningún lado. No hace falta chequearlo en cada módulo. Si también es tutor, conserva lo de tutor. En el inicio ve un aviso. Para preguntarlo: `$user->esVeterinarioHabilitado()`.

**Rutas:** todas piden sesión. `tests/Feature/Base/ProteccionDeRutasTest.php` falla si aparece una ruta sin `auth` que no esté en su lista de públicas.

### Modelos

Están todos en `app/Models`, con sus relaciones (`$mascota->raza->especie`, `$consulta->tratamientos`, `$veterinario->clinicasVigentes`, etc.). Antes de crear un modelo en un módulo, fijate si ya existe. Además respetan las reglas del esquema:

- **Registro clínico** (`Consulta`, `Tratamiento`, `Vacunacion`, `Alerta`, `Adjunto`, `Anulacion`, `AccesoHistoria`, etc.): usan el trait `SoloInsercion`, así que `update()` y `delete()` lanzan una excepción. Para corregir se carga un registro nuevo.
- **Datos maestros** (`User`, `Tutor`, `Veterinario`, `Clinica`, `Mascota`, etc.): usan `SinBorrado`. Se dan de baja con `activo`/`activa`.
- **Concurrencia optimista** (`Tutor`, `Mascota`): para editar usá `$mascota->actualizarConVersion($datos, $versionQueSeEditó)`. Si otro usuario lo cambió mientras tanto, lanza `ConflictoDeVersionException` (vuelve al formulario con el error en `version`).
- **Mascota**: el código `HCVU-XXXXXX` se genera solo al crearla, y la base abre su primera titularidad.
- **Veterinario**: `estadoMatricula()` y `estaHabilitado()` usan las funciones de la base.
- Las opciones válidas de los `CHECK` están como constantes: `Alerta::TIPOS`, `Mascota::SEXOS`, `Titularidad::MOTIVOS`, `Adjunto::TIPOS_PERMITIDOS`, etc. Sirven para validar con `Rule::in(...)`.

### Componentes Vue dentro de Blade

Un archivo `Modules/Busqueda/resources/js/components/BuscarPaciente.vue` se usa en cualquier vista así:

```blade
@extends('layouts.app')
@section('content')
    <buscar-paciente :clinicas='@json($clinicas)'></buscar-paciente>
@endsection
```

Siempre en minúscula con guiones y con etiqueta de cierre (nunca `<buscar-paciente />`), porque Blade arma el HTML antes que Vue.

**Datos cargados por usuarios en Blade:** Vue compila el HTML que arma Blade, así que un texto con `{{ ... }}` (por ejemplo, un nombre) se ejecutaría como código de Vue. Blade escapa el HTML pero no las llaves. Cuando muestres un dato de la base como texto dentro de `#app`, envolvelo en `v-pre`:

```blade
Hola, <span v-pre>{{ $usuario->name }}</span>
```

Dentro de un atributo sin `:` (por ejemplo `title="{{ $usuario->email }}"`) no hace falta, porque Vue no interpreta las llaves ahí.

### Ejemplo para copiar: ABM de provincias

Para una pantalla de alta, edición y baja, partí del ABM de provincias (menú Administración → Provincias, con la cuenta `admin@hcvu.test`):

- `Modules/Administracion/routes/web.php`: rutas con `Route::resource(...)->only([...])` y el permiso `catalogos.gestionar`.
- `Modules/Administracion/app/Http/Controllers/ProvinciaController.php`: `index` arma la página; `store`, `update` y `destroy` responden JSON. Si la base no deja borrar (la provincia está en uso), devuelve 422 con un mensaje.
- `Modules/Administracion/app/Http/Requests/GuardarProvinciaRequest.php`: validación con mensajes en castellano.
- `Modules/Administracion/resources/views/provincias/index.blade.php`: le pasa al componente la lista inicial y la URL.
- `Modules/Administracion/resources/js/components/AbmProvincias.vue`: `v-data-table` con buscador, `v-dialog` para alta/edición y otro para confirmar el borrado, errores de validación bajo cada campo y avisos con `v-snackbar`.
- `Modules/Administracion/tests/Feature/ProvinciasTest.php`: tests de permisos, alta, edición y borrado.

### Registro de accesos a la historia

Cada vez que un veterinario abre la historia, descarga el PDF o descarga un adjunto, queda registrado en `accesos_historia` (regla 13 de la entrega). Si tu pantalla o descarga muestra datos de la historia, disparás el evento **después de autorizar**, así un acceso rechazado no se registra:

```php
use App\Models\AccesoHistoria;
use Modules\Accesos\Events\AccesoAHistoria;

Gate::authorize('view', $mascota);
AccesoAHistoria::dispatch($request->user(), $mascota, AccesoHistoria::ACCION_VER_FICHA);

// Para una descarga de adjunto, pasá también el adjunto:
AccesoAHistoria::dispatch($request->user(), $mascota, AccesoHistoria::ACCION_DESCARGAR_ADJUNTO, $adjunto);
```

El listener `Modules\Accesos\Listeners\RegistrarAcceso` hace el resto:

- **Solo registra a veterinarios.** Las pantallas del portal del tutor **no** disparan el evento: el tutor que mira su mascota no se registra, aunque también sea veterinario.
- **Lugar de atención:** lo toma de la sesión (`lugar_atencion_id`, lo guarda la búsqueda del módulo 4), solo si el veterinario atiende en esa clínica. Si no hay sesión (API con token) o no eligió ninguna, queda vacío y el listado muestra "Sin clínica indicada". Hasta que esté el módulo 4, todos los accesos se guardan sin clínica: es lo esperado.
- **Es sincrónico:** si el acceso no se puede guardar, la pantalla no se muestra.

Ya lo disparan la historia (`HistoriaController@show`) y la corrección de consultas (`ConsultaController@corregir`). Para mostrar el listado (portal del tutor):

```php
// Controlador
'accesos' => app(\Modules\Accesos\Services\ListarAccesos::class)($mascota),
```

```blade
<listado-accesos :accesos='@json($accesos)'></listado-accesos>
```

El listado no incluye la IP.

## Reglas de la base de datos

- Los triggers solo permiten `INSERT` en el registro clínico.
- En los tests usar `RefreshDatabase`, no `DatabaseTruncation` (el trigger lo rechaza).
- Los seeders solo insertan en las tablas clínicas. Para cargar registros clínicos con fechas pasadas, el seeder corre `DB::statement("SET LOCAL hcvu.carga_historica = 'on'")` dentro de una transacción (ver `DatosDePruebaSeeder`).
- En los tests, si necesitás catálogos y roles: `$this->seed(CatalogosSeeder::class)` y `$this->seed(RolesYPermisosSeeder::class)`; todo junto con datos de prueba: `$this->seed()`.
- El alta de una consulta completa va dentro de `DB::transaction(...)`.

## Problemas comunes

| Error | Causa y solución |
|---|---|
| `could not find driver` | Falta habilitar `pdo_pgsql` en el `php.ini` |
| `error de sintaxis en o cerca de «FUNCTION»` | Laravel se está conectando a un PostgreSQL anterior al 11. Revisá que `DB_PORT` apunte al 16 |
| `password authentication failed for user "postgres"` | `DB_PASSWORD` no coincide con la contraseña del PostgreSQL al que apunta `DB_PORT` |
| `database "hcvu" does not exist` o `database "hcvu_test" does not exist` | Falta crear esa base (paso 2) |
| `No application encryption key has been specified` | Falta `php artisan key:generate` |
| `Vite manifest not found` | Falta `npm install` o no está corriendo `npm run dev` |
| `Class "Modules\...\..." not found` | Correr `composer dump-autoload` |
