CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL,
    password VARCHAR(255) NOT NULL,
    rol ENUM('superadmin', 'admin', 'vendedor', 'socio') NOT NULL DEFAULT 'socio',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_hasta DATETIME NULL,
    reset_token CHAR(64) NULL,
    token_expiracion DATETIME NULL,
    ultimo_acceso DATETIME NULL,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuarios_email (email),
    KEY idx_usuarios_rol (rol),
    KEY idx_usuarios_activo (activo),
    KEY idx_usuarios_reset_token (reset_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS productos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(160) NOT NULL,
    categoria VARCHAR(80) NOT NULL DEFAULT 'Ingrediente',
    descripcion TEXT NOT NULL,
    beneficios TEXT NOT NULL,
    ficha_url VARCHAR(500) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_productos_activo (activo),
    KEY idx_productos_categoria (categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS leads (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    empresa VARCHAR(120) NULL,
    email VARCHAR(254) NOT NULL,
    telefono VARCHAR(40) NULL,
    asunto ENUM('ventas', 'tecnico', 'portal', 'otros') NOT NULL,
    mensaje TEXT NOT NULL,
    notas TEXT NULL,
    estado ENUM('nuevo', 'en_proceso', 'atendido') NOT NULL DEFAULT 'nuevo',
    atendido_por INT UNSIGNED NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_leads_fecha (fecha),
    KEY idx_leads_estado (estado),
    CONSTRAINT fk_leads_atendido_por FOREIGN KEY (atendido_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS historial_accesos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    ip VARCHAR(45) NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_historial_usuario_fecha (usuario_id, fecha),
    CONSTRAINT fk_historial_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auditoria_eventos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NULL,
    accion VARCHAR(80) NOT NULL,
    entidad VARCHAR(80) NULL,
    entidad_id INT UNSIGNED NULL,
    metadata TEXT NULL,
    ip VARCHAR(45) NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_auditoria_usuario_fecha (usuario_id, fecha),
    KEY idx_auditoria_accion_fecha (accion, fecha),
    CONSTRAINT fk_auditoria_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contenido_sitio (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(80) NOT NULL,
    valor TEXT NOT NULL,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_contenido_clave (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hero_slides (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(180) NOT NULL,
    subtitulo VARCHAR(300) NOT NULL,
    imagen_url VARCHAR(600) NOT NULL,
    cta_texto VARCHAR(80) NOT NULL,
    cta_url VARCHAR(500) NOT NULL,
    estilo VARCHAR(30) NOT NULL DEFAULT 'green',
    orden SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_publicacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_hero_activo_orden (activo, orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS noticias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(180) NOT NULL,
    resumen VARCHAR(500) NOT NULL,
    fecha_publicacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    enlace VARCHAR(500) NULL,
    orden SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_noticias_activo_fecha (activo, fecha_publicacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS promociones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(180) NOT NULL,
    descripcion VARCHAR(500) NOT NULL,
    imagen_url VARCHAR(600) NULL,
    cta_texto VARCHAR(80) NOT NULL,
    cta_url VARCHAR(500) NOT NULL,
    fecha_inicio DATETIME NULL,
    fecha_fin DATETIME NULL,
    prioridad SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_promos_activo_fechas (activo, fecha_inicio, fecha_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversiones (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo VARCHAR(60) NOT NULL,
    lead_id INT UNSIGNED NULL,
    metadata TEXT NULL,
    ip VARCHAR(45) NOT NULL,
    user_agent VARCHAR(255) NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_conversiones_tipo_fecha (tipo, fecha),
    CONSTRAINT fk_conversiones_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notificaciones_pendientes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo VARCHAR(60) NOT NULL,
    destinatario VARCHAR(254) NOT NULL,
    asunto VARCHAR(180) NOT NULL,
    cuerpo TEXT NOT NULL,
    lead_id INT UNSIGNED NULL,
    estado ENUM('pendiente', 'enviado', 'fallido') NOT NULL DEFAULT 'pendiente',
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_notificaciones_estado_fecha (estado, fecha),
    CONSTRAINT fk_notificaciones_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS integraciones_eventos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    evento VARCHAR(80) NOT NULL,
    payload TEXT NOT NULL,
    destino VARCHAR(500) NOT NULL,
    estado ENUM('enviado', 'fallido') NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_integraciones_evento_fecha (evento, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO contenido_sitio (clave, valor)
VALUES
('home_intro_titulo', 'Kyowa: Ciencia para la Salud'),
('home_intro_texto', 'Lider mundial en nutraceuticos, tecnologia de fermentacion y soluciones para formulaciones modernas.'),
('home_calidad_titulo', 'Ingredientes con calidad asegurada'),
('home_calidad_texto', 'Acompanamos a fabricantes, distribuidores y marcas con ingredientes respaldados por investigacion, trazabilidad y experiencia global.')
ON DUPLICATE KEY UPDATE valor = valor;

INSERT INTO hero_slides (titulo, subtitulo, imagen_url, cta_texto, cta_url, estilo, orden, activo)
SELECT 'Por la Salud y el Bienestar del Mundo', 'En busqueda de la ciencia para ingredientes funcionales de alta calidad.', 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=1920&q=80', 'Conocer mas', 'index.php?route=about', 'green', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM hero_slides);

INSERT INTO hero_slides (titulo, subtitulo, imagen_url, cta_texto, cta_url, estilo, orden, activo)
SELECT 'Ingredientes de Clase Mundial', 'Soporte cientifico para un estilo de vida activo y formulaciones diferenciadas.', 'https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?auto=format&fit=crop&w=1920&q=80', 'Ver investigacion', 'index.php?route=research', 'blue', 2, 1
WHERE (SELECT COUNT(*) FROM hero_slides) < 2;

INSERT INTO hero_slides (titulo, subtitulo, imagen_url, cta_texto, cta_url, estilo, orden, activo)
SELECT 'Tecnologia de Fermentacion', 'Calidad, trazabilidad y respaldo tecnico para el mercado nutraceutico.', 'https://images.unsplash.com/photo-1532187863486-abf9dbad1b69?auto=format&fit=crop&w=1920&q=80', 'Contactanos', 'index.php?route=contact', 'green', 3, 1
WHERE (SELECT COUNT(*) FROM hero_slides) < 3;

INSERT INTO noticias (titulo, resumen, fecha_publicacion, orden, activo)
SELECT 'Semana de Concientizacion Cerebral con Cognizin', 'Soluciones de vanguardia para apoyar el rendimiento cognitivo.', '2026-03-05 00:00:00', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM noticias);

INSERT INTO noticias (titulo, resumen, fecha_publicacion, orden, activo)
SELECT 'Cognizin para envejecimiento saludable', 'Campana educativa sobre salud cerebral respaldada por ciencia.', '2025-09-03 00:00:00', 2, 1
WHERE (SELECT COUNT(*) FROM noticias) < 2;

INSERT INTO noticias (titulo, resumen, fecha_publicacion, orden, activo)
SELECT 'Ingredientes de marca y nuevos sistemas', 'Formulaciones enfocadas en salud, diferenciacion y estabilidad.', '2025-08-30 00:00:00', 3, 1
WHERE (SELECT COUNT(*) FROM noticias) < 3;

INSERT INTO productos (nombre, categoria, descripcion, beneficios, ficha_url, activo)
SELECT 'Cognizin', 'Salud cognitiva', 'Citicolina de marca para formulaciones enfocadas en salud cognitiva.', 'Enfoque mental, memoria, energia cerebral y aplicaciones nutraceuticas.', NULL, 1
WHERE NOT EXISTS (SELECT 1 FROM productos WHERE nombre = 'Cognizin');

INSERT INTO productos (nombre, categoria, descripcion, beneficios, ficha_url, activo)
SELECT 'Setria', 'Antioxidantes', 'Glutation de alta pureza para soporte antioxidante.', 'Balance celular, soporte inmune y formulaciones de bienestar.', NULL, 1
WHERE NOT EXISTS (SELECT 1 FROM productos WHERE nombre = 'Setria');
