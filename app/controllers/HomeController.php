<?php
class HomeController
{
    public static function index()
    {
        $user = (new AuthService())->currentUser();
        render_page('home/index', array('user' => $user), 'Accueil');
    }
}
