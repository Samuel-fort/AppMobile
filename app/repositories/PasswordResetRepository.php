<?php
class PasswordResetRepository
{
    private $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function invalidateForUser($userId)
    {
        $statement = $this->pdo->prepare('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL');
        $statement->execute(array(date('Y-m-d H:i:s'), (int)$userId));
    }

    public function create($userId, $hash)
    {
        $statement = $this->pdo->prepare('INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,?)');
        $statement->execute(array((int)$userId, (string)$hash, date('Y-m-d H:i:s', strtotime('+' . RESET_TOKEN_MINUTES . ' minutes'))));
    }

    public function findValid($hash)
    {
        $statement = $this->pdo->prepare('SELECT * FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at > ?');
        $statement->execute(array((string)$hash, date('Y-m-d H:i:s')));
        return $statement->fetch();
    }

    public function markUsed($id)
    {
        $statement = $this->pdo->prepare('UPDATE password_resets SET used_at=? WHERE id=? AND used_at IS NULL');
        $statement->execute(array(date('Y-m-d H:i:s'), (int)$id));
    }
}
