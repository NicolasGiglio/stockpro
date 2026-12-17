<?php
/**
 * Configuración general de StockPro.
 * Para producción, mover las credenciales a variables de entorno.
 */
declare(strict_types=1);

define('APP_NAME', 'StockPro');

define('DB_HOST', getenv('STOCKPRO_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('STOCKPRO_DB_NAME') ?: 'stockpro');
define('DB_USER', getenv('STOCKPRO_DB_USER') ?: 'root');
define('DB_PASS', getenv('STOCKPRO_DB_PASS') ?: '');

define('ITEMS_POR_PAGINA', 8);

date_default_timezone_set('America/Argentina/Buenos_Aires');
