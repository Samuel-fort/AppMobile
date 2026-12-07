<?php
class LoanService
{
    private $loans;
    public function __construct(LoanRepository $loans) { $this->loans = $loans; }
    public function createRequest($bookId, $userId) { return $this->loans->createRequest($bookId, $userId); }
    public function findForMember($id, $userId) { return $this->loans->findForMember($id, $userId); }
    public function memberLoans($userId, $limit, $offset) { return $this->loans->memberLoans($userId, $limit, $offset); }
    public function countMemberLoans($userId) { return $this->loans->countMemberLoans($userId); }
    public function listing(array $filters, $limit, $offset) { return $this->loans->listing($filters, $limit, $offset); }
    public function countListing(array $filters) { return $this->loans->countListing($filters); }
    public function transition($id, $expected, $new, $userId, $reason = null)
    {
        return $this->loans->transition($id, $expected, $new, $userId, $reason);
    }
}
