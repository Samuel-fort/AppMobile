<?php
class AuthController
{
    private static function guestOnly()
    {
        if ((new AuthService())->currentUser()) {
            redirect_to('/');
        }
    }

    public static function showRegister()
    {
        self::guestOnly();
        render_page('auth/register', array('values' => array(), 'errors' => array()), 'Inscription',
            array(array('Accueil', '/')));
    }

    public static function validateRegisterAjax()
    {
        self::guestOnly();
        header('Content-Type: application/json; charset=utf-8');
        $repository = new UserRepository(db());
        $result = Validator::validateRegister($_POST, $repository);
        echo json_encode(array('ok' => $result['ok'], 'errors' => $result['errors'], 'values' => $result['values']));
    }

    public static function postRegister()
    {
        self::guestOnly();
        $repository = new UserRepository(db());
        $result = Validator::validateRegister($_POST, $repository);
        if (!$result['ok']) {
            remember_old($result['values']);
            render_page('auth/register', array('values' => $result['values'], 'errors' => $result['errors']), 'Inscription',
                array(array('Accueil', '/')));
            return;
        }
        (new UserService($repository))->register($result['values'], $_POST['password'], 'membre');
        unset($_SESSION['_old']);
        flash('success', 'Votre inscription est enregistrée. Vous pouvez vous connecter.');
        redirect_to('/login');
    }

    public static function login()
    {
        self::guestOnly();
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $next = safe_local_path(isset($_GET['next']) ? $_GET['next'] : '/', '/');
            render_page('auth/login', array('next' => $next, 'errors' => array()), 'Connexion',
                array(array('Accueil', '/')));
            return;
        }
        $result = Validator::validateLogin($_POST);
        $next = safe_local_path($_POST['next'] ?? '/', '/');
        if (!$result['ok']) {
            remember_old($result['values']);
            render_page('auth/login', array('next' => $next,
                'errors' => $result['errors']), 'Connexion', array(array('Accueil', '/')));
            return;
        }
        $email = $result['values']['email'];
        if (empty($_SESSION['_dummy_password_hash'])) {
            $_SESSION['_dummy_password_hash'] = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        }
        $attempts = new LoginAttemptRepository(db());
        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        if ($attempts->isLimited($email, $ip)) {
            remember_old(array('email' => $email));
            flash('error', 'Trop de tentatives. Réessayez dans quelques minutes.');
            redirect_to('/login?next=' . rawurlencode($next));
        }
        $users = new UserRepository(db());
        $user = $users->findByEmail($email);
        $password = (string)$_POST['password'];
        $valid = $user ? password_verify($password, $user['password_hash']) :
            password_verify($password, $_SESSION['_dummy_password_hash']);
        if (!$user || !$valid) {
            $attempts->add($email, $ip);
            remember_old(array('email' => $email));
            flash('error', 'Identifiants incorrects.');
            redirect_to('/login?next=' . rawurlencode($next));
        }
        $attempts->clearEmail($email);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['last_activity'] = time();
        $fallback = $user['role'] === 'admin' ? '/admin/dashboard' : '/books';
        redirect_to($next === '/' ? $fallback : $next);
    }

    public static function logout()
    {
        unset($_SESSION['user_id']);
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], '', $params['secure'], $params['httponly']);
        }
        session_destroy();
        session_start();
        flash('success', 'Vous êtes déconnecté.');
        redirect_to('/');
    }

    public static function forgotPassword()
    {
        self::guestOnly();
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            render_page('auth/forgot', array('errors' => array()), 'Mot de passe oublié',
                array(array('Accueil', '/'), array('Connexion', '/login')));
            return;
        }
        $email = trim(Validator::inputString($_POST['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $user = (new UserRepository(db()))->findByEmail($email);
            if ($user) {
                $resets = new PasswordResetRepository(db());
                $resets->invalidateForUser($user['id']);
                $token = bin2hex(random_bytes(32));
                $resets->create($user['id'], hash('sha256', $token));
                (new MailSimulator())->sendReset($user['email'], $token);
            }
        }
        flash('information', 'Si cette adresse existe, un lien de réinitialisation a été envoyé.');
        redirect_to('/forgot-password');
    }

    public static function resetPassword($token)
    {
        self::guestOnly();
        $resetRepo = new PasswordResetRepository(db());
        $reset = $resetRepo->findValid(hash('sha256', (string)$token));
        if (!$reset) {
            flash('error', 'Ce lien n’est plus valide.');
            redirect_to('/forgot-password');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            render_page('auth/reset', array('token' => $token, 'errors' => array()), 'Nouveau mot de passe',
                array(array('Accueil', '/'), array('Connexion', '/login')));
            return;
        }
        $result = Validator::validatePassword($_POST);
        if (!$result['ok']) {
            render_page('auth/reset', array('token' => $token, 'errors' => $result['errors']),
                'Nouveau mot de passe', array(array('Accueil', '/'), array('Connexion', '/login')));
            return;
        }
        $userId = (int)$reset['user_id'];
        (new UserRepository(db()))->updatePassword($userId, password_hash($_POST['password'], PASSWORD_DEFAULT));
        $resetRepo->markUsed($reset['id']);
        flash('success', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
        redirect_to('/login');
    }
}
