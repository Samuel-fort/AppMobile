<?php if ($pagination['pages'] > 1): $pageQuery = isset($pageQuery) ? $pageQuery : $_GET; $pagePath = isset($pagePath) ? $pagePath : current_path(); ?>
<nav aria-label="Pagination"><ul class="pagination"><?php for ($pageNumber = 1; $pageNumber <= $pagination['pages']; $pageNumber++): $pageQuery['page'] = $pageNumber; ?><li class="page-item<?= $pageNumber === $pagination['page'] ? ' active' : '' ?>"><a class="page-link" href="<?= e(url($pagePath . '?' . http_build_query($pageQuery))) ?>"><?= $pageNumber ?></a></li><?php endfor; ?></ul></nav>
<?php endif; ?>
