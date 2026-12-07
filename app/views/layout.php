<?php
$currentUser = isset($user) ? $user : (new AuthService())->currentUser();
$pendingCount = $currentUser && $currentUser['role'] === 'admin' ? (new LoanRepository(db()))->pendingCount() : 0;
$messages = isset($_SESSION['_flash']) ? $_SESSION['_flash'] : array();
unset($_SESSION['_flash'], $_SESSION['_old']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | Mini-bibliothèque</title>
  <link rel="stylesheet" href="<?= e(url('/css/bootstrap.min.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('/css/app.css')) ?>">
  <script src="<?= e(url('/js/app.js')) ?>" defer></script>
</head>
<body>
<header class="border-bottom">
  <nav class="container navbar navbar-expand">
    <a class="navbar-brand" href="<?= e(url('/')) ?>">Mini-bibliothèque</a>
    <div class="navbar-nav">
      <?php if (!$currentUser): ?>
        <a class="nav-link" href="<?= e(url('/')) ?>">Accueil</a>
        <a class="nav-link" href="<?= e(url('/login')) ?>">Connexion</a>
        <a class="nav-link" href="<?= e(url('/register')) ?>">Inscription</a>
      <?php elseif ($currentUser['role'] === 'admin'): ?>
        <a class="nav-link" href="<?= e(url('/admin/dashboard')) ?>">Tableau de bord</a>
        <a class="nav-link" href="<?= e(url('/books')) ?>">Catalogue</a>
        <a class="nav-link" href="<?= e(url('/admin/loans')) ?>">Demandes d’emprunt (<?= (int)$pendingCount ?>)</a>
        <a class="nav-link" href="<?= e(url('/admin/categories')) ?>">Catégories</a>
        <a class="nav-link" href="<?= e(url('/admin/trash')) ?>">Corbeille</a>
        <a class="nav-link" href="<?= e(url('/admin/members')) ?>">Membres</a>
        <a class="nav-link" href="<?= e(url('/admin/journal')) ?>">Journal</a>
        <a class="nav-link" href="<?= e(url('/profile')) ?>">Profil</a>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="nav-link btn btn-link" type="submit">Déconnexion</button></form>
      <?php else: ?>
        <a class="nav-link" href="<?= e(url('/books')) ?>">Catalogue</a>
        <a class="nav-link" href="<?= e(url('/my-loans')) ?>">Mes emprunts</a>
        <a class="nav-link" href="<?= e(url('/profile')) ?>">Profil</a>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="nav-link btn btn-link" type="submit">Déconnexion</button></form>
      <?php endif; ?>
    </div>
  </nav>
</header>
<main class="container py-4">
  <?php if ($crumbs): $crumbItems = $crumbs; if (isset($crumbItems[0][0]) && $crumbItems[0][0] === 'Accueil') { array_shift($crumbItems); } ?><nav aria-label="Fil d’Ariane" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="<?= e(url('/')) ?>">Accueil</a></li>
    <?php foreach ($crumbItems as $index => $crumb): ?><li class="breadcrumb-item<?= $index === count($crumbItems) - 1 ? ' active' : '' ?>"<?= $index === count($crumbItems) - 1 ? ' aria-current="page"' : '' ?>>
      <?php if ($index < count($crumbs) - 1): ?><a href="<?= e(url($crumb[1])) ?>"><?= e($crumb[0]) ?></a><?php else: ?><?= e($crumb[0]) ?><?php endif; ?>
    </li><?php endforeach; ?>
  </ol></nav><?php endif; ?>
  <?php require __DIR__ . '/partials/flash.php'; ?>
  <?= $content ?>
</main>
<script src="<?= e(url('/js/validation-ajax.js')) ?>" defer></script>
</body>
</html>
