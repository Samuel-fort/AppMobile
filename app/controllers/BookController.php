<?php
class BookController
{
    public static function index()
    {
        $user = (new AuthService())->requireLogin();
        $requestedAvailability = Validator::inputString($_GET['availability'] ?? '');
        $requestedSort = Validator::inputString($_GET['sort'] ?? 'titre');
        $requestedCategory = Validator::inputString($_GET['category'] ?? '');
        $filters = array(
            'q' => trim(Validator::inputString($_GET['q'] ?? '')),
            'category' => ctype_digit($requestedCategory) ? (int)$requestedCategory : 0,
            'availability' => in_array($requestedAvailability, array('available', 'unavailable'), true) ? $requestedAvailability : '',
            'sort' => in_array($requestedSort, array('titre','auteur','categorie','annee'), true) ? $requestedSort : 'titre',
            'direction' => ($_GET['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc'
        );
        $repository = new BookRepository(db());
        $service = new BookService($repository);
        $pagination = Pagination::values($service->countListing($filters), $user['per_page'], $_GET['page'] ?? 1);
        $books = $service->listing($filters, $pagination['per_page'], $pagination['offset']);
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'fetch') {
            extract(array('books' => $books, 'user' => $user, 'pagination' => $pagination, 'filters' => $filters), EXTR_SKIP);
            require __DIR__ . '/../views/books/table.php';
            return;
        }
        render_page('books/index', array('books' => $books, 'user' => $user, 'pagination' => $pagination,
            'filters' => $filters, 'categories' => (new CategoryRepository(db()))->all()), 'Catalogue',
            array(array('Catalogue', '/books')));
    }

    public static function show($id)
    {
        $user = (new AuthService())->requireLogin();
        if (!ctype_digit((string)$id)) { not_found(); return; }
        $repository = new BookRepository(db());
        $book = (new BookService($repository))->find((int)$id, $user['role'] === 'admin');
        if (!$book) { not_found(); return; }
        if ($user['role'] === 'membre' && $book['deleted_at'] !== null) { not_found(); return; }
        $back = safe_local_path($_GET['back'] ?? '/books', '/books');
        if ($back !== '/books' && strpos($back, '/books?') !== 0) {
            $back = '/books';
        }
        $history = array();
        $ownLoans = array();
        if ($user['role'] === 'admin') {
            $statement = db()->prepare('SELECT l.*, u.nom, u.prenom FROM loans l JOIN users u ON u.id=l.user_id WHERE l.book_id=? ORDER BY l.requested_at DESC');
            $statement->execute(array((int)$id));
            $history = $statement->fetchAll();
        } else {
            $statement = db()->prepare('SELECT status,requested_at,decided_at,due_at,returned_at,refusal_reason FROM loans WHERE book_id=? AND user_id=? ORDER BY requested_at DESC');
            $statement->execute(array((int)$id, (int)$user['id']));
            $ownLoans = $statement->fetchAll();
        }
        render_page('books/show', array('book' => $book, 'user' => $user, 'history' => $history,
            'ownLoans' => $ownLoans, 'back' => $back), $book['titre'],
            array(array('Catalogue', $back), array($book['titre'], '')));
    }

    public static function requestLoan($id)
    {
        $user = (new AuthService())->requireMember();
        if (!ctype_digit((string)$id)) { not_found(); return; }
        $book = (new BookService(new BookRepository(db())))->find((int)$id);
        if (!$book) { not_found(); return; }
        $result = (new LoanService(new LoanRepository(db())))->createRequest((int)$id, (int)$user['id']);
        if ($result === 'not_found') { not_found(); return; }
        if ($result === 'unavailable') {
            flash('error', 'Ce livre vient d’être demandé par un autre membre ou n’est plus disponible.');
            redirect_to('/books/' . (int)$id);
        }
        (new AuditRepository(db()))->add($user['id'], 'demande', 'emprunt', $result, 'Demande pour le livre ' . $book['titre']);
        flash('success', 'La demande d’emprunt de « ' . $book['titre'] . ' » a été envoyée.');
        redirect_to('/books/' . (int)$id);
    }

    public static function form($id = null)
    {
        $user = (new AuthService())->requireRole('admin');
        $editing = $id !== null;
        if ($editing && !ctype_digit((string)$id)) { not_found(); return; }
        $book = $editing ? (new BookRepository(db()))->find((int)$id) : null;
        if ($editing && !$book) { not_found(); return; }
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $values = $book ?: array('titre'=>'','auteur'=>'','annee'=>'','description'=>'','category_id'=>'');
            render_page('books/form', array('values' => $values, 'errors' => array(), 'categories' => (new CategoryRepository(db()))->all(),
                'editing' => $editing, 'id' => $id), $editing ? 'Modifier un livre' : 'Ajouter un livre',
                array(array('Catalogue', '/books'), array($editing ? 'Modifier un livre' : 'Ajouter un livre', '')));
            return;
        }
        $repository = new CategoryRepository(db());
        $result = Validator::validateBook($_POST, $repository);
        if (!$result['ok']) {
            remember_old($result['values']);
            render_page('books/form', array('values' => $result['values'], 'errors' => $result['errors'], 'categories' => $repository->all(),
                'editing' => $editing, 'id' => $id), $editing ? 'Modifier un livre' : 'Ajouter un livre',
                array(array('Catalogue', '/books'), array($editing ? 'Modifier un livre' : 'Ajouter un livre', '')));
            return;
        }
        (new BookService(new BookRepository(db())))->save($result['values'], $editing ? (int)$id : 0);
        $bookId = $editing ? (int)$id : (int)db()->lastInsertId();
        (new AuditRepository(db()))->add($user['id'], $editing ? 'modification' : 'création', 'livre', $bookId, $result['values']['titre']);
        flash('success', $editing ? 'Le livre a été modifié.' : 'Le livre a été ajouté.');
        redirect_to('/books/' . $bookId);
    }

