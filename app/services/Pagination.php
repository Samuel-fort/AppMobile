<?php
class Pagination
{
    public static function values($total, $perPage, $page)
    {
        $perPage = in_array((int)$perPage, array(10, 20, 50), true) ? (int)$perPage : 10;
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min((int)$page, $pages));
        return array('total' => (int)$total, 'per_page' => $perPage, 'page' => $page,
            'pages' => $pages, 'offset' => ($page - 1) * $perPage);
    }
}
