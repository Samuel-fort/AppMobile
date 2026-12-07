<?php
class AuditService
{
    private $repository;
    public function __construct(AuditRepository $repository) { $this->repository = $repository; }
    public function record($userId, $action, $entity, $entityId, $details = '')
    {
        return $this->repository->add($userId, $action, $entity, $entityId, $details);
    }
}
