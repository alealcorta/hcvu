-- =====================================================================
-- HCVU · Sistema de Historia Clínica Veterinaria Unificada
-- Script DDL del esquema propio · versión 6 (PostgreSQL 16)
--
-- Cambios respecto a la v5: incorpora las correcciones de la devolución
-- de la segunda entrega (puntos 1.1 a 1.4 y 2.1 a 2.8) y los huecos
-- encontrados al revisar el script. Ver "Resumen de cambios" al final.
--
-- Uso con Laravel: se ejecuta tal cual con DB::unprepared() en la
-- primera migración, antes de las de spatie/laravel-permission y
-- Sanctum. Este script crea la tabla users con las columnas que esperan
-- Laravel y Fortify (incluidas las de doble factor), así que hay que:
--   * borrar la creación de users de 0001_01_01_000000_create_users_table
--     (password_reset_tokens y sessions quedan como están);
--   * no publicar/ejecutar la migración de Fortify
--     add_two_factor_columns_to_users_table (las columnas ya existen).
-- No usa BEGIN/COMMIT: Laravel ya corre la migración en una transacción.
--
-- Carga de datos históricos (seeders): los triggers fijan created_at en
-- now() en el registro clínico. Para cargar historia de prueba con
-- fechas pasadas, el seeder ejecuta antes, dentro de su transacción:
--     SET LOCAL hcvu.carga_historica = 'on';
-- y entonces se respeta el created_at que se mande.
-- =====================================================================


-- =====================================================================
-- 1. Personas y acceso
-- =====================================================================

-- Columnas estándar de Laravel + Fortify, más "activo" (baja lógica).
-- "name" es el nombre visible de la cuenta (Fortify lo pide al
-- registrarse); los datos personales completos están en tutores y
-- veterinarios.
CREATE TABLE users (
    id                          BIGSERIAL     PRIMARY KEY,
    name                        VARCHAR(255)  NOT NULL,
    email                       VARCHAR(150)  NOT NULL UNIQUE,
    email_verified_at           TIMESTAMPTZ,
    password                    VARCHAR(255)  NOT NULL,
    two_factor_secret           TEXT,
    two_factor_recovery_codes   TEXT,
    two_factor_confirmed_at     TIMESTAMPTZ,
    activo                      BOOLEAN       NOT NULL DEFAULT TRUE,
    remember_token              VARCHAR(100),
    created_at                  TIMESTAMPTZ   NOT NULL DEFAULT now(),
    updated_at                  TIMESTAMPTZ   NOT NULL DEFAULT now()
);

CREATE TABLE provincias (
    id      BIGSERIAL    PRIMARY KEY,
    nombre  VARCHAR(60)  NOT NULL UNIQUE
);

-- Devolución 1.3, 1.4 y 2.8: documento con tipo, email de contacto,
-- baja lógica y fecha de vinculación de la cuenta.
CREATE TABLE tutores (
    id                BIGSERIAL     PRIMARY KEY,
    user_id           BIGINT        UNIQUE REFERENCES users (id) ON DELETE RESTRICT,
    nombre            VARCHAR(100)  NOT NULL,
    apellido          VARCHAR(100)  NOT NULL,
    tipo_documento    VARCHAR(10)   NOT NULL DEFAULT 'DNI'
                                    CHECK (tipo_documento IN ('DNI', 'PASAPORTE', 'OTRO')),
    numero_documento  VARCHAR(20)   NOT NULL,
    telefono          VARCHAR(30)   NOT NULL,
    email             VARCHAR(150),                 -- contacto; se usa para verificar la vinculación
    domicilio         VARCHAR(200),
    localidad         VARCHAR(100),
    provincia_id      BIGINT        REFERENCES provincias (id) ON DELETE RESTRICT,
    activo            BOOLEAN       NOT NULL DEFAULT TRUE,
    vinculado_at      TIMESTAMPTZ,                  -- cuándo se asoció la cuenta (user_id)
    version           INTEGER       NOT NULL DEFAULT 1,
    created_at        TIMESTAMPTZ   NOT NULL DEFAULT now(),
    updated_at        TIMESTAMPTZ   NOT NULL DEFAULT now(),
    UNIQUE (tipo_documento, numero_documento),
    CHECK ((tipo_documento = 'DNI' AND numero_documento ~ '^[0-9]{7,8}$')
        OR (tipo_documento <> 'DNI' AND numero_documento ~ '^[A-Z0-9]{5,20}$')),
    CHECK ((user_id IS NULL) = (vinculado_at IS NULL))
);

-- Devolución 1.3: una cuenta solo se vincula a un tutor que ya existe
-- después de verificar la identidad. Dos canales:
--   email             : se envía un token al email de contacto del tutor;
--   codigo_presencial : el veterinario genera un código en la ficha y se
--                       lo entrega al tutor en persona.
-- El token se guarda hasheado (SHA-256). Solo se actualiza para marcarla
-- como usada (user_id y usado_at).
CREATE TABLE vinculaciones_tutor (
    id            BIGSERIAL     PRIMARY KEY,
    tutor_id      BIGINT        NOT NULL REFERENCES tutores (id) ON DELETE RESTRICT,
    user_id       BIGINT        REFERENCES users (id) ON DELETE RESTRICT,  -- cuenta que la usó
    canal         VARCHAR(20)   NOT NULL CHECK (canal IN ('email', 'codigo_presencial')),
    token_hash    CHAR(64)      NOT NULL UNIQUE CHECK (token_hash ~ '^[0-9a-f]{64}$'),
    generado_por  BIGINT        REFERENCES users (id) ON DELETE RESTRICT,  -- veterinario, si es presencial
    expira_at     TIMESTAMPTZ   NOT NULL,
    usado_at      TIMESTAMPTZ,
    created_at    TIMESTAMPTZ   NOT NULL DEFAULT now(),
    CHECK (expira_at > created_at AND expira_at <= created_at + interval '72 hours'),
    CHECK (canal <> 'codigo_presencial' OR generado_por IS NOT NULL),
    CHECK ((usado_at IS NULL) = (user_id IS NULL))
);

-- Devolución 1.4 y 2.5: baja lógica propia; la validación de la
-- matrícula pasa a validaciones_veterinario.
CREATE TABLE veterinarios (
    id                      BIGSERIAL     PRIMARY KEY,
    user_id                 BIGINT        NOT NULL UNIQUE REFERENCES users (id) ON DELETE RESTRICT,
    nombre                  VARCHAR(100)  NOT NULL,
    apellido                VARCHAR(100)  NOT NULL,
    matricula               VARCHAR(20)   NOT NULL,
    provincia_matricula_id  BIGINT        NOT NULL REFERENCES provincias (id) ON DELETE RESTRICT,
    activo                  BOOLEAN       NOT NULL DEFAULT TRUE,
    created_at              TIMESTAMPTZ   NOT NULL DEFAULT now(),
    updated_at              TIMESTAMPTZ   NOT NULL DEFAULT now(),
    UNIQUE (matricula, provincia_matricula_id)
);

