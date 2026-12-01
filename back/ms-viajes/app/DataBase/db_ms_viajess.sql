CREATE DATABASE IF NOT EXISTS db_ms_viajess;
USE db_ms_viajess;

CREATE TABLE IF NOT EXISTS programaciones_viajes (
    id BIGINT UNSIGNED PRIMARY KEY,
    conductor_id BIGINT UNSIGNED NOT NULL,
    vehiculo_id BIGINT UNSIGNED NOT NULL,
    ruta_id BIGINT UNSIGNED NOT NULL,
    fecha_salida DATE NOT NULL,
    hora_salida TIME NOT NULL,
    fecha_estimada_llegada DATE NOT NULL,
    observaciones TEXT NULL,
    estado ENUM('programado','en_transito','retrasado','finalizado','cancelado') DEFAULT 'programado',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS seguimientos_viajes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    programacion_viaje_id BIGINT UNSIGNED NOT NULL,

    fecha DATE NOT NULL,
    hora TIME NOT NULL,

    estado ENUM(
        'programado',
        'en_transito',
        'retrasado',
        'finalizado',
        'cancelado'
    ) NOT NULL,

    novedad TEXT NULL,

    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL
);

INSERT INTO seguimientos_viajes (
    programacion_viaje_id,
    fecha,
    hora,
    estado,
    novedad,
    created_at,
    updated_at
)
VALUES
(
    1,
    '2026-06-15',
    '06:00:00',
    'en_transito',
    'Vehiculo inicia recorrido hacia Medellin',
    NOW(),
    NOW()
),
(
    1,
    '2026-06-15',
    '10:30:00',
    'retrasado',
    'Retraso por trafico en carretera',
    NOW(),
    NOW()
);
