<?php
class CategoryRepository
{
    private $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function all()
    {
        return $this->pdo->query('SELECT id, nom, created_at FROM categories ORDER BY nom COLLATE NOCASE')->fetchAll();
    }
    public function listing($limit, $offset)
    {
        $statement = $this->pdo->prepare('SELECT id, nom, created_at FROM categories ORDER BY nom COLLATE NOCASE LIMIT ? OFFSET ?');
        $statement->bindValue(1, (int)$limit, PDO::PARAM_INT);
        $statement->bindValue(2, (int)$offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }
    public function countAll()
    {
        return (int)$this->pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    }
    public function find($id)
    {
        $statement = $this->pdo->prepare('SELECT * FROM categories WHERE id = ?');
        $statement->execute(array((int)$id));
        return $statement->fetch();
    }
    public function nameExists($name, $excludeId = 0)
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM categories WHERE nom = ? COLLATE NOCASE AND id <> ? LIMIT 1');
        $statement->execute(array((string)$name, (int)$excludeId));
        return (bool)$statement->fetchColumn();
    }
    public function create($name)
    {
        $statement = $this->pdo->prepare('INSERT INTO categories(nom, created_at) VALUES(?, ?)');
        return $statement->execute(array((string)$name, date('Y-m-d H:i:s')));
    }
    public function update($id, $name)
    {
        $statement = $this->pdo->prepare('UPDATE categories SET nom = ? WHERE id = ?');
        return $statement->execute(array((string)$name, (int)$id));
    }
    public function delete($id)
    {
        $statement = $this->pdo->prepare('DELETE FROM categories WHERE id = ?');
        return $statement->execute(array((int)$id));
    }
    public function bookCount($id)
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM books WHERE category_id = ?');
        $statement->execute(array((int)$id));
        return (int)$statement->fetchColumn();
    }
}
