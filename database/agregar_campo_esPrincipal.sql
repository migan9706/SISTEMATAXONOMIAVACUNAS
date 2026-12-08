-- Agrega el campo esPrincipal a la tabla taxonomia.
-- Compatible con MySQL y MariaDB. Ejecutar una sola vez en phpMyAdmin (pestaña SQL)
-- con la base de datos sistemataxonomiavacunas seleccionada.
SET NAMES utf8mb4;

-- 1. Campo: 1 = principal, NULL = secundaria
ALTER TABLE `taxonomia`
    ADD COLUMN `esPrincipal` TINYINT(1) NULL DEFAULT NULL
        COMMENT '1 = taxonomia principal (solo una); NULL = secundaria';

-- 2. Índice único: admite varios NULL pero un solo 1 (no puede haber dos principales)
ALTER TABLE `taxonomia`
    ADD UNIQUE INDEX `uq_taxonomia_principal` (`esPrincipal`);

-- 3. Marca como principal la taxonomía más antigua (menor ID)
UPDATE `taxonomia`
SET `esPrincipal` = 1
WHERE `idtaxonomia` = (SELECT id FROM (SELECT MIN(`idtaxonomia`) AS id FROM `taxonomia`) x);
