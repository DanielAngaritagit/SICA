-- Esquema para PostgreSQL (SICA - Sistema Integrado de Control de Asistencia)
-- Optimizado para 3FN y Rendimiento Senior - Daniel Angarita 2026

-- Variables de importación fiables para otro equipo
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SET timezone = 'America/Bogota';
SET search_path = public, pg_catalog;

BEGIN;

-- 1. Tablas Catálogo (Normalización 3FN)
CREATE TABLE IF NOT EXISTS cargos (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(100) UNIQUE NOT NULL
);

CREATE TABLE IF NOT EXISTS facultades (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(150) UNIQUE NOT NULL
);

CREATE TABLE IF NOT EXISTS dependencias (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(150) UNIQUE NOT NULL
);

-- 2. Tabla de Horarios
CREATE TABLE IF NOT EXISTS horarios (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    entrada_am TIME,
    salida_am TIME,
    entrada_pm TIME,
    salida_pm TIME,
    margen_gracia INTEGER DEFAULT 15,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 3. Tabla de Empleados (Referenciando Catálogos)
CREATE TABLE IF NOT EXISTS empleados (
    id SERIAL PRIMARY KEY,
    documento VARCHAR(50) UNIQUE NOT NULL,
    nombre_completo VARCHAR(150) NOT NULL,
    id_cargo INTEGER REFERENCES cargos(id) ON DELETE SET NULL,
    id_facultad INTEGER REFERENCES facultades(id) ON DELETE SET NULL,
    id_dependencia INTEGER REFERENCES dependencias(id) ON DELETE SET NULL,
    id_reloj VARCHAR(50) UNIQUE,
    email VARCHAR(100),
    telefono VARCHAR(50),
    estado VARCHAR(10) DEFAULT 'activo' CHECK (estado IN ('activo', 'inactivo')),
    id_horario INTEGER REFERENCES horarios(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 4. Tabla de Asistencia
CREATE TABLE IF NOT EXISTS asistencia (
    id SERIAL PRIMARY KEY,
    id_empleado INTEGER NOT NULL REFERENCES empleados(id) ON DELETE CASCADE,
    fecha DATE NOT NULL,
    hora_e1 TIME,
    hora_s1 TIME,
    hora_e2 TIME,
    hora_s2 TIME,
    es_tarde BOOLEAN DEFAULT FALSE,
    es_tarde_pm BOOLEAN DEFAULT FALSE,
    minutos_tarde_am INTEGER DEFAULT 0,
    minutos_tarde_pm INTEGER DEFAULT 0,
    -- Auditoría teórica
    t_hora_e1 TIME,
    t_hora_s1 TIME,
    t_hora_e2 TIME,
    t_hora_s2 TIME,
    -- Información de origen y dispositivos
    origen_entrada VARCHAR(50) DEFAULT 'IMPORT_FILE',
    dispositivo_entrada VARCHAR(100),
    dispositivo_salida VARCHAR(100),
    observaciones TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_asistencia UNIQUE (id_empleado, fecha)
);

-- 5. Índices de Rendimiento (MÁXIMA VELOCIDAD)
CREATE INDEX IF NOT EXISTS idx_asistencia_fecha ON asistencia(fecha);
CREATE INDEX IF NOT EXISTS idx_empleados_nombre ON empleados(nombre_completo);
CREATE INDEX IF NOT EXISTS idx_empleados_documento ON empleados(documento);

-- 6. Usuarios
CREATE TABLE IF NOT EXISTS usuarios (
    id SERIAL PRIMARY KEY,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    rol VARCHAR(20) NOT NULL CHECK (rol IN ('super_admin', 'admin', 'rrhh')),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

-- 7. Tipos de Novedades
CREATE TABLE IF NOT EXISTS tipos_novedad (
    id SERIAL PRIMARY KEY,
    codigo VARCHAR(40) UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    afecta_tardanza BOOLEAN DEFAULT FALSE,
    categoria VARCHAR(50) DEFAULT 'General'
);

-- 8. Novedades
CREATE TABLE IF NOT EXISTS novedades (
    id SERIAL PRIMARY KEY,
    id_empleado INTEGER NOT NULL REFERENCES empleados(id) ON DELETE CASCADE,
    id_tipo_novedad INTEGER NOT NULL REFERENCES tipos_novedad(id),
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    hora_inicio TIME,
    hora_fin TIME,
    observacion TEXT,
    estado VARCHAR(20) NOT NULL DEFAULT 'activo' CHECK (estado IN ('activo', 'anulado', 'pendiente')),
    id_horario_asignado INTEGER REFERENCES horarios(id) ON DELETE SET NULL,
    created_by INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);


-- 9. Sesiones Activas
CREATE TABLE IF NOT EXISTS active_sessions (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL,
    session_id VARCHAR(128) NOT NULL UNIQUE,
    user_name VARCHAR(100),
    user_role VARCHAR(20),
    started_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    closed_at TIMESTAMP WITH TIME ZONE,
    close_reason TEXT,
    active BOOLEAN DEFAULT TRUE
);

CREATE INDEX IF NOT EXISTS idx_active_sessions_user ON active_sessions(user_id);
CREATE INDEX IF NOT EXISTS idx_active_sessions_active ON active_sessions(active);

COMMIT;
-- 10. Datos Base (Tipos de Novedad - Ley Colombiana)
INSERT INTO tipos_novedad (codigo, nombre, categoria, afecta_tardanza) VALUES
('INC-GEN', 'Incapacidad General', 'Incapacidades y Salud', false),
('INC-PRO', 'Incapacidad Profesional / ARL', 'Incapacidades y Salud', false),
('LIC-MAT', 'Licencia de Maternidad', 'Incapacidades y Salud', false),
('LIC-PAT', 'Licencia de Paternidad', 'Incapacidades y Salud', false),
('LIC-LUT', 'Licencia por Luto', 'Licencias Legales', false),
('CAL-DOM', 'Calamidad Doméstica Comprobada', 'Licencias Legales', false),
('PER-VOT', 'Permiso para Sufragar (Votación)', 'Licencias Legales', false),
('PER-JUR', 'Permiso Jurado de Votación', 'Licencias Legales', false),
('VAC', 'Vacaciones', 'Vacaciones y Permisos', false),
('PER-REM', 'Permiso Remunerado Institucional', 'Vacaciones y Permisos', false),
('PER-NRE', 'Permiso No Remunerado', 'Vacaciones y Permisos', false),
('PER-SIN', 'Permiso Sindical', 'Vacaciones y Permisos', false),
('FAL-INJ', 'Falta Injustificada', 'Faltas y Retardos', true),
('RET-JUS', 'Retardo Justificado', 'Faltas y Retardos', false);
ON CONFLICT (codigo) DO NOTHING;