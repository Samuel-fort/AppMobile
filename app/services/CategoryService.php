<?php
class CategoryService
{
    private $categories;
    public function __construct(CategoryRepository $categories) { $this->categories = $categories; }
    public function find($id) { return $this->categories->find($id); }
    public function all() { return $this->categories->all(); }
    public function listing($limit, $offset) { return $this->categories->listing($limit, $offset); }
    public function countAll() { return $this->categories->countAll(); }
    public function nameExists($name, $excludeId = 0) { return $this->categories->nameExists($name, $excludeId); }
    public function create($name) { return $this->categories->create($name); }
    public function update($id, $name) { return $this->categories->update($id, $name); }
    public function delete($id) { return $this->categories->delete($id); }
    public function bookCount($id) { return $this->categories->bookCount($id); }
}
