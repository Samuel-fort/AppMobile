<?php
class LoginAttemptRepository
{
    private $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function isLimited($email, $ip)
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE attempted_at >= ? AND (email = ? COLLATE NOCASE OR ip = ?)');
        $statement->execute(array(date('Y-m-d H:i:s', strtotime('-' . LOGIN_WINDOW_MINUTES . ' minutes')), (string)$email, (string)$ip));
        return (int)$statement->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
    }

    public function add($email, $ip)
    {
        $statement = $this->pdo->prepare('INSERT INTO login_attempts(email,ip,attempted_at) VALUES(?,?,?)');
        $statement->execute(array((string)$email, (string)$ip, date('Y-m-d H:i:s')));
    }

    public function clearEmail($email)
    {
        $statement = $this->pdo->prepare('DELETE FROM login_attempts WHERE email = ? COLLATE NOCASE');
        $statement->execute(array((string)$email));
    }
}
