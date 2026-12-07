<?php
class MailSimulator
{
    public function sendReset($email, $token)
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
        $link = $scheme . '://' . $host . url('/reset-password/' . rawurlencode($token));
        $directory = dirname(MAIL_LOG_PATH);
        if (!is_dir($directory) && !mkdir($directory, 0775, true)) {
            throw new RuntimeException('Impossible de créer le dossier de courrier.');
        }
        $entry = "Destinataire : " . $email . "\nObjet : Réinitialisation du mot de passe\nLien : " . $link . "\n\n";
        if (file_put_contents(MAIL_LOG_PATH, $entry, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Impossible d’écrire le courrier de réinitialisation.');
        }
    }
}
