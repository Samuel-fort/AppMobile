<?php
class LoanController
{
    public static function mine()
    {
        $user = (new AuthService())->requireMember();
        $service = new LoanService(new LoanRepository(db()));
        $pagination = Pagination::values($service->countMemberLoans($user['id']), $user['per_page'], $_GET['page'] ?? 1);
        render_page('loans/mine', array('loans' => $service->memberLoans($user['id'], $pagination['per_page'], $pagination['offset']),
            'pagination' => $pagination), 'Mes emprunts', array(array('Mes emprunts', '/my-loans')));
    }

    public static function cancel($id)
    {
        $user = (new AuthService())->requireMember();
        if (!ctype_digit((string)$id)) { not_found(); return; }
        $repository = new LoanService(new LoanRepository(db()));
        $loan = $repository->findForMember((int)$id, $user['id']);
        if (!$loan) { not_found(); return; }
        if ($loan['status'] !== 'en_attente' || !$repository->transition((int)$id, 'en_attente', 'annule', $user['id'])) {
            flash('error', 'Cette demande ne peut plus être annulée.');
            redirect_to('/my-loans');
        }
        (new AuditRepository(db()))->add($user['id'], 'annulation', 'emprunt', $id, 'Demande annulée par le membre');
        flash('success', 'Votre demande d’emprunt a été annulée.');
        redirect_to('/my-loans');
    }

    public static function adminList()
    {
        $user = (new AuthService())->requireRole('admin');
        $requestedSort = Validator::inputString($_GET['sort'] ?? 'date');
        $filters = array(
            'status' => in_array(Validator::inputString($_GET['statut'] ?? ''), array('en_attente','en_cours','refuse','retourne','annule','retard'), true) ? Validator::inputString($_GET['statut'] ?? '') : '',
            'q' => trim(Validator::inputString($_GET['q'] ?? '')),
            'sort' => in_array($requestedSort, array('date','titre','statut'), true) ? $requestedSort : 'date',
            'direction' => Validator::inputString($_GET['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc'
        );
        $repository = new LoanService(new LoanRepository(db()));
        $pagination = Pagination::values($repository->countListing($filters), $user['per_page'], $_GET['page'] ?? 1);
        $formError = isset($_SESSION['_loan_form_error']) ? $_SESSION['_loan_form_error'] : null;
        unset($_SESSION['_loan_form_error']);
        render_page('loans/admin', array('loans' => $repository->listing($filters, $pagination['per_page'], $pagination['offset']),
            'pagination' => $pagination, 'filters' => $filters, 'formError' => $formError), 'Demandes d’emprunt',
            array(array('Demandes d’emprunt', '/admin/loans')));
    }

    public static function approve($id)
    {
        self::transition($id, 'en_attente', 'en_cours', 'validation');
    }
    public static function refuse($id)
    {
        $user = (new AuthService())->requireRole('admin');
        if (!ctype_digit((string)$id)) { not_found(); return; }
        $validation = Validator::validateRefusal($_POST);
        if (!$validation['ok']) {
            $_SESSION['_loan_form_error'] = array('loan_id' => (int)$id,
                'message' => $validation['errors']['refusal_reason'],
                'value' => Validator::inputString($_POST['refusal_reason'] ?? ''));
            $requestedPage = Validator::inputString($_GET['page'] ?? '1');
            $page = ctype_digit($requestedPage) ? max(1, (int)$requestedPage) : 1;
            redirect_to('/admin/loans?statut=en_attente&page=' . $page);
        }
        self::applyTransition($user, (int)$id, 'en_attente', 'refuse', 'refus', $validation['values']['refusal_reason']);
    }
    public static function markReturned($id)
    {
        self::transition($id, 'en_cours', 'retourne', 'retour');
    }

    private static function transition($id, $expected, $new, $action)
    {
        $user = (new AuthService())->requireRole('admin');
        if (!ctype_digit((string)$id)) { not_found(); return; }
        self::applyTransition($user, (int)$id, $expected, $new, $action);
    }

    private static function applyTransition($user, $id, $expected, $new, $action, $reason = null)
    {
        $repository = new LoanService(new LoanRepository(db()));
        if (!$repository->transition($id, $expected, $new, $user['id'], $reason)) {
            flash('error', 'Cette transition d’emprunt n’est pas autorisée.');
        } else {
            (new AuditRepository(db()))->add($user['id'], $action, 'emprunt', $id, 'Statut : ' . loan_status_label($new));
            flash('success', 'L’emprunt a été mis à jour.');
        }
        redirect_to('/admin/loans');
    }
}
