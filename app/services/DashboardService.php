<?php
class DashboardService
{
    private $pdo;
    private $loans;
    private $books;
    private $users;
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->loans = new LoanRepository($pdo);
        $this->books = new BookRepository($pdo);
        $this->users = new UserRepository($pdo);
    }

    public function data($period)
    {
        $bookCounts = $this->books->catalogCounts();
        $totalBooks = (int)$bookCounts['total'];
        $available = (int)$bookCounts['available'];
        $metrics = array(
            array('label' => 'Demandes en attente', 'value' => $this->loans->pendingCount(), 'source' => 'table des emprunts'),
            array('label' => 'Emprunts en cours', 'value' => $this->loans->activeCount(), 'source' => 'table des emprunts'),
            array('label' => 'Emprunts en retard', 'value' => $this->loans->overdueCount(), 'source' => 'table des emprunts'),
            array('label' => 'Livres au catalogue', 'value' => $totalBooks . ' (disponibles : ' . $available . ', indisponibles : ' . ($totalBooks - $available) . ')', 'source' => 'table des livres'),
            array('label' => 'Membres inscrits', 'value' => $this->users->countMembers(), 'source' => 'table des utilisateurs'),
            array('label' => 'Demandes sur la période', 'value' => $this->loans->requestedInPeriod($period), 'source' => 'table des emprunts')
        );
        return array('metrics' => $metrics, 'chart' => $this->chart($period));
    }

    private function chart($period)
    {
        $start = date('Y-m-d H:i:s', strtotime('-' . (int)$period . ' days'));
        if ($period === 7) {
            $statement = $this->pdo->prepare("SELECT date(requested_at) AS bucket, COUNT(*) AS total FROM loans WHERE requested_at >= ? GROUP BY date(requested_at) ORDER BY bucket");
        } else {
            $weekStart = "date(requested_at, '-' || ((CAST(strftime('%w', requested_at) AS INTEGER) + 6) % 7) || ' days')";
            $statement = $this->pdo->prepare("SELECT " . $weekStart . " AS bucket, COUNT(*) AS total FROM loans WHERE requested_at >= ? GROUP BY " . $weekStart . " ORDER BY bucket");
        }
        $statement->execute(array($start));
        $counts = array();
        foreach ($statement->fetchAll() as $row) { $counts[$row['bucket']] = (int)$row['total']; }
        $points = array();
        if ($period === 7) {
            for ($offset = 6; $offset >= 0; $offset--) {
                $date = date('Y-m-d', strtotime('-' . $offset . ' days'));
                $points[] = array('label' => date('d/m', strtotime($date)), 'count' => isset($counts[$date]) ? $counts[$date] : 0);
            }
        } else {
            $weeks = $period === 30 ? 5 : 13;
            $monday = strtotime('monday this week');
            for ($offset = $weeks - 1; $offset >= 0; $offset--) {
                $weekDate = strtotime('-' . $offset . ' weeks', $monday);
                $key = date('Y-m-d', $weekDate);
                $points[] = array('label' => date('d/m', $weekDate), 'count' => isset($counts[$key]) ? $counts[$key] : 0);
            }
        }
        return $points;
    }
}
