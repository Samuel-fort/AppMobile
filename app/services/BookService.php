<?php
class BookService
{
    private $books;
    public function __construct(BookRepository $books) { $this->books = $books; }
    public function find($id, $includeDeleted = false) { return $this->books->find($id, $includeDeleted); }
    public function listing(array $filters, $limit, $offset) { return $this->books->listing($filters, $limit, $offset); }
    public function countListing(array $filters) { return $this->books->countListing($filters); }
    public function save(array $values, $id = 0) { return $this->books->save($values, $id); }
    public function trash($limit, $offset) { return $this->books->trash($limit, $offset); }
    public function countTrash() { return $this->books->countTrash(); }
    public function setDeleted($id, $deleted) { return $this->books->setDeleted($id, $deleted); }
    public function loanCounts($id) { return $this->books->loanCounts($id); }
    public function hasAnyLoans($id) { return $this->books->hasAnyLoans($id); }
    public function deletePermanently($id) { return $this->books->deletePermanently($id); }
    public function catalogCounts() { return $this->books->catalogCounts(); }
}
