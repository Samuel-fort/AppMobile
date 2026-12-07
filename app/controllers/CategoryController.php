<?php
class CategoryController
{
    public static function index()
    {
        $user = (new AuthService())->requireRole('admin');
        $repository = new CategoryRepository(db());
        $service = new CategoryService($repository);
        $pagination = Pagination::values($service->countAll(), $user['per_page'], $_GET['page'] ?? 1);
        $categories = $service->listing($pagination['per_page'], $pagination['offset']);
        render_page('categories/index', array('categories' => $categories, 'pagination' => $pagination), 'Catégories',
            array(array('Catégories', '/admin/categories')));
    }

    public static function form($id = null)
    {
        $user = (new AuthService())->requireRole('admin');
        $editing = $id !== null;
        if ($editing && !ctype_digit((string)$id)) { not_found(); return; }
        $repository = new CategoryRepository(db());
        $category = $editing ? $repository->find((int)$id) : null;
        if ($editing && !$category) { not_found(); return; }
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            render_page('categories/form', array('editing' => $editing, 'category' => $category, 'errors' => array()),
                $editing ? 'Modifier une catégorie' : 'Créer une catégorie',
                array(array('Catégories', '/admin/categories'), array($editing ? 'Modifier' : 'Créer', '')));
            return;
        }
        $result = Validator::validateCategory($_POST, $repository, $editing ? (int)$id : 0);
        if (!$result['ok']) {
            remember_old($result['values']);
            render_page('categories/form', array('editing' => $editing, 'category' => $result['values'], 'errors' => $result['errors']),
                $editing ? 'Modifier une catégorie' : 'Créer une catégorie',
                array(array('Catégories', '/admin/categories'), array($editing ? 'Modifier' : 'Créer', '')));
            return;
        }
        if ($editing) {
            (new CategoryService($repository))->update((int)$id, $result['values']['nom']);
        } else {
            (new CategoryService($repository))->create($result['values']['nom']);
        }
        $entityId = $editing ? (int)$id : (int)db()->lastInsertId();
        (new AuditRepository(db()))->add($user['id'], $editing ? 'modification' : 'création', 'catégorie', $entityId, $result['values']['nom']);
        flash('success', $editing ? 'La catégorie a été modifiée.' : 'La catégorie a été créée.');
        redirect_to('/admin/categories');
    }

    public static function delete($id)
    {
        $user = (new AuthService())->requireRole('admin');
        if (!ctype_digit((string)$id)) { not_found(); return; }
        $repository = new CategoryRepository(db());
        $service = new CategoryService($repository);
        $category = $service->find((int)$id);
        if (!$category) { not_found(); return; }
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            render_page('categories/delete', array('category' => $category), 'Supprimer une catégorie',
                array(array('Catégories', '/admin/categories'), array('Suppression', '')));
            return;
        }
        if ($service->bookCount((int)$id) > 0) {
            flash('error', 'Cette catégorie contient des livres et ne peut pas être supprimée.');
        } else {
            $service->delete((int)$id);
            (new AuditRepository(db()))->add($user['id'], 'suppression', 'catégorie', $id, $category['nom']);
            flash('success', 'La catégorie a été supprimée.');
        }
        redirect_to('/admin/categories');
    }
}
