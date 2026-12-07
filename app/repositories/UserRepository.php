<?php
class UserRepository
{
    private $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function emailExists($email, $excludeId = 0)
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $statement->execute(array((string)$email, (int)$excludeId));
        return (bool)$statement->fetchColumn();
    }

    public function findByEmail($email)
    {
        $statement = $this->pdo->prepare('SELECT * FROM users WHERE email = ? COLLATE NOCASE LIMIT 1');
        $statement->execute(array((string)$email));
        return $statement->fetch();
    }

    public function find($id)
    {
        $statement = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $statement->execute(array((int)$id));
        return $statement->fetch();
    }

    public function create($nom, $prenom, $email, $hash, $telephone, $role = 'membre')
    {
        $statement = $this->pdo->prepare('INSERT INTO users(nom, prenom, email, password_hash, telephone, role, created_at) VALUES(?,?,?,?,?,?,?)');
        $statement->execute(array((string)$nom, (string)$prenom, (string)$email, (string)$hash,
            (string)$telephone, $role === 'admin' ? 'admin' : 'membre', date('Y-m-d H:i:s')));
        return (int)$this->pdo->lastInsertId();
    }

    public function updateProfile($id, array $values)
    {
        $statement = $this->pdo->prepare('UPDATE users SET nom = ?, prenom = ?, telephone = ? WHERE id = ?');
        return $statement->execute(array($values['nom'], $values['prenom'], $values['telephone'], (int)$id));
    }

    public function updateEmail($id, $email)
    {
        $statement = $this->pdo->prepare('UPDATE users SET email = ? WHERE id = ?');
        return $statement->execute(array((string)$email, (int)$id));
    }

    public function updatePassword($id, $hash)
    {
        $statement = $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        return $statement->execute(array((string)$hash, (int)$id));
    }

    public function setPerPage($id, $perPage)
    {
        $statement = $this->pdo->prepare('UPDATE users SET per_page = ? WHERE id = ?');
        return $statement->execute(array((int)$perPage, (int)$id));
    }

    public function members($limit, $offset)
    {
        $statement = $this->pdo->prepare("SELECT id, nom, prenom, email, telephone, created_at FROM users WHERE role = 'membre' ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $statement->bindValue(1, (int)$limit, PDO::PARAM_INT);
        $statement->bindValue(2, (int)$offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countMembers()
    {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'membre'")->fetchColumn();
    }
}
