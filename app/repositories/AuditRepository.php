<?php
class AuditRepository
{
    private $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function add($userId, $action, $entity, $entityId, $details = '')
    {
        $statement = $this->pdo->prepare('INSERT INTO audit_log(user_id,action,entity,entity_id,details,created_at) VALUES(?,?,?,?,?,?)');
        return $statement->execute(array($userId ? (int)$userId : null, (string)$action, (string)$entity,
            $entityId === null ? null : (int)$entityId, (string)$details, date('Y-m-d H:i:s')));
    }

    public function listing($limit, $offset)
    {
        $statement = $this->pdo->prepare("SELECT a.*, CASE WHEN u.id IS NULL THEN 'système' ELSE u.prenom || ' ' || u.nom END AS user_name FROM audit_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.created_at DESC, a.id DESC LIMIT ? OFFSET ?");
        $statement->bindValue(1, (int)$limit, PDO::PARAM_INT);
        $statement->bindValue(2, (int)$offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countAll()
    {
        return (int)$this->pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
    }
}
