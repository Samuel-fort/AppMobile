<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers/functions.php';

date_default_timezone_set('Indian/Antananarivo');
$secureCookie = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_set_cookie_params(0, '/', '', $secureCookie, true);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$applyLegacySameSite = function () use ($secureCookie) {
    if (PHP_VERSION_ID < 70300 && !headers_sent()) {
        header_remove('Set-Cookie');
        $sessionCookie = session_name() . '=' . rawurlencode(session_id()) . '; Path=/; HttpOnly; SameSite=Lax';
        if ($secureCookie) {
            $sessionCookie .= '; Secure';
        }
        header('Set-Cookie: ' . $sessionCookie, false);
    }
};
$applyLegacySameSite();

spl_autoload_register(function ($class) {
    foreach (array('controllers', 'services', 'repositories') as $directory) {
        $file = __DIR__ . '/' . $directory . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

Flight::register('db', 'PDO', array(
    'sqlite:' . DB_PATH,
    null,
    null,
    array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC)
), function ($pdo) {
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
});

Flight::set('flight.views.path', __DIR__ . '/views');

Flight::before('start', function () use ($applyLegacySameSite) {
    if (!empty($_SESSION['user_id'])) {
        if (isset($_SESSION['last_activity']) &&
            time() - (int)$_SESSION['last_activity'] > SESSION_IDLE_MINUTES * 60) {
            $_SESSION = array();
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], '', $params['secure'], $params['httponly']);
            }
            session_destroy();
            session_start();
            $applyLegacySameSite();
            flash('information', 'Votre session a expiré, veuillez vous reconnecter.');
        } else {
            $_SESSION['last_activity'] = time();
        }
    }
    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $submitted = isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : '';
        if ($submitted === '' && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $submitted = (string)$_SERVER['HTTP_X_CSRF_TOKEN'];
        }
        if (empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $submitted)) {
            http_response_code(403);
            Flight::response()->status(403);
            render_page('errors/403', array('message' => 'Votre formulaire a expiré, veuillez réessayer.'), 'Formulaire expiré', array());
            exit;
        }
    }
});

Flight::map('notFound', function () {
    not_found();
});
Flight::map('error', function ($exception) {
    $directory = dirname(APP_LOG_PATH);
    if (!is_dir($directory) && !mkdir($directory, 0775, true)) {
        error_log('Impossible de créer le dossier de journalisation.');
    }
    error_log(date('Y-m-d H:i:s') . ' ' . (string)$exception . PHP_EOL, 3, APP_LOG_PATH);
    http_response_code(500);
    Flight::response()->status(500);
    render_page('errors/500', array(), 'Erreur', array());
});

require_once __DIR__ . '/routes.php';
