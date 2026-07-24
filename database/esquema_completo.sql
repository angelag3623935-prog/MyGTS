-- ==============================================================
--  MyGTS - Esquema completo de base de datos
--  Sistema de transporte urbano / mapas / seguridad ciudadana
--  Motor: MySQL 8+ / MariaDB 10.5+
-- ==============================================================

CREATE DATABASE IF NOT EXISTS ExpoCarrera
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ExpoCarrera;

-- ==============================================================
--  1. USUARIOS
-- ==============================================================
CREATE TABLE IF NOT EXISTS usuarios (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(80)   NOT NULL,
    correo        VARCHAR(120)  NOT NULL UNIQUE,
    password_hash VARCHAR(255)  NOT NULL,
    avatar_url    VARCHAR(255)  DEFAULT NULL,
    telefono      VARCHAR(20)   DEFAULT NULL,
    fecha_registro DATE         NOT NULL DEFAULT (CURRENT_DATE),
    activo        TINYINT(1)    NOT NULL DEFAULT 1,
    INDEX idx_correo (correo)
) ENGINE=InnoDB;

-- ==============================================================
--  2. RUTAS DE TRANSPORTE (líneas de bus, transmetro, etc.)
-- ==============================================================
CREATE TABLE IF NOT EXISTS rutas (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(80)   NOT NULL,
    descripcion     TEXT          DEFAULT NULL,
    tipo_transporte VARCHAR(30)   NOT NULL DEFAULT 'Bus',
    color_mapa      VARCHAR(7)    DEFAULT '#1a73e8',
    activa          TINYINT(1)    NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ==============================================================
--  3. PARADAS DE TRANSPORTE
-- ==============================================================
CREATE TABLE IF NOT EXISTS paradas (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(120)  NOT NULL,
    direccion   VARCHAR(255)  DEFAULT NULL,
    latitud     DECIMAL(10,8) NOT NULL,
    longitud    DECIMAL(11,8) NOT NULL,
    codigo      VARCHAR(20)   DEFAULT NULL UNIQUE,
    activa      TINYINT(1)    NOT NULL DEFAULT 1,
    INDEX idx_coord (latitud, longitud),
    INDEX idx_codigo (codigo)
) ENGINE=InnoDB;

-- ==============================================================
--  4. RELACIÓN RUTAS ↔ PARADAS (con orden y tiempo estimado)
-- ==============================================================
CREATE TABLE IF NOT EXISTS rutas_paradas (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    ruta_id         INT NOT NULL,
    parada_id       INT NOT NULL,
    orden           INT NOT NULL DEFAULT 0,
    tiempo_desde_inicio INT DEFAULT NULL COMMENT 'Tiempo estimado en minutos desde el inicio de la ruta',
    FOREIGN KEY (ruta_id)   REFERENCES rutas(id)   ON DELETE CASCADE,
    FOREIGN KEY (parada_id) REFERENCES paradas(id) ON DELETE CASCADE,
    UNIQUE KEY uk_ruta_parada (ruta_id, parada_id),
    INDEX idx_orden (ruta_id, orden)
) ENGINE=InnoDB;

-- ==============================================================
--  5. HORARIOS (frecuencias por ruta y día)
-- ==============================================================
CREATE TABLE IF NOT EXISTS horarios (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    ruta_id         INT NOT NULL,
    dia_semana      ENUM('lunes','martes','miercoles','jueves','viernes','sabado','domingo') NOT NULL,
    hora_inicio     TIME NOT NULL,
    hora_fin        TIME NOT NULL,
    frecuencia_min  INT NOT NULL DEFAULT 15 COMMENT 'Minutos entre cada bus',
    precio          DECIMAL(6,2) DEFAULT NULL,
    FOREIGN KEY (ruta_id) REFERENCES rutas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==============================================================
--  6. PUNTOS DE SEGURIDAD
-- ==============================================================
CREATE TABLE IF NOT EXISTS puntos_seguridad (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    latitud     DECIMAL(10,8) NOT NULL,
    longitud    DECIMAL(11,8) NOT NULL,
    tipo        ENUM('seguro','moderado','inseguro') NOT NULL,
    descripcion TEXT          NOT NULL,
    fuente      ENUM('curado','reporte') NOT NULL,
    fecha       DATE          NOT NULL DEFAULT (CURRENT_DATE),
    verificados INT          NOT NULL DEFAULT 0 COMMENT 'Cuantos usuarios confirmaron',
    activo      TINYINT(1)   NOT NULL DEFAULT 1,
    INDEX idx_tipo (tipo),
    INDEX idx_coord (latitud, longitud)
) ENGINE=InnoDB;

-- ==============================================================
--  7. REPORTES DE USUARIOS SOBRE PUNTOS DE SEGURIDAD
-- ==============================================================
CREATE TABLE IF NOT EXISTS reportes (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id        INT NOT NULL,
    punto_seguridad_id INT NOT NULL,
    comentario        TEXT DEFAULT NULL,
    fecha             DATE NOT NULL DEFAULT (CURRENT_DATE),
    FOREIGN KEY (usuario_id)         REFERENCES usuarios(id)          ON DELETE CASCADE,
    FOREIGN KEY (punto_seguridad_id) REFERENCES puntos_seguridad(id)  ON DELETE CASCADE,
    INDEX idx_usuario (usuario_id),
    INDEX idx_punto   (punto_seguridad_id)
) ENGINE=InnoDB;

-- ==============================================================
--  8. RUTAS GUARDADAS POR USUARIOS
-- ==============================================================
CREATE TABLE IF NOT EXISTS rutas_guardadas (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT NOT NULL,
    origen_nombre VARCHAR(120) NOT NULL,
    destino_nombre VARCHAR(120) NOT NULL,
    origen_lat  DECIMAL(10,8) DEFAULT NULL,
    origen_lng  DECIMAL(11,8) DEFAULT NULL,
    destino_lat DECIMAL(10,8) DEFAULT NULL,
    destino_lng DECIMAL(11,8) DEFAULT NULL,
    modo        VARCHAR(30) NOT NULL DEFAULT 'Bus',
    ruta_json   TEXT DEFAULT NULL,
    favorito    TINYINT(1) NOT NULL DEFAULT 0,
    fecha       DATE NOT NULL DEFAULT (CURRENT_DATE),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario_rutas (usuario_id)
) ENGINE=InnoDB;

-- ==============================================================
--  9. UBICACIONES FRECUENTES / FAVORITAS DEL USUARIO
-- ==============================================================
CREATE TABLE IF NOT EXISTS ubicaciones_frecuentes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT NOT NULL,
    nombre      VARCHAR(80)  NOT NULL,
    direccion   VARCHAR(255) DEFAULT NULL,
    latitud     DECIMAL(10,8) NOT NULL,
    longitud    DECIMAL(11,8) NOT NULL,
    icono       VARCHAR(30)  DEFAULT 'bi-geo-alt-fill',
    fecha       DATE NOT NULL DEFAULT (CURRENT_DATE),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario_ubic (usuario_id)
) ENGINE=InnoDB;

-- ==============================================================
--  DATOS DE EJEMPLO
-- ==============================================================

-- --- Usuarios ---
INSERT INTO usuarios (nombre, correo, password_hash, telefono, fecha_registro) VALUES
('Juan Pérez',   'juan@gmail.com',    '$2y$10$trrmInSTQPJ3yOTg7BBPhOb92cdUnQgR75CuejVk74LBxF1AqDFhC', '5555-1234', '2026-07-17'),
('María López',  'maria@gmail.com',   '$2y$10$BaTy9UVN/KtpTHnfmmQ.h.ZFdNnahfbZBCWsCmz40K1H34mIk.cqC', '5555-5678', '2026-07-17'),
('Carlos Gómez', 'carlos@gmail.com',  '$2y$10$BKPwOOJNt9TUPxnmSBN79OSlfD/fihcXMCPxgdu1UQmqIKaxfVd1O', '5555-9012', '2026-07-17');

-- --- Rutas de transporte ---
INSERT INTO rutas (nombre, descripcion, tipo_transporte, color_mapa) VALUES
('RUTA 1', 'Parada Central - Terminal Sur', 'Bus', '#e53935'),
('RUTA 2', 'Estación Norte - Zona 10', 'Bus', '#1e88e5'),
('RUTA 3', 'Parque Central - Plaza Fontabella', 'Transmetro', '#43a047'),
('RUTA 5', 'Zona 1 - Zona 14 Directo', 'Bus', '#fb8c00'),
('RUTA 7', 'Mixco - Terminal Sur', 'Bus', '#8e24aa'),
('RUTA 9', 'Estación Norte - Bulevar Liberación', 'Transmetro', '#00acc1');

-- --- Paradas ---
INSERT INTO paradas (nombre, direccion, latitud, longitud, codigo) VALUES
('Parada Central',        '8a Avenida, Zona 1',          14.63850000, -90.51020000, 'P001'),
('Estación Norte',        'Calzada San Juan, Zona 2',    14.66010000, -90.50580000, 'P002'),
('Terminal Sur',          'Bulevar Sur, Zona 12',        14.55180000, -90.55620000, 'P003'),
('Parque Central',        'Plaza de la Constitución',    14.64130000, -90.51320000, 'P004'),
('Plaza Fontabella',      'Diagonal 6, Zona 10',         14.59860000, -90.51180000, 'P005'),
('Zona 10 - Zona Viva',   'Avenida Reforma, Zona 10',    14.59770000, -90.51000000, 'P006'),
('Plaza España',          '7a Avenida, Zona 9',          14.60830000, -90.51850000, 'P007'),
('Bulevar Liberación',    'Bulevar Liberación, Zona 13', 14.60000000, -90.53500000, 'P008'),
('Centro Comercial Miraflores', '11 Calle, Zona 11',     14.62250000, -90.55520000, 'P009'),
('Estación El Trébol',    'Bulevar El Trébol, Zona 12',  14.60500000, -90.54500000, 'P010'),
('San Cristóbal',         'Bulevar Principal, Mixco Z8', 14.60220000, -90.57500000, 'P011'),
('Cayalá',                'Ciudad Cayalá, Zona 16',      14.61150000, -90.48000000, 'P012');

-- --- Relación rutas-paradas ---
INSERT INTO rutas_paradas (ruta_id, parada_id, orden, tiempo_desde_inicio) VALUES
-- RUTA 1: Parada Central → Terminal Sur
(1, 1, 1, 0),
(1, 10, 2, 12),
(1, 3, 3, 22),
-- RUTA 2: Estación Norte → Zona 10
(2, 2, 1, 0),
(2, 4, 2, 8),
(2, 7, 3, 15),
(2, 6, 4, 20),
-- RUTA 3: Parque Central → Plaza Fontabella
(3, 4, 1, 0),
(3, 7, 2, 10),
(3, 5, 3, 18),
-- RUTA 5: Zona 1 → Zona 14 Directo
(5, 4, 1, 0),
(5, 6, 2, 15),
-- RUTA 7: Mixco → Terminal Sur
(7, 11, 1, 0),
(7, 9, 2, 10),
(7, 8, 3, 18),
(7, 10, 4, 25),
(7, 3, 5, 30),
-- RUTA 9: Estación Norte → Bulevar Liberación
(9, 2, 1, 0),
(9, 1, 2, 8),
(9, 7, 3, 18),
(9, 8, 4, 28);

-- --- Horarios (días laborables) ---
INSERT INTO horarios (ruta_id, dia_semana, hora_inicio, hora_fin, frecuencia_min, precio) VALUES
(1, 'lunes', '05:00', '21:00', 10, 5.00),
(1, 'martes', '05:00', '21:00', 10, 5.00),
(1, 'miercoles', '05:00', '21:00', 10, 5.00),
(1, 'jueves', '05:00', '21:00', 10, 5.00),
(1, 'viernes', '05:00', '22:00', 8, 5.00),
(1, 'sabado', '06:00', '20:00', 15, 5.00),
(1, 'domingo', '07:00', '19:00', 20, 5.00),
(2, 'lunes', '05:30', '20:30', 12, 5.00),
(2, 'viernes', '05:30', '22:00', 10, 5.00),
(3, 'lunes', '06:00', '21:00', 8, 7.00),
(3, 'viernes', '06:00', '23:00', 6, 7.00),
(5, 'lunes', '06:00', '19:00', 15, 5.00),
(7, 'lunes', '05:00', '20:00', 12, 3.50),
(9, 'lunes', '06:00', '21:00', 10, 7.00);

-- --- Puntos de seguridad ---
INSERT INTO puntos_seguridad (latitud, longitud, tipo, descripcion, fuente, fecha) VALUES
-- SECTOR 3 (Zonas 4,15,16,17) - Seguros
(14.61090000, -90.48080000, 'seguro', 'Parque Ecológico y Deportivo Cayalá (Z16): alta afluencia de familias, vigilancia, mantenimiento y acceso controlado.', 'curado', '2026-07-22'),
(14.61150000, -90.48000000, 'seguro', 'Ciudad Cayalá - Plaza Principal (Z16): seguridad privada permanente, cámaras y actividad comercial constante.', 'curado', '2026-07-22'),
(14.59390000, -90.47270000, 'seguro', 'Bulevar Vista Hermosa (Z15): zona residencial y empresarial con patrullajes frecuentes y buena iluminación.', 'curado', '2026-07-22'),
(14.60700000, -90.47950000, 'seguro', 'Boulevard Rafael Landívar (Z16): tránsito constante, universidades, comercios y residenciales.', 'curado', '2026-07-22'),
(14.60420000, -90.47260000, 'seguro', 'Parque Ecológico Kanajuyú (Z16): parque controlado con horarios y vigilancia.', 'curado', '2026-07-22'),
-- SECTOR 3 - Moderados
(14.62780000, -90.51660000, 'moderado', 'Zona 4 - 4 Grados Norte: muy concurrido de día; por la noche pueden ocurrir robos oportunistas en calles secundarias.', 'reporte', '2026-07-22'),
(14.62050000, -90.51500000, 'moderado', 'Avenida Reforma, tramo hacia Zona 4: alta circulación de personas; precaución en horas de poca afluencia.', 'reporte', '2026-07-22'),
(14.59700000, -90.46600000, 'moderado', 'Bulevar Austriaco (Z15): principalmente residencial; disminuye el movimiento en la noche.', 'reporte', '2026-07-22'),
(14.59650000, -90.47000000, 'moderado', 'Colonia El Maestro (Z15): área tranquila, pero con algunos reportes de robos a peatones.', 'reporte', '2026-07-22'),
(14.59300000, -90.47400000, 'moderado', 'Colonia Tecún Umán (Z15): riesgo moderado por ser zona de paso y calles poco transitadas en ciertos horarios.', 'reporte', '2026-07-22'),
-- SECTOR 3 - Inseguros
(14.65000000, -90.48000000, 'inseguro', 'Callejones del asentamiento Jesús de la Buena Esperanza (Z17): antecedentes de delincuencia y escasa vigilancia.', 'reporte', '2026-07-22'),
(14.64850000, -90.48900000, 'inseguro', 'Callejones de colonia El Limón (Z17): reportes frecuentes de robos y actividad de pandillas.', 'reporte', '2026-07-22'),
(14.64700000, -90.49100000, 'inseguro', 'Barrancos cercanos a colonia El Limón (Z17): poca iluminación, difícil acceso y baja presencia policial.', 'reporte', '2026-07-22'),
(14.64650000, -90.48550000, 'inseguro', 'Pasajes interiores de asentamientos de Zona 17: riesgo elevado especialmente de noche por poca vigilancia.', 'reporte', '2026-07-22'),
(14.64980000, -90.51200000, 'inseguro', 'Callejones cercanos al puente Belice, accesos de Zona 17: asaltos a peatones reportados históricamente.', 'reporte', '2026-07-22'),
-- SECTOR 2 SUR (Zonas 9,10,11,12,13,14,21 + Mixco Z1,Z8) - Seguros
(14.59860000, -90.51180000, 'seguro', 'Z10 - Distrito Financiero y Zona Viva (Plaza Fontabella / Oakland Mall): vigilancia privada corporativa, CCTV, presencia PNC y PMT.', 'curado', '2026-07-22'),
(14.59770000, -90.51000000, 'seguro', 'Z10 - Corredor Corporativo Diagonal 6 (Design Center / Margaritas): alta plusvalía, iluminación y patrullaje privado.', 'curado', '2026-07-22'),
(14.58250000, -90.51610000, 'seguro', 'Z14 - Avenida Las Américas y La Cañada: garitas de control estricto, monitoreo de cámaras, iluminación óptima.', 'curado', '2026-07-22'),
(14.59000000, -90.51600000, 'seguro', 'Z14 - Complejo Europlaza y Avenida Reforma Sur: perímetros altamente custodiados, tránsito peatonal seguro en horario laboral.', 'curado', '2026-07-22'),
(14.60830000, -90.51850000, 'seguro', 'Z9 - Corredor Bancario y Plaza España: seguridad privada armada permanente, alto tránsito diurno.', 'curado', '2026-07-22'),
(14.61150000, -90.51880000, 'seguro', 'Z9 - Avenida Montufar (12 Calle) y Plazas Comerciales: centros comerciales cerrados y vigilancia policial municipal.', 'curado', '2026-07-22'),
(14.58580000, -90.52830000, 'seguro', 'Z13 - Perímetro del Aeropuerto La Aurora y Mercado de Artesanías: resguardo por PNC, Fuerza Aérea y SAAS las 24 horas.', 'curado', '2026-07-22'),
(14.59750000, -90.52830000, 'seguro', 'Z13 - Finca Nacional La Aurora y Complejo de Museos: perímetro recreativo cerrado, vigilancia del Ministerio de Cultura y Deportes.', 'curado', '2026-07-22'),
(14.62250000, -90.55520000, 'seguro', 'Z11 - Paseo Las Majadas y Comercial Miraflores: complejos comerciales cerrados con garitas, seguridad armada y cámaras.', 'curado', '2026-07-22'),
(14.61100000, -90.54800000, 'seguro', 'Z11 - Sector Residencial Mariscal: organización vecinal sólida, rondas de seguridad y sectores cerrados con garitas.', 'curado', '2026-07-22'),
(14.59380000, -90.54630000, 'seguro', 'Z12 - Parques IRTRA Petapa y Hostales de la Universidad: seguridad perimetral privada de alto nivel, estacionamientos resguardados.', 'curado', '2026-07-22'),
(14.60220000, -90.57500000, 'seguro', 'Mixco Z8 - Bulevar Principal de San Cristóbal y Pinares: corredor comercial consolidado, garitas estrictas y patrullas municipales.', 'curado', '2026-07-22'),
-- SECTOR 2 SUR - Moderados
(14.58410000, -90.55140000, 'moderado', 'Z12 - USAC Campus Central: segura de día; de noche o en el perímetro exterior hurtos de vehículos y asaltos.', 'reporte', '2026-07-22'),
(14.59500000, -90.54400000, 'moderado', 'Z12 - Avenida Petapa: alta carga vehicular e industrial diurna; paradas de bus vulnerables a asaltos en moto.', 'reporte', '2026-07-22'),
(14.62610000, -90.54890000, 'moderado', 'Z11 - Bulevar Roosevelt y Pasarelas: tráfico pesado facilita el accionar de ladrones en pasarelas peatonales.', 'reporte', '2026-07-22'),
(14.61350000, -90.54500000, 'moderado', 'Z11 - Perímetro del CUM y Novicentro: ruta estudiantil diurna, solitaria y propensa a asaltos después de las 20:00.', 'reporte', '2026-07-22'),
(14.61000000, -90.52500000, 'moderado', 'Z9 - Parque de la Industria, exteriores: seguro en eventos; alrededores sin iluminación, foco de robo de vehículos.', 'reporte', '2026-07-22'),
(14.61420000, -90.52360000, 'moderado', 'Z9 - Avenidas periféricas de La Terminal (7a. y 6a. Av): intenso movimiento comercial, alta precaución por carteristas.', 'reporte', '2026-07-22'),
(14.60000000, -90.53500000, 'moderado', 'Z13 - Bulevar Liberación y Pamplona: punto de transbordo masivo (El Trébol/Pamplona), riesgo de robo exprés.', 'reporte', '2026-07-22'),
(14.58000000, -90.51800000, 'moderado', 'Z14 - Cantón 21: área tradicional de alta plusvalía; calles estrechas, recomendable transitar en vehículo de noche.', 'reporte', '2026-07-22'),
(14.57100000, -90.54120000, 'moderado', 'Z21 - Bulevar Principal de Guajitos y Colonia Venezuela: comercio formal de día; cercanía a laderas eleva riesgo nocturno.', 'reporte', '2026-07-22'),
(14.63310000, -90.60670000, 'moderado', 'Mixco Z1 - Mercado y Parque Central de Mixco: tránsito peatonal cívico de día; calles secundarias oscuras de noche.', 'reporte', '2026-07-22'),
-- SECTOR 2 SUR - Inseguros
(14.55180000, -90.55620000, 'inseguro', 'Z12 - Asentamiento El Mezquital y Sector Villa Lobos I y II: foco histórico de criminalidad y control territorial por pandillas.', 'reporte', '2026-07-22'),
(14.60500000, -90.54500000, 'inseguro', 'Z12 - La Reformita, calles sin iluminación cerca del Trébol: trazado abierto vulnerable a asaltos y robo de vehículos.', 'reporte', '2026-07-22'),
(14.56210000, -90.53650000, 'inseguro', 'Z21 - Asentamiento Nimajuyú, callejones interiores: topografía de laderas, control delictivo local, sin acceso para patrullas.', 'reporte', '2026-07-22'),
(14.55800000, -90.54000000, 'inseguro', 'Z21 - Asentamiento Nuevo Amanecer y La Arenera: extrema pobreza colindante con barrancos, actos ilícitos frecuentes.', 'reporte', '2026-07-22'),
(14.61600000, -90.52200000, 'inseguro', 'Z9/Z4 - Interior del Mercado La Terminal, galpones y 3a. Avenida: pasillos desprotegidos, alta incidencia de asaltos armados.', 'reporte', '2026-07-22'),
(14.60100000, -90.50500000, 'inseguro', 'Z10 - La Palangana, colindancia de barranco hacia Zona 5: alta vulnerabilidad a asaltos peatonales nocturnos.', 'reporte', '2026-07-22'),
(14.62900000, -90.54200000, 'inseguro', 'Z11 - Asentamientos de las laderas del Periférico (Puente El Naranjo): vivienda informal, foco de criminalidad hacia paradas de bus.', 'reporte', '2026-07-22'),
(14.58800000, -90.52050000, 'inseguro', 'Z13 - Asentamiento La Isla y Colonia Santa Fe: alta densidad poblacional, presencia de clicas, ingreso restringido.', 'reporte', '2026-07-22'),
(14.58500000, -90.51000000, 'inseguro', 'Z14 - La Villa, callejones marginales y linderos del río: histórico foco rojo de robo de repuestos y narcomenudeo.', 'reporte', '2026-07-22'),
(14.59500000, -90.58200000, 'inseguro', 'Mixco Z8 - Callejones perimetrales de El Campanero y Valle Dorado: bandas locales extorsionan comercios en los límites.', 'reporte', '2026-07-22'),
-- SECTOR 1 NORTE (Zonas 1,2,5,6,18,24,25) - Seguros
(14.63660000, -90.51330000, 'seguro', 'Paseo de la Sexta Avenida (Z1): andador peatonal con patrullaje constante, iluminación y cámaras.', 'curado', '2026-07-22'),
(14.65480000, -90.50650000, 'seguro', 'Barrio Ciudad Nueva, calles principales (Z2): residencial clase media alta con garitas de seguridad privada y rondas frecuentes.', 'curado', '2026-07-22'),
(14.63820000, -90.51310000, 'seguro', 'Plaza Vivar y Centro Capitol (Z1): centros comerciales cerrados con guardias privados y parqueos techados.', 'curado', '2026-07-22'),
(14.65950000, -90.47640000, 'seguro', 'Colonia Atlántida, sector residencial (Z18): seguridad privada con ingresos controlados por garita.', 'curado', '2026-07-22'),
-- SECTOR 1 NORTE - Moderados
(14.64130000, -90.51320000, 'moderado', 'Plaza de la Constitución / Parque Central (Z1): turismo y PNC de día; callejones aledaños desolados de noche.', 'reporte', '2026-07-22'),
(14.65820000, -90.50970000, 'moderado', 'Avenida Simeón Cañas (Z2): buena para recreación familiar de día; carece de luz y vigilancia de noche.', 'reporte', '2026-07-22'),
(14.66520000, -90.46910000, 'moderado', 'Colonia Lavarreda y Colonia Maya (Z18): incidencia delictiva media, dinámica comercial mitiga parcialmente el riesgo.', 'reporte', '2026-07-22'),
(14.62710000, -90.50280000, 'moderado', 'Centro de la Zona 5, cerca del Parque de Navidad: eje vial masivo; callejones hacia barrancos deben evitarse.', 'reporte', '2026-07-22'),
-- SECTOR 1 NORTE - Inseguros
(14.63340000, -90.50050000, 'inseguro', 'Asentamiento La Limonada (Z5): uno de los asentamientos más grandes y peligrosos de Centroamérica, controlado por pandillas.', 'reporte', '2026-07-22'),
(14.68110000, -90.45020000, 'inseguro', 'Callejones de Colonia Paraíso II (Z18): histórico foco rojo de criminalidad, homicidios y extorsión vehicular.', 'reporte', '2026-07-22'),
(14.65670000, -90.49120000, 'inseguro', 'Colonia El Quintanal y La Reinita (Z6): alta incidencia de extorsiones a transporte, prohibido el ingreso de mensajería privada.', 'reporte', '2026-07-22'),
(14.62920000, -90.50910000, 'inseguro', 'La Línea y Barrio Gerona, línea del tren (Z1): sector ferroviario abandonado, asaltos armados y venta de estupefacientes.', 'reporte', '2026-07-22'),
(14.64650000, -90.41240000, 'inseguro', 'Santa Lucía Los Ocotes (Z25): área disputada por estructuras criminales, usada para liberación de cadáveres y control ilícito.', 'reporte', '2026-07-22'),
(14.67230000, -90.43850000, 'inseguro', 'Asentamientos de Zona 24, cerca de Canalitos: topografía de barrancos con riesgo geológico y robo de motocicletas.', 'reporte', '2026-07-22');

-- --- Reportes ---
INSERT INTO reportes (usuario_id, punto_seguridad_id, comentario, fecha) VALUES
(1, 1,  'Parque con buena vigilancia y acceso controlado',  '2026-07-22'),
(2, 7,  'Zona comercial concurrida, precaución de noche',   '2026-07-22'),
(3, 11, 'Históricamente peligroso, evitar transitar de noche', '2026-07-22'),
(1, 17, 'Zona muy segura, vigilancia permanente',          '2026-07-22'),
(2, 26, 'USAC, de día es seguro, de noche no tanto',       '2026-07-22');

-- --- Rutas guardadas de ejemplo ---
INSERT INTO rutas_guardadas (usuario_id, origen_nombre, destino_nombre, origen_lat, origen_lng, destino_lat, destino_lng, modo) VALUES
(1, 'Zona 1',  'Zona 10',           14.6413, -90.5132, 14.5986, -90.5118, 'Bus'),
(2, 'Zona 5',  'Zona 14',          14.6271, -90.5028, 14.5825, -90.5161, 'Transmetro'),
(3, 'Zona 7',  'Zona 4',           14.6400, -90.5400, 14.6278, -90.5166, 'Bus'),
(1, 'Mixco',   'Cayalá',           14.6022, -90.5750, 14.6115, -90.4800, 'Bus');

-- --- Ubicaciones frecuentes ---
INSERT INTO ubicaciones_frecuentes (usuario_id, nombre, direccion, latitud, longitud, icono) VALUES
(1, 'Mi casa',      'Zona 1, Ciudad de Guatemala',     14.63660000, -90.51330000, 'bi-house-fill'),
(1, 'Trabajo',      'Zona 10, Ciudad de Guatemala',     14.59860000, -90.51180000, 'bi-briefcase-fill'),
(2, 'Universidad',  'USAC, Zona 12',                    14.58410000, -90.55140000, 'bi-book-fill'),
(3, 'Gimnasio',     'Zona 4, 4 Grados Norte',           14.62780000, -90.51660000, 'bi-dpad-fill');

-- ==============================================================
--  VERIFICACIÓN
-- ==============================================================
SELECT 'usuarios' AS tabla, COUNT(*) AS filas FROM usuarios UNION ALL
SELECT 'rutas',           COUNT(*) FROM rutas UNION ALL
SELECT 'paradas',         COUNT(*) FROM paradas UNION ALL
SELECT 'rutas_paradas',   COUNT(*) FROM rutas_paradas UNION ALL
SELECT 'horarios',        COUNT(*) FROM horarios UNION ALL
SELECT 'puntos_seguridad',COUNT(*) FROM puntos_seguridad UNION ALL
SELECT 'reportes',        COUNT(*) FROM reportes UNION ALL
SELECT 'rutas_guardadas', COUNT(*) FROM rutas_guardadas UNION ALL
SELECT 'ubicaciones_frecuentes', COUNT(*) FROM ubicaciones_frecuentes;
