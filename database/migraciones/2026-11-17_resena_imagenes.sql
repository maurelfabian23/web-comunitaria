-- Imágenes en la reseña histórica. Ejecutar UNA sola vez en bases ya instaladas
-- (phpMyAdmin → pestaña SQL). Las instalaciones nuevas ya traen esto en schema.sql y seed.sql.
-- Los archivos están en assets/img/historia/ (<imagen>-800.jpg y <imagen>-1200.jpg).

ALTER TABLE resena_historica
    ADD COLUMN imagen    VARCHAR(80)  NULL COMMENT 'Base del archivo en assets/img/historia/ (sin -800.jpg)' AFTER orden,
    ADD COLUMN imagenAlt VARCHAR(200) NULL AFTER imagen,
    ADD COLUMN imagenPie VARCHAR(200) NULL AFTER imagenAlt;

UPDATE resena_historica SET imagen = 'origenes', imagenAlt = 'Fotografía histórica en blanco y negro de obreros junto a un galpón y una vía férrea en las Minas de Naricual, 1901',
    imagenPie = 'Imagen histórica de la región: Minas de Naricual, 1901. No corresponde a la urbanización.' WHERE titulo LIKE 'Los orígenes%';
UPDATE resena_historica SET imagen = 'adjudicaciones', imagenAlt = 'Edificios de apartamentos de color amarillo con una bandera de Venezuela al frente',
    imagenPie = 'Edificios del conjunto residencial.' WHERE titulo LIKE 'La reactivación%';
UPDATE resena_historica SET imagen = 'urbanizacion', imagenAlt = 'Vista satelital de la urbanización José Antonio Anzoátegui y sus alrededores',
    imagenPie = 'Vista satelital de la urbanización. Imagen: Google Maps.' WHERE titulo = 'La urbanización hoy';
