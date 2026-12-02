<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Carga el esquema completo de HCVU (tablas, triggers, funciones PL/pgSQL y vistas)
 * desde database/sql/hcvu_schema.sql. Corre antes que Spatie y Sanctum,
 * que necesitan la tabla users que crea el script.
 */
return new class extends Migration
{
    public function up(): void
    {
        // migrate:fresh borra las tablas (y con ellas triggers y vistas), pero no las
        // funciones: si quedaron de una carga anterior, el CREATE FUNCTION del script falla.
        // Se borran las funciones de public que no pertenezcan a una extensión.
        DB::unprepared(<<<'SQL'
            DO $$
            DECLARE f regprocedure;
            BEGIN
                FOR f IN
                    SELECT p.oid::regprocedure
                    FROM pg_proc p
                    JOIN pg_namespace n ON n.oid = p.pronamespace
                    WHERE n.nspname = 'public'
                      AND NOT EXISTS (
                          SELECT 1 FROM pg_depend d
                          WHERE d.objid = p.oid AND d.deptype = 'e'
                      )
                LOOP
                    EXECUTE 'DROP FUNCTION ' || f || ' CASCADE';
                END LOOP;
            END
            $$;
        SQL);

        DB::unprepared(file_get_contents(database_path('sql/hcvu_schema.sql')));
    }

    public function down(): void
    {
        // El esquema no se deshace objeto por objeto: para empezar de cero usar
        // php artisan migrate:fresh
    }
};
