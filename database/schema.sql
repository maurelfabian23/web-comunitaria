-- ============================================================================
-- Sistema Web Comunitario - Urbanización José Antonio Anzoátegui
-- Esquema de base de datos (MySQL 5.7+ / MariaDB 10.3+)
--
-- HOSTING COMPARTIDO: cree la base de datos desde el panel (cPanel) y luego
-- importe este archivo desde phpMyAdmin, o use install.php.
-- LOCAL: descomente las dos líneas siguientes.
-- ============================================================================
-- CREATE DATABASE IF NOT EXISTS db_comunidad_jaaz CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE db_comunidad_jaaz;

SET NAMES utf8mb4;

-- 1. Usuarios y roles ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    idUsuario          INT AUTO_INCREMENT PRIMARY KEY,
    nombre             VARCHAR(100) NOT NULL,
    cedula             VARCHAR(20)  NOT NULL UNIQUE,
    correo             VARCHAR(100) NOT NULL UNIQUE,
    contrasena         VARCHAR(255) NOT NULL,                 -- password_hash()
    preguntaSeguridad  VARCHAR(150) NOT NULL,
    respuestaSeguridad VARCHAR(255) NOT NULL,                 -- password_hash() de la respuesta normalizada
    rol                ENUM('Administrador','VoceroComunal','Consultor') NOT NULL DEFAULT 'Consultor',
    activo             TINYINT(1)   NOT NULL DEFAULT 1,
    intentosFallidos   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueadoHasta     DATETIME NULL,
    fechaRegistro      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Censo poblacional: una fila por familia ---------------------------------
