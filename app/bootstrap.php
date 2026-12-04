<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_DIR', __DIR__);
define('UPLOAD_DIR', APP_ROOT . '/uploads');

if (!is_file(APP_DIR . '/config.php')) {
    header('Location: install.php');
    exit;
}

$GLOBALS['config'] = require APP_DIR . '/config.php';

if (!empty($GLOBALS['config']['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

date_default_timezone_set('Europe/Berlin');
mb_internal_encoding('UTF-8');

require APP_DIR . '/lib/helpers.php';
require APP_DIR . '/lib/db.php';
require APP_DIR . '/lib/auth.php';
require APP_DIR . '/lib/mailer.php';
require APP_DIR . '/lib/images.php';
require APP_DIR . '/lib/linkinfo.php';
require APP_DIR . '/lib/wishes.php';

start_session();
send_security_headers();
