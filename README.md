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

`migrate:fresh --seed` carga el esquema completo (tablas, triggers, funciones y vistas) desde `database/sql/hcvu_schema.sql` y crea un usuario de prueba (`test@example.com`, contraseña `password`). Si cargó bien, en el esquema `public` quedan 39 tablas, 6 vistas, 27 funciones y 81 triggers.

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

- `app/Models/`: modelos Eloquent (las tablas se cruzan entre módulos).
- `resources/views/layouts/`: layout con menú lateral.
- `resources/js/app.js`: monta Vue + Vuetify una sola vez y registra automáticamente todos los `.vue` de `Modules/*/resources/js/components/`.
- `database/sql/hcvu_schema.sql`: el esquema de la base. Lo carga la migración `0001_01_01_000003_crear_esquema_hcvu.php`.

Para crear un módulo nuevo: `php artisan module:make Nombre` y después `composer dump-autoload`.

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

## Reglas de la base de datos

- Los triggers solo permiten `INSERT` en el registro clínico.
- En los tests usar `RefreshDatabase`, no `DatabaseTruncation` (el trigger lo rechaza).
- Los seeders solo insertan en las tablas clínicas.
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
