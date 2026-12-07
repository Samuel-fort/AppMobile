<?php
class UserService
{
    private $repo;
    public function __construct(UserRepository $repo) { $this->repo = $repo; }

    public function register(array $values, $plainPassword, $role = 'membre')
    {
        return $this->repo->create($values['nom'], $values['prenom'], $values['email'],
            password_hash((string)$plainPassword, PASSWORD_DEFAULT), $values['telephone'], $role);
    }

    public function find($id) { return $this->repo->find($id); }
    public function updateProfile($id, array $values) { return $this->repo->updateProfile($id, $values); }
    public function updateEmail($id, $email) { return $this->repo->updateEmail($id, $email); }
    public function updatePassword($id, $hash) { return $this->repo->updatePassword($id, $hash); }
    public function setPerPage($id, $perPage) { return $this->repo->setPerPage($id, $perPage); }
    public function members($limit, $offset) { return $this->repo->members($limit, $offset); }
    public function countMembers() { return $this->repo->countMembers(); }
}
