-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 08-12-2026 a las 07:09:44
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

create database sistemataxonomiavacunas;
use sistemataxonomiavacunas;


SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sistemataxonomiavacunas`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `faceta`
--

CREATE TABLE `faceta` (
  `idfaceta` int(11) NOT NULL,
  `NOMBRE_FACETA` varchar(255) NOT NULL,
  `DESCRIPCION` text DEFAULT NULL,
  `taxonomia_idtaxonomia` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `faceta`
--

INSERT INTO `faceta` (`idfaceta`, `NOMBRE_FACETA`, `taxonomia_idtaxonomia`) VALUES
(1, 'Patologías', 1),
(2, 'Tipos biológicos', 1),
(3, 'Fabricantes', 1),
(4, 'Valencias', 1),
(5, 'Destinos', 1),
(6, 'Adyuvantes', 1),
(7, 'Excipientes', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `objeto`
--

CREATE TABLE `objeto` (
  `idobjeto` int(11) NOT NULL,
  `NOMBRE_OBJETO` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `objeto`
--

INSERT INTO `objeto` (`idobjeto`, `NOMBRE_OBJETO`, `descripcion`) VALUES
(1, 'VACUNA BCG (LIOFILIZADA)', 'Vacuna liofilizada de bacilos vivos atenuados de Mycobacterium bovis (bacilo de Calmette-Guérin), que se reconstituye antes de aplicarse por vía intradérmica. Protege sobre todo contra las formas graves de tuberculosis infantil (meníngea y miliar) y también contra la lepra. Según la nota de posición de la OMS (2018), en países con alta incidencia de tuberculosis o lepra se aplica una dosis única al nacer o lo antes posible, de preferencia junto con la dosis neonatal de hepatitis B. La OMS no recomienda revacunar, y la ausencia de cicatriz no indica falta de protección.'),
(2, 'INFANRIX HEXA', 'Vacuna hexavalente de GSK contra difteria, tétanos, tos ferina acelular, hepatitis B, poliomielitis (virus inactivados) e Haemophilus influenzae tipo b. Se aplica por vía intramuscular a lactantes; el componente Hib es liofilizado y se mezcla con la suspensión antes de inyectarse. La OMS recomienda una serie primaria de tres dosis desde las 6 semanas de edad y un refuerzo en el segundo año de vida; las vacunas hexavalentes permiten cubrir en una sola inyección la serie de DTP, hepatitis B, Hib y polio inactivada.'),
(3, 'ADACELBOOST', 'Vacuna de refuerzo Tdap de Sanofi con dosis reducidas de toxoide diftérico y antígenos de tos ferina acelular, además de toxoide tetánico. Se usa como refuerzo en adolescentes y adultos, incluidas embarazadas para proteger al recién nacido contra la tos ferina. La OMS recomienda una serie primaria de tres dosis de vacuna con DTP desde las 6 semanas de edad (a las 10-14 y 14-18 semanas las siguientes) y un refuerzo de preferencia en el segundo año de vida. Vacunar a embarazadas protege a los lactantes aún demasiado pequeños para vacunarse.'),
(4, 'VACUNA CONTRA SARAMPIÓN Y RUBÉOLA', 'Vacuna doble viral (SR) de virus vivos atenuados contra sarampión y rubéola, de aplicación subcutánea. Se usa en esquemas rutinarios, campañas de seguimiento y en adolescentes y adultos susceptibles. La OMS recomienda que todos los países incluyan dos dosis de vacuna con componente contra sarampión en el esquema rutinario y alcancen al menos 95 % de cobertura con ambas. El componente de rubéola previene el síndrome de rubéola congénita, causado por la infección durante el embarazo.'),
(5, 'PRIORIX', 'Vacuna triple viral (SRP) de GSK con virus vivos atenuados de sarampión (cepa Schwarz), parotiditis (cepa RIT 4385, derivada de Jeryl Lynn) y rubéola (cepa Wistar RA 27/3). Se aplica desde los 12 meses en dos dosis. La OMS recomienda que todos los países incluyan dos dosis de vacuna con componente contra sarampión en el esquema rutinario y alcancen al menos 95 % de cobertura con ambas; la parotiditis se aplica con el mismo esquema (nota de posición de la OMS sobre parotiditis, 2024). El componente de rubéola previene el síndrome de rubéola congénita.'),
(6, 'ROTARIX', 'Vacuna oral monovalente de GSK con rotavirus humano vivo atenuado (cepa RIX4414, G1P[8]). Esquema de dos dosis en lactantes, la primera desde las 6 semanas de edad; protege contra la gastroenteritis grave por rotavirus. La OMS recomienda incluir la vacuna contra rotavirus en todos los programas nacionales y dar la primera dosis lo antes posible después de las 6 semanas de edad (nota de posición 2021). Las vacunas orales precalificadas por la OMS se consideran muy eficaces contra la gastroenteritis grave.'),
(7, 'VAQTA', 'Vacuna inactivada y adsorbida contra la hepatitis A de MSD, con virus cultivados en células y adsorbidos en aluminio. Tiene presentaciones pediátrica (desde 12 meses) y de adulto, con dos dosis separadas de 6 a 18 meses. La OMS (nota de posición 2022) considera que las vacunas contra hepatitis A son seguras, muy eficaces y dan protección prolongada. Las inactivadas se autorizan desde los 12 meses de edad, por vía intramuscular, en esquema de dos dosis; varios países usan una sola dosis pediátrica (uso fuera de etiqueta).'),
(8, 'TOXOIDES TETÁNICO Y DIFTÉRICO (TD)', 'Vacuna de toxoides tetánico y diftérico adsorbidos con dosis reducida de toxoide diftérico (Td). Se usa para refuerzos cada 10 años, en el manejo de heridas con riesgo de tétanos y en embarazadas para prevenir el tétanos neonatal. La OMS (notas de posición sobre tétanos y difteria, 2017) recomienda completar seis dosis de vacunas con toxoide tetánico y diftérico a lo largo de la infancia y adolescencia. Las formulaciones Td llevan menos toxoide diftérico y se usan para refuerzos en niños mayores, adolescentes, adultos y embarazadas.'),
(9, 'CERVARIX', 'Vacuna bivalente de GSK contra los tipos 16 y 18 del virus del papiloma humano (responsables de cerca del 70 % de los cánceres cervicouterinos), formulada con el adyuvante AS04. Previene lesiones precancerosas y cáncer de cuello uterino. La OMS (nota de posición, diciembre de 2022) recomienda una o dos dosis para niñas de 9 a 14 años y de 15 a 20 años, dos dosis con 6 meses de intervalo a partir de los 21 años, y al menos dos (idealmente tres) en personas inmunocomprometidas. La vacunación es un pilar de la estrategia mundial para eliminar el cáncer cervicouterino.'),
(10, 'H-B-VAX II', 'Vacuna recombinante contra la hepatitis B de MSD, elaborada con antígeno de superficie (HBsAg) producido en levadura y adsorbido en aluminio. Se aplica por vía intramuscular en presentaciones pediátrica y de adulto. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(11, 'AVAXIM', 'Vacuna inactivada y adsorbida contra la hepatitis A de Sanofi (cepa GBM). Existen presentaciones pediátrica (Avaxim 80) y de adulto (Avaxim 160); se aplica por vía intramuscular con un refuerzo para protección prolongada. La OMS (nota de posición 2022) considera que las vacunas contra hepatitis A son seguras, muy eficaces y dan protección prolongada. Las inactivadas se autorizan desde los 12 meses de edad, por vía intramuscular, en esquema de dos dosis; varios países usan una sola dosis pediátrica (uso fuera de etiqueta).'),
(12, 'HAVRIX', 'Vacuna inactivada y adsorbida contra la hepatitis A de GSK (cepa HM175). Presentaciones pediátrica (720 U) y de adulto (1440 U), con dos dosis separadas de 6 a 12 meses. La OMS (nota de posición 2022) considera que las vacunas contra hepatitis A son seguras, muy eficaces y dan protección prolongada. Las inactivadas se autorizan desde los 12 meses de edad, por vía intramuscular, en esquema de dos dosis; varios países usan una sola dosis pediátrica (uso fuera de etiqueta).'),
(13, 'ENGERIX-B', 'Vacuna recombinante contra la hepatitis B de GSK, con HBsAg producido en levadura y adsorbido en aluminio. Presentaciones pediátrica (10 µg) y de adulto (20 µg); esquema habitual de tres dosis. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(14, 'HEXACIMA', 'Vacuna hexavalente de Sanofi contra difteria, tétanos, tos ferina acelular, hepatitis B, poliomielitis inactivada e Haemophilus influenzae tipo b. A diferencia de otras hexavalentes, viene completamente líquida y lista para usar; se aplica por vía intramuscular a lactantes. La OMS recomienda una serie primaria de tres dosis desde las 6 semanas de edad y un refuerzo en el segundo año de vida; las vacunas hexavalentes permiten cubrir en una sola inyección la serie de DTP, hepatitis B, Hib y polio inactivada.'),
(15, 'VACUNA ADSORBIDA ANTIDIFTÉRICA, ANTITETÁNICA Y CONTRA LA TOSFERINA', 'Vacuna DPT de células enteras: toxoides diftérico y tetánico más Bordetella pertussis inactivada, adsorbidos en aluminio. Se usa en la serie primaria infantil y en refuerzos en menores de 7 años. La OMS recomienda una serie primaria de tres dosis de vacuna con DTP desde las 6 semanas de edad (a las 10-14 y 14-18 semanas las siguientes) y un refuerzo de preferencia en el segundo año de vida. Vacunar a embarazadas protege a los lactantes aún demasiado pequeños para vacunarse.'),
(16, 'PREVENAR 13V', 'Vacuna neumocócica conjugada 13-valente de Pfizer (serotipos 1, 3, 4, 5, 6A, 6B, 7F, 9V, 14, 18C, 19A, 19F y 23F) conjugados con la proteína CRM197. Se usa en lactantes, niños y adultos. La OMS (nota de posición 2019) recomienda las vacunas neumocócicas conjugadas en menores de 5 años con esquema de tres dosis primarias (3p+0) o dos dosis más un refuerzo entre los 9 y 18 meses (2p+1). Previenen meningitis, septicemia y neumonía, y también sinusitis y otitis media por Streptococcus pneumoniae.'),
(17, 'VARILRIX', 'Vacuna de virus vivos atenuados contra la varicela de GSK (cepa Oka). Se aplica por vía subcutánea desde los 9-12 meses; se recomiendan dos dosis. La posición de la OMS sobre vacunas contra la varicela se recoge en su nota de posición de junio de 2014, que revisa su seguridad, eficacia, duración de la protección y costo-efectividad. Es una vacuna de virus vivos, por lo que está contraindicada en embarazo e inmunodeficiencia grave.'),
(18, 'SYNFLORIX', 'Vacuna neumocócica conjugada 10-valente de GSK (serotipos 1, 4, 5, 6B, 7F, 9V, 14, 18C, 19F y 23F). Usa como portadores la proteína D de Haemophilus influenzae no tipificable y los toxoides tetánico y diftérico; precalificada por la OMS. La OMS (nota de posición 2019) recomienda las vacunas neumocócicas conjugadas en menores de 5 años con esquema de tres dosis primarias (3p+0) o dos dosis más un refuerzo entre los 9 y 18 meses (2p+1). Previenen meningitis, septicemia y neumonía, y también sinusitis y otitis media por Streptococcus pneumoniae.'),
(19, 'FLUARIX', 'Vacuna inactivada de virus fraccionados contra la influenza estacional de GSK (versión tetravalente: Fluarix Tetra). Se aplica por vía intramuscular desde los 6 meses de edad. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(20, 'VAXIGRIP', 'Vacuna inactivada trivalente de virus fraccionados contra la influenza estacional de Sanofi, cultivada en huevo embrionado. Se aplica por vía intramuscular o subcutánea profunda desde los 6 meses. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(21, 'GARDASIL', 'Vacuna tetravalente de MSD contra el virus del papiloma humano tipos 6, 11, 16 y 18, con partículas similares a virus (VLP) producidas en levadura. Previene cáncer cervicouterino, vulvar, vaginal y anal, lesiones precancerosas y verrugas genitales. La OMS (nota de posición, diciembre de 2022) recomienda una o dos dosis para niñas de 9 a 14 años y de 15 a 20 años, dos dosis con 6 meses de intervalo a partir de los 21 años, y al menos dos (idealmente tres) en personas inmunocomprometidas. La vacunación es un pilar de la estrategia mundial para eliminar el cáncer cervicouterino.'),
(22, 'VARIVAX III', 'Vacuna de virus vivos atenuados contra la varicela de MSD (cepa Oka/Merck). Se aplica desde los 12 meses por vía subcutánea o intramuscular, en dos dosis. La posición de la OMS sobre vacunas contra la varicela se recoge en su nota de posición de junio de 2014, que revisa su seguridad, eficacia, duración de la protección y costo-efectividad. Es una vacuna de virus vivos, por lo que está contraindicada en embarazo e inmunodeficiencia grave.'),
(23, 'BOOSTRIX', 'Vacuna de refuerzo Tdap de GSK contra difteria, tétanos y tos ferina acelular con carga antigénica reducida. Indicada desde los 4 años como refuerzo, incluidas embarazadas para proteger al recién nacido. La OMS recomienda una serie primaria de tres dosis de vacuna con DTP desde las 6 semanas de edad (a las 10-14 y 14-18 semanas las siguientes) y un refuerzo de preferencia en el segundo año de vida. Vacunar a embarazadas protege a los lactantes aún demasiado pequeños para vacunarse.'),
(24, 'M-M-R II', 'Vacuna triple viral (SRP) de MSD con virus vivos atenuados de sarampión (cepa Enders-Edmonston), parotiditis (cepa Jeryl Lynn) y rubéola (cepa Wistar RA 27/3). Se aplica desde los 12 meses en dos dosis. La OMS recomienda que todos los países incluyan dos dosis de vacuna con componente contra sarampión en el esquema rutinario y alcancen al menos 95 % de cobertura con ambas; la parotiditis se aplica con el mismo esquema (nota de posición de la OMS sobre parotiditis, 2024). El componente de rubéola previene el síndrome de rubéola congénita.'),
(25, 'ROTATEQ', 'Vacuna oral pentavalente de MSD con rotavirus vivos reasortantes humano-bovinos (G1, G2, G3, G4 y P1A[8]). Esquema de tres dosis en lactantes desde las 6 semanas de edad. La OMS recomienda incluir la vacuna contra rotavirus en todos los programas nacionales y dar la primera dosis lo antes posible después de las 6 semanas de edad (nota de posición 2021). Las vacunas orales precalificadas por la OMS se consideran muy eficaces contra la gastroenteritis grave.'),
(26, 'VAXIGRIP TETRA', 'Vacuna inactivada tetravalente de virus fraccionados contra la influenza de Sanofi (dos cepas A y dos B). Se aplica desde los 6 meses, incluidas embarazadas. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(27, 'FLUZONE HIGH-DOSE QUADRIVALENT', 'Vacuna inactivada tetravalente de alta dosis de Sanofi, con cuatro veces más hemaglutinina por cepa (60 µg) que la dosis estándar. Indicada en adultos de 65 años o más para mejorar la respuesta inmune en esta edad. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(28, 'GARDASIL 9', 'Vacuna nonavalente de MSD contra el virus del papiloma humano tipos 6, 11, 16, 18, 31, 33, 45, 52 y 58. Cubre cerca del 90 % de los tipos que causan cáncer cervicouterino y previene también otros cánceres anogenitales y verrugas genitales. La OMS (nota de posición, diciembre de 2022) recomienda una o dos dosis para niñas de 9 a 14 años y de 15 a 20 años, dos dosis con 6 meses de intervalo a partir de los 21 años, y al menos dos (idealmente tres) en personas inmunocomprometidas. La vacunación es un pilar de la estrategia mundial para eliminar el cáncer cervicouterino.'),
(29, 'ABRYSVO', 'Vacuna bivalente de Pfizer contra el virus sincitial respiratorio (proteína F en conformación de prefusión de los subgrupos A y B, RSVpreF), sin adyuvante. Se aplica a embarazadas para proteger al recién nacido por transferencia de anticuerpos, y a adultos mayores. En su nota de posición de mayo de 2025, la OMS recomienda, para países que opten por la vacunación materna, una dosis única de vacuna RSVpreF en el tercer trimestre (≥28 semanas de gestación). En marzo de 2025 la OMS precalificó la primera vacuna materna contra VSR.'),
(30, 'AREXVY', 'Vacuna recombinante de GSK contra el virus sincitial respiratorio (proteína F de prefusión del subgrupo A con adyuvante AS01E). Dosis única intramuscular para adultos de 60 años o más y adultos con riesgo de enfermedad grave. El VSR es una causa principal de infecciones respiratorias bajas. En su nota de posición de 2025 sobre protección de lactantes, la OMS indicó que emitiría por separado las recomendaciones para adultos mayores.'),
(31, 'COMIRNATY', 'Vacuna de ARN mensajero de Pfizer-BioNTech contra COVID-19, en nanopartículas lipídicas, que codifica la proteína espiga (S) del SARS-CoV-2. Se actualiza periódicamente para las variantes circulantes. Fue la primera vacuna contra COVID-19 con EUL de la OMS (31 de diciembre de 2020). Cuenta con Autorización para Uso en Emergencias (EUL) de la OMS, requisito para su suministro por el mecanismo COVAX.'),
(32, 'SPIKEVAX', 'Vacuna de ARN mensajero de Moderna contra COVID-19, en nanopartículas lipídicas, que codifica la proteína espiga (S) del SARS-CoV-2. Se actualiza periódicamente para las variantes circulantes. Cuenta con Autorización para Uso en Emergencias (EUL) de la OMS, requisito para su suministro por el mecanismo COVAX.'),
(33, 'TUVAX', 'Vacuna BCG de bacilos vivos atenuados contra las formas graves de tuberculosis, de aplicación intradérmica. Según la nota de posición de la OMS (2018), en países con alta incidencia de tuberculosis o lepra se aplica una dosis única al nacer o lo antes posible, de preferencia junto con la dosis neonatal de hepatitis B. La OMS no recomienda revacunar, y la ausencia de cicatriz no indica falta de protección.'),
(34, 'VACUNA BCG', 'Vacuna de bacilos vivos atenuados de Mycobacterium bovis (bacilo de Calmette-Guérin), de aplicación intradérmica. Protege sobre todo contra las formas graves de tuberculosis infantil (meníngea y miliar) y contra la lepra. Según la nota de posición de la OMS (2018), en países con alta incidencia de tuberculosis o lepra se aplica una dosis única al nacer o lo antes posible, de preferencia junto con la dosis neonatal de hepatitis B. La OMS no recomienda revacunar, y la ausencia de cicatriz no indica falta de protección.'),
(35, 'B-VAXIN', 'Vacuna recombinante contra la hepatitis B basada en el antígeno de superficie (HBsAg), de aplicación intramuscular. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(36, 'BRECO-VAC', 'Vacuna recombinante contra la hepatitis B basada en el antígeno de superficie (HBsAg), de aplicación intramuscular. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(37, 'EUVAX-B', 'Vacuna recombinante contra la hepatitis B de LG Chem (Corea del Sur), con HBsAg producido en levadura. Precalificada por la OMS y usada ampliamente en programas nacionales. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(38, 'HEBERBIOVAC HB', 'Vacuna recombinante contra la hepatitis B del Centro de Ingeniería Genética y Biotecnología (CIGB, Cuba), con HBsAg producido en la levadura Pichia pastoris. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(39, 'HEPATIVAX', 'Vacuna recombinante contra la hepatitis B basada en el antígeno de superficie (HBsAg), de aplicación intramuscular. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(40, 'HEPAVAX GENE', 'Vacuna recombinante contra la hepatitis B (Berna Biotech/Crucell), con HBsAg producido en la levadura Hansenula polymorpha. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(41, 'PROBIVAC-B', 'Vacuna recombinante contra la hepatitis B producida por Probiomed (México), con HBsAg obtenido por ADN recombinante. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(42, 'SHANVAC-B', 'Vacuna recombinante contra la hepatitis B de Shantha Biotechnics (India), con HBsAg producido en levadura. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(43, 'VACUNA ANTIHEPATITIS B RECOMBINANTE', 'Vacuna recombinante contra la hepatitis B elaborada con HBsAg obtenido por ADN recombinante y adsorbido en aluminio. Se aplica por vía intramuscular desde el nacimiento. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(44, 'VACUNA RECOMBINANTE CONTRA LA HEPATITIS B', 'Vacuna recombinante contra la hepatitis B elaborada con HBsAg obtenido por ADN recombinante y adsorbido en aluminio. Se aplica por vía intramuscular. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(45, 'VIRALINTE', 'Vacuna recombinante contra la hepatitis B basada en el antígeno de superficie (HBsAg), de aplicación intramuscular. La OMS (nota de posición 2017) recomienda que todo recién nacido reciba la primera dosis en las primeras 24 horas de vida y que se completen dos o tres dosis más. También recomienda vacunar al personal de salud. Las vacunas más usadas son recombinantes producidas en levadura.'),
(46, 'DIPERTIX', 'Vacuna combinada contra difteria, tos ferina y tétanos (DPT), de aplicación intramuscular en la serie infantil. La OMS recomienda una serie primaria de tres dosis de vacuna con DTP desde las 6 semanas de edad (a las 10-14 y 14-18 semanas las siguientes) y un refuerzo de preferencia en el segundo año de vida. Vacunar a embarazadas protege a los lactantes aún demasiado pequeños para vacunarse.'),
(47, 'PREVENAR', 'Vacuna neumocócica conjugada 7-valente (Wyeth/Pfizer; serotipos 4, 6B, 9V, 14, 18C, 19F y 23F) conjugados con CRM197. Fue la primera vacuna neumocócica conjugada y la sustituyó Prevenar 13. La OMS (nota de posición 2019) recomienda las vacunas neumocócicas conjugadas en menores de 5 años con esquema de tres dosis primarias (3p+0) o dos dosis más un refuerzo entre los 9 y 18 meses (2p+1). Previenen meningitis, septicemia y neumonía, y también sinusitis y otitis media por Streptococcus pneumoniae.'),
(48, 'MORUPAR', 'Vacuna triple viral (SRP) de virus vivos atenuados contra sarampión, parotiditis y rubéola, fabricada por Chiron (Italia). La OMS recomienda que todos los países incluyan dos dosis de vacuna con componente contra sarampión en el esquema rutinario y alcancen al menos 95 % de cobertura con ambas; la parotiditis se aplica con el mismo esquema (nota de posición de la OMS sobre parotiditis, 2024). El componente de rubéola previene el síndrome de rubéola congénita.'),
(49, 'TREVAC', 'Vacuna triple viral (SRP) de virus vivos atenuados contra sarampión, parotiditis y rubéola. La OMS recomienda que todos los países incluyan dos dosis de vacuna con componente contra sarampión en el esquema rutinario y alcancen al menos 95 % de cobertura con ambas; la parotiditis se aplica con el mismo esquema (nota de posición de la OMS sobre parotiditis, 2024). El componente de rubéola previene el síndrome de rubéola congénita.'),
(50, 'TRIMOVAX MERIEUX', 'Vacuna triple viral (SRP) de Pasteur Mérieux (hoy Sanofi) con virus vivos atenuados de sarampión (cepa Schwarz), parotiditis (cepa Urabe AM9) y rubéola (cepa Wistar RA 27/3). La OMS recomienda que todos los países incluyan dos dosis de vacuna con componente contra sarampión en el esquema rutinario y alcancen al menos 95 % de cobertura con ambas; la parotiditis se aplica con el mismo esquema (nota de posición de la OMS sobre parotiditis, 2024). El componente de rubéola previene el síndrome de rubéola congénita.'),
(51, 'VACUNA CONTRA EL SARAMPIÓN, PAROTIDITIS Y RUBÉOLA', 'Vacuna triple viral (SRP) de virus vivos atenuados contra sarampión, parotiditis y rubéola, de aplicación subcutánea. En México se aplica al año y a los 18 meses. La OMS recomienda que todos los países incluyan dos dosis de vacuna con componente contra sarampión en el esquema rutinario y alcancen al menos 95 % de cobertura con ambas; la parotiditis se aplica con el mismo esquema (nota de posición de la OMS sobre parotiditis, 2024). El componente de rubéola previene el síndrome de rubéola congénita.'),
(52, 'VACUNA TRIPLE VIRAL', 'Vacuna triple viral (SRP) de virus vivos atenuados contra sarampión, parotiditis y rubéola, de aplicación subcutánea. La OMS recomienda que todos los países incluyan dos dosis de vacuna con componente contra sarampión en el esquema rutinario y alcancen al menos 95 % de cobertura con ambas; la parotiditis se aplica con el mismo esquema (nota de posición de la OMS sobre parotiditis, 2024). El componente de rubéola previene el síndrome de rubéola congénita.'),
(53, 'NOTHAV', 'Vacuna inactivada contra la hepatitis A. La OMS (nota de posición 2022) considera que las vacunas contra hepatitis A son seguras, muy eficaces y dan protección prolongada. Las inactivadas se autorizan desde los 12 meses de edad, por vía intramuscular, en esquema de dos dosis; varios países usan una sola dosis pediátrica (uso fuera de etiqueta).'),
(54, 'SKYVARICELLA INJ.', 'Vacuna de virus vivos atenuados contra la varicela de SK bioscience (Corea del Sur), con la cepa MAV/06. Se aplica por vía subcutánea desde los 12 meses. La posición de la OMS sobre vacunas contra la varicela se recoge en su nota de posición de junio de 2014, que revisa su seguridad, eficacia, duración de la protección y costo-efectividad. Es una vacuna de virus vivos, por lo que está contraindicada en embarazo e inmunodeficiencia grave.'),
(55, 'AGRIPPAL S1', 'Vacuna inactivada de subunidades (antígenos de superficie hemaglutinina y neuraminidasa) contra la influenza estacional, de Novartis/Seqirus. Se aplica por vía intramuscular. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(56, 'FLUAD', 'Vacuna inactivada contra la influenza con adyuvante MF59 (Seqirus), diseñada para reforzar la respuesta inmune en adultos de 65 años o más. Existe versión trivalente y tetravalente. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(57, 'FLUSHIELD', 'Vacuna inactivada de virus fraccionados contra la influenza estacional (Wyeth). Se aplica por vía intramuscular. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(58, 'FLUVACSIN-SV', 'Vacuna inactivada de virus fraccionados contra la influenza estacional. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(59, 'FLUVIRENE', 'Vacuna inactivada contra la influenza estacional. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(60, 'FLUVIRIN', 'Vacuna inactivada de subunidades (antígenos de superficie) contra la influenza estacional (Chiron/Seqirus). Se aplica por vía intramuscular desde los 4 años. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(61, 'FLUZACTAL TETRA', 'Vacuna inactivada tetravalente contra la influenza estacional (dos cepas A y dos B). La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(62, 'FLUZONE', 'Vacuna inactivada de virus fraccionados contra la influenza estacional de Sanofi. Se aplica por vía intramuscular. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(63, 'FLUZONE QUADRIVALENT', 'Vacuna inactivada tetravalente de virus fraccionados contra la influenza de Sanofi (dos cepas A y dos B). Se aplica desde los 6 meses de edad. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(64, 'INFLEXAL V', 'Vacuna inactivada contra la influenza con tecnología de virosomas (Berna Biotech/Crucell): los antígenos de superficie van en vesículas lipídicas que mejoran la respuesta inmune sin adyuvantes de aluminio. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(65, 'MEXINVAC', 'Vacuna antigripal inactivada producida en México por BIRMEX en colaboración con Sanofi. Es la vacuna que se aplica gratuitamente en el sector público mexicano desde la temporada 2024-2025. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(66, 'OLLINFLU', 'Vacuna inactivada contra la influenza estacional. La OMS (nota de posición, mayo de 2022) aconseja priorizar a personal de salud, personas con comorbilidades, adultos mayores y embarazadas, y considera a los niños de 6 a 59 meses un grupo de riesgo. La composición de la vacuna se actualiza cada temporada según las cepas que recomienda la OMS, por lo que se aplica cada año.'),
(67, 'ABDALA', 'Vacuna cubana de subunidad proteica contra COVID-19, basada en el dominio de unión al receptor (RBD) de la proteína S producido en levadura, desarrollada por el CIGB. Esquema de tres dosis intramusculares; autorizada en Cuba, México y otros países. No figura en la lista de Autorización para Uso en Emergencias (EUL) de la OMS; su uso se basa en autorizaciones nacionales.'),
(68, 'AD26.COV2-S (JANSSEN)', 'Vacuna de Janssen (Johnson & Johnson) contra COVID-19 con vector de adenovirus humano tipo 26 no replicativo que codifica la proteína S. Esquema original de una sola dosis intramuscular. Cuenta con Autorización para Uso en Emergencias (EUL) de la OMS, requisito para su suministro por el mecanismo COVAX.'),
(69, 'CONVIDECIA', 'Vacuna de CanSino Biologics (China) contra COVID-19 con vector de adenovirus humano tipo 5 no replicativo. Esquema de una sola dosis intramuscular; usada en México. Cuenta con Autorización para Uso en Emergencias (EUL) de la OMS, requisito para su suministro por el mecanismo COVAX.'),
(70, 'CORONAVAC', 'Vacuna de Sinovac (China) contra COVID-19 de virus SARS-CoV-2 completo inactivado, cultivado en células Vero y con adyuvante de aluminio. Esquema de dos dosis. Obtuvo EUL de la OMS el 1 de junio de 2021. Cuenta con Autorización para Uso en Emergencias (EUL) de la OMS, requisito para su suministro por el mecanismo COVAX.'),
(71, 'COVAXIN', 'Vacuna de Bharat Biotech (India) contra COVID-19 de virus SARS-CoV-2 completo inactivado. Esquema de dos dosis; recibió EUL de la OMS el 3 de noviembre de 2021 con 78 % de eficacia contra COVID-19 de cualquier gravedad. Cuenta con Autorización para Uso en Emergencias (EUL) de la OMS, requisito para su suministro por el mecanismo COVAX.'),
(72, 'COVISHIELD', 'Versión de la vacuna de Oxford-AstraZeneca contra COVID-19 (vector de adenovirus de chimpancé ChAdOx1 no replicativo) fabricada por el Serum Institute of India. Esquema de dos dosis; recibió EUL de la OMS el 15 de febrero de 2021. Cuenta con Autorización para Uso en Emergencias (EUL) de la OMS, requisito para su suministro por el mecanismo COVAX.'),
(73, 'GAM-COVID-VAC (SPUTNIK V)', 'Vacuna del Centro Gamaleya (Rusia) contra COVID-19 con dos vectores adenovirales humanos distintos: Ad26 en la primera dosis y Ad5 en la segunda, para evitar inmunidad contra el vector. Su evaluación para EUL de la OMS no concluyó. No figura en la lista de Autorización para Uso en Emergencias (EUL) de la OMS; su uso se basa en autorizaciones nacionales.'),
(74, 'PATRIA VACUNA COVID-19', 'Vacuna mexicana contra COVID-19 desarrollada por Avimex con apoyo del CONAHCYT, basada en un vector del virus de la enfermedad de Newcastle que expresa la proteína S estabilizada (HexaPro). Se ha estudiado como dosis de refuerzo intramuscular. No figura en la lista de Autorización para Uso en Emergencias (EUL) de la OMS; su uso se basa en autorizaciones nacionales.'),
(75, 'Pfizer BioNTech COVID-19 Vaccine (Formulación PBS)', 'Formulación original de la vacuna de ARNm de Pfizer-BioNTech contra COVID-19, con amortiguador fosfato (PBS); viales de tapa morada que requieren dilución con solución salina antes de aplicarse. Cuenta con Autorización para Uso en Emergencias (EUL) de la OMS, requisito para su suministro por el mecanismo COVAX.'),
(76, 'Pfizer BioNTech COVID-19 Vaccine (Formulación TRIS/sacarosa)', 'Formulación de la vacuna de ARNm de Pfizer-BioNTech contra COVID-19 con amortiguador TRIS y sacarosa, con mayor estabilidad en refrigeración. Hay presentaciones para adultos (lista para usar) y pediátricas. Cuenta con Autorización para Uso en Emergencias (EUL) de la OMS, requisito para su suministro por el mecanismo COVAX.'),
(77, 'SOBERANA 02', 'Vacuna cubana conjugada contra COVID-19 del Instituto Finlay de Vacunas: dominio RBD de la proteína S unido químicamente a toxoide tetánico. Se aplica en dos dosis, seguidas de Soberana Plus. No figura en la lista de Autorización para Uso en Emergencias (EUL) de la OMS; su uso se basa en autorizaciones nacionales.'),
(78, 'SOBERANA PLUS', 'Vacuna cubana de subunidad (dímero de RBD) del Instituto Finlay, usada como tercera dosis tras Soberana 02 o como dosis única en convalecientes de COVID-19. No figura en la lista de Autorización para Uso en Emergencias (EUL) de la OMS; su uso se basa en autorizaciones nacionales.'),
(79, 'VACUNA COVID-19 (VERO-CELL), INACTIVADA - SINOPHARM', 'Vacuna de Sinopharm/BIBP (BBIBP-CorV) contra COVID-19 de virus SARS-CoV-2 inactivado cultivado en células Vero, con adyuvante de aluminio. Esquema de dos dosis; recibió EUL de la OMS el 7 de mayo de 2021. Cuenta con Autorización para Uso en Emergencias (EUL) de la OMS, requisito para su suministro por el mecanismo COVAX.'),
(80, 'VAXZEVRIA', 'Vacuna de Oxford-AstraZeneca contra COVID-19 con vector de adenovirus de chimpancé (ChAdOx1-S) no replicativo que codifica la proteína S. Esquema de dos dosis; recibió EUL de la OMS el 15 de febrero de 2021. Cuenta con Autorización para Uso en Emergencias (EUL) de la OMS, requisito para su suministro por el mecanismo COVAX.'),
(81, 'TETADIPH', 'Vacuna de toxoides tetánico y diftérico adsorbidos (Td) para refuerzo en adolescentes y adultos. La OMS (notas de posición sobre tétanos y difteria, 2017) recomienda completar seis dosis de vacunas con toxoide tetánico y diftérico a lo largo de la infancia y adolescencia. Las formulaciones Td llevan menos toxoide diftérico y se usan para refuerzos en niños mayores, adolescentes, adultos y embarazadas.'),
(82, 'TOXOIDES TETÁNICO Y DIFTÉRICO TD ADULTO', 'Vacuna de toxoides tetánico y diftérico adsorbidos con dosis reducida de toxoide diftérico (Td adulto). Se usa en refuerzos cada 10 años, en embarazadas y en el manejo de heridas con riesgo de tétanos. La OMS (notas de posición sobre tétanos y difteria, 2017) recomienda completar seis dosis de vacunas con toxoide tetánico y diftérico a lo largo de la infancia y adolescencia. Las formulaciones Td llevan menos toxoide diftérico y se usan para refuerzos en niños mayores, adolescentes, adultos y embarazadas.'),
(83, 'MORU-VIRATEN BERNA', 'Vacuna doble viral (SR) de Berna Biotech con virus vivos atenuados contra sarampión (cepa Edmonston-Zagreb) y rubéola (cepa RA 27/3). La OMS recomienda que todos los países incluyan dos dosis de vacuna con componente contra sarampión en el esquema rutinario y alcancen al menos 95 % de cobertura con ambas. El componente de rubéola previene el síndrome de rubéola congénita, causado por la infección durante el embarazo.'),
(84, 'MR-VAX', 'Vacuna doble viral (SR) de virus vivos atenuados contra sarampión y rubéola. La OMS recomienda que todos los países incluyan dos dosis de vacuna con componente contra sarampión en el esquema rutinario y alcancen al menos 95 % de cobertura con ambas. El componente de rubéola previene el síndrome de rubéola congénita, causado por la infección durante el embarazo.'),
(85, 'RUDI-ROUVAX', 'Vacuna doble viral (SR) de Pasteur Mérieux con virus vivos atenuados contra sarampión (cepa Schwarz) y rubéola (cepa Wistar RA 27/3). La OMS recomienda que todos los países incluyan dos dosis de vacuna con componente contra sarampión en el esquema rutinario y alcancen al menos 95 % de cobertura con ambas. El componente de rubéola previene el síndrome de rubéola congénita, causado por la infección durante el embarazo.'),
(86, 'CovaxTestPediatrica', NULL),
(87, 'Stamaril®', 'Vacuna de Sanofi de virus vivos atenuados contra la fiebre amarilla (cepa 17D-204), cultivada en huevo embrionado. Se aplica en dosis única subcutánea o intramuscular desde los 9 meses; requerida por el Reglamento Sanitario Internacional para viajar a ciertos países. Según la OMS, una sola dosis da protección de por vida y no requiere refuerzo; la inmunidad se alcanza en una semana en el 95 % de los vacunados. En países endémicos se aplica a los 9-12 meses junto con la vacuna contra sarampión. Todas las vacunas comerciales derivan de la cepa 17D.'),
(88, 'YF-Vax®', 'Vacuna de Sanofi de virus vivos atenuados contra la fiebre amarilla (cepa 17D-204), autorizada en Estados Unidos. Se aplica en dosis única subcutánea, principalmente a viajeros. Según la OMS, una sola dosis da protección de por vida y no requiere refuerzo; la inmunidad se alcanza en una semana en el 95 % de los vacunados. En países endémicos se aplica a los 9-12 meses junto con la vacuna contra sarampión. Todas las vacunas comerciales derivan de la cepa 17D.'),
(89, 'Vacuna 17DD', 'Vacuna de virus vivos atenuados contra la fiebre amarilla (subcepa 17DD) producida por Bio-Manguinhos/Fiocruz (Brasil). Precalificada por la OMS y usada en programas nacionales y campañas de América Latina y África. Según la OMS, una sola dosis da protección de por vida y no requiere refuerzo; la inmunidad se alcanza en una semana en el 95 % de los vacunados. En países endémicos se aplica a los 9-12 meses junto con la vacuna contra sarampión. Todas las vacunas comerciales derivan de la cepa 17D.'),
(90, 'Menveo®', 'Vacuna antimeningocócica conjugada tetravalente (MenACWY-CRM) de GSK contra los serogrupos A, C, W e Y, conjugados con la proteína CRM197. Se aplica por vía intramuscular desde los 2 meses (según país). La OMS orienta el uso de vacunas antimeningocócicas conjugadas multivalentes (nota de posición 2011 y adenda de 2024). Previenen la enfermedad meningocócica invasiva (meningitis y septicemia) por Neisseria meningitidis.'),
(91, 'Nimenrix®', 'Vacuna antimeningocócica conjugada tetravalente (MenACWY-TT) de Pfizer contra los serogrupos A, C, W e Y, conjugados con toxoide tetánico. Se aplica desde las 6 semanas de edad. La OMS orienta el uso de vacunas antimeningocócicas conjugadas multivalentes (nota de posición 2011 y adenda de 2024). Previenen la enfermedad meningocócica invasiva (meningitis y septicemia) por Neisseria meningitidis.'),
(92, 'MenQuadfi®', 'Vacuna antimeningocócica conjugada tetravalente (MenACWY-TT) de Sanofi contra los serogrupos A, C, W e Y, conjugados con toxoide tetánico. La edad mínima autorizada varía según el país. La OMS orienta el uso de vacunas antimeningocócicas conjugadas multivalentes (nota de posición 2011 y adenda de 2024). Previenen la enfermedad meningocócica invasiva (meningitis y septicemia) por Neisseria meningitidis.'),
(93, 'Penbraya®', 'Vacuna antimeningocócica pentavalente (MenABCWY) de Pfizer que combina MenACWY-TT (Nimenrix) con la proteína MenB-FHbp (Trumenba). Aprobada por la FDA en 2023 para personas de 10 a 25 años cuando se indican ambas vacunas en la misma visita. La OMS señala que hoy existen dos vacunas proteicas contra el serogrupo B, disponibles también combinadas con vacunas conjugadas tetravalentes (ACWY). Previenen la enfermedad meningocócica invasiva por Neisseria meningitidis.'),
(94, 'Penmenvy®', 'Vacuna antimeningocócica pentavalente (MenABCWY) de GSK que combina MenACWY-CRM (Menveo) con MenB-4C (Bexsero). Aprobada por la FDA en febrero de 2025 para personas de 10 a 25 años; no es intercambiable con Penbraya. La OMS señala que hoy existen dos vacunas proteicas contra el serogrupo B, disponibles también combinadas con vacunas conjugadas tetravalentes (ACWY). Previenen la enfermedad meningocócica invasiva por Neisseria meningitidis.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `taxonomia`
--

CREATE TABLE `taxonomia` (
  `idtaxonomia` int(11) NOT NULL,
  `NOMBRE_TAXONOMIA` varchar(255) NOT NULL,
  `esPrincipal` tinyint(1) DEFAULT NULL COMMENT '1 = taxonomia principal (solo una); NULL = secundaria' CHECK (`esPrincipal` = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `taxonomia`
--

INSERT INTO `taxonomia` (`idtaxonomia`, `NOMBRE_TAXONOMIA`, `esPrincipal`) VALUES
(1, 'Taxonomía facetada de vacunas', 1);

--
-- Disparadores `taxonomia`: la taxonomía principal no se puede eliminar
--
DELIMITER $$
CREATE TRIGGER `taxonomia_proteger_principal` BEFORE DELETE ON `taxonomia`
FOR EACH ROW
BEGIN
  IF OLD.`esPrincipal` = 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La taxonomía principal no se puede eliminar.';
  END IF;
END$$
DELIMITER ;


-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `termino`
--

CREATE TABLE `termino` (
  `idtermino` int(11) NOT NULL,
  `NOMBRE` varchar(255) NOT NULL,
  `DESCRIPCION` text DEFAULT NULL,
  `termino_idtermino` int(11) DEFAULT NULL COMMENT 'Termino padre; NULL indica raiz de faceta',
  `faceta_idfaceta` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `termino`
--

INSERT INTO `termino` (`idtermino`, `NOMBRE`, `DESCRIPCION`, `termino_idtermino`, `faceta_idfaceta`) VALUES
(1, 'Bacterianas', NULL, NULL, 1),
(2, 'Difteria', NULL, 1, 1),
(3, 'EnfermedadNeumococica', NULL, 1, 1),
(4, 'MeningitisNeumococica', NULL, 3, 1),
(5, 'NeumoniaNeumococica', NULL, 3, 1),
(6, 'EnfermedadPorHib', NULL, 1, 1),
(7, 'FiebreTifoidea', NULL, 1, 1),
(8, 'Tetanos', NULL, 1, 1),
(9, 'Tosferina', NULL, 1, 1),
(10, 'Tuberculosis', NULL, 1, 1),
(11, 'TuberculosisMeningea', NULL, 10, 1),
(12, 'TuberculosisMiliar', NULL, 10, 1),
(13, 'Virales', NULL, NULL, 1),
(14, 'Covid19', NULL, 13, 1),
(15, 'FiebreAmarilla', NULL, 13, 1),
(16, 'GastroenteritisPorRotavirus', NULL, 13, 1),
(17, 'HepatitisA', NULL, 13, 1),
(18, 'HepatitisB', NULL, 13, 1),
(19, 'InfeccionPorVPH', NULL, 13, 1),
(20, 'InfeccionPorVSR', NULL, 13, 1),
(21, 'Influenza', NULL, 13, 1),
(22, 'Parotiditis', NULL, 13, 1),
(23, 'Poliomielitis', NULL, 13, 1),
(24, 'Rubeola', NULL, 13, 1),
(25, 'Sarampion', NULL, 13, 1),
(26, 'Varicela', NULL, 13, 1),
(27, 'CombinadaMulticomponente', NULL, NULL, 2),
(28, 'NoVivas', NULL, NULL, 2),
(29, 'ARNMensajero', NULL, 28, 2),
(30, 'Inactivada', NULL, 28, 2),
(31, 'Subunidad', NULL, 28, 2),
(32, 'Conjugada', NULL, 31, 2),
(33, 'Polisacarida', NULL, 31, 2),
(34, 'Recombinante', NULL, 31, 2),
(35, 'Toxoide', NULL, 28, 2),
(36, 'VectorViralNoReplicante', NULL, 28, 2),
(37, 'Vivas', NULL, NULL, 2),
(38, 'VivaAtenuada', NULL, 37, 2),
(39, 'AstraZeneca', NULL, NULL, 3),
(40, 'AztecaVacunas', NULL, NULL, 3),
(41, 'BIOCEN_InstitutoFinlay', NULL, NULL, 3),
(42, 'BavarianNordic', NULL, NULL, 3),
(43, 'BaxterPharmaceuticalSolutions', NULL, NULL, 3),
(44, 'BernaBiotech', NULL, NULL, 3),
(45, 'BharatBiotech', NULL, NULL, 3),
(46, 'Birmex', NULL, NULL, 3),
(47, 'BoryungBiopharma', NULL, NULL, 3),
(48, 'CanSinoBiologics', NULL, NULL, 3),
(49, 'ChironBehring', NULL, NULL, 3),
(50, 'ChironSPA', NULL, NULL, 3),
(51, 'ChironSRL', NULL, NULL, 3),
(52, 'GSK', NULL, NULL, 3),
(53, 'GSKBiologicalsSA', NULL, NULL, 3),
(54, 'Gamaleya_Birmex', NULL, NULL, 3),
(55, 'GreenCrossVaccine', NULL, NULL, 3),
(56, 'GrupoLaboratoriosImperialesPharma', NULL, NULL, 3),
(57, 'Heberbiotec', NULL, NULL, 3),
(58, 'IVAXPharmaceuticalsMexico', NULL, NULL, 3),
(59, 'InstituteOfImmunology', NULL, NULL, 3),
(60, 'JanssenCilag_JohnsonAndJohnson', NULL, NULL, 3),
(61, 'JapanBCGLaboratory', NULL, NULL, 3),
(62, 'LGChemical', NULL, NULL, 3),
(63, 'LGLifeSciences', NULL, NULL, 3),
(64, 'LaboratorioAVIMEX', NULL, NULL, 3),
(65, 'LaboratorioPabloCassara', NULL, NULL, 3),
(66, 'LaboratoriosAICA_CIGB', NULL, NULL, 3),
(67, 'MSD', NULL, NULL, 3),
(68, 'MerckAndCo', NULL, NULL, 3),
(69, 'Moderna', NULL, NULL, 3),
(70, 'NovartisVaccinesAndDiagnostics', NULL, NULL, 3),
(71, 'NovartisVaccines_Seqirus', NULL, NULL, 3),
(72, 'PTBioFarma', NULL, NULL, 3),
(73, 'Pfizer', NULL, NULL, 3),
(74, 'Pfizer_BioNTech', NULL, NULL, 3),
(75, 'Probiomed', NULL, NULL, 3),
(76, 'SBLVaccin', NULL, NULL, 3),
(77, 'SKBioscience_Birmex', NULL, NULL, 3),
(78, 'Sanofi', NULL, NULL, 3),
(79, 'SanofiPasteurInc', NULL, NULL, 3),
(80, 'SanofiPasteurLimited', NULL, NULL, 3),
(81, 'SanofiPasteurSA', NULL, NULL, 3),
(82, 'SerumInstituteOfIndiaLtd', NULL, NULL, 3),
(83, 'SerumInstituteOfIndiaPvtLtd', NULL, NULL, 3),
(84, 'SerumInstituteOfIndia_Birmex', NULL, NULL, 3),
(85, 'ShanthaBiotechnics', NULL, NULL, 3),
(86, 'Sinopharm_Birmex', NULL, NULL, 3),
(87, 'Sinovac_Birmex', NULL, NULL, 3),
(88, 'StatensSerumInstitut', NULL, NULL, 3),
(89, 'Takeda', NULL, NULL, 3),
(90, 'WyethLaboratories', NULL, NULL, 3),
(91, 'WyethPharmaceuticals', NULL, NULL, 3),
(92, 'Monovalente', NULL, NULL, 4),
(93, 'Multivalente', NULL, NULL, 4),
(94, 'Bivalente', NULL, 93, 4),
(95, 'Decavalente', NULL, 93, 4),
(96, 'Heptavalente', NULL, 93, 4),
(97, 'Hexavalente', NULL, 93, 4),
(98, 'Nonavalente', NULL, 93, 4),
(99, 'Pentavalente', NULL, 93, 4),
(100, 'Tetravalente', NULL, 93, 4),
(101, 'Tridecavalente', NULL, 93, 4),
(102, 'Trivalente', NULL, 93, 4),
(103, 'Angola', NULL, NULL, 5),
(104, 'Camerún', NULL, NULL, 5),
(105, 'Gabón', NULL, NULL, 5),
(106, 'República Democrática del Congo', NULL, NULL, 5),
(107, 'Costa de Marfil', NULL, NULL, 5),
(108, 'Ghana', NULL, NULL, 5),
(109, 'Sierra Leona', NULL, NULL, 5),
(110, 'Uganda', NULL, NULL, 5),
(111, 'Arabia Saudita', NULL, NULL, 5),
(112, 'DerivadosLipidicos', NULL, NULL, 6),
(113, 'MPL', NULL, 112, 6),
(114, 'Emulsiones', NULL, NULL, 6),
(115, 'SalesDeAluminio', NULL, NULL, 6),
(116, 'AAHS', NULL, 115, 6),
(117, 'FosfatoDeAluminio', NULL, 115, 6),
(118, 'HidroxidoDeAluminio', NULL, 115, 6),
(119, 'Saponinas', NULL, NULL, 6),
(120, 'QS21', NULL, 119, 6),
(121, 'AcidosOrganicos', NULL, NULL, 7),
(122, 'AcidoSuccinico', NULL, 121, 7),
(123, 'Aminoacidos', NULL, NULL, 7),
(124, 'LHistidina', NULL, 123, 7),
(125, 'Carbohidratos', NULL, NULL, 7),
(126, 'Sacarosa', NULL, 125, 7),
(127, 'Conservadores', NULL, NULL, 7),
(128, 'Tiomersal', NULL, 127, 7),
(129, 'Disolventes', NULL, NULL, 7),
(130, 'AguaParaInyeccion', NULL, 129, 7),
(131, 'Lipidos', NULL, NULL, 7),
(132, 'Esteroles', NULL, 131, 7),
(133, 'Colesterol', NULL, 132, 7),
(134, 'Fosfolipidos', NULL, 131, 7),
(135, 'DOPC', NULL, 134, 7),
(136, 'Proteinas', NULL, NULL, 7),
(137, 'Gelatina', NULL, 136, 7),
(138, 'ProteinasDeHuevo', NULL, 136, 7),
(139, 'SalesInorganicas', NULL, NULL, 7),
(140, 'BoratoDeSodio', NULL, 139, 7),
(141, 'CloruroDeSodio', NULL, 139, 7),
(142, 'Fosfatos', NULL, 139, 7),
(143, 'FosfatoDisodicoAnhidro', NULL, 142, 7),
(144, 'FosfatoMonopotasico', NULL, 142, 7),
(145, 'Tensioactivos', NULL, NULL, 7),
(146, 'Polisorbatos', NULL, 145, 7),
(147, 'Polisorbato20', NULL, 146, 7),
(148, 'Polisorbato80', NULL, 146, 7),
(149, 'EnfermedadMeningococica', 'Infecciones causadas por Neisseria meningitidis; distinta de neumococo.', 1, 1),
(150, 'BioManguinhos_Fiocruz', 'Fabricante indicado en el Excel para Vacuna 17DD.', NULL, 3),
(151, 'SinAdyuvanteDeclarado', 'El Excel indica Ninguno como adyuvante; verificar ficha tecnica del producto.', NULL, 6),
(152, 'Lactosa', NULL, 125, 7),
(153, 'Sorbitol', NULL, 125, 7),
(154, 'LAlanina', NULL, 123, 7),
(155, 'CloruroDePotasio', NULL, 139, 7),
(156, 'CloruroDeCalcio', NULL, 139, 7),
(157, 'SulfatoDeMagnesio', NULL, 139, 7),
(158, 'GlutamatoDeSodio', NULL, 123, 7),
(159, 'GelatinaBovinaHidrolizada', NULL, 137, 7),
(160, 'AntibioticosEnTrazas', 'Categoria para componentes residuales citados en fichas tecnicas.', NULL, 7),
(161, 'Eritromicina', NULL, 160, 7),
(162, 'Kanamicina', NULL, 160, 7),
(163, 'Trometamol', NULL, NULL, 7),
(164, 'FosfatosDeSodio', NULL, 142, 7),
(165, 'AcetatoDeSodio', NULL, 121, 7),
(166, 'FosfatoDisodico', NULL, 142, 7),
(167, 'ClorhidratoDeLHistidina', NULL, 124, 7);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `termino_has_objeto`
--

CREATE TABLE `termino_has_objeto` (
  `termino_idtermino` int(11) NOT NULL,
  `objeto_idobjeto` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `termino_has_objeto`
--

INSERT INTO `termino_has_objeto` (`termino_idtermino`, `objeto_idobjeto`) VALUES
(2, 2),
(2, 3),
(2, 8),
(2, 14),
(2, 15),
(2, 23),
(2, 46),
(2, 81),
(2, 82),
(3, 16),
(3, 18),
(3, 47),
(4, 16),
(4, 18),
(4, 47),
(5, 16),
(5, 18),
(5, 47),
(6, 2),
(6, 14),
(8, 2),
(8, 3),
(8, 8),
(8, 14),
(8, 15),
(8, 23),
(8, 46),
(8, 81),
(8, 82),
(9, 2),
(9, 3),
(9, 14),
(9, 15),
(9, 23),
(9, 46),
(11, 1),
(11, 33),
(11, 34),
(12, 1),
(12, 33),
(12, 34),
(14, 31),
(14, 32),
(14, 67),
(14, 68),
(14, 69),
(14, 70),
(14, 71),
(14, 72),
(14, 73),
(14, 74),
(14, 75),
(14, 76),
(14, 77),
(14, 78),
(14, 79),
(14, 80),
(14, 86),
(15, 87),
(15, 88),
(15, 89),
(16, 6),
(16, 25),
(17, 7),
(17, 11),
(17, 12),
(17, 53),
(18, 2),
(18, 10),
(18, 13),
(18, 14),
(18, 35),
(18, 36),
(18, 37),
(18, 38),
(18, 39),
(18, 40),
(18, 41),
(18, 42),
(18, 43),
(18, 44),
(18, 45),
(19, 9),
(19, 21),
(19, 28),
(20, 29),
(20, 30),
(21, 19),
(21, 20),
(21, 26),
(21, 27),
(21, 55),
(21, 56),
(21, 57),
(21, 58),
(21, 59),
(21, 60),
(21, 61),
(21, 62),
(21, 63),
(21, 64),
(21, 65),
(21, 66),
(22, 5),
(22, 24),
(22, 48),
(22, 49),
(22, 50),
(22, 51),
(22, 52),
(23, 2),
(23, 14),
(24, 4),
(24, 5),
(24, 24),
(24, 48),
(24, 49),
(24, 50),
(24, 51),
(24, 52),
(24, 83),
(24, 84),
(24, 85),
(25, 4),
(25, 5),
(25, 24),
(25, 48),
(25, 49),
(25, 50),
(25, 51),
(25, 52),
(25, 83),
(25, 84),
(25, 85),
(26, 17),
(26, 22),
(26, 54),
(27, 2),
(27, 3),
(27, 14),
(27, 15),
(27, 23),
(27, 46),
(29, 31),
(29, 32),
(29, 75),
(29, 76),
(30, 7),
(30, 11),
(30, 12),
(30, 19),
(30, 20),
(30, 26),
(30, 27),
(30, 53),
(30, 55),
(30, 56),
(30, 57),
(30, 58),
(30, 59),
(30, 60),
(30, 61),
(30, 62),
(30, 63),
(30, 64),
(30, 65),
(30, 66),
(30, 70),
(30, 71),
(30, 79),
(30, 90),
(30, 91),
(30, 92),
(30, 93),
(30, 94),
(31, 3),
(31, 23),
(31, 67),
(32, 16),
(32, 18),
(32, 47),
(32, 77),
(32, 90),
(32, 91),
(32, 92),
(32, 93),
(32, 94),
(34, 9),
(34, 10),
(34, 13),
(34, 21),
(34, 28),
(34, 29),
(34, 30),
(34, 35),
(34, 36),
(34, 37),
(34, 38),
(34, 39),
(34, 40),
(34, 41),
(34, 42),
(34, 43),
(34, 44),
(34, 45),
(34, 67),
(34, 77),
(34, 78),
(34, 86),
(34, 93),
(34, 94),
(35, 3),
(35, 8),
(35, 23),
(35, 81),
(35, 82),
(36, 68),
(36, 69),
(36, 72),
(36, 73),
(36, 80),
(38, 1),
(38, 4),
(38, 5),
(38, 6),
(38, 17),
(38, 22),
(38, 24),
(38, 25),
(38, 33),
(38, 34),
(38, 48),
(38, 49),
(38, 50),
(38, 51),
(38, 52),
(38, 54),
(38, 83),
(38, 84),
(38, 85),
(38, 87),
(38, 88),
(38, 89),
(39, 80),
(40, 65),
(41, 77),
(41, 78),
(44, 64),
(44, 83),
(45, 71),
(46, 1),
(46, 4),
(46, 15),
(46, 43),
(46, 51),
(46, 82),
(48, 69),
(50, 53),
(51, 48),
(52, 2),
(52, 5),
(52, 6),
(52, 9),
(52, 12),
(52, 13),
(52, 17),
(52, 18),
(52, 19),
(52, 23),
(52, 30),
(52, 61),
(52, 90),
(52, 94),
(54, 73),
(55, 40),
(56, 46),
(56, 58),
(57, 38),
(58, 45),
(59, 52),
(60, 68),
(61, 33),
(62, 37),
(63, 39),
(64, 74),
(65, 35),
(66, 67),
(67, 7),
(67, 10),
(67, 21),
(67, 22),
(67, 24),
(67, 25),
(67, 28),
(69, 32),
(70, 60),
(71, 55),
(71, 56),
(71, 59),
(71, 81),
(73, 16),
(73, 29),
(73, 91),
(73, 93),
(74, 31),
(74, 75),
(74, 76),
(74, 86),
(75, 41),
(77, 54),
(78, 3),
(78, 11),
(78, 14),
(78, 20),
(78, 26),
(78, 27),
(78, 63),
(78, 66),
(78, 87),
(78, 88),
(78, 92),
(79, 62),
(81, 50),
(81, 85),
(82, 44),
(83, 8),
(83, 36),
(83, 49),
(83, 84),
(84, 72),
(85, 42),
(86, 79),
(87, 70),
(88, 34),
(90, 57),
(91, 47),
(92, 1),
(92, 6),
(92, 7),
(92, 10),
(92, 11),
(92, 12),
(92, 13),
(92, 17),
(92, 22),
(92, 30),
(92, 31),
(92, 32),
(92, 33),
(92, 34),
(92, 35),
(92, 36),
(92, 37),
(92, 38),
(92, 39),
(92, 40),
(92, 41),
(92, 42),
(92, 43),
(92, 44),
(92, 45),
(92, 53),
(92, 54),
(92, 67),
(92, 68),
(92, 69),
(92, 70),
(92, 71),
(92, 72),
(92, 73),
(92, 74),
(92, 75),
(92, 76),
(92, 77),
(92, 78),
(92, 79),
(92, 80),
(92, 87),
(92, 88),
(92, 89),
(94, 4),
(94, 8),
(94, 9),
(94, 29),
(94, 81),
(94, 82),
(94, 83),
(94, 84),
(94, 85),
(95, 18),
(96, 47),
(97, 2),
(97, 14),
(98, 28),
(99, 25),
(99, 93),
(99, 94),
(100, 21),
(100, 26),
(100, 27),
(100, 61),
(100, 63),
(100, 65),
(100, 90),
(100, 91),
(100, 92),
(101, 16),
(102, 3),
(102, 5),
(102, 15),
(102, 19),
(102, 20),
(102, 23),
(102, 24),
(102, 46),
(102, 48),
(102, 49),
(102, 50),
(102, 51),
(102, 52),
(102, 55),
(102, 56),
(102, 57),
(102, 58),
(102, 59),
(102, 60),
(102, 62),
(102, 64),
(102, 66),
(103, 87),
(103, 88),
(103, 89),
(104, 87),
(104, 88),
(104, 89),
(105, 87),
(105, 88),
(105, 89),
(106, 87),
(106, 88),
(106, 89),
(107, 87),
(107, 88),
(107, 89),
(108, 87),
(108, 88),
(108, 89),
(109, 87),
(109, 88),
(109, 89),
(110, 87),
(110, 88),
(110, 89),
(111, 90),
(111, 91),
(111, 92),
(111, 93),
(111, 94),
(113, 9),
(116, 28),
(117, 16),
(117, 23),
(117, 93),
(118, 9),
(118, 12),
(118, 13),
(118, 23),
(118, 94),
(120, 86),
(122, 16),
(124, 28),
(124, 93),
(124, 94),
(126, 6),
(126, 89),
(126, 90),
(126, 91),
(126, 93),
(126, 94),
(130, 87),
(130, 89),
(130, 90),
(130, 91),
(130, 92),
(130, 94),
(137, 88),
(138, 87),
(138, 88),
(138, 89),
(140, 28),
(141, 13),
(141, 16),
(141, 28),
(141, 87),
(141, 88),
(141, 90),
(141, 91),
(141, 92),
(141, 93),
(141, 94),
(142, 94),
(144, 87),
(144, 90),
(147, 12),
(148, 16),
(148, 28),
(148, 93),
(149, 90),
(149, 91),
(149, 92),
(149, 93),
(149, 94),
(150, 89),
(151, 87),
(151, 88),
(151, 89),
(151, 90),
(151, 91),
(151, 92),
(152, 87),
(153, 87),
(153, 88),
(153, 89),
(154, 87),
(155, 87),
(156, 87),
(157, 87),
(158, 89),
(159, 89),
(161, 89),
(162, 89),
(163, 91),
(163, 93),
(164, 90),
(165, 92),
(166, 87),
(167, 87);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `idusuario` varchar(55) NOT NULL,
  `contraseña` varchar(255) NOT NULL,
  `esAdministrador` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`idusuario`, `contraseña`, `esAdministrador`) VALUES
('admin', '25d55ad283aa400af464c76d713c07ad', 1),
('TAVO', '25d55ad283aa400af464c76d713c07ad', 0);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `faceta`
--
ALTER TABLE `faceta`
  ADD PRIMARY KEY (`idfaceta`),
  ADD KEY `fk_faceta_taxonomia1_idx` (`taxonomia_idtaxonomia`);

--
-- Indices de la tabla `objeto`
--
ALTER TABLE `objeto`
  ADD PRIMARY KEY (`idobjeto`);

--
-- Indices de la tabla `taxonomia`
--
ALTER TABLE `taxonomia`
  ADD PRIMARY KEY (`idtaxonomia`),
  ADD UNIQUE KEY `uq_taxonomia_principal` (`esPrincipal`);

--
-- Indices de la tabla `termino`
--
ALTER TABLE `termino`
  ADD PRIMARY KEY (`idtermino`),
  ADD KEY `fk_termino_faceta_idx` (`faceta_idfaceta`),
  ADD KEY `fk_termino_padre_idx` (`termino_idtermino`);

--
-- Indices de la tabla `termino_has_objeto`
--
ALTER TABLE `termino_has_objeto`
  ADD PRIMARY KEY (`termino_idtermino`,`objeto_idobjeto`),
  ADD KEY `fk_termino_has_objeto_objeto1_idx` (`objeto_idobjeto`),
  ADD KEY `fk_termino_has_objeto_termino1_idx` (`termino_idtermino`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`idusuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `faceta`