-- Devolución 2.5: historial de la matrícula (solo inserción). El estado
-- vigente es el último evento: validar -> habilitado; suspender ->
-- suspendido (se puede volver a validar); revocar -> definitivo.
CREATE TABLE validaciones_veterinario (
    id              BIGSERIAL     PRIMARY KEY,
    veterinario_id  BIGINT        NOT NULL REFERENCES veterinarios (id) ON DELETE RESTRICT,
    accion          VARCHAR(10)   NOT NULL CHECK (accion IN ('validar', 'suspender', 'revocar')),
    motivo          VARCHAR(255),
    realizado_por   BIGINT        NOT NULL REFERENCES users (id) ON DELETE RESTRICT,  -- administrador
    created_at      TIMESTAMPTZ   NOT NULL DEFAULT now(),
    CHECK (accion = 'validar' OR motivo IS NOT NULL)
);


-- =====================================================================
-- 2. Clínicas
-- =====================================================================

CREATE TABLE clinicas (
    id            BIGSERIAL     PRIMARY KEY,
    nombre        VARCHAR(150)  NOT NULL,
    direccion     VARCHAR(200)  NOT NULL,
    localidad     VARCHAR(100)  NOT NULL,
    provincia_id  BIGINT        NOT NULL REFERENCES provincias (id) ON DELETE RESTRICT,
    telefono      VARCHAR(30),
    activa        BOOLEAN       NOT NULL DEFAULT TRUE,
    created_at    TIMESTAMPTZ   NOT NULL DEFAULT now(),
    updated_at    TIMESTAMPTZ   NOT NULL DEFAULT now()
);

-- Devolución 1.4: la asociación no se borra, se cierra con "hasta".
-- Un veterinario puede volver a una clínica: se abre una fila nueva.
CREATE TABLE clinica_veterinario (
    id              BIGSERIAL    PRIMARY KEY,
    clinica_id      BIGINT       NOT NULL REFERENCES clinicas (id) ON DELETE RESTRICT,
    veterinario_id  BIGINT       NOT NULL REFERENCES veterinarios (id) ON DELETE RESTRICT,
    desde           TIMESTAMPTZ  NOT NULL DEFAULT now(),
    hasta           TIMESTAMPTZ,                       -- NULL = vigente
    created_at      TIMESTAMPTZ  NOT NULL DEFAULT now(),
    CHECK (hasta IS NULL OR hasta >= desde)
);


-- =====================================================================
-- 3. Pacientes
-- =====================================================================

CREATE TABLE especies (
    id      BIGSERIAL    PRIMARY KEY,
    nombre  VARCHAR(50)  NOT NULL UNIQUE
);

CREATE TABLE razas (
    id          BIGSERIAL    PRIMARY KEY,
    especie_id  BIGINT       NOT NULL REFERENCES especies (id) ON DELETE RESTRICT,
    nombre      VARCHAR(80)  NOT NULL,      -- cada especie tiene la raza 'Mestizo / sin definir'
    UNIQUE (especie_id, nombre)
);

-- Devolución 2.3: ya no hay especie_id con NULL = "varias".
CREATE TABLE vacunas (
    id      BIGSERIAL     PRIMARY KEY,
    nombre  VARCHAR(100)  NOT NULL UNIQUE
);

CREATE TABLE vacuna_especie (
    vacuna_id   BIGINT  NOT NULL REFERENCES vacunas (id) ON DELETE RESTRICT,
    especie_id  BIGINT  NOT NULL REFERENCES especies (id) ON DELETE RESTRICT,
    PRIMARY KEY (vacuna_id, especie_id)
);

-- Devolución 2.4 y 2.6: tutor_id es el tutor actual (lo mantiene el
-- trigger de titularidades); baja por error de carga o por duplicado.
CREATE TABLE mascotas (
    id                   BIGSERIAL     PRIMARY KEY,
    codigo               VARCHAR(11)   NOT NULL UNIQUE CHECK (codigo ~ '^HCVU-[0-9A-Z]{6}$'),
    microchip            VARCHAR(15)   CHECK (microchip ~ '^[0-9]{15}$'),
    tutor_id             BIGINT        NOT NULL REFERENCES tutores (id) ON DELETE RESTRICT,
    nombre               VARCHAR(80)   NOT NULL,
    raza_id              BIGINT        NOT NULL REFERENCES razas (id) ON DELETE RESTRICT,  -- la especie sale de la raza
    sexo                 CHAR(1)       NOT NULL CHECK (sexo IN ('M', 'H')),
    fecha_nacimiento     DATE,
    castrado             BOOLEAN       NOT NULL DEFAULT FALSE,
    senas_particulares   VARCHAR(255),
    fecha_fallecimiento  DATE,          -- si tiene fecha, la mascota está fallecida
    baja_motivo          VARCHAR(12)   CHECK (baja_motivo IN ('error_carga', 'duplicada')),
    baja_at              TIMESTAMPTZ,
    baja_por             BIGINT        REFERENCES users (id) ON DELETE RESTRICT,
    fusionada_en_id      BIGINT        REFERENCES mascotas (id) ON DELETE RESTRICT,
    created_by           BIGINT        NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    version              INTEGER       NOT NULL DEFAULT 1,
    created_at           TIMESTAMPTZ   NOT NULL DEFAULT now(),
    updated_at           TIMESTAMPTZ   NOT NULL DEFAULT now(),
    CHECK (fecha_fallecimiento IS NULL OR fecha_nacimiento IS NULL
           OR fecha_fallecimiento >= fecha_nacimiento),
    CHECK (num_nulls(baja_motivo, baja_at, baja_por) IN (0, 3)),
    CHECK ((baja_motivo = 'duplicada') = (fusionada_en_id IS NOT NULL)),
    CHECK (fusionada_en_id <> id)
);

-- Devolución 2.4: historial de tutores. Una sola titularidad vigente
-- por mascota. Al insertar una nueva, el trigger cierra la anterior y
-- actualiza mascotas.tutor_id. Solo se actualiza "hasta".
CREATE TABLE titularidades (
    id              BIGSERIAL     PRIMARY KEY,
    mascota_id      BIGINT        NOT NULL REFERENCES mascotas (id) ON DELETE RESTRICT,
    tutor_id        BIGINT        NOT NULL REFERENCES tutores (id) ON DELETE RESTRICT,
    desde           TIMESTAMPTZ   NOT NULL DEFAULT now(),
    hasta           TIMESTAMPTZ,                       -- NULL = vigente
    motivo          VARCHAR(12)   NOT NULL
                                  CHECK (motivo IN ('alta', 'adopcion', 'venta', 'cesion', 'correccion', 'otro')),
    observaciones   VARCHAR(255),
    registrado_por  BIGINT        NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    created_at      TIMESTAMPTZ   NOT NULL DEFAULT now(),
    CHECK (hasta IS NULL OR hasta >= desde)
);


-- =====================================================================
-- 4. Registro clínico (solo inserción)
-- =====================================================================

