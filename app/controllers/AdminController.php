<?php
class AdminController
{
    public static function dashboard()
    {
        $user = (new AuthService())->requireRole('admin');
        $requestedPeriod = Validator::inputString($_GET['periode'] ?? '30');
        $period = in_array((string)$requestedPeriod, array('7', '30', '90'), true) ? (int)$requestedPeriod : 30;
        $data = (new DashboardService(db()))->data($period);
        render_page('admin/dashboard', array('metrics' => $data['metrics'], 'chart' => $data['chart'],
            'period' => $period, 'generatedAt' => date('d/m/Y à H:i')), 'Tableau de bord',
            array(array('Tableau de bord', '/admin/dashboard')));
    }

    public static function members()
    {
        $user = (new AuthService())->requireRole('admin');
        $repository = new UserService(new UserRepository(db()));
        $pagination = Pagination::values($repository->countMembers(), $user['per_page'], $_GET['page'] ?? 1);
        render_page('admin/members', array('members' => $repository->members($pagination['per_page'], $pagination['offset']),
            'pagination' => $pagination), 'Membres', array(array('Membres', '/admin/members')));
    }

    public static function journal()
    {
        $user = (new AuthService())->requireRole('admin');
        $repository = new AuditRepository(db());
        $pagination = Pagination::values($repository->countAll(), $user['per_page'], $_GET['page'] ?? 1);
        render_page('admin/journal', array('entries' => $repository->listing($pagination['per_page'], $pagination['offset']),
            'pagination' => $pagination), 'Journal', array(array('Journal', '/admin/journal')));
    }
}