--
ALTER TABLE `faceta`
  MODIFY `idfaceta` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `objeto`
--
ALTER TABLE `objeto`
  MODIFY `idobjeto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=95;

--
-- AUTO_INCREMENT de la tabla `taxonomia`
--
ALTER TABLE `taxonomia`
  MODIFY `idtaxonomia` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `termino`
--
ALTER TABLE `termino`
  MODIFY `idtermino` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=168;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `faceta`
--
ALTER TABLE `faceta`
  ADD CONSTRAINT `fk_faceta_taxonomia1` FOREIGN KEY (`taxonomia_idtaxonomia`) REFERENCES `taxonomia` (`idtaxonomia`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `termino`
--
ALTER TABLE `termino`
  ADD CONSTRAINT `fk_termino_faceta` FOREIGN KEY (`faceta_idfaceta`) REFERENCES `faceta` (`idfaceta`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_termino_padre` FOREIGN KEY (`termino_idtermino`) REFERENCES `termino` (`idtermino`) ON DELETE NO ACTION ON UPDATE NO ACTION;

--
-- Filtros para la tabla `termino_has_objeto`
--
ALTER TABLE `termino_has_objeto`
  ADD CONSTRAINT `fk_termino_has_objeto_objeto1` FOREIGN KEY (`objeto_idobjeto`) REFERENCES `objeto` (`idobjeto`) ON DELETE NO ACTION ON UPDATE NO ACTION,
  ADD CONSTRAINT `fk_termino_has_objeto_termino1` FOREIGN KEY (`termino_idtermino`) REFERENCES `termino` (`idtermino`) ON DELETE NO ACTION ON UPDATE NO ACTION;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