-- Huecos de la revisión: fecha_atencion no puede ser más de 7 días
-- anterior al momento de la carga.
CREATE TABLE consultas (
    id                       BIGSERIAL     PRIMARY KEY,
    mascota_id               BIGINT        NOT NULL REFERENCES mascotas (id) ON DELETE RESTRICT,
    veterinario_id           BIGINT        NOT NULL REFERENCES veterinarios (id) ON DELETE RESTRICT,
    clinica_id               BIGINT        REFERENCES clinicas (id) ON DELETE RESTRICT,  -- NULL = particular
    fecha_atencion           TIMESTAMPTZ   NOT NULL,
    motivo                   VARCHAR(255)  NOT NULL,
    anamnesis                TEXT,
    peso_kg                  NUMERIC(6,2)  CHECK (peso_kg > 0),
    temperatura_c            NUMERIC(4,1)  CHECK (temperatura_c BETWEEN 30 AND 45),
    frecuencia_cardiaca      INTEGER       CHECK (frecuencia_cardiaca BETWEEN 1 AND 400),
    frecuencia_respiratoria  INTEGER       CHECK (frecuencia_respiratoria BETWEEN 1 AND 200),
    examen_fisico            TEXT,
    diagnostico              TEXT,
    indicaciones             TEXT,
    consulta_corregida_id    BIGINT        UNIQUE REFERENCES consultas (id) ON DELETE RESTRICT,
    created_at               TIMESTAMPTZ   NOT NULL DEFAULT now(),
    CHECK (consulta_corregida_id <> id),
    CHECK (fecha_atencion <= created_at),
    CHECK (fecha_atencion >= created_at - interval '7 days')
);

-- Devolución 1.1: tratamientos, alertas, vacunaciones y adjuntos guardan
-- quién los cargó (cargado_por). Tiene que ser el veterinario de la
-- consulta y dentro de la ventana de carga (ver ventana_carga()).
CREATE TABLE tratamientos (
    id            BIGSERIAL     PRIMARY KEY,
    consulta_id   BIGINT        NOT NULL REFERENCES consultas (id) ON DELETE RESTRICT,
    cargado_por   BIGINT        NOT NULL REFERENCES veterinarios (id) ON DELETE RESTRICT,
    medicamento   VARCHAR(150)  NOT NULL,
    dosis         VARCHAR(100)  NOT NULL,
    frecuencia    VARCHAR(100)  NOT NULL,
    via           VARCHAR(50),
    fecha_inicio  DATE          NOT NULL,
    fecha_fin     DATE          CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio),
    created_at    TIMESTAMPTZ   NOT NULL DEFAULT now()
);

CREATE TABLE suspensiones_tratamiento (
    id              BIGSERIAL     PRIMARY KEY,
    tratamiento_id  BIGINT        NOT NULL UNIQUE REFERENCES tratamientos (id) ON DELETE RESTRICT,
    veterinario_id  BIGINT        NOT NULL REFERENCES veterinarios (id) ON DELETE RESTRICT,
    clinica_id      BIGINT        REFERENCES clinicas (id) ON DELETE RESTRICT,
    motivo          VARCHAR(255)  NOT NULL,
    created_at      TIMESTAMPTZ   NOT NULL DEFAULT now()
);

CREATE TABLE alertas (
    id           BIGSERIAL     PRIMARY KEY,
    consulta_id  BIGINT        NOT NULL REFERENCES consultas (id) ON DELETE RESTRICT,
    cargado_por  BIGINT        NOT NULL REFERENCES veterinarios (id) ON DELETE RESTRICT,
    tipo         VARCHAR(20)   NOT NULL CHECK (tipo IN ('alergia', 'patologia_cronica')),
    descripcion  VARCHAR(255)  NOT NULL,
    created_at   TIMESTAMPTZ   NOT NULL DEFAULT now()
);

CREATE TABLE resoluciones_alerta (
    id              BIGSERIAL     PRIMARY KEY,
    alerta_id       BIGINT        NOT NULL UNIQUE REFERENCES alertas (id) ON DELETE RESTRICT,
    veterinario_id  BIGINT        NOT NULL REFERENCES veterinarios (id) ON DELETE RESTRICT,
    clinica_id      BIGINT        REFERENCES clinicas (id) ON DELETE RESTRICT,
    motivo          VARCHAR(255)  NOT NULL,
    created_at      TIMESTAMPTZ   NOT NULL DEFAULT now()
);

-- Devolución 1.2: fecha_aplicacion propia. origen = 'aplicada' (se
-- aplicó en esa consulta: misma fecha) o 'transcripta' (se pasa de la
-- libreta en papel: fecha anterior). Las correcciones van siempre en una
-- consulta nueva y conservan o corrigen la fecha real.
CREATE TABLE vacunaciones (
    id                       BIGSERIAL    PRIMARY KEY,
    consulta_id              BIGINT       NOT NULL REFERENCES consultas (id) ON DELETE RESTRICT,
    cargado_por              BIGINT       NOT NULL REFERENCES veterinarios (id) ON DELETE RESTRICT,
    vacuna_id                BIGINT       NOT NULL REFERENCES vacunas (id) ON DELETE RESTRICT,
    fecha_aplicacion         DATE         NOT NULL,
    origen                   VARCHAR(12)  NOT NULL DEFAULT 'aplicada'
                                          CHECK (origen IN ('aplicada', 'transcripta')),
    lote                     VARCHAR(50),
    fecha_proxima_dosis      DATE         CHECK (fecha_proxima_dosis IS NULL
                                                 OR fecha_proxima_dosis > fecha_aplicacion),
    vacunacion_corregida_id  BIGINT       UNIQUE REFERENCES vacunaciones (id) ON DELETE RESTRICT,
    created_at               TIMESTAMPTZ  NOT NULL DEFAULT now(),
    CHECK (vacunacion_corregida_id <> id)
);

CREATE TABLE adjuntos (
    id               BIGSERIAL     PRIMARY KEY,
    consulta_id      BIGINT        NOT NULL REFERENCES consultas (id) ON DELETE RESTRICT,
    cargado_por      BIGINT        NOT NULL REFERENCES veterinarios (id) ON DELETE RESTRICT,
    nombre_original  VARCHAR(255)  NOT NULL,
    ruta             VARCHAR(255)  NOT NULL UNIQUE,
    mime_type        VARCHAR(50)   NOT NULL CHECK (mime_type IN ('application/pdf', 'image/jpeg', 'image/png')),
    tamano_bytes     INTEGER       NOT NULL CHECK (tamano_bytes > 0 AND tamano_bytes <= 10485760),
    hash_sha256      CHAR(64)      NOT NULL CHECK (hash_sha256 ~ '^[0-9a-f]{64}$'),
    descripcion      VARCHAR(255),
    created_at       TIMESTAMPTZ   NOT NULL DEFAULT now()
);

CREATE TABLE anulaciones (
    id              BIGSERIAL     PRIMARY KEY,
    consulta_id     BIGINT        UNIQUE REFERENCES consultas (id) ON DELETE RESTRICT,
    vacunacion_id   BIGINT        UNIQUE REFERENCES vacunaciones (id) ON DELETE RESTRICT,
    adjunto_id      BIGINT        UNIQUE REFERENCES adjuntos (id) ON DELETE RESTRICT,
    veterinario_id  BIGINT        NOT NULL REFERENCES veterinarios (id) ON DELETE RESTRICT,
    clinica_id      BIGINT        REFERENCES clinicas (id) ON DELETE RESTRICT,
    motivo          VARCHAR(255)  NOT NULL,
    created_at      TIMESTAMPTZ   NOT NULL DEFAULT now(),
    CHECK (num_nonnulls(consulta_id, vacunacion_id, adjunto_id) = 1)
);


-- =====================================================================
-- 5. Auditoría
-- =====================================================================

