<?php

$title = "Predicci&oacute;n de pasadas de Sat&eacute;lites en l&iacute;nea";

$bad_server = "Acceso no autorizado";

$detection = "Hemos detectado que Ud. est&aacute; tratando de usar la p&aacute;gina web de AMSAT en una forma tal, que el dise&ntilde;o de &eacute;sta no acepta. Lamentamos que no podamos aceptar m&aacute;s peticiones desde fuera del dominio de AMSAT para el programa de predicciones. Es posible que Usted tambi&eacute;n pueda ver este programa si est&aacute; usando programas Anti-Virus tales como Norton Internet Security, el que no nos permite determinar el sitio desde donde se origin&oacute; la petici&oacute;n (URL Authentication). Si &eacute;ste es el caso, por favor revise las instrucciones de su programa anti-virus para permitir que AMSAT.ORG pueda detectar al originario.";

$apology = "Lamentamos si Usted experimenta cualquier inconveniente y lo motivamos a que use el sitio de acuerdo a como est&aacute; dise&ntilde;ado.";

// results table header information

// do not translate the next line
$tHead=array();
        $tHead[0] = "Fecha (UTC)";
        $tHead[1] = "AOS (UTC)";
        $tHead[2] = "Duraci&oacute;n";
        $tHead[3] = "AOS<br>Azimut";
        $tHead[4] = "M&aacute;xima<br>Elevaci&oacute;n";
        $tHead[5] = "Max El <br>Azimut";
        $tHead[6] = "LOS<br>Azimut";
        $tHead[7] = "LOS (UTC)";
// error strings

$OR="o";
$sorry = "No hay resultados de predicci&oacute;n";

$sorryDetail = "Lo lamentamos. No hay resultados para su predicci&oacute;n. Si Usted cree que esto es un error en nuestro programa de predicci&oacute;n, por favor use el formulario de informe de errores ubicado al pi&eacute; de esta p&aacute;gina para notificar al equipo a cargo de la Web.";

$instructions = "Por favor seleccione un sat&eacute;lite y provea su latitud, longitud y elevaci&oacute;n o calcule estos datos a partir de su cuadrado de <br>grilla. Si Usted lo desea, guardaremos esta informaci&oacute;n de posici&oacute;n en una cookie en su <br>sistema para futuras predicciones.";

$posInvalid = "Se detectaron latitud y longitude no v&aacute;lidas - tratando de computar desde cuadrado de grilla";

$posBad = "Su latitud o longitud no est&aacute;n entradas correctamente.&nbsp;</span>Lat y Lon deben ser grados y decimales y no deben contener ni espacios ni puntuaciones, excepto el punto decimal (punto).";

$badEle = "Error - Su elevaci&oacute;n no puede ser mayor que 8840 metros ni menor que -396 metros";

$show = "Muestra Predicciones para el";

$forNext = "para las pr&oacute;ximas";

$passes = "Pasadas";

$gridCalc = "Calcula Latitud y Longitud<br>desde cuadrado de grilla";

$bCalcPos = "Calcula Posici&oacute;n";

// position information

$decLat = "Entre Latitud decimal";

$decLng = "Entre Longitud decimal";

$elev = "Elevaci&oacute;n (Metros AMSL)";


// directions

$north = "Norte";
$south = "Sur";
$east = "Este";
$west = "Oeste";

$or="o";

$predict = "Predecir";

$savePos = "Guarda mi ubicaci&oacute;n para uso futuro";

$example = "*ejemplo XX.xxxxx";

$resultsShown = "Sus resultados se muestran arriba";
$viewLocation = "Ver la ubicaci&oacute;n actual del";
$morePasses = "Use el formulario de mas abajo para requerir nuevas predicciones de pasadas";

$sw="Para obtener el mas completo software ofrecido por AMSAT, visita <a href=$AMSAT_Store>el almac&eacute;n de AMSAT</a>";

$kd2bd = "Basado en el Programa Predict, cortes&iacute;a de John Magliacane, KD2BD";

$w0eec = "Conceptos de aplicaci&oacute;n de la Web y desarrollo por Emily Clarke, W0EEC";


$celestrak = "Elementos Keplerianos provistos por cortes&iacute;a de <a href=\"http://www.celestrak.com\">Dr. T.S. Kelso y Celestrak</a><br>Elementos Kleperianos actualizados a las";

// in the next line change the language, name and callsign as translator

$translator = "Traducci&oacute;n al idioma Espa&ntilde;ol por Ignacio Mart&iacute;nez, CE2MH";
?>
