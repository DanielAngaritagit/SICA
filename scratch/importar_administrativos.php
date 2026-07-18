<?php
/**
 * @project     SICA - Sistema Integrado de Control de Asistencia
 * @author      Keiner Daniel Bautista Angarita
 * @version     1.0.0
 * @description Importador masivo de personal administrativo con horarios complejos
 * @license     UCC - Universidad Cooperativa de Colombia sede Bucaramanga
 * @year        2026
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

function normalizarHora($horaStr) {
    if (empty($horaStr)) return null;
    $horaStr = strtolower(trim($horaStr));
    $horaStr = str_replace(['.', ',', 'm', 'a '], ['', '', 'm', 'am'], $horaStr);
    
    if (strpos($horaStr, '12:00 m') !== false || strpos($horaStr, '12:00m') !== false || $horaStr == '12 m') return '12:00:00';
    if (strpos($horaStr, '12:00 am') !== false) return '12:00:00'; // Contexto mediodía

    try {
        $date = DateTime::createFromFormat('g:i a', $horaStr);
        if (!$date) $date = DateTime::createFromFormat('g a', $horaStr);
        if ($date) return $date->format('H:i:00');
    } catch (Exception $e) {}
    
    return null;
}

// Lista de personas (ID | Tipo | Nombre | Cargo)
$personasRaw = [
    ["022560", "Administrativo", "EDINSON ANDRES HERNANDEZ TOSCANO", "JEFE(A) TIC"],
    ["021707", "Administrativo", "NANCY STELLA VESGA HERNANDEZ", "COORDINADOR(A) COMUNICACIONES"],
    ["022425", "Administrativo", "LEIDY XIOMARA PERDOMO MARTINEZ", "AUXILIAR PROCESOS TÉCNICOS"],
    ["023217", "Administrativo", "CESAR MAURICIO RUEDA FUENTES", "AUXILIAR PROCESOS TÉCNICOS"],
    ["023408", "Administrativo", "MARY VIVIANA MURILLO RINCON", "COORDINADOR(A) DE MERCADEO"],
    ["023581", "Administrativo", "KAREN LISSETH TORRES ROA", "EJECUTIVO(A) DE CUENTA"],
    ["024111", "Administrativo", "MARTHA YANETH DUARTE OLAVE", "JEFE(A) INFRAESTRUCTURA FÍSICA"],
    ["024257", "Administrativo", "DORA MILENA VILLAMIZAR MORANTES", "JEFE(A) PLANEACIÓN Y AUTOEVALU"],
    ["024268", "Administrativo", "YESSICA SOFIA DIAZ PELAEZ", "COORDINADOR(A) INTERNACIONALIZ"],
    ["024919", "Administrativo", "BIANETH GARCIA BARRIOS", "COORDINADOR(A) AMBIENTES APREN"],
    ["024922", "Administrativo", "CARLOS ARTURO MONTOYA CORREA", "COORDINADOR(A) SISTEMA INFO BI"],
    ["024997", "Administrativo", "SANDRA VIVIANA RODRIGUEZ PORRAS", "AUXILIAR CRÉDITO ESTUDIANTIL"],
    ["025024", "Administrativo", "ROBERTO GODOY GUERRERO", "AUXILIAR DE FINCA"],
    ["025759", "Administrativo", "LEIDY ESMERALDA VILLAMIZAR ROMERO", "AUXILIAR CIRCULACIÓN PRESTAMOS"],
    ["025766", "Administrativo", "YEIMI CAROLAY CAMACHO PUERTO", "AUXILIAR DE LABORATORÍO"],
    ["025784", "Administrativo", "SANTIAGO FELIPE MONTOYA RODRIGUEZ", "JEFE(A) PROYECCIÓN INSTITUCION"],
    ["116097", "Administrativo", "CESAR AUGUSTO CARRILLO MILLAN", "AUXILIAR SOPORTE TIC"],
    ["262829", "Administrativo", "MARIA CRISTINA CARVAJAL PEÑA", "COORDINADOR(A) INNOVACIÓN EDUC"],
    ["263673", "Administrativo", "NANCY DUARTE PABON", "DIRECTOR(A) CAMPUS"],
    ["263704", "Administrativo", "ELIANA PATRICIA ACEVEDO VILLALOBOS", "SUBDIRECTOR(A) ACADÉMICO PROYE"],
    ["263986", "Administrativo", "GERMAN ORLANDO ORTEGA JAIME", "JEFE(A) ADMISIONES Y REGISTRO"],
    ["266246", "Administrativo", "SILVIA KATERINNE CASTELLANOS BARRERA", "JEFE(A)BIENESTAR UNIVERSITARIO"],
    ["329149", "Administrativo", "YENNY ADRIANA RINCON ALBA", "AUXILIAR ADMINISTRATIVO(A)"],
    ["330322", "Administrativo", "JULIO ENRIQUE SANCHEZ GUTIERREZ", "VIVIENTE"],
    ["330323", "Administrativo", "WILLIAM ANAYA CRISTANCHO", "AUXILIAR DE MANTENIMIENTO"],
    ["330374", "Administrativo", "MARIA ELENA VELANDIA CALDERON", "SERVICIOS GENERALES"],
    ["330381", "Administrativo", "MARIA EUGENIA OLAVE PLAZAS", "AUXILIAR BIENESTAR UNIVERSIT"],
    ["330382", "Administrativo", "MARIA SOLANGEL PATIÑO GARCIA", "SERVICIOS GENERALES"],
    ["330383", "Administrativo", "SORELLY MILENA HERNANDEZ ESTEBAN", "AUXILIAR ADMISIONES Y REGISTRO"],
    ["330384", "Administrativo", "CARMEN ELISA ESTEVEZ VELANDIA", "SERVICIOS GENERALES"],
    ["330385", "Administrativo", "MARTHA LINARES DE RANGEL", "SERVICIOS GENERALES"],
    ["330397", "Administrativo", "HOSANNA ALDANA MEJIA", "SERVICIOS GENERALES"],
    ["330401", "Administrativo", "MARI LUZ SANDOVAL HIGUERA", "SERVICIOS GENERALES"],
    ["330409", "Administrativo", "NANCY ALBORNOZ SILVA", "AUXILIAR ADMISIONES Y REGISTRO"],
    ["330482", "Administrativo", "GLORIA INES OSPINA DELGADO", "AUXILIAR ADMINISTRATIVO(A)"],
    ["330500", "Administrativo", "ELSY MAYERLY BURGOS GONZALEZ", "TESORERO(A)"],
    ["330515", "Administrativo", "JORGE ROMERO LIZARAZO", "SERVICIOS GENERALES"],
    ["330521", "Administrativo", "WILLIAM EMIRO CACERES MORENO", "ANALISTA COMUNICACIONES"],
    ["330580", "Administrativo", "JENIFFER YUCELY ROMERO MEZA", "AUXILIAR PROCESOS TÉCNICOS"],
    ["371866", "Administrativo", "YENDER ARNULFO GUIO VELA", "AUXILIAR ARCHIVO"],
    ["372324", "Administrativo", "DERLY JULITXA MARTINEZ GOMEZ", "ANALISTA EXTENSIÓN"],
    ["372326", "Administrativo", "ELVIA MARIA CASTELLANOS RODRIGUEZ", "AUXILIAR GESTIÓN HUMANA"],
    ["372328", "Administrativo", "ALEXANDRA DUARTE LOZADA", "SERVICIOS GENERALES"],
    ["372329", "Administrativo", "LUISA FERNANDA GUERRERO RUEDA", "ANALISTA TIMONEL"],
    ["372330", "Administrativo", "JUAN CARLOS ROJAS MALDONADO", "VIVIENTE"],
    ["372336", "Administrativo", "DELIA ZUSELTH MORENO MORENO", "AUXILIAR CONTABLE"],
    ["372345", "Administrativo", "BLANCA NUBIA ALMEYDA CRISTANCHO", "SERVICIOS GENERALES"],
    ["372348", "Administrativo", "NIDIA CONSUELO PINEDA CACERES", "ANALISTA GESTIÓN DOCUMENTAL"],
    ["420681", "Administrativo", "EVELIN ZULAY SUAREZ MENDOZA", "COORDINADOR(A) EGRESADOS"],
    ["437942", "Administrativo", "JUAN SEBASTIAN MORENO CABEZA", "SUBDIRECTOR(A) DRLLO INSTIT FI"],
    ["449325", "Administrativo", "NATHALIA MARIA RUEDA CARRILLO", "COORDINADOR(A) GESTIÓN HUMANA"],
    ["453269", "Administrativo", "LUIS HERNAN MENDOZA GOMEZ", "AUXILIAR SOPORTE TIC"],
    ["691371", "Administrativo", "MARIA LUISA MORENO CASTRO", "SERVICIOS GENERALES"],
    ["712305", "Administrativo", "MARIA ISIDRA TORRES CORZO", "AUXILIAR ADMINISTRATIVO(A)"],
    ["717997", "Administrativo", "MARGIE EDITH NUÑEZ CELINZ", "AUXILIAR CORRESPONDENCIA"],
    ["779286", "Administrativo", "ANDRES SANTIAGO RONDON CARMONA", "ANALISTA COMPRAS E INVENTARIOS"],
    ["783191", "Administrativo", "VALENTINA YOMAYUSA DIAZ", "ANALISTA GESTIÓN HUMANA"],
    ["020470", "Administrativo", "MARYI LOPEZ GUERRERO", "AUXILIAR ADMINISTRATIVO(A)"],
    ["020488", "Administrativo", "DIANA LUCIA RODRIGUEZ MENDEZ", "SECRETARIO(A) DE FACULTAD"],
    ["022035", "Administrativo", "ERIKA PAOLA GONZALEZ ORTEGA", "SECRETARIO(A) DE FACULTAD"],
    ["022171", "Administrativo", "LAURA MERCEDES TORRES PARADA", "DECANO(A) PROG DE DERECHO"],
    ["022186", "Administrativo", "SANDRA MARCELA JACOME ANGARITA", "SECRETARIO(A) DE FACULTAD"],
    ["023281", "Administrativo", "CLAUDIA PATRICIA JIMENEZ FORERO", "COORDINADOR(A) DOCENCIA SERVIC"],
    ["024355", "Administrativo", "YENNI PAOLA SUAREZ MORENO", "AUXILIAR ADMINISTRATIVO(A)"],
    ["024464", "Administrativo", "MARIBEL CAMILA FLOREZ BELTRAN", "ENFERMERA(O)"],
    ["107859", "Administrativo", "LIZETH JOHANNA VILLAMIZAR PEREZ", "COORDINADOR(A) POSGRADOS"],
    ["263053", "Administrativo", "MARTHA PATRICIA GOMEZ DIAZ", "JEFE(A) DE PROG DE ENFERMERÍA"],
    ["263207", "Administrativo", "FERNANDO ALBERTO CALA CENTENO", "COORDINADOR(A) LAB CLIN PEQ AN"],
    ["302659", "Administrativo", "ALFREDO DUARTE FLETCHER", "DECANO(A) EDU BÁS ÉNF LEN CAST"],
    ["314180", "Administrativo", "JULIE ALEXANDRA OLAVE CHAVES", "JEFE(A) DE PROG DE SICOLOGÍA"],
    ["371863", "Administrativo", "SHERLEY KATHERINE CONTRERAS PRADA", "SECRETARÍO(A) CONSULTORIO JURÍ"],
    ["372317", "Administrativo", "DIANA CAROLINA ARENAS CABALLERO", "SECRETARIO(A) DE FACULTAD"],
    ["449646", "Administrativo", "LAURA JULIANA CELIS MARCIALES", "ENFERMERA(O)"],
    ["485886", "Administrativo", "LAURA ALEJANDRA CASTELLANOS RODRIGUEZ", "AUXILIAR ADMINISTRATIVO(A)"],
    ["528075", "Administrativo", "JOHN ALEXANDER PABON TANGARIFE", "JEFE(A) DE PROG DE EDUCACIÓN"],
    ["778673", "Administrativo", "WILLIAM SNNAIDER RODRIGUEZ MEZA", "JUDICANTE"],
    ["025906", "Administrativo", "ANDREA DEL PILAR TORRES ACOSTA", "JEFE(A) DE PROG MVZ"],
    ["852338", "Administrativo", "MARIA DANIELA MORALES ARDILA", "AUXILIAR SERVICIO AL CLIENTE"],
    ["025161", "Aprendíz Etapa Práctica", "ANDREA CAROLINA RONDEROS ROJAS", "APRENDIZ DE COMUNICACIONES"],
    ["025656", "Aprendíz Etapa Práctica", "WENDY LORENA ARDILA PEÑALOZA", "APRENDIZ GESTIÓN TECNOLÓGICA"],
    ["025658", "Aprendíz Etapa Práctica", "ANGIE PAOLA GOMEZ PADILLA", "APRENDIZ AMBIENTE PRACTI APREN"],
    ["025662", "Aprendíz Etapa Práctica", "ELBA ALEXANDRA DELGADO CORONADO", "APRENDIZ AMBIENTE PRACTI APREN"],
    ["025665", "Aprendíz Etapa Práctica", "DARYS YANETH SUAREZ RODRIGUEZ", "APRENDIZ DPTO DE CONTABILIDAD"],
    ["025669", "Aprendíz Etapa Práctica", "YEIMMY DAYANNA DIAZ VARGAS", "APRENDIZ OFI DE MERCADEO"],
    ["025674", "Aprendíz Etapa Práctica", "KEINER DANIEL BAUTISTA ANGARITA", "APRENDIZ GESTIÓN TECNOLÓGICA"],
    ["025675", "Aprendíz Etapa Práctica", "MILDREY YARITZA PEREZ SUAREZ", "APRENDIZ DPTO PROYECCIÓN SOCIA"],
    ["025677", "Aprendíz Etapa Práctica", "KARIN ANDREA GUTIERREZ PEREZ", "APRENDIZ GESTIÓN HUMANA"],
    ["025680", "Aprendíz Etapa Práctica", "DAVID SANTIAGO WALTEROS ORTIZ", "APRENDIZ INFRAESTRUCTURA"],
    ["025691", "Aprendíz Etapa Práctica", "KAREN VIVIANA ARRIETA CASTELLANOS", "APRENDIZ PLANEACIÓN Y AUTOEVAL"],
    ["822124", "Aprendíz Etapa Práctica", "SARITH DANIELA OLARTE TORRES", "APRENDIZ DPTO EGRESADOS/PROFES"],
    ["024064", "Bienestar TC y MT", "SERGIO ANDRES DIAZ MANTILLA", "PROFESIONAL EN GESTIÓN CULTURA"],
    ["024909", "Bienestar TC y MT", "SOFIA ALEJANDRA JURADO TRASLAVIÑA", "INSTRUCTOR(A) ARMONIA CONTIGO"],
    ["324323", "Bienestar TC y MT", "DIANA CAROLINA MACHADO SANCHEZ", "PROFESIONAL DESARROLLO ESTUDIA"],
    ["372321", "Bienestar TC y MT", "CAROLINA MELENDEZ MERCHAN", "PROFESIONAL DESARROLLO SOCIAL"],
    ["109980", "Profesor de Planta", "CAROLINA RODRIGUEZ BLANCO", "PROFESOR TC ASPIRANTE MAGIS ND"],
    ["020982", "Profesor de Planta", "SILVIA JULIANA CORREA PARRA", "PROFESOR TC ASISTENTE MAGISTER"],
    ["368794", "Profesor de Planta", "PEDRO ALBERTO ARIAS QUINTERO", "PROFESOR TC"],
    ["754819", "Profesor de Planta", "ANDREA CRISTINA MARTINEZ ARDILA", "PROFESOR TC ASPIRANTE MAGISTER"],
    ["023120", "Profesor de Planta", "CARMEN SOFIA LANCHEROS DURAN", "PROFESOR TC ASPIRANTE MAGISTER"]
];

// Horarios correspondientes (Mapeados 1 a 1)
$horariosRaw = [
    "8:00 AM	12:00 PM	2:00 PM	7:00 PM	viernes igual, sale a las 6:00 pm",
    "7:00 AM	12:00 m 	2:00 PM	6:00 PM	viernes 7:00 am a 12:00 m  - 2:00 pm a 5:00 pm",
    "7:00 AM	12:30 m	1:30 PM	4:00 PM	Sabados 8:00 am a 12:00 m",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 7:00 am a 12:00 M - 2:00 PM A 6:00 pm",
    "10:00 AM	1:00 PM	2:00 PM	7:00 PM	sabados 12:00 m a 4:00 pm",
    "7:30 AM	12:00 m 	1:30 PM	6:00 PM	Viernes 7:30 am a 12:00 m - 1:30 pm a 5:30 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 5:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "7:00 AM	12:00 m 	2:00 PM	6:00 PM	viernes 7:00 am a 12:00 m - 2:00 pm A 5:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m  - 2:00 pm a 6:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m  - 2:00 pm a 6:00 pm",
    "8:00 AM	12:00 m 	1:00 PM	6:00 PM	Viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "Domingo a jueves 6:00 am a 11:00 am - 1:00 pm a 4:00 pm ; Viernes 6:00 am a 10:00 am ; descansa sabados",
    "12:00 M 	4:30 PM	5:30 PM	9:00 AM	sabados 12:00 m a 4:00 pm",
    "9:00 AM	1:00 PM	2:00 PM	7:00 PM	viernes 9:00 am a 1:00 pm - 3:00 pm a 7:00 pm",
    "8:00 AM	12:00 m 	1:00 PM	6:00 PM	Viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "6:00 AM	12:00 m 	1:00 PM	3:00 PM	sabados 10:00 am a 1:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m  - 2:00 pm a 6:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "6:00 AM	11:00 AM	1:00 PM	4:00 PM	sabados 6:00 am a 10:00 am",
    "6:00 AM	12:00 m 	1:00 PM	3:00 PM	sabados 6:00 am a 10:00 am",
    "6:00 AM	12:00 m 	1:00 PM	4:00 PM	Viernes de 6:00 a 12:00 m - 1:00 a 3:00 p.m",
    "8:00 AM	12:00 m 	2:00 PM	6:00 PM	sabados 8:00 am a 12:00 m",
    "6:00 AM	11:00 AM	12:00 m 	3:00 PM	sabados 6:00 am a 10:00 am ; se turnan cada semana 9:00 am a 1:00 pm - 2:00 pm a 6:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "6:00 AM	12:00 m 	1:00 PM	3:00 PM	sabados 6:00 am a 10:00 am",
    "6:00 AM	11:00 AM	12:00 m 	3:00 PM	sabados 6:00 am a 10:00 am",
    "6:00 AM	11:00 AM	12:00 m 	3:00 PM	sabados 6:00 am a 10:00 am ; se turnan cada semana 9:00 am a 1:00 pm - 2:00 pm a 6:00 pm",
    "6:00 AM	11:00 AM	12:00 m 	3:00 PM	sabados 6:00 am a 10:00 am ; se turnan cada semana 9:00 am a 1:00 pm - 2:00 pm a 6:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "6:00 AM	11:30 AM	1:30 PM	4:00 PM	sabados 6:00 am a 10:00 am",
    "8:00 AM	12:00 m 	1:00 PM	6:00 PM	Viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "7:00 AM	12:00 m	1:00 PM	4:00 PM	sabados 8:00 am a 12:00 m",
    "8:00 AM	12:00 m 	1:00 PM	6:00 PM	Viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "8:00 AM	12:00 m 	1:00 PM	6:00 PM	Viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "8:00 AM	12:00 m 	1:00 PM	6:00 PM	Viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "6:00 AM	10:00 AM			sabados 8:00 am a 10:00 am",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "Lunes 1:00 pm a 5:00 pm ; martes a sabado 6:00 am a 11:00 am - 1:00 pm a 4:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "6:00 AM	11:00 AM	12:00 m 	3:00 PM	sabados 6:00 am a 10:00 am ; se turnan cada semana 9:00 am a 1:00 pm - 2:00 pm a 6:00 pm",
    "7:00 AM	12:00 m 	1:00 PM	1:00 PM	Viernes 7:00 am a 12:00 m - 1:00 pm a 4:00 pm",
    "7:30 AM	12:00 m 	1:30 PM	6:00 PM	Viernes 7:30 am a 12:00 m - 1:30 pm a 5:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "7:30 AM	12:00 m	2:00 PM	6:30 PM	Viernes 7:30 am a 12:00 m - 2:00 pm a 5:30 pm",
    "lunes miercoles y viernes 1:00 pm a 9:00 pm ; martes 9:00 am a 2:00 pm - 6:00 pm a 9:00 pm ; jueves 6:00 am a 3:00 pm ; sabados 6:00 am a 10:00 am",
    "6:00 AM	10:30 AM			viernes 6:00 am a 10:00 am",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "8:00 AM	12:00 m 	1:00 PM	6:00 PM	Viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "8:00 AM	12:00 m 	1:00 PM	6:00 PM	Viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "7:00 AM	12:00 m	1:00 PM	5:00 PM	Viernes 7:00 am a 12:00 m - 1:00 pm a 4:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "7:00 AM	12:00 m 	2:00 PM	6:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm A 6:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "7:30 AM	12:00 m 	1:30 PM	6:00 PM	viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 4:30 pm",
    "7:00 AM	12:00 m	1:00 PM	5:00 PM	Viernes 7:00 am a 12:00 m - 1:00 pm a 4:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "7:30 AM	12:00 m 	1:30 PM	6:00 PM	viernes 8:00 am a 12:00 m y 1:00 pm a 5:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m y 1:00 pm a 4:30 pm",
    "8:00 AM	12:00 m 	2:00 PM	6:00 PM	Sabados 8:00 am a 12:00 m",
    "8:00 AM	12:00 m 	1:00 PM	6:00 PM	Viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m y 1:00 pm a 4:30 pm",
    "6:00 AM	11:00 AM	1:00 PM	4:00 PM	Viernes 6:00 am a 11:00 am - 1:00 pm a 3:00 pm sabados 7:00 am a 12:00 m",
    "9:00 AM	1:00 PM	2:00 PM	7:00 PM	Viernes 9:00 am a 1:00 pm - 3:00 pm a 7:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m y 1:00 pm a 4:30 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m - 1:00 pm a 5:00 pm",
    "7:30 AM	12:00 m 	1:00 PM	5:30 PM	Viernes 7:30 am a 12:00 m y 1:00 pm a 4:30 pm",
    "8:00 AM	12:00 m 	1:00 PM	6:00 PM	Viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	6:00 PM	Sabados 8:00 am a 12:00 m",
    "8:00 AM	12:00 m 	1:00 PM	6:00 PM	Viernes 8:00 am a 12:00 m - 1:00 pm a 5:00 pm",
    "7:00 AM	12:00 m 	1:00 PM	5:00 PM	viernes 7:00 am a 12:00 m - 1:00 pm a 4:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	6:00 PM	Sabados 8:00 am a 12:00 m",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	6:00 PM	Sabados 8:00 am a 12:00 m",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm",
    "8:00 AM	12:00 m 	2:00 PM	7:00 PM	viernes 8:00 am a 12:00 m - 2:00 pm a 6:00 pm"
];

try {
    $pdo->beginTransaction();

    // Asegurar Horario Maestro "Administrativo"
    $stmtH = $pdo->prepare("SELECT id FROM horarios WHERE nombre = 'Administrativo' LIMIT 1");
    $stmtH->execute();
    $idHorarioBase = $stmtH->fetchColumn();
    if (!$idHorarioBase) {
        $stmtIH = $pdo->prepare("INSERT INTO horarios (nombre) VALUES ('Administrativo') RETURNING id");
        $stmtIH->execute();
        $idHorarioBase = $stmtIH->fetchColumn();
    }

    foreach ($personasRaw as $idx => $per) {
        $idExcel = $per[0];
        $tipo = $per[1];
        $nombreRaw = $per[2];
        $cargoNom = $per[3];
        $horarioStr = $horariosRaw[$idx] ?? '';

        $nombre = mb_convert_case($nombreRaw, MB_CASE_TITLE, "UTF-8");

        // 1. Asegurar Cargo
        $stmtC = $pdo->prepare("SELECT id FROM cargos WHERE nombre = ? LIMIT 1");
        $stmtC->execute([$cargoNom]);
        $idCargo = $stmtC->fetchColumn();
        if (!$idCargo) {
            $stmtIC = $pdo->prepare("INSERT INTO cargos (nombre) VALUES (?) RETURNING id");
            $stmtIC->execute([$cargoNom]);
            $idCargo = $stmtIC->fetchColumn();
        }

        // 2. Insertar/Actualizar Empleado
        $empleado = buscarEmpleadoPorIdONombre($pdo, $idExcel, $nombre);
        $idEmpleado = $empleado ? $empleado['id'] : null;

        if (!$idEmpleado) {
            $stmtIE = $pdo->prepare("INSERT INTO empleados (id_reloj, nombre_completo, documento, id_cargo, id_horario, estado) 
                                     VALUES (?, ?, ?, ?, ?, 'activo') RETURNING id");
            $stmtIE->execute([$idExcel, $nombre, $idExcel, $idCargo, $idHorarioBase]);
            $idEmpleado = $stmtIE->fetchColumn();
        } else {
            $stmtUE = $pdo->prepare("UPDATE empleados SET nombre_completo = ?, id_cargo = ?, id_horario = ? WHERE id = ?");
            $stmtUE->execute([$nombre, $idCargo, $idHorarioBase, $idEmpleado]);
        }

        // 3. Vincular Reloj (Limpiar primero para evitar duplicados en empleado_relojes)
        $pdo->prepare("DELETE FROM empleado_relojes WHERE id_empleado = ?")->execute([$idEmpleado]);
        $pdo->prepare("INSERT INTO empleado_relojes (id_empleado, id_reloj) VALUES (?, ?)")->execute([$idEmpleado, $idExcel]);

        // 4. Limpiar horarios semanales antiguos
        $pdo->prepare("DELETE FROM horarios_semanales WHERE id_empleado = ?")->execute([$idEmpleado]);

        // 5. Parsear Horario (Lógica simplificada)
        // ... (resto de la lógica igual)
        // Estructura: L-J: Bloque1 | Bloque2 | Variaciones V-S
        $parts = preg_split('/\s+/', trim(str_replace("\t", " ", $horarioStr)));
        
        $entAM = normalizarHora($parts[0] . ' ' . ($parts[1] ?? ''));
        $salAM = normalizarHora(($parts[2] ?? '') . ' ' . ($parts[3] ?? ''));
        $entPM = normalizarHora(($parts[4] ?? '') . ' ' . ($parts[5] ?? ''));
        $salPM = normalizarHora(($parts[6] ?? '') . ' ' . ($parts[7] ?? ''));

        // Lunes a Jueves (1-4)
        for ($d = 1; $d <= 4; $d++) {
            $pdo->prepare("INSERT INTO horarios_semanales (id_empleado, dia_semana, entrada_am, salida_am, entrada_pm, salida_pm) 
                           VALUES (?, ?, ?, ?, ?, ?)")->execute([$idEmpleado, $d, $entAM, $salAM, $entPM, $salPM]);
        }

        // Viernes (5)
        $entV = $entAM; $salV = $salAM; $entPV = $entPM; $salPV = $salPM;
        if (stripos($horarioStr, 'viernes') !== false) {
             // Buscar patrones tipo "7:00 am a 12:00 m - 2:00 pm a 5:00 pm"
             if (preg_match('/viernes\s+(\d+:\d+\s*\w+)\s+a\s+(\d+:\d+\s*\w+)\s*-\s*(\d+:\d+\s*\w+)\s+a\s+(\d+:\d+\s*\w+)/i', $horarioStr, $mV)) {
                 $entV = normalizarHora($mV[1]); $salV = normalizarHora($mV[2]); $entPV = normalizarHora($mV[3]); $salPV = normalizarHora($mV[4]);
             } elseif (preg_match('/sale a las (\d+:\d+\s*\w+)/i', $horarioStr, $mV)) {
                 $salPV = normalizarHora($mV[1]);
             }
        }
        $pdo->prepare("INSERT INTO horarios_semanales (id_empleado, dia_semana, entrada_am, salida_am, entrada_pm, salida_pm) 
                       VALUES (?, ?, ?, ?, ?, ?)")->execute([$idEmpleado, 5, $entV, $salV, $entPV, $salPV]);

        // Sábado (6)
        if (preg_match('/sabados?\s+(\d+:\d+\s*\w+)\s+a\s+(\d+:\d+\s*\w+)/i', $horarioStr, $mS)) {
            $entS = normalizarHora($mS[1]); $salS = normalizarHora($mS[2]);
            $pdo->prepare("INSERT INTO horarios_semanales (id_empleado, dia_semana, entrada_am, salida_am) 
                           VALUES (?, ?, ?, ?)")->execute([$idEmpleado, 6, $entS, $salS]);
        }
    }

    $pdo->commit();
    echo "Importación de Administrativos completada con éxito.\n";
    echo "Total procesados: " . count($personasRaw) . "\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}
