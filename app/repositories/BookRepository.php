<?php
class BookRepository
{
    private $pdo;
    private $availability = "(SELECT l.status FROM loans l WHERE l.book_id = b.id AND l.status IN ('en_attente','en_cours') LIMIT 1)";
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function find($id, $includeDeleted = false)
    {
        $sql = 'SELECT b.*, c.nom AS category_name, ' . $this->availability . ' AS open_status,
          (SELECT l.due_at FROM loans l WHERE l.book_id = b.id AND l.status = \'en_cours\' LIMIT 1) AS open_due_at
          FROM books b JOIN categories c ON c.id = b.category_id WHERE b.id = ?';
        if (!$includeDeleted) { $sql .= ' AND b.deleted_at IS NULL'; }
        $statement = $this->pdo->prepare($sql);
        $statement->execute(array((int)$id));
        return $statement->fetch();
    }

    public function listing(array $filters, $limit, $offset)
    {
        $where = array('b.deleted_at IS NULL');
        $parameters = array();
        if ($filters['q'] !== '') {
            $query = str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $filters['q']);
            $where[] = "(b.titre LIKE ? ESCAPE '\\' OR b.auteur LIKE ? ESCAPE '\\')";
            $parameters[] = '%' . $query . '%';
            $parameters[] = '%' . $query . '%';
        }
        if ($filters['category'] > 0) {
            $where[] = 'b.category_id = ?';
            $parameters[] = $filters['category'];
        }
        if ($filters['availability'] === 'available') {
            $where[] = $this->availability . ' IS NULL';
        } elseif ($filters['availability'] === 'unavailable') {
            $where[] = $this->availability . ' IS NOT NULL';
        }
        $sorts = array('titre' => 'b.titre', 'auteur' => 'b.auteur', 'categorie' => 'c.nom', 'annee' => 'b.annee');
        $sort = isset($sorts[$filters['sort']]) ? $sorts[$filters['sort']] : 'b.titre';
        $direction = $filters['direction'] === 'desc' ? 'DESC' : 'ASC';
        $sql = 'SELECT b.*, c.nom AS category_name, ' . $this->availability . ' AS open_status,
          (SELECT l.due_at FROM loans l WHERE l.book_id = b.id AND l.status = \'en_cours\' LIMIT 1) AS open_due_at
          FROM books b JOIN categories c ON c.id = b.category_id WHERE ' . implode(' AND ', $where) .
          ' ORDER BY ' . $sort . ' ' . $direction . ', b.id ASC LIMIT ? OFFSET ?';
        $statement = $this->pdo->prepare($sql);
        $index = 1;
        foreach ($parameters as $parameter) { $statement->bindValue($index++, $parameter); }
        $statement->bindValue($index++, (int)$limit, PDO::PARAM_INT);
        $statement->bindValue($index, (int)$offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countListing(array $filters)
    {
        $where = array('b.deleted_at IS NULL');
        $parameters = array();
        if ($filters['q'] !== '') {
            $query = str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $filters['q']);
            $where[] = "(b.titre LIKE ? ESCAPE '\\' OR b.auteur LIKE ? ESCAPE '\\')";
            $parameters[] = '%' . $query . '%';
            $parameters[] = '%' . $query . '%';
        }
        if ($filters['category'] > 0) { $where[] = 'b.category_id = ?'; $parameters[] = $filters['category']; }
        if ($filters['availability'] === 'available') { $where[] = $this->availability . ' IS NULL'; }
        if ($filters['availability'] === 'unavailable') { $where[] = $this->availability . ' IS NOT NULL'; }
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM books b WHERE ' . implode(' AND ', $where));
        $statement->execute($parameters);
        return (int)$statement->fetchColumn();
    }

    public function save(array $values, $id = 0)
    {
        if ($id) {
            $statement = $this->pdo->prepare('UPDATE books SET titre=?, auteur=?, annee=?, description=?, category_id=?, updated_at=? WHERE id=? AND deleted_at IS NULL');
            return $statement->execute(array($values['titre'], $values['auteur'], $values['annee'] === '' ? null : (int)$values['annee'],
                $values['description'], (int)$values['category_id'], date('Y-m-d H:i:s'), (int)$id));
        }
        $statement = $this->pdo->prepare('INSERT INTO books(titre,auteur,annee,description,category_id,created_at,updated_at) VALUES(?,?,?,?,?,?,?)');
        return $statement->execute(array($values['titre'], $values['auteur'], $values['annee'] === '' ? null : (int)$values['annee'],
            $values['description'], (int)$values['category_id'], date('Y-m-d H:i:s'), date('Y-m-d H:i:s')));
    }

    public function setDeleted($id, $deleted)
    {
        $statement = $this->pdo->prepare('UPDATE books SET deleted_at = ?, updated_at = ? WHERE id = ?');
        return $statement->execute(array($deleted ? date('Y-m-d H:i:s') : null, date('Y-m-d H:i:s'), (int)$id));
    }

    public function trash($limit, $offset)
    {
        $statement = $this->pdo->prepare('SELECT b.id,b.titre,b.auteur,b.deleted_at,c.nom AS category_name FROM books b JOIN categories c ON c.id=b.category_id WHERE b.deleted_at IS NOT NULL ORDER BY b.deleted_at DESC LIMIT ? OFFSET ?');
        $statement->bindValue(1, (int)$limit, PDO::PARAM_INT);
        $statement->bindValue(2, (int)$offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countTrash()
    {
        return (int)$this->pdo->query('SELECT COUNT(*) FROM books WHERE deleted_at IS NOT NULL')->fetchColumn();
    }

    public function loanCounts($id)
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) AS total, SUM(CASE WHEN status IN (\'en_attente\',\'en_cours\') THEN 1 ELSE 0 END) AS opened FROM loans WHERE book_id = ?');
        $statement->execute(array((int)$id));
        return $statement->fetch();
    }

    public function hasAnyLoans($id)
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM loans WHERE book_id = ? LIMIT 1');
        $statement->execute(array((int)$id));
        return (bool)$statement->fetchColumn();
    }

    public function deletePermanently($id)
    {
        $statement = $this->pdo->prepare('DELETE FROM books WHERE id = ? AND deleted_at IS NOT NULL');
        return $statement->execute(array((int)$id));
    }

    public function catalogCounts()
    {
        return $this->pdo->query("SELECT COUNT(*) AS total,
          SUM(CASE WHEN NOT EXISTS (SELECT 1 FROM loans l WHERE l.book_id=b.id AND l.status IN ('en_attente','en_cours')) THEN 1 ELSE 0 END) AS available
          FROM books b WHERE b.deleted_at IS NULL")->fetch();
    }
}
