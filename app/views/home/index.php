<h1>Mini-bibliothèque</h1>
<p>Consultez le catalogue et suivez les demandes d’emprunt des ouvrages.</p>
<?php if (empty($user)): ?>
  <p><a class="btn btn-primary" href="<?= e(url('/login')) ?>">Connexion</a> <a class="btn btn-secondary" href="<?= e(url('/register')) ?>">Inscription</a></p>
<?php elseif ($user['role'] === 'admin'): ?>
  <h2>Vos espaces</h2><ul><li><a href="<?= e(url('/admin/dashboard')) ?>">Tableau de bord</a></li><li><a href="<?= e(url('/books')) ?>">Catalogue</a></li><li><a href="<?= e(url('/admin/loans')) ?>">Demandes d’emprunt</a></li><li><a href="<?= e(url('/admin/categories')) ?>">Catégories</a></li><li><a href="<?= e(url('/profile')) ?>">Profil</a></li></ul>
<?php else: ?>
  <h2>Vos espaces</h2><ul><li><a href="<?= e(url('/books')) ?>">Catalogue</a></li><li><a href="<?= e(url('/my-loans')) ?>">Mes emprunts</a></li><li><a href="<?= e(url('/profile')) ?>">Profil</a></li></ul>
<?php endif; ?>