    public static function delete($id)
    {
        $user = (new AuthService())->requireRole('admin');
        if (!ctype_digit((string)$id)) { not_found(); return; }
        $books = new BookService(new BookRepository(db()));
        $book = $books->find((int)$id);
        if (!$book) { not_found(); return; }
        $counts = $books->loanCounts((int)$id);
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            render_page('books/delete', array('book' => $book, 'counts' => $counts), 'Confirmer la suppression',
                array(array('Catalogue', '/books'), array($book['titre'], '/books/' . (int)$id), array('Suppression', '')));
            return;
        }
        if ((int)$counts['opened'] > 0) {
            flash('error', 'Ce livre ne peut pas être mis en corbeille tant qu’un emprunt est en attente ou en cours.');
        } else {
            $books->setDeleted((int)$id, true);
            (new AuditRepository(db()))->add($user['id'], 'mise en corbeille', 'livre', $id, $book['titre']);
            flash('success', 'Le livre a été placé dans la corbeille.');
        }
        redirect_to('/books');
    }

    public static function trash()
    {
        $user = (new AuthService())->requireRole('admin');
        $repo = new BookService(new BookRepository(db()));
        $pagination = Pagination::values($repo->countTrash(), $user['per_page'], $_GET['page'] ?? 1);
        render_page('books/trash', array('books' => $repo->trash($pagination['per_page'], $pagination['offset']),
            'pagination' => $pagination), 'Corbeille', array(array('Corbeille', '/admin/trash')));
    }

    public static function restore($id)
    {
        $user = (new AuthService())->requireRole('admin');
        if (!ctype_digit((string)$id)) { not_found(); return; }
        $repo = new BookService(new BookRepository(db()));
        $book = $repo->find((int)$id, true);
        if (!$book || $book['deleted_at'] === null) { not_found(); return; }
        $repo->setDeleted((int)$id, false);
        (new AuditRepository(db()))->add($user['id'], 'restauration', 'livre', $id, $book['titre']);
        flash('success', 'Le livre a été restauré.');
        redirect_to('/admin/trash');
    }

    public static function purge($id)
    {
        $user = (new AuthService())->requireRole('admin');
        if (!ctype_digit((string)$id)) { not_found(); return; }
        $repo = new BookService(new BookRepository(db()));
        $book = $repo->find((int)$id, true);
        if (!$book || $book['deleted_at'] === null) { not_found(); return; }
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            render_page('books/purge', array('book' => $book), 'Suppression définitive',
                array(array('Corbeille', '/admin/trash'), array($book['titre'], '')));
            return;
        }
        if ($repo->hasAnyLoans((int)$id)) {
            flash('error', 'Ce livre a un historique d’emprunts et reste dans la corbeille.');
        } else {
            $repo->deletePermanently((int)$id);
            (new AuditRepository(db()))->add($user['id'], 'suppression définitive', 'livre', $id, $book['titre']);
            flash('success', 'Le livre a été supprimé définitivement.');
        }
        redirect_to('/admin/trash');
    }
}