CREATE TABLE accesos_historia (
    id              BIGSERIAL     PRIMARY KEY,
    mascota_id      BIGINT        NOT NULL REFERENCES mascotas (id) ON DELETE RESTRICT,
    veterinario_id  BIGINT        NOT NULL REFERENCES veterinarios (id) ON DELETE RESTRICT,
    clinica_id      BIGINT        REFERENCES clinicas (id) ON DELETE RESTRICT,
    accion          VARCHAR(20)   NOT NULL CHECK (accion IN ('ver_ficha', 'descargar_pdf', 'descargar_adjunto')),
    adjunto_id      BIGINT        REFERENCES adjuntos (id) ON DELETE RESTRICT,
    ip              INET,
    created_at      TIMESTAMPTZ   NOT NULL DEFAULT now(),
    CHECK ((accion = 'descargar_adjunto') = (adjunto_id IS NOT NULL))
);


-- =====================================================================
-- 6. Índices (PostgreSQL no indexa las FK automáticamente)
-- =====================================================================

-- Únicos parciales
CREATE UNIQUE INDEX uq_mascotas_microchip_activa   ON mascotas (microchip)
    WHERE microchip IS NOT NULL AND baja_motivo IS NULL;      -- 2.6: se libera al dar de baja
CREATE UNIQUE INDEX uq_titularidad_vigente         ON titularidades (mascota_id) WHERE hasta IS NULL;
CREATE UNIQUE INDEX uq_clinica_vet_vigente         ON clinica_veterinario (clinica_id, veterinario_id)
    WHERE hasta IS NULL;

-- Búsqueda y claves foráneas
CREATE INDEX idx_mascotas_tutor            ON mascotas (tutor_id);
CREATE INDEX idx_mascotas_raza             ON mascotas (raza_id);
CREATE INDEX idx_mascotas_fusionada        ON mascotas (fusionada_en_id) WHERE fusionada_en_id IS NOT NULL;
CREATE INDEX idx_titularidades_tutor       ON titularidades (tutor_id);
CREATE INDEX idx_clinica_vet_veterinario   ON clinica_veterinario (veterinario_id);
CREATE INDEX idx_validaciones_vet_fecha    ON validaciones_veterinario (veterinario_id, created_at DESC, id DESC);
CREATE INDEX idx_vinculaciones_tutor       ON vinculaciones_tutor (tutor_id);
CREATE INDEX idx_vacuna_especie_especie    ON vacuna_especie (especie_id);
CREATE INDEX idx_consultas_mascota_fecha   ON consultas (mascota_id, fecha_atencion DESC);
CREATE INDEX idx_tratamientos_consulta     ON tratamientos (consulta_id);
CREATE INDEX idx_alertas_consulta          ON alertas (consulta_id);
CREATE INDEX idx_vacunaciones_consulta     ON vacunaciones (consulta_id);
CREATE INDEX idx_adjuntos_consulta         ON adjuntos (consulta_id);
CREATE INDEX idx_accesos_mascota_fecha     ON accesos_historia (mascota_id, created_at DESC);


-- =====================================================================
-- 7. Funciones auxiliares
-- =====================================================================

-- Devolución 1.1: plazo para agregar registros a una consulta.
CREATE FUNCTION ventana_carga() RETURNS interval LANGUAGE sql IMMUTABLE AS $$
    SELECT interval '24 hours'
$$;

-- Estado de la matrícula: pendiente, validado, suspendido o revocado.
CREATE FUNCTION veterinario_estado(p_veterinario BIGINT) RETURNS text
LANGUAGE sql STABLE AS $$
    SELECT COALESCE(
        (SELECT CASE accion WHEN 'validar' THEN 'validado'
                            WHEN 'suspender' THEN 'suspendido'
                            ELSE 'revocado' END
           FROM validaciones_veterinario
          WHERE veterinario_id = p_veterinario
          ORDER BY created_at DESC, id DESC
          LIMIT 1),
        'pendiente')
$$;

-- Puede operar: veterinario y cuenta activos y matrícula validada.
CREATE FUNCTION veterinario_habilitado(p_veterinario BIGINT) RETURNS boolean
LANGUAGE sql STABLE AS $$
    SELECT COALESCE(
        (SELECT v.activo AND u.activo
           FROM veterinarios v JOIN users u ON u.id = v.user_id
          WHERE v.id = p_veterinario), FALSE)
       AND veterinario_estado(p_veterinario) = 'validado'
$$;

-- Última versión de una consulta siguiendo la cadena de correcciones.
CREATE FUNCTION consulta_ultima_version(p_consulta BIGINT) RETURNS BIGINT
LANGUAGE plpgsql STABLE AS $$
DECLARE v_actual BIGINT := p_consulta; v_sig BIGINT;
BEGIN
    LOOP
        SELECT id INTO v_sig FROM consultas WHERE consulta_corregida_id = v_actual;
        EXIT WHEN v_sig IS NULL;
        v_actual := v_sig;
    END LOOP;
    RETURN v_actual;
END;
$$;

-- Devolución 2.2: una cadena original -> correcciones es un solo
-- registro lógico. Solo se anula la última versión, y si está anulada
-- queda anulada toda la cadena (la original no "revive").
CREATE FUNCTION consulta_cadena_anulada(p_consulta BIGINT) RETURNS boolean
LANGUAGE sql STABLE AS $$
    SELECT EXISTS (SELECT 1 FROM anulaciones
                    WHERE consulta_id = consulta_ultima_version(p_consulta))
$$;

CREATE FUNCTION vacunacion_ultima_version(p_vacunacion BIGINT) RETURNS BIGINT
LANGUAGE plpgsql STABLE AS $$
DECLARE v_actual BIGINT := p_vacunacion; v_sig BIGINT;
BEGIN
    LOOP
        SELECT id INTO v_sig FROM vacunaciones WHERE vacunacion_corregida_id = v_actual;
        EXIT WHEN v_sig IS NULL;
        v_actual := v_sig;
    END LOOP;
    RETURN v_actual;
END;
$$;


-- =====================================================================
-- 8. Triggers genéricos
-- =====================================================================

-- Rechaza UPDATE, DELETE y TRUNCATE (registro clínico y auditoría).
CREATE FUNCTION rechazar_modificacion() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'La tabla % es de solo inserción: no admite %', TG_TABLE_NAME, TG_OP
        USING ERRCODE = 'integrity_constraint_violation';
END;
$$;

-- Rechaza DELETE en datos maestros (baja lógica).
CREATE FUNCTION rechazar_borrado() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Las filas de % no se borran: se usa baja lógica', TG_TABLE_NAME
        USING ERRCODE = 'integrity_constraint_violation';
END;
$$;

-- Tablas de vigencia (clinica_veterinario, titularidades): solo se
-- permite cerrar la fila completando "hasta" una vez.
CREATE FUNCTION permitir_solo_cierre() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.hasta IS NOT NULL OR NEW.hasta IS NULL
       OR (to_jsonb(NEW) - 'hasta') IS DISTINCT FROM (to_jsonb(OLD) - 'hasta') THEN
        RAISE EXCEPTION 'En % solo se puede cerrar la vigencia (completar hasta una vez)', TG_TABLE_NAME
            USING ERRCODE = 'integrity_constraint_violation';
    END IF;
    RETURN NEW;
END;
$$;

-- Fija created_at en el momento real de la carga, salvo en una carga
-- histórica explícita (SET LOCAL hcvu.carga_historica = 'on').
CREATE FUNCTION fijar_created_at() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF COALESCE(current_setting('hcvu.carga_historica', TRUE), '') <> 'on'
       OR NEW.created_at IS NULL THEN
        NEW.created_at := now();
    END IF;
    RETURN NEW;
