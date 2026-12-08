-- Actualiza una base de datos existente (si importas scriptBD desde cero, ya está incluido).
-- Se puede ejecutar más de una vez sin perder datos.
SET NAMES utf8mb4;

-- 1. Descripción opcional de las facetas
ALTER TABLE `faceta`
    ADD COLUMN IF NOT EXISTS `DESCRIPCION` TEXT NULL DEFAULT NULL AFTER `NOMBRE_FACETA`;

-- 2. Taxonomía principal: 1 = principal, NULL = secundaria.
--    El índice único admite varios NULL pero un solo 1: no puede haber dos principales.
ALTER TABLE `taxonomia`
    ADD COLUMN IF NOT EXISTS `esPrincipal` TINYINT(1) NULL DEFAULT NULL
        COMMENT '1 = taxonomia principal (solo una); NULL = secundaria' CHECK (`esPrincipal` = 1),
    ADD UNIQUE INDEX IF NOT EXISTS `uq_taxonomia_principal` (`esPrincipal`);

-- Si todavía no hay principal, se marca la más antigua (menor ID)
UPDATE `taxonomia` t
INNER JOIN (SELECT MIN(`idtaxonomia`) AS id, MAX(`esPrincipal`) AS hay FROM `taxonomia`) x
        ON x.id = t.`idtaxonomia`
SET t.`esPrincipal` = 1
WHERE x.hay IS NULL;

-- 3. La base de datos rechaza eliminar la principal, aunque se intente fuera del sistema
DELIMITER $$
CREATE OR REPLACE TRIGGER `taxonomia_proteger_principal` BEFORE DELETE ON `taxonomia`
FOR EACH ROW
BEGIN
  IF OLD.`esPrincipal` = 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La taxonomía principal no se puede eliminar.';
  END IF;
END$$
DELIMITER ;
