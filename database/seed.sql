-- Datos iniciales opcionales: reseña histórica (tomada del diagnóstico del proyecto).
-- Los voceros pueden editarla o ampliarla desde el sitio.
SET NAMES utf8mb4;

INSERT INTO resena_historica (titulo, contenido, orden, imagen, imagenAlt, imagenPie) VALUES
('Los orígenes (1998)',
 'El Conjunto Residencial General José Antonio Anzoátegui, ubicado en el sector Mesones de Barcelona, estado Anzoátegui, data su construcción desde el año 1998, cuando, a través del Instituto de la Vivienda del Estado Anzoátegui (IVEA, hoy SEVIGEA), el Fondo de Desarrollo Urbano (FONDUR) y las empresas privadas Lomas Verdes, Oriente 2000 y Avigar CA, se ofreció la construcción de aproximadamente 3.400 viviendas.\n\nSin embargo, se presentaron diferentes paralizaciones en la construcción y entrega de los inmuebles.', 1, 'origenes', 'Fotografía histórica en blanco y negro de obreros junto a un galpón y una vía férrea en las Minas de Naricual, 1901', 'Imagen histórica de la región: Minas de Naricual, 1901. No corresponde a la urbanización.'),
('La reactivación y las primeras adjudicaciones (2004–2006)',
 'No es sino hasta el año 2004 cuando el Gobierno Nacional, a través de la Gran Misión Vivienda Venezuela, reinicia la construcción del conjunto, y es para el mes de agosto del año 2006 cuando, después de una larga espera, se inicia la adjudicación de los primeros apartamentos construidos.', 2, 'adjudicaciones', 'Edificios de apartamentos de color amarillo con una bandera de Venezuela al frente', 'Edificios del conjunto residencial.'),
('La urbanización hoy',
 'Desde esa fecha hasta la actualidad se ha culminado la construcción de 32 edificios de 20 apartamentos cada uno, todos adjudicados: algunos cuentan con documentos de propiedad y otros se encuentran en proceso ante el Ministerio de Vivienda y Hábitat, Región Oriental.\n\nTambién se construyeron aproximadamente 130 tetras, que se representan mediante módulos dúplex e individuales (una casa en planta baja y otra en el primer piso). De estos, 100 tetras construidos en su totalidad han sido adjudicados.\n\nActualmente en el urbanismo existe un mínimo de 740 familias, lo que representa un aproximado de 2.140 personas.', 3, 'urbanizacion', 'Vista satelital de la urbanización José Antonio Anzoátegui y sus alrededores', 'Vista satelital de la urbanización. Imagen: Google Maps.');

INSERT INTO infraestructura (nombre, tipo, ubicacion, estado, descripcion) VALUES
('Escuela de la urbanización', 'Escuela', 'Dentro del perímetro de la urbanización', 'Bueno', 'Institución educativa ubicada dentro de la urbanización.'),
('Posta de salud', 'PostaSalud', 'Dentro del perímetro de la urbanización', 'Bueno', 'Brinda atención primaria a los habitantes.');

INSERT INTO organizacion (nombre, tipo, descripcion) VALUES
('Consejo Comunal', 'ConsejoComunal', 'Instancia de organización comunitaria que facilita la gestión de servicios, la planificación local y la articulación con entes públicos.');
