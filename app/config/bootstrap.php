
<?php

/*
|--------------------------------------------------------------------------
| Application Bootstrap
|--------------------------------------------------------------------------
| Loads shared configuration and security functions.
*/

date_default_timezone_set('Africa/Nairobi');

// Configure session security.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) &&
                    $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Load application dependencies.
require_once __DIR__ . '/database.php';

require_once dirname(__DIR__) . '/helpers/security.php';

require_once dirname(__DIR__) . '/services/AuthService.php';

require_once dirname(__DIR__) . '/services/PatientService.php';

require_once dirname(__DIR__) . '/services/DoctorService.php';

require_once dirname(__DIR__) . '/services/AppointmentService.php';

require_once dirname(__DIR__) . '/services/AdminService.php';