END;
$$;

-- El veterinario de la columna indicada (TG_ARGV[0]) tiene que estar
-- habilitado. Devolución 2.5 y huecos de la revisión.
CREATE FUNCTION validar_veterinario_habilitado() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_vet BIGINT := (to_jsonb(NEW) ->> TG_ARGV[0])::BIGINT;
BEGIN
    IF NOT veterinario_habilitado(v_vet) THEN
        RAISE EXCEPTION 'El veterinario % no está habilitado (inactivo o matrícula no validada)', v_vet
            USING ERRCODE = 'check_violation';
    END IF;
    RETURN NEW;
END;
$$;

-- Devolución 1.4: el lugar tiene que ser una clínica activa con una
-- asociación vigente al veterinario en ese momento (NULL = particular).
CREATE FUNCTION validar_lugar_atencion() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.clinica_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM clinica_veterinario cv JOIN clinicas c ON c.id = cv.clinica_id
         WHERE cv.clinica_id = NEW.clinica_id
           AND cv.veterinario_id = NEW.veterinario_id
           AND c.activa
           AND cv.desde <= NEW.created_at
           AND (cv.hasta IS NULL OR cv.hasta > NEW.created_at)) THEN
        RAISE EXCEPTION 'El veterinario no atiende en la clínica indicada, o la clínica está inactiva'
            USING ERRCODE = 'check_violation';
    END IF;
    RETURN NEW;
END;
$$;

-- Devolución 1.1: solo el veterinario de la consulta puede agregarle
-- registros, dentro de ventana_carga(), y la consulta tiene que ser la
-- versión vigente (ni corregida ni anulada).
CREATE FUNCTION validar_consulta_abierta() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE c consultas%ROWTYPE;
BEGIN
    SELECT * INTO c FROM consultas WHERE id = NEW.consulta_id;
    IF NEW.cargado_por IS DISTINCT FROM c.veterinario_id THEN
        RAISE EXCEPTION 'Solo el veterinario de la consulta puede agregarle registros'
            USING ERRCODE = 'check_violation';
    END IF;
    IF NEW.created_at > c.created_at + ventana_carga() THEN
        RAISE EXCEPTION 'La consulta está cerrada (pasaron más de %): cargue una consulta de seguimiento',
            ventana_carga() USING ERRCODE = 'check_violation';
    END IF;
    IF EXISTS (SELECT 1 FROM consultas WHERE consulta_corregida_id = c.id) THEN
        RAISE EXCEPTION 'La consulta fue corregida: cargue el registro en la versión vigente'
            USING ERRCODE = 'check_violation';
    END IF;
    IF EXISTS (SELECT 1 FROM anulaciones WHERE consulta_id = c.id) THEN
        RAISE EXCEPTION 'La consulta está anulada' USING ERRCODE = 'check_violation';
    END IF;
    RETURN NEW;
END;
$$;

-- Concurrencia optimista (regla 12): version y updated_at los mantiene
-- la base. La aplicación actualiza con WHERE id = ? AND version = ? y
-- si no afecta filas informa el conflicto.
CREATE FUNCTION incrementar_version() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    NEW.version := OLD.version + 1;
    NEW.updated_at := now();
    RETURN NEW;
END;
$$;


-- =====================================================================
-- 9. Triggers específicos
-- =====================================================================

-- ---------- Tutores y vinculación (1.3) ------------------------------

CREATE FUNCTION validar_vinculacion_tutor() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        -- Autorregistro con un documento nuevo: la cuenta queda vinculada al crearse.
        IF NEW.user_id IS NOT NULL THEN
            NEW.vinculado_at := now();
        END IF;
        RETURN NEW;
    END IF;
    IF OLD.user_id IS NOT NULL AND NEW.user_id IS DISTINCT FROM OLD.user_id THEN
        RAISE EXCEPTION 'La cuenta del tutor ya está vinculada y no se puede cambiar'
            USING ERRCODE = 'check_violation';
    END IF;
    IF OLD.user_id IS NULL AND NEW.user_id IS NOT NULL THEN
        IF NOT EXISTS (SELECT 1 FROM vinculaciones_tutor
                        WHERE tutor_id = NEW.id AND user_id = NEW.user_id
                          AND usado_at IS NOT NULL) THEN
            RAISE EXCEPTION 'Para vincular la cuenta a un tutor existente hace falta una verificación usada'
                USING ERRCODE = 'check_violation';
        END IF;
        NEW.vinculado_at := now();
    ELSE
        NEW.vinculado_at := OLD.vinculado_at;
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_tutores_vinculacion BEFORE INSERT OR UPDATE ON tutores
    FOR EACH ROW EXECUTE FUNCTION validar_vinculacion_tutor();
CREATE TRIGGER trg_tutores_version BEFORE UPDATE ON tutores
    FOR EACH ROW EXECUTE FUNCTION incrementar_version();

CREATE FUNCTION validar_verificacion_tutor() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        NEW.created_at := now();
        IF NEW.usado_at IS NOT NULL THEN
            RAISE EXCEPTION 'La verificación se crea sin usar' USING ERRCODE = 'check_violation';
        END IF;
        IF EXISTS (SELECT 1 FROM tutores WHERE id = NEW.tutor_id AND user_id IS NOT NULL) THEN
            RAISE EXCEPTION 'El tutor ya tiene una cuenta vinculada' USING ERRCODE = 'check_violation';
        END IF;
        IF NEW.canal = 'email' AND NOT EXISTS (
            SELECT 1 FROM tutores WHERE id = NEW.tutor_id AND email IS NOT NULL) THEN
            RAISE EXCEPTION 'El tutor no tiene email de contacto: use el código presencial'
                USING ERRCODE = 'check_violation';
        END IF;
        RETURN NEW;
    END IF;
    -- UPDATE: solo marcar como usada, una vez y antes de que venza.
    IF OLD.usado_at IS NOT NULL
       OR (to_jsonb(NEW) - 'usado_at' - 'user_id') IS DISTINCT FROM (to_jsonb(OLD) - 'usado_at' - 'user_id') THEN
        RAISE EXCEPTION 'La verificación solo se puede marcar como usada una vez'
            USING ERRCODE = 'integrity_constraint_violation';
    END IF;
    IF NEW.usado_at > OLD.expira_at THEN
        RAISE EXCEPTION 'La verificación venció' USING ERRCODE = 'check_violation';
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_vinculaciones_tutor BEFORE INSERT OR UPDATE ON vinculaciones_tutor
    FOR EACH ROW EXECUTE FUNCTION validar_verificacion_tutor();

-- ---------- Matrícula (2.5) ------------------------------------------

CREATE FUNCTION validar_transicion_matricula() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_estado text := veterinario_estado(NEW.veterinario_id);
BEGIN
    IF (NEW.accion = 'validar'   AND v_estado NOT IN ('pendiente', 'suspendido'))
    OR (NEW.accion = 'suspender' AND v_estado <> 'validado')
    OR (NEW.accion = 'revocar'   AND v_estado NOT IN ('validado', 'suspendido')) THEN
        RAISE EXCEPTION 'No se puede % una matrícula en estado %', NEW.accion, v_estado
            USING ERRCODE = 'check_violation';
    END IF;
    IF NEW.realizado_por = (SELECT user_id FROM veterinarios WHERE id = NEW.veterinario_id) THEN
        RAISE EXCEPTION 'Un veterinario no puede cambiar el estado de su propia matrícula'
            USING ERRCODE = 'check_violation';
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_validaciones_transicion BEFORE INSERT ON validaciones_veterinario
    FOR EACH ROW EXECUTE FUNCTION validar_transicion_matricula();

