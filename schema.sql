-- =====================================================
--  monchomania - Esquema de Base de Datos (MySQL / MariaDB)
--  Importar en phpMyAdmin de Hostinger (pestaña "Importar")
--
--  Credenciales iniciales del Superadministrador:
--     Usuario:  admin
--     Password: admin123   (cámbiala tras el primer acceso)
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `monchomania`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `monchomania`;

-- -----------------------------------------------------
-- 1. Tabla: roles
-- -----------------------------------------------------
DROP TABLE IF EXISTS `permisos_modulos`;
DROP TABLE IF EXISTS `kid_escolar_menores`;
DROP TABLE IF EXISTS `kid_escolar_inscripciones`;
DROP TABLE IF EXISTS `kid_escolar_config`;
DROP TABLE IF EXISTS `notificaciones`;
DROP TABLE IF EXISTS `eventos`;
DROP TABLE IF EXISTS `cumple_comentarios_likes`;
DROP TABLE IF EXISTS `publicaciones_comentarios_likes`;
DROP TABLE IF EXISTS `publicaciones_comentarios`;
DROP TABLE IF EXISTS `publicaciones_likes`;
DROP TABLE IF EXISTS `publicaciones`;
DROP TABLE IF EXISTS `noticias_comentarios_likes`;
DROP TABLE IF EXISTS `noticias_likes`;
DROP TABLE IF EXISTS `noticias_comentarios`;
DROP TABLE IF EXISTS `cumple_comentarios`;
DROP TABLE IF EXISTS `noticias`;
DROP TABLE IF EXISTS `usuarios`;
DROP TABLE IF EXISTS `modulos`;
DROP TABLE IF EXISTS `roles`;

