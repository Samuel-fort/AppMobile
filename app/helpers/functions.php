<?php
function e($value)
{
    return htmlspecialchars((string)($value === null ? '' : $value), ENT_QUOTES, 'UTF-8');
}

function url($path)
{
    $base = '';
    if (class_exists('Flight')) {
        $request = Flight::request();
        $base = isset($request->base) ? rtrim($request->base, '/') : '';
    }
    return $base . '/' . ltrim((string)$path, '/');
}

function flash($type, $message)
{
    if (!isset($_SESSION['_flash'])) {
        $_SESSION['_flash'] = array();
    }
    $_SESSION['_flash'][] = array('type' => $type, 'message' => $message);
}

function csrf_token()
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function old($field, $default = '')
{
    return isset($_SESSION['_old'][$field]) ? $_SESSION['_old'][$field] : $default;
}

function format_date($datetime)
{
    if (!$datetime) {
        return 'Non renseignée';
    }
    $timestamp = strtotime($datetime);
    return $timestamp ? date('d/m/Y à H:i', $timestamp) : 'Non renseignée';
}

function loan_status_label($status)
{
    $labels = array(
        'en_attente' => 'En attente de validation',
        'en_cours' => 'En cours',
        'refuse' => 'Refusé',
        'retourne' => 'Retourné',
        'annule' => 'Annulé'
    );
    return isset($labels[$status]) ? $labels[$status] : 'Statut inconnu';
}

function redirect_to($path)
{
    Flight::redirect(url($path));
    exit;
}

function render_page($view, array $data = array(), $title = 'Mini-bibliothèque', array $breadcrumbs = array())
{
    $viewFile = __DIR__ . '/../views/' . $view . '.php';
    if (!is_file($viewFile)) {
        throw new RuntimeException('Vue introuvable : ' . $view);
    }
    extract($data, EXTR_SKIP);
    $pageTitle = $title;
    $crumbs = $breadcrumbs;
    ob_start();
    require $viewFile;
    $content = ob_get_clean();
    require __DIR__ . '/../views/layout.php';
}

function not_found()
{
    http_response_code(404);
    Flight::response()->status(404);
    render_page('errors/404', array(), 'Page introuvable', array());
}

function forbidden($message = 'Accès refusé.')
{
    http_response_code(403);
    Flight::response()->status(403);
    render_page('errors/403', array('message' => $message), 'Accès refusé', array());
    exit;
}

function db()
{
    return Flight::db();
}

function current_path()
{
    return parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
}

function safe_local_path($value, $fallback = '/')
{
    if (!is_scalar($value)) {
        return $fallback;
    }
    $value = (string)$value;
    if ($value === '' || substr($value, 0, 1) !== '/' || substr($value, 0, 2) === '//') {
        return $fallback;
    }
    return $value;
}

function remember_old(array $values)
{
    unset($values['password'], $values['confirm_password'], $values['current_password'], $values['new_password']);
    $_SESSION['_old'] = $values;
}
