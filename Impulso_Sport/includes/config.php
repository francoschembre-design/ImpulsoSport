<?php
// CONFIGURACIÓN GENERAL · Impulso Deportes
// Estos valores los usa tanto la tienda pública como el panel admin.

// Polyfills mb_* por si el hosting no trae la extensión mbstring.
if (!function_exists('mb_strtolower')) {
    function mb_strtolower($s, $enc = null) { return strtolower((string)$s); }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen($s, $enc = null) { return strlen((string)$s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $length = null, $enc = null) {
        return $length === null ? substr((string)$s, $start) : substr((string)$s, $start, $length);
    }
}

define('NOMBRE_TIENDA',       'IMPULSO DEPORTES');
define('TAGLINE',             'Lleva tu pasión al siguiente nivel');
define('WHATSAPP_NUMERO',     '584141451010');     // 0414-1451010 en formato internacional
define('WHATSAPP_DISPLAY',    '0414-145-1010');
define('MONEDA',              '$');
define('LOGO_PATH',           '/assets/img/logo.png');
define('STOCK_ALERTA_MINIMO', 5);
define('INSTAGRAM_URL',       'https://www.instagram.com/impulsodeportes/');
define('INSTAGRAM_USER',      '@impulsodeportes');
define('EMAIL_CONTACTO',      'contacto@impulsodeportes.com');
define('CIUDAD_TIENDA',       'San Cristóbal, Táchira');

// Sesión admin: expira a las 2h de inactividad
define('SESION_TIMEOUT', 7200);
