-- Jerarquía de términos: cada término puede tener un término padre de la misma faceta.
-- NULL = término principal (raíz) de la faceta.
ALTER TABLE `termino`
    ADD COLUMN IF NOT EXISTS `termino_idtermino` INT(11) NULL DEFAULT NULL AFTER `faceta_idfaceta`,
    ADD INDEX IF NOT EXISTS `fk_termino_termino_idx` (`termino_idtermino`);

ALTER TABLE `termino`
    ADD CONSTRAINT `fk_termino_termino`
    FOREIGN KEY IF NOT EXISTS (`termino_idtermino`) REFERENCES `termino` (`idtermino`)
    ON DELETE NO ACTION ON UPDATE NO ACTION;