-- ---------- Mascotas y titularidades (2.4 y 2.6) ---------------------

CREATE FUNCTION validar_mascota() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_destino mascotas%ROWTYPE;
BEGIN
    IF TG_OP = 'UPDATE' THEN
        IF NEW.codigo <> OLD.codigo OR NEW.created_by <> OLD.created_by THEN
            RAISE EXCEPTION 'codigo y created_by no se modifican' USING ERRCODE = 'check_violation';
        END IF;
        IF OLD.baja_motivo IS NOT NULL AND
           (NEW.baja_motivo, NEW.baja_at, NEW.baja_por, NEW.fusionada_en_id)
             IS DISTINCT FROM (OLD.baja_motivo, OLD.baja_at, OLD.baja_por, OLD.fusionada_en_id) THEN
            RAISE EXCEPTION 'La baja de una mascota no se revierte ni se modifica'
                USING ERRCODE = 'check_violation';
        END IF;
        IF NEW.tutor_id <> OLD.tutor_id AND NEW.tutor_id IS DISTINCT FROM
           (SELECT tutor_id FROM titularidades WHERE mascota_id = NEW.id AND hasta IS NULL) THEN
            RAISE EXCEPTION 'El cambio de tutor se registra en titularidades'
                USING ERRCODE = 'check_violation';
        END IF;
    END IF;
    IF NEW.fusionada_en_id IS NOT NULL THEN
        SELECT * INTO v_destino FROM mascotas WHERE id = NEW.fusionada_en_id;
        IF v_destino.baja_motivo IS NOT NULL THEN
            RAISE EXCEPTION 'No se puede fusionar con una mascota dada de baja'
                USING ERRCODE = 'check_violation';
        END IF;
        IF (SELECT especie_id FROM razas WHERE id = v_destino.raza_id)
           <> (SELECT especie_id FROM razas WHERE id = NEW.raza_id) THEN
            RAISE EXCEPTION 'No se puede fusionar con una mascota de otra especie'
                USING ERRCODE = 'check_violation';
        END IF;
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_mascotas_validar BEFORE INSERT OR UPDATE ON mascotas
    FOR EACH ROW EXECUTE FUNCTION validar_mascota();
CREATE TRIGGER trg_mascotas_version BEFORE UPDATE ON mascotas
    FOR EACH ROW EXECUTE FUNCTION incrementar_version();

-- Al dar de alta la mascota se abre su primera titularidad.
CREATE FUNCTION crear_titularidad_inicial() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    INSERT INTO titularidades (mascota_id, tutor_id, desde, motivo, registrado_por)
    VALUES (NEW.id, NEW.tutor_id, NEW.created_at, 'alta', NEW.created_by);
    RETURN NULL;
END;
$$;

CREATE TRIGGER trg_mascotas_titularidad_inicial AFTER INSERT ON mascotas
    FOR EACH ROW EXECUTE FUNCTION crear_titularidad_inicial();

-- Nueva titularidad: cierra la vigente y valida el nuevo tutor.
CREATE FUNCTION abrir_titularidad() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_vigente titularidades%ROWTYPE;
BEGIN
    SELECT * INTO v_vigente FROM titularidades WHERE mascota_id = NEW.mascota_id AND hasta IS NULL;
    IF v_vigente.id IS NULL THEN
        IF NEW.motivo <> 'alta' THEN
            RAISE EXCEPTION 'La primera titularidad es la de alta' USING ERRCODE = 'check_violation';
        END IF;
        RETURN NEW;
    END IF;
    IF NEW.motivo = 'alta' THEN
        RAISE EXCEPTION 'La mascota ya tiene titularidad de alta' USING ERRCODE = 'check_violation';
    END IF;
    IF v_vigente.tutor_id = NEW.tutor_id THEN
        RAISE EXCEPTION 'El tutor nuevo es el mismo que el actual' USING ERRCODE = 'check_violation';
    END IF;
    IF NOT (SELECT activo FROM tutores WHERE id = NEW.tutor_id) THEN
        RAISE EXCEPTION 'El tutor nuevo está dado de baja' USING ERRCODE = 'check_violation';
    END IF;
    IF NEW.desde < v_vigente.desde THEN
        RAISE EXCEPTION 'La titularidad nueva no puede empezar antes que la vigente'
            USING ERRCODE = 'check_violation';
    END IF;
    UPDATE titularidades SET hasta = NEW.desde WHERE id = v_vigente.id;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_titularidades_abrir BEFORE INSERT ON titularidades
    FOR EACH ROW EXECUTE FUNCTION abrir_titularidad();

CREATE FUNCTION sincronizar_tutor_actual() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    UPDATE mascotas SET tutor_id = NEW.tutor_id
     WHERE id = NEW.mascota_id AND tutor_id IS DISTINCT FROM NEW.tutor_id;
    RETURN NULL;
END;
$$;

CREATE TRIGGER trg_titularidades_sincronizar AFTER INSERT ON titularidades
    FOR EACH ROW EXECUTE FUNCTION sincronizar_tutor_actual();

-- ---------- Consultas ------------------------------------------------

CREATE FUNCTION validar_consulta() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE o consultas%ROWTYPE;
BEGIN
    IF (SELECT baja_motivo FROM mascotas WHERE id = NEW.mascota_id) IS NOT NULL THEN
        RAISE EXCEPTION 'La mascota está dada de baja (error de carga o duplicada)'
            USING ERRCODE = 'check_violation';
    END IF;
    IF NEW.consulta_corregida_id IS NOT NULL THEN
        SELECT * INTO o FROM consultas WHERE id = NEW.consulta_corregida_id;
        IF NEW.mascota_id IS DISTINCT FROM o.mascota_id THEN
            RAISE EXCEPTION 'La consulta corregida es de otra mascota' USING ERRCODE = 'check_violation';
        END IF;
        IF NEW.veterinario_id IS DISTINCT FROM o.veterinario_id THEN
            RAISE EXCEPTION 'Solo quien cargó la consulta puede corregirla' USING ERRCODE = 'check_violation';
        END IF;
        -- 2.2: no se corrige una consulta anulada.
        IF EXISTS (SELECT 1 FROM anulaciones WHERE consulta_id = o.id) THEN
            RAISE EXCEPTION 'No se puede corregir una consulta anulada' USING ERRCODE = 'check_violation';
        END IF;
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_consultas_validar BEFORE INSERT ON consultas
    FOR EACH ROW EXECUTE FUNCTION validar_consulta();

-- ---------- Vacunaciones (1.2 y 2.3) ---------------------------------

CREATE FUNCTION validar_vacunacion() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    c  consultas%ROWTYPE;
    o  vacunaciones%ROWTYPE;
    co consultas%ROWTYPE;
    v_especie BIGINT;
    v_nacimiento DATE;