CREATE TABLE `roles` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre_rol` VARCHAR(50)  NOT NULL COMMENT 'superadmin | usuario',
  `creado_en`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_nombre` (`nombre_rol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 2. Tabla: usuarios
-- -----------------------------------------------------
CREATE TABLE `usuarios` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_rol`           INT UNSIGNED NOT NULL DEFAULT 2,
  `usuario`          VARCHAR(50)  NOT NULL COMMENT 'Nombre de usuario para iniciar sesión',
  `nombre`           VARCHAR(80)  NOT NULL,
  `apellidos`        VARCHAR(120) NOT NULL,
  `fecha_nacimiento` DATE         NOT NULL,
  `direccion`        VARCHAR(255) DEFAULT NULL,
  `barrio`           VARCHAR(120) DEFAULT NULL,
  `zona`             ENUM('Urbana','Vereda') NOT NULL DEFAULT 'Urbana',
  `foto`             VARCHAR(255) DEFAULT NULL COMMENT 'Ruta relativa de la imagen de perfil',
  `email`            VARCHAR(160) DEFAULT NULL,
  `password`         VARCHAR(255) NOT NULL COMMENT 'Hash generado con password_hash()',
  `estado`           TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1=Activo, 2=Inactivo',
  `creado_en`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_usuario` (`usuario`),
  UNIQUE KEY `uq_usuarios_email` (`email`),
  KEY `idx_usuarios_rol` (`id_rol`),
  KEY `idx_usuarios_nacimiento` (`fecha_nacimiento`),
  CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`id_rol`)
    REFERENCES `roles` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Kid Escolar: configuración, inscripciones y menores
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `kid_escolar_config` (
  `id`             TINYINT UNSIGNED NOT NULL,
  `texto_informativo` TEXT          NOT NULL,
  `fecha_inicio`   DATE             DEFAULT NULL,
  `fecha_fin`      DATE             DEFAULT NULL,
  `grado_minimo`   TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=Transición, 1-11=grados',
  `grado_maximo`   TINYINT UNSIGNED NOT NULL DEFAULT 11,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kid_escolar_inscripciones` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_usuario`          INT UNSIGNED NOT NULL,
  `documento_identidad` VARCHAR(40)  NOT NULL COMMENT 'Identificación del adulto responsable',
  `es_responsable`      TINYINT(1)   NOT NULL,
  `fecha_creacion`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kid_escolar_inscripciones_usuario` (`id_usuario`),
  CONSTRAINT `fk_kid_escolar_inscripciones_usuario` FOREIGN KEY (`id_usuario`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kid_escolar_menores` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_inscripcion`      INT UNSIGNED NOT NULL,
  `documento_identidad` VARCHAR(40)  NOT NULL COMMENT 'Único para evitar inscribir al mismo menor más de una vez',
  `nombre`              VARCHAR(80)  NOT NULL,
  `apellidos`           VARCHAR(120) NOT NULL,
  `fecha_nacimiento`    DATE         NOT NULL,
  `grado`               TINYINT UNSIGNED NOT NULL COMMENT '0=Transición, 1-11=grados',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kid_escolar_menores_documento` (`documento_identidad`),
  KEY `idx_kid_escolar_menores_inscripcion` (`id_inscripcion`),
  KEY `idx_kid_escolar_menores_grado` (`grado`),
  CONSTRAINT `fk_kid_escolar_menores_inscripcion` FOREIGN KEY (`id_inscripcion`)
    REFERENCES `kid_escolar_inscripciones` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `kid_escolar_config`
  (`id`, `texto_informativo`, `fecha_inicio`, `fecha_fin`, `grado_minimo`, `grado_maximo`)
VALUES
  (1, '', NULL, NULL, 0, 11);

-- -----------------------------------------------------
-- 3. Tabla: modulos
-- -----------------------------------------------------
CREATE TABLE `modulos` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre`        VARCHAR(120) NOT NULL,
  `clave_modulo`  VARCHAR(60)  NOT NULL,
  `descripcion`   VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_modulos_clave` (`clave_modulo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 4. Tabla: permisos_modulos (visibilidad por rol)
-- -----------------------------------------------------
CREATE TABLE `permisos_modulos` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_rol`    INT UNSIGNED NOT NULL,
  `id_modulo` INT UNSIGNED NOT NULL,
  `visible`   TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permisos_rol_modulo` (`id_rol`, `id_modulo`),
  CONSTRAINT `fk_permisos_rol` FOREIGN KEY (`id_rol`)
    REFERENCES `roles` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_permisos_modulo` FOREIGN KEY (`id_modulo`)
    REFERENCES `modulos` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 5. Tabla: cumple_comentarios (saludos de cumpleaños)
-- -----------------------------------------------------
CREATE TABLE `cumple_comentarios` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_usuario_destino` INT UNSIGNED NOT NULL COMMENT 'Persona que cumple años',
  `id_usuario_autor`   INT UNSIGNED NOT NULL COMMENT 'Persona que escribe el saludo',
  `id_comentario_padre` INT UNSIGNED DEFAULT NULL,
  `comentario`         TEXT         NOT NULL,
  `fecha_creacion`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cumple_destino` (`id_usuario_destino`),
  KEY `idx_cumple_padre` (`id_comentario_padre`),
  CONSTRAINT `fk_cumple_destino` FOREIGN KEY (`id_usuario_destino`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_cumple_autor` FOREIGN KEY (`id_usuario_autor`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_cumple_padre` FOREIGN KEY (`id_comentario_padre`)
    REFERENCES `cumple_comentarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 6. Tabla: noticias (publicaciones del superadmin)
-- -----------------------------------------------------
CREATE TABLE `noticias` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo`          VARCHAR(200) NOT NULL,
  `tipo`            ENUM('imagen','video','cancion','frase') NOT NULL DEFAULT 'frase',
  `contenido_texto` TEXT         DEFAULT NULL,
  `url_media`       VARCHAR(500) DEFAULT NULL COMMENT 'Imagen/video/audio subido (nombre de archivo) o enlace externo',
  `id_autor`        INT UNSIGNED NOT NULL,
  `fecha_creacion`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_noticias_autor` (`id_autor`),
  CONSTRAINT `fk_noticias_autor` FOREIGN KEY (`id_autor`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 7. Tabla: noticias_comentarios
-- -----------------------------------------------------
CREATE TABLE `noticias_comentarios` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_noticia`     INT UNSIGNED NOT NULL,
  `id_usuario`     INT UNSIGNED NOT NULL,
  `id_comentario_padre` INT UNSIGNED DEFAULT NULL,
  `comentario`     TEXT         NOT NULL,
  `fecha_creacion` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_nc_noticia` (`id_noticia`),
  KEY `idx_nc_padre` (`id_comentario_padre`),
  CONSTRAINT `fk_nc_noticia` FOREIGN KEY (`id_noticia`)
    REFERENCES `noticias` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_nc_usuario` FOREIGN KEY (`id_usuario`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_nc_padre` FOREIGN KEY (`id_comentario_padre`)
    REFERENCES `noticias_comentarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 7a. Tabla: noticias_comentarios_likes
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `noticias_comentarios_likes` (
  `id_comentario`  INT UNSIGNED NOT NULL,
  `id_usuario`     INT UNSIGNED NOT NULL,
  `fecha_creacion` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_comentario`, `id_usuario`),
  KEY `idx_ncl_usuario` (`id_usuario`),
  CONSTRAINT `fk_ncl_comentario` FOREIGN KEY (`id_comentario`)
    REFERENCES `noticias_comentarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ncl_usuario` FOREIGN KEY (`id_usuario`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 8. Tabla: noticias_likes (un "me gusta" por usuario y noticia)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `noticias_likes` (
  `id_noticia`     INT UNSIGNED NOT NULL,
  `id_usuario`     INT UNSIGNED NOT NULL,
  `fecha_creacion` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_noticia`, `id_usuario`),
  KEY `idx_nl_usuario` (`id_usuario`),
  CONSTRAINT `fk_nl_noticia` FOREIGN KEY (`id_noticia`)
    REFERENCES `noticias` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_nl_usuario` FOREIGN KEY (`id_usuario`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 9. Tabla: eventos (reuniones creadas por el superadmin)
--    Se muestran en el calendario con su propio color.
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `eventos` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo`         VARCHAR(150) NOT NULL,
  `descripcion`    TEXT         DEFAULT NULL,
  `fecha`          DATE         NOT NULL,
  `hora`           TIME         DEFAULT NULL,
  `lugar`          VARCHAR(150) DEFAULT NULL,
  `id_autor`       INT UNSIGNED NOT NULL,
  `fecha_creacion` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_eventos_fecha` (`fecha`),
  CONSTRAINT `fk_eventos_autor` FOREIGN KEY (`id_autor`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 10. Tabla: notificaciones (campanita del menú)
--     Cada usuario ve las suyas y desaparecen al verlas.
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `notificaciones` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_usuario`     INT UNSIGNED NOT NULL COMMENT 'Destinatario',
  `tipo`           VARCHAR(30)  NOT NULL DEFAULT 'general' COMMENT 'noticia | comentario | saludo | evento',
  `mensaje`        VARCHAR(255) NOT NULL,
  `url`            VARCHAR(255) DEFAULT NULL,
  `leida`          TINYINT(1)   NOT NULL DEFAULT 0,
  `fecha_creacion` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_usuario` (`id_usuario`, `leida`),
  CONSTRAINT `fk_notif_usuario` FOREIGN KEY (`id_usuario`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 11. Tabla: publicaciones (estados escritos por los usuarios)
--     Cualquier usuario activo puede publicar y comentar.
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `publicaciones` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_autor`       INT UNSIGNED NOT NULL,
  `contenido`      TEXT         NOT NULL,
  `imagen`         VARCHAR(255) DEFAULT NULL COMMENT 'Nombre del archivo en /uploads/posts',
  `fecha_creacion` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_publicaciones_autor` (`id_autor`),
  KEY `idx_publicaciones_fecha` (`fecha_creacion`),
  CONSTRAINT `fk_publicaciones_autor` FOREIGN KEY (`id_autor`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 12. Tabla: publicaciones_likes (un "me gusta" por usuario)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `publicaciones_likes` (
  `id_publicacion` INT UNSIGNED NOT NULL,
  `id_usuario`     INT UNSIGNED NOT NULL,
  `fecha_creacion` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_publicacion`, `id_usuario`),
  KEY `idx_pl_usuario` (`id_usuario`),
  CONSTRAINT `fk_pl_publicacion` FOREIGN KEY (`id_publicacion`)
    REFERENCES `publicaciones` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_pl_usuario` FOREIGN KEY (`id_usuario`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 13. Tabla: publicaciones_comentarios
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `publicaciones_comentarios` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_publicacion` INT UNSIGNED NOT NULL,
  `id_usuario`     INT UNSIGNED NOT NULL,
  `id_comentario_padre` INT UNSIGNED DEFAULT NULL,
  `comentario`     TEXT         NOT NULL,
  `fecha_creacion` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pc_publicacion` (`id_publicacion`),
  KEY `idx_pc_padre` (`id_comentario_padre`),
  CONSTRAINT `fk_pc_publicacion` FOREIGN KEY (`id_publicacion`)
    REFERENCES `publicaciones` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_pc_usuario` FOREIGN KEY (`id_usuario`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_pc_padre` FOREIGN KEY (`id_comentario_padre`)
    REFERENCES `publicaciones_comentarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 14. Tabla: publicaciones_comentarios_likes
--     Cada comentario también puede recibir "me gusta".
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `publicaciones_comentarios_likes` (
  `id_comentario`  INT UNSIGNED NOT NULL,
  `id_usuario`     INT UNSIGNED NOT NULL,
  `fecha_creacion` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_comentario`, `id_usuario`),
  KEY `idx_pcl_usuario` (`id_usuario`),
  CONSTRAINT `fk_pcl_comentario` FOREIGN KEY (`id_comentario`)
    REFERENCES `publicaciones_comentarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_pcl_usuario` FOREIGN KEY (`id_usuario`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 15. Tabla: cumple_comentarios_likes
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `cumple_comentarios_likes` (
  `id_comentario`  INT UNSIGNED NOT NULL,
  `id_usuario`     INT UNSIGNED NOT NULL,
  `fecha_creacion` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_comentario`, `id_usuario`),
  KEY `idx_ccl_usuario` (`id_usuario`),
  CONSTRAINT `fk_ccl_comentario` FOREIGN KEY (`id_comentario`)
    REFERENCES `cumple_comentarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ccl_usuario` FOREIGN KEY (`id_usuario`)
    REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
--  DATOS INICIALES (Semilla)
-- =====================================================

-- Roles por defecto
INSERT INTO `roles` (`id`, `nombre_rol`) VALUES
  (1, 'superadmin'),
  (2, 'usuario');

-- usuario: admin  |  email: admin@monchomania.com  |  password: admin123
INSERT INTO `usuarios`
  (`id`, `id_rol`, `usuario`, `nombre`, `apellidos`, `fecha_nacimiento`, `direccion`, `barrio`, `zona`, `foto`, `email`, `password`, `estado`)
VALUES
  (1, 1, 'admin', 'Administrador', 'Monchomania', '1990-01-01', 'Sede Principal', 'Centro', 'Urbana', NULL,
   'admin@monchomania.com', '$2y$10$ejgLHPSeRSIAH/84008xMORKGta.wbojecy1nRGW93mOK3jQgRNIK', 1);

-- Módulos base registrados
INSERT INTO `modulos` (`id`, `nombre`, `clave_modulo`, `descripcion`) VALUES
  (1, 'Perfil',                    'perfil',        'Información personal y foto del usuario'),
  (2, 'Calendario de Cumpleaños',  'calendario',    'Calendario interactivo con los cumpleaños de la comunidad'),
  (3, 'Noticias',                  'noticias',      'Publicaciones de la comunidad (imágenes, videos, canciones y frases)'),
  (4, 'Configuración de Módulos',  'configuracion', 'Panel para activar/desactivar módulos'),
  (5, 'Gestión de Usuarios',       'usuarios',      'Administración de los usuarios de la plataforma'),
  (6, 'Publicaciones',             'publicaciones', 'Estados y publicaciones de todos los usuarios');

-- Permisos del Superadministrador (rol 1): todos los módulos visibles
INSERT INTO `permisos_modulos` (`id_rol`, `id_modulo`, `visible`) VALUES
  (1, 1, 1), (1, 2, 1), (1, 3, 1), (1, 4, 1), (1, 5, 1), (1, 6, 1);

-- Permisos del Usuario normal (rol 2): Perfil, Calendario, Noticias y Publicaciones visibles
INSERT INTO `permisos_modulos` (`id_rol`, `id_modulo`, `visible`) VALUES
  (2, 1, 1), (2, 2, 1), (2, 3, 1), (2, 4, 0), (2, 5, 0), (2, 6, 1);

-- Kid Escolar queda oculto para usuarios hasta que el superadministrador lo active.
INSERT INTO `modulos` (`nombre`, `clave_modulo`, `descripcion`) VALUES
  ('Kid Escolar', 'kid-escolar', 'Inscripción de menores a cargo')
ON DUPLICATE KEY UPDATE
  `nombre` = VALUES(`nombre`),
  `descripcion` = VALUES(`descripcion`);

INSERT INTO `permisos_modulos` (`id_rol`, `id_modulo`, `visible`)
SELECT r.`id`, m.`id`, CASE r.`nombre_rol` WHEN 'superadmin' THEN 1 ELSE 0 END
  FROM `roles` r
  CROSS JOIN `modulos` m
 WHERE m.`clave_modulo` = 'kid-escolar'
   AND r.`nombre_rol` IN ('superadmin', 'usuario')
   AND NOT EXISTS (
     SELECT 1
       FROM `permisos_modulos` pm
      WHERE pm.`id_rol` = r.`id`
        AND pm.`id_modulo` = m.`id`
   );

SET FOREIGN_KEY_CHECKS = 1;
