<?php
class AuthService
{
    public function currentUser()
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        $statement = db()->prepare('SELECT id, nom, prenom, email, telephone, role, per_page, created_at FROM users WHERE id = ?');
        $statement->execute(array((int)$_SESSION['user_id']));
        $user = $statement->fetch();
        if (!$user) {
            unset($_SESSION['user_id']);
            return null;
        }
        return $user;
    }

    public function requireLogin()
    {
        $user = $this->currentUser();
        if (!$user) {
            $next = current_path();
            if (!empty($_SERVER['QUERY_STRING'])) {
                $next .= '?' . $_SERVER['QUERY_STRING'];
            }
            redirect_to('/login?next=' . rawurlencode($next));
        }
        return $user;
    }

    public function requireRole($role)
    {
        $user = $this->requireLogin();
        if ($user['role'] !== $role) {
            forbidden();
        }
        return $user;
    }

    public function requireMember()
    {
        return $this->requireRole('membre');
    }
}