BEGIN
    SELECT * INTO c FROM consultas WHERE id = NEW.consulta_id;
    SELECT r.especie_id, m.fecha_nacimiento INTO v_especie, v_nacimiento
      FROM mascotas m JOIN razas r ON r.id = m.raza_id WHERE m.id = c.mascota_id;

    -- 2.3: la vacuna tiene que aplicar a la especie de la mascota.
    IF NOT EXISTS (SELECT 1 FROM vacuna_especie
                    WHERE vacuna_id = NEW.vacuna_id AND especie_id = v_especie) THEN
        RAISE EXCEPTION 'La vacuna no corresponde a la especie de la mascota'
            USING ERRCODE = 'check_violation';
    END IF;

    -- 1.2: fecha de aplicación propia.
    IF NEW.fecha_aplicacion > c.fecha_atencion::date THEN
        RAISE EXCEPTION 'La fecha de aplicación no puede ser posterior a la consulta'
            USING ERRCODE = 'check_violation';
    END IF;
    IF v_nacimiento IS NOT NULL AND NEW.fecha_aplicacion < v_nacimiento THEN
        RAISE EXCEPTION 'La fecha de aplicación es anterior al nacimiento'
            USING ERRCODE = 'check_violation';
    END IF;
    IF NEW.vacunacion_corregida_id IS NULL AND NEW.origen = 'aplicada'
       AND NEW.fecha_aplicacion <> c.fecha_atencion::date THEN
        RAISE EXCEPTION 'Una vacuna aplicada en la consulta lleva la fecha de la consulta (use origen transcripta)'
            USING ERRCODE = 'check_violation';
    END IF;

    -- Correcciones: misma mascota, mismo autor, en una consulta nueva,
    -- sobre una vacunación vigente (2.2).
    IF NEW.vacunacion_corregida_id IS NOT NULL THEN
        SELECT * INTO o FROM vacunaciones WHERE id = NEW.vacunacion_corregida_id;
        SELECT * INTO co FROM consultas WHERE id = o.consulta_id;
        IF co.mascota_id IS DISTINCT FROM c.mascota_id THEN
            RAISE EXCEPTION 'La vacunación corregida es de otra mascota' USING ERRCODE = 'check_violation';
        END IF;
        IF o.cargado_por IS DISTINCT FROM NEW.cargado_por THEN
            RAISE EXCEPTION 'Solo quien cargó la vacunación puede corregirla' USING ERRCODE = 'check_violation';
        END IF;
        IF o.consulta_id = NEW.consulta_id THEN
            RAISE EXCEPTION 'La corrección se carga en una consulta nueva' USING ERRCODE = 'check_violation';
        END IF;
        IF EXISTS (SELECT 1 FROM anulaciones WHERE vacunacion_id = o.id)
           OR consulta_cadena_anulada(o.consulta_id) THEN
            RAISE EXCEPTION 'No se puede corregir una vacunación anulada' USING ERRCODE = 'check_violation';
        END IF;
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_vacunaciones_validar BEFORE INSERT ON vacunaciones
    FOR EACH ROW EXECUTE FUNCTION validar_vacunacion();

-- ---------- Suspensiones y resoluciones ------------------------------

CREATE FUNCTION validar_suspension() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF consulta_cadena_anulada((SELECT consulta_id FROM tratamientos WHERE id = NEW.tratamiento_id)) THEN
        RAISE EXCEPTION 'El tratamiento pertenece a una consulta anulada' USING ERRCODE = 'check_violation';
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_suspensiones_validar BEFORE INSERT ON suspensiones_tratamiento
    FOR EACH ROW EXECUTE FUNCTION validar_suspension();

CREATE FUNCTION validar_resolucion() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF consulta_cadena_anulada((SELECT consulta_id FROM alertas WHERE id = NEW.alerta_id)) THEN
        RAISE EXCEPTION 'La alerta pertenece a una consulta anulada' USING ERRCODE = 'check_violation';
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_resoluciones_validar BEFORE INSERT ON resoluciones_alerta
    FOR EACH ROW EXECUTE FUNCTION validar_resolucion();

-- ---------- Anulaciones (2.2) ----------------------------------------

CREATE FUNCTION validar_anulacion() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE v_autor BIGINT; v_consulta BIGINT;
BEGIN
    IF NEW.consulta_id IS NOT NULL THEN
        SELECT veterinario_id INTO v_autor FROM consultas WHERE id = NEW.consulta_id;
        IF EXISTS (SELECT 1 FROM consultas WHERE consulta_corregida_id = NEW.consulta_id) THEN
            RAISE EXCEPTION 'La consulta fue corregida: se anula la última versión'
                USING ERRCODE = 'check_violation';
        END IF;
    ELSIF NEW.vacunacion_id IS NOT NULL THEN
        SELECT cargado_por, consulta_id INTO v_autor, v_consulta FROM vacunaciones WHERE id = NEW.vacunacion_id;
        IF EXISTS (SELECT 1 FROM vacunaciones WHERE vacunacion_corregida_id = NEW.vacunacion_id) THEN
            RAISE EXCEPTION 'La vacunación fue corregida: se anula la última versión'
                USING ERRCODE = 'check_violation';
        END IF;
        IF consulta_cadena_anulada(v_consulta) THEN
            RAISE EXCEPTION 'La consulta de esa vacunación ya está anulada' USING ERRCODE = 'check_violation';
        END IF;
    ELSE
        SELECT cargado_por, consulta_id INTO v_autor, v_consulta FROM adjuntos WHERE id = NEW.adjunto_id;
        IF consulta_cadena_anulada(v_consulta) THEN
            RAISE EXCEPTION 'La consulta de ese adjunto ya está anulada' USING ERRCODE = 'check_violation';
        END IF;
    END IF;
    IF v_autor IS DISTINCT FROM NEW.veterinario_id THEN
        RAISE EXCEPTION 'Solo quien cargó el registro puede anularlo' USING ERRCODE = 'check_violation';
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_anulaciones_validar BEFORE INSERT ON anulaciones
    FOR EACH ROW EXECUTE FUNCTION validar_anulacion();

-- ---------- Accesos --------------------------------------------------

CREATE FUNCTION validar_adjunto_acceso() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.adjunto_id IS NOT NULL AND NEW.mascota_id IS DISTINCT FROM
       (SELECT c.mascota_id FROM adjuntos a JOIN consultas c ON c.id = a.consulta_id
         WHERE a.id = NEW.adjunto_id) THEN
        RAISE EXCEPTION 'El adjunto no pertenece a la historia consultada'
            USING ERRCODE = 'check_violation';
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_accesos_adjunto BEFORE INSERT ON accesos_historia
    FOR EACH ROW EXECUTE FUNCTION validar_adjunto_acceso();


-- =====================================================================
-- 10. Asignación de los triggers genéricos
-- Los triggers BEFORE de una tabla se ejecutan en orden alfabético por
-- nombre: "aa_" fija created_at antes de que lo usen las validaciones.
-- =====================================================================