CREATE TABLE IF NOT EXISTS censo (
    idCenso             INT AUTO_INCREMENT PRIMARY KEY,
    nombreFamilia       VARCHAR(150) NOT NULL,
    tipoVivienda        ENUM('Edificio','Tetra') NOT NULL,
    edificio            VARCHAR(30)  NOT NULL,                -- N.º de edificio o de tetra
    apartamento         VARCHAR(30)  NOT NULL,                -- N.º de apartamento o módulo
    cantidadMiembros    INT NOT NULL DEFAULT 1,
    telefonoContacto    VARCHAR(20)  NULL,
    direccion           VARCHAR(255) NULL,                    -- punto de referencia (opcional)
    situacionDocumental ENUM('ConDocumento','EnProceso','SinInformacion') NOT NULL DEFAULT 'SinInformacion',
    observaciones       TEXT NULL,
    creadoPor           INT NULL,
    fechaRegistro       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fechaActualizacion  TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_censo_vivienda (tipoVivienda, edificio, apartamento),
    CONSTRAINT fk_censo_usuario FOREIGN KEY (creadoPor) REFERENCES usuarios(idUsuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2b. Censo poblacional: personas de cada familia -----------------------------
CREATE TABLE IF NOT EXISTS censo_persona (
    idPersona        INT AUTO_INCREMENT PRIMARY KEY,
    idCenso          INT NOT NULL,
    nombre           VARCHAR(100) NOT NULL,
    cedula           VARCHAR(20)  NULL,
    fechaNacimiento  DATE NOT NULL,
    sexo             ENUM('Femenino','Masculino') NOT NULL,
    parentesco       VARCHAR(40)  NOT NULL,
    condicionEspecial ENUM('Ninguna','Discapacidad','EnfermedadCronica','Otra') NOT NULL DEFAULT 'Ninguna',
    fechaRegistro    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_persona_censo (idCenso),
    CONSTRAINT fk_persona_censo FOREIGN KEY (idCenso) REFERENCES censo(idCenso) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Reseña histórica (secciones ordenables) ----------------------------------
CREATE TABLE IF NOT EXISTS resena_historica (
    idResena         INT AUTO_INCREMENT PRIMARY KEY,
    titulo           VARCHAR(150) NOT NULL,
    contenido        TEXT NOT NULL,
    orden            INT NOT NULL DEFAULT 0,
    imagen           VARCHAR(80)  NULL COMMENT 'Base del archivo en assets/img/historia/ (sin -800.jpg)',
    imagenAlt        VARCHAR(200) NULL,
    imagenPie        VARCHAR(200) NULL,
    creadoPor        INT NULL,
    fechaPublicacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_resena_usuario FOREIGN KEY (creadoPor) REFERENCES usuarios(idUsuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3b. Noticias y comunicados ---------------------------------------------------
CREATE TABLE IF NOT EXISTS noticia (
    idNoticia        INT AUTO_INCREMENT PRIMARY KEY,
    titulo           VARCHAR(150) NOT NULL,
    contenido        TEXT NOT NULL,
    tipo             ENUM('Noticia','Comunicado') NOT NULL DEFAULT 'Noticia',
    creadoPor        INT NULL,
    fechaPublicacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_noticia_fecha (fechaPublicacion),
    CONSTRAINT fk_noticia_usuario FOREIGN KEY (creadoPor) REFERENCES usuarios(idUsuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Infraestructura comunitaria ----------------------------------------------
CREATE TABLE IF NOT EXISTS infraestructura (
    idInfraestructura  INT AUTO_INCREMENT PRIMARY KEY,
    nombre             VARCHAR(150) NOT NULL,
    tipo               ENUM('Edificio','Tetra','Escuela','PostaSalud','AreaVerde','Servicio','Otro') NOT NULL,
    ubicacion          VARCHAR(255) NOT NULL,
    estado             ENUM('Excelente','Bueno','Deteriorado','En Mantenimiento') NOT NULL DEFAULT 'Bueno',
    descripcion        TEXT NULL,
    fechaActualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5a. Organizaciones comunitarias (consejo comunal, comités, etc.) ------------
CREATE TABLE IF NOT EXISTS organizacion (
    idOrganizacion INT AUTO_INCREMENT PRIMARY KEY,
    nombre         VARCHAR(150) NOT NULL,
    tipo           ENUM('ConsejoComunal','ComiteVecinal','Educativa','Salud','Cultural','Deportiva','Otra') NOT NULL,
    responsable    VARCHAR(100) NULL,
    contacto       VARCHAR(50)  NULL,
    descripcion    TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5b. Emprendimientos y comercios locales -------------------------------------
CREATE TABLE IF NOT EXISTS emprendimiento (
    idEmprendimiento INT AUTO_INCREMENT PRIMARY KEY,
    nombreNegocio    VARCHAR(150) NOT NULL,
    propietario      VARCHAR(100) NOT NULL,
    rubro            VARCHAR(100) NOT NULL,
    contacto         VARCHAR(50)  NOT NULL,
    ubicacion        VARCHAR(255) NULL,
    descripcion      TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Documentos administrativos y actas ---------------------------------------
CREATE TABLE IF NOT EXISTS documento_administrativo (
    idDocumento    INT AUTO_INCREMENT PRIMARY KEY,
    titulo         VARCHAR(150) NOT NULL,
    tipoDocumento  VARCHAR(50)  NOT NULL,
    descripcion    VARCHAR(500) NULL,
    archivoRuta    VARCHAR(255) NOT NULL,                     -- nombre interno en storage/uploads/documentos
    nombreOriginal VARCHAR(255) NOT NULL,
    mime           VARCHAR(100) NOT NULL,
    tamano         INT UNSIGNED NOT NULL DEFAULT 0,
    publico        TINYINT(1)   NOT NULL DEFAULT 1,           -- 1 = visible a todos; 0 = solo usuarios registrados
    creadoPor      INT NULL,
    fechaCarga     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_documento_usuario FOREIGN KEY (creadoPor) REFERENCES usuarios(idUsuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6b. Galería multimedia --------------------------------------------------------
CREATE TABLE IF NOT EXISTS multimedia (
    idMultimedia INT AUTO_INCREMENT PRIMARY KEY,
    titulo       VARCHAR(150) NOT NULL,
    descripcion  VARCHAR(500) NULL,
    tipoArchivo  ENUM('Imagen','Video') NOT NULL,
    urlArchivo   VARCHAR(255) NOT NULL,                       -- nombre interno en storage/uploads/multimedia
    mime         VARCHAR(100) NOT NULL,
    tamano       INT UNSIGNED NOT NULL DEFAULT 0,
    creadoPor    INT NULL,
    fechaCarga   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_multimedia_usuario FOREIGN KEY (creadoPor) REFERENCES usuarios(idUsuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Respaldos ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS respaldo (
    idRespaldo   INT AUTO_INCREMENT PRIMARY KEY,
    fecha        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    tipoRespaldo ENUM('Manual','Automatico') NOT NULL DEFAULT 'Automatico',
    estado       ENUM('Exitoso','Fallido') NOT NULL DEFAULT 'Exitoso',
    archivo      VARCHAR(255) NULL,
    tamano       BIGINT UNSIGNED NOT NULL DEFAULT 0,
    mensaje      VARCHAR(255) NULL,
    creadoPor    INT NULL,
    CONSTRAINT fk_respaldo_usuario FOREIGN KEY (creadoPor) REFERENCES usuarios(idUsuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Bitácora de actividad ------------------------------------------------------
CREATE TABLE IF NOT EXISTS bitacora (
    idBitacora BIGINT AUTO_INCREMENT PRIMARY KEY,
    idUsuario  INT NULL,
    accion     VARCHAR(40)  NOT NULL,
    entidad    VARCHAR(50)  NULL,
    idEntidad  INT NULL,
    detalle    VARCHAR(255) NULL,
    ip         VARCHAR(45)  NULL,
    fecha      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_bitacora_fecha (fecha),
    CONSTRAINT fk_bitacora_usuario FOREIGN KEY (idUsuario) REFERENCES usuarios(idUsuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
