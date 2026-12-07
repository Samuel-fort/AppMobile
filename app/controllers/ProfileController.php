<?php
class ProfileController
{
    public static function index()
    {
        $user = (new AuthService())->requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::update($user);
            return;
        }
        render_page('profile/index', array('user' => $user, 'errors' => array()), 'Profil',
            array(array('Profil', '/profile')));
    }

    private static function update($user)
    {
        $action = (string)($_POST['section'] ?? '');
        $users = new UserService(new UserRepository(db()));
        $audit = new AuditRepository(db());
        if ($action === 'info') {
            $result = Validator::validateProfileInfo($_POST);
            if (!$result['ok']) {
                remember_old($result['values']);
                render_page('profile/index', array('user' => $user, 'errors' => $result['errors']), 'Profil',
                    array(array('Profil', '/profile')));
                return;
            }
            $users->updateProfile($user['id'], $result['values']);
            flash('success', 'Vos informations ont été modifiées.');
        } elseif ($action === 'password') {
            $fullUser = $users->find($user['id']);
            if (!password_verify(Validator::inputString($_POST['current_password'] ?? ''), $fullUser['password_hash'])) {
                render_page('profile/index', array('user' => $user,
                    'errors' => array('current_password' => 'L’ancien mot de passe est incorrect.')), 'Profil',
                    array(array('Profil', '/profile')));
                return;
            }
            $result = Validator::validatePassword(array('password' => $_POST['new_password'] ?? '',
                'confirm_password' => $_POST['confirm_password'] ?? ''));
            if (!$result['ok']) {
                remember_old(array());
                render_page('profile/index', array('user' => $user, 'errors' => $result['errors']), 'Profil',
                    array(array('Profil', '/profile')));
                return;
            }
            $users->updatePassword($user['id'], password_hash($_POST['new_password'], PASSWORD_DEFAULT));
            session_regenerate_id(true);
            $audit->add($user['id'], 'changement de mot de passe', 'utilisateur', $user['id'], 'Mot de passe modifié');
            flash('success', 'Votre mot de passe a été modifié.');
        } elseif ($action === 'email') {
            $fullUser = $users->find($user['id']);
            if (!password_verify(Validator::inputString($_POST['current_password'] ?? ''), $fullUser['password_hash'])) {
                render_page('profile/index', array('user' => $user,
                    'errors' => array('email_password' => 'Le mot de passe actuel est incorrect.')), 'Profil',
                    array(array('Profil', '/profile')));
                return;
            }
            $result = Validator::validateEmail($_POST, $users, $user['id']);
            if (!$result['ok']) {
                remember_old($result['values']);
                render_page('profile/index', array('user' => $user, 'errors' => $result['errors']), 'Profil',
                    array(array('Profil', '/profile')));
                return;
            }
            $users->updateEmail($user['id'], $result['values']['email']);
            $audit->add($user['id'], 'changement d’e-mail', 'utilisateur', $user['id'], 'Adresse modifiée');
            flash('success', 'Votre adresse e-mail a été modifiée.');
        } elseif ($action === 'preference') {
            $perPage = (int)($_POST['per_page'] ?? 0);
            if (!in_array($perPage, array(10, 20, 50), true)) {
                render_page('profile/index', array('user' => $user,
                    'errors' => array('per_page' => 'Choisissez une taille de page valide.')), 'Profil',
                    array(array('Profil', '/profile')));
                return;
            }
            $users->setPerPage($user['id'], $perPage);
            flash('success', 'Votre préférence d’affichage a été enregistrée.');
        } else {
            flash('error', 'La demande n’est pas valide.');
            redirect_to('/profile');
        }
        redirect_to('/profile');
    }
}