DO $$
DECLARE t TEXT;
BEGIN
    -- Registro clínico y auditoría: sin UPDATE, DELETE ni TRUNCATE,
    -- y created_at fijado por la base.
    FOREACH t IN ARRAY ARRAY['consultas', 'tratamientos', 'suspensiones_tratamiento',
                             'alertas', 'resoluciones_alerta', 'vacunaciones',
                             'adjuntos', 'anulaciones', 'accesos_historia',
                             'validaciones_veterinario'] LOOP
        EXECUTE format('CREATE TRIGGER trg_%1$s_inmutable BEFORE UPDATE OR DELETE ON %1$I
                        FOR EACH ROW EXECUTE FUNCTION rechazar_modificacion()', t);
        EXECUTE format('CREATE TRIGGER trg_%1$s_sin_truncate BEFORE TRUNCATE ON %1$I
                        FOR EACH STATEMENT EXECUTE FUNCTION rechazar_modificacion()', t);
        EXECUTE format('CREATE TRIGGER aa_%1$s_created_at BEFORE INSERT ON %1$I
                        FOR EACH ROW EXECUTE FUNCTION fijar_created_at()', t);
    END LOOP;

    -- Datos maestros y tablas de vigencia: nunca se borran.
    FOREACH t IN ARRAY ARRAY['users', 'tutores', 'veterinarios', 'clinicas', 'mascotas',
                             'clinica_veterinario', 'titularidades', 'vinculaciones_tutor'] LOOP
        EXECUTE format('CREATE TRIGGER trg_%1$s_sin_borrado BEFORE DELETE ON %1$I
                        FOR EACH ROW EXECUTE FUNCTION rechazar_borrado()', t);
        EXECUTE format('CREATE TRIGGER trg_%1$s_sin_truncate BEFORE TRUNCATE ON %1$I
                        FOR EACH STATEMENT EXECUTE FUNCTION rechazar_borrado()', t);
    END LOOP;

    -- Vigencias: solo se cierran.
    FOREACH t IN ARRAY ARRAY['clinica_veterinario', 'titularidades'] LOOP
        EXECUTE format('CREATE TRIGGER trg_%1$s_solo_cierre BEFORE UPDATE ON %1$I
                        FOR EACH ROW EXECUTE FUNCTION permitir_solo_cierre()', t);
    END LOOP;

    -- Lugar de atención vigente.
    FOREACH t IN ARRAY ARRAY['consultas', 'suspensiones_tratamiento', 'resoluciones_alerta',
                             'anulaciones', 'accesos_historia'] LOOP
        EXECUTE format('CREATE TRIGGER trg_%1$s_lugar BEFORE INSERT ON %1$I
                        FOR EACH ROW EXECUTE FUNCTION validar_lugar_atencion()', t);
    END LOOP;

    -- Veterinario habilitado para operar.
    FOREACH t IN ARRAY ARRAY['consultas', 'suspensiones_tratamiento', 'resoluciones_alerta',
                             'anulaciones', 'accesos_historia'] LOOP
        EXECUTE format('CREATE TRIGGER trg_%1$s_habilitado BEFORE INSERT ON %1$I
                        FOR EACH ROW EXECUTE FUNCTION validar_veterinario_habilitado(''veterinario_id'')', t);
    END LOOP;
    FOREACH t IN ARRAY ARRAY['tratamientos', 'alertas', 'vacunaciones', 'adjuntos'] LOOP
        EXECUTE format('CREATE TRIGGER trg_%1$s_habilitado BEFORE INSERT ON %1$I
                        FOR EACH ROW EXECUTE FUNCTION validar_veterinario_habilitado(''cargado_por'')', t);
        -- 1.1: consulta abierta y del mismo veterinario.
        EXECUTE format('CREATE TRIGGER trg_%1$s_consulta_abierta BEFORE INSERT ON %1$I
                        FOR EACH ROW EXECUTE FUNCTION validar_consulta_abierta()', t);
    END LOOP;
END;
$$;


-- =====================================================================
-- 11. Vistas de lectura
-- =====================================================================

-- Veterinarios que pueden operar.
CREATE VIEW v_veterinarios_habilitados AS
SELECT v.*, veterinario_estado(v.id) AS estado_matricula
FROM veterinarios v
WHERE veterinario_habilitado(v.id);

-- Mascotas que aparecen en la búsqueda (sin baja por error o duplicado).
CREATE VIEW v_mascotas_activas AS
SELECT m.* FROM mascotas m WHERE m.baja_motivo IS NULL;

-- Consultas vigentes: última versión de su cadena y sin anular.
CREATE VIEW v_consultas_vigentes AS
SELECT c.*
FROM consultas c
WHERE NOT EXISTS (SELECT 1 FROM consultas k WHERE k.consulta_corregida_id = c.id)
  AND NOT EXISTS (SELECT 1 FROM anulaciones a WHERE a.consulta_id = c.id);

-- Vacunaciones vigentes: última versión, sin anular y de una consulta
-- cuya cadena no esté anulada.
CREATE VIEW v_vacunaciones_vigentes AS
SELECT v.*
FROM vacunaciones v
WHERE NOT EXISTS (SELECT 1 FROM vacunaciones k WHERE k.vacunacion_corregida_id = v.id)
  AND NOT EXISTS (SELECT 1 FROM anulaciones a WHERE a.vacunacion_id = v.id)
  AND NOT consulta_cadena_anulada(v.consulta_id);

-- Medicación actual: sin suspender, no vencida y de una cadena no anulada.
CREATE VIEW v_medicacion_actual AS
SELECT t.*
FROM tratamientos t
WHERE NOT EXISTS (SELECT 1 FROM suspensiones_tratamiento s WHERE s.tratamiento_id = t.id)
  AND (t.fecha_fin IS NULL OR t.fecha_fin >= CURRENT_DATE)
  AND NOT consulta_cadena_anulada(t.consulta_id);

-- Alertas activas: sin resolver y de una cadena no anulada.
CREATE VIEW v_alertas_activas AS
SELECT al.*
FROM alertas al
WHERE NOT EXISTS (SELECT 1 FROM resoluciones_alerta r WHERE r.alerta_id = al.id)
  AND NOT consulta_cadena_anulada(al.consulta_id);


-- =====================================================================
-- Resumen de cambios respecto a la v5
--  1.1  cargado_por en tratamientos, alertas, vacunaciones y adjuntos;
--       trigger validar_consulta_abierta (mismo veterinario, 24 h,
--       consulta vigente).
--  1.2  vacunaciones.fecha_aplicacion y origen; corrección en consulta nueva.
--  1.3  tutores.email, vinculado_at y tabla vinculaciones_tutor; el
--       user_id de un tutor existente solo se completa con una
--       verificación usada.
--  1.4  activo en tutores y veterinarios; clinica_veterinario con
--       desde/hasta, sin borrado; lugar = asociación vigente y clínica activa.
--  2.2  solo se anula/corrige la última versión; anular la corrección
--       anula toda la cadena; no se corrige lo anulado.
--  2.3  tabla vacuna_especie en lugar de vacunas.especie_id.
--  2.4  tabla titularidades; mascotas.tutor_id se sincroniza por trigger.
--  2.5  tabla validaciones_veterinario (validar/suspender/revocar) en
--       lugar de validado_at/validado_por.
--  2.6  mascotas.baja_motivo/baja_at/baja_por/fusionada_en_id; microchip
--       único solo entre mascotas activas.
--  2.7  created_at y updated_at NOT NULL DEFAULT now() en todas las tablas.
--  2.8  tutores.tipo_documento + numero_documento (DNI, PASAPORTE, OTRO).
--  Extra: fecha_atencion hasta 7 días atrás; created_at fijado por la
--       base; veterinario habilitado en cada inserción clínica; version
--       y updated_at por trigger; IS DISTINCT FROM en las comparaciones;
--       users con columnas de Laravel + Fortify.
-- =====================================================================
