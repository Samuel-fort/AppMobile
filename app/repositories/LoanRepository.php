<?php
class LoanRepository
{
    private $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function createRequest($bookId, $userId)
    {
        $this->pdo->exec('BEGIN IMMEDIATE');
        try {
            $statement = $this->pdo->prepare("SELECT id FROM books WHERE id = ? AND deleted_at IS NULL");
            $statement->execute(array((int)$bookId));
            if (!$statement->fetchColumn()) {
                $this->pdo->exec('ROLLBACK');
                return 'not_found';
            }
            $statement = $this->pdo->prepare("SELECT 1 FROM loans WHERE book_id = ? AND status IN ('en_attente','en_cours') LIMIT 1");
            $statement->execute(array((int)$bookId));
            if ($statement->fetchColumn()) {
                $this->pdo->exec('ROLLBACK');
                return 'unavailable';
            }
            $statement = $this->pdo->prepare("INSERT INTO loans(book_id,user_id,status,requested_at) VALUES(?,?,'en_attente',?)");
            $statement->execute(array((int)$bookId, (int)$userId, date('Y-m-d H:i:s')));
            $id = (int)$this->pdo->lastInsertId();
            $this->pdo->exec('COMMIT');
            return $id;
        } catch (PDOException $exception) {
            if ($this->pdo->inTransaction()) { $this->pdo->exec('ROLLBACK'); }
            if (strpos($exception->getMessage(), 'ux_loans_one_open_per_book') !== false ||
                strpos($exception->getMessage(), 'UNIQUE constraint failed') !== false) {
                return 'unavailable';
            }
            throw $exception;
        }
    }

    public function findForMember($id, $userId)
    {
        $statement = $this->pdo->prepare('SELECT * FROM loans WHERE id = ? AND user_id = ?');
        $statement->execute(array((int)$id, (int)$userId));
        return $statement->fetch();
    }

    public function memberLoans($userId, $limit, $offset)
    {
        $statement = $this->pdo->prepare('SELECT l.*, b.titre, b.auteur FROM loans l JOIN books b ON b.id=l.book_id WHERE l.user_id=? ORDER BY l.requested_at DESC LIMIT ? OFFSET ?');
        $statement->bindValue(1, (int)$userId, PDO::PARAM_INT);
        $statement->bindValue(2, (int)$limit, PDO::PARAM_INT);
        $statement->bindValue(3, (int)$offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countMemberLoans($userId)
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM loans WHERE user_id = ?');
        $statement->execute(array((int)$userId));
        return (int)$statement->fetchColumn();
    }

    public function listing(array $filters, $limit, $offset)
    {
        $where = array('1=1');
        $values = array();
        if ($filters['status'] === 'retard') {
            $where[] = "l.status='en_cours' AND l.due_at < ?";
            $values[] = date('Y-m-d H:i:s');
        } elseif ($filters['status'] !== '') { $where[] = 'l.status = ?'; $values[] = $filters['status']; }
        if ($filters['q'] !== '') {
            $q = str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $filters['q']);
            $where[] = "(b.titre LIKE ? ESCAPE '\\' OR u.nom LIKE ? ESCAPE '\\' OR u.prenom LIKE ? ESCAPE '\\')";
            $values[] = '%' . $q . '%'; $values[] = '%' . $q . '%'; $values[] = '%' . $q . '%';
        }
        $sorts = array('date' => 'l.requested_at', 'titre' => 'b.titre', 'statut' => 'l.status');
        $sort = isset($sorts[$filters['sort']]) ? $sorts[$filters['sort']] : 'l.requested_at';
        $direction = $filters['direction'] === 'asc' ? 'ASC' : 'DESC';
        $statement = $this->pdo->prepare('SELECT l.*, b.titre, u.nom, u.prenom FROM loans l JOIN books b ON b.id=l.book_id JOIN users u ON u.id=l.user_id WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $sort . ' ' . $direction . ' LIMIT ? OFFSET ?');
        $index = 1;
        foreach ($values as $value) { $statement->bindValue($index++, $value); }
        $statement->bindValue($index++, (int)$limit, PDO::PARAM_INT);
        $statement->bindValue($index, (int)$offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countListing(array $filters)
    {
        $where = array('1=1');
        $values = array();
        if ($filters['status'] === 'retard') {
            $where[] = "l.status='en_cours' AND l.due_at < ?";
            $values[] = date('Y-m-d H:i:s');
        } elseif ($filters['status'] !== '') { $where[] = 'l.status = ?'; $values[] = $filters['status']; }
        if ($filters['q'] !== '') {
            $q = str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $filters['q']);
            $where[] = "(b.titre LIKE ? ESCAPE '\\' OR u.nom LIKE ? ESCAPE '\\' OR u.prenom LIKE ? ESCAPE '\\')";
            $values[] = '%' . $q . '%'; $values[] = '%' . $q . '%'; $values[] = '%' . $q . '%';
        }
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM loans l JOIN books b ON b.id=l.book_id JOIN users u ON u.id=l.user_id WHERE ' . implode(' AND ', $where));
        $statement->execute($values);
        return (int)$statement->fetchColumn();
    }

    public function transition($id, $expected, $newStatus, $adminId, $reason = null)
    {
        $now = date('Y-m-d H:i:s');
        if ($newStatus === 'en_cours') {
            $due = date('Y-m-d H:i:s', strtotime('+' . LOAN_DAYS . ' days'));
            $statement = $this->pdo->prepare("UPDATE loans SET status='en_cours', decided_at=?, decided_by=?, due_at=? WHERE id=? AND status=?");
            $statement->execute(array($now, (int)$adminId, $due, (int)$id, $expected));
        } elseif ($newStatus === 'refuse') {
            $statement = $this->pdo->prepare("UPDATE loans SET status='refuse', decided_at=?, decided_by=?, refusal_reason=? WHERE id=? AND status=?");
            $statement->execute(array($now, (int)$adminId, $reason, (int)$id, $expected));
        } elseif ($newStatus === 'retourne') {
            $statement = $this->pdo->prepare("UPDATE loans SET status='retourne', returned_at=? WHERE id=? AND status=?");
            $statement->execute(array($now, (int)$id, $expected));
        } else {
            $statement = $this->pdo->prepare('UPDATE loans SET status=? WHERE id=? AND status=?');
            $statement->execute(array($newStatus, (int)$id, $expected));
        }
        return $statement->rowCount() === 1;
    }

    public function pendingCount()
    {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM loans WHERE status='en_attente'")->fetchColumn();
    }

    public function activeCount()
    {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM loans WHERE status='en_cours'")->fetchColumn();
    }

    public function overdueCount()
    {
        $statement = $this->pdo->prepare("SELECT COUNT(*) FROM loans WHERE status='en_cours' AND due_at < ?");
        $statement->execute(array(date('Y-m-d H:i:s')));
        return (int)$statement->fetchColumn();
    }

    public function requestedInPeriod($days)
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM loans WHERE requested_at >= ?');
        $statement->execute(array(date('Y-m-d H:i:s', strtotime('-' . (int)$days . ' days'))));
        return (int)$statement->fetchColumn();
    }
}
