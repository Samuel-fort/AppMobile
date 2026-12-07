<h1>Connexion</h1>
<?php $formErrors = isset($errors) ? $errors : array(); ?>
<?php if (count(array_filter($formErrors))): ?><p role="alert">Le formulaire contient <?= count(array_filter($formErrors)) ?> erreur(s). Corrigez les champs indiqués.</p><?php endif; ?>
<form method="post" action="<?= e(url('/login')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="next" value="<?= e($next) ?>">
  <div class="mb-3"><label for="email" class="form-label">Adresse e-mail</label><input id="email" name="email" type="email" class="form-control" value="<?= e(old('email')) ?>"><div class="text-danger"><?= e($formErrors['email'] ?? '') ?></div></div>
  <div class="mb-3"><label for="password" class="form-label">Mot de passe</label><input id="password" name="password" type="password" class="form-control" autocomplete="current-password"><div class="text-danger"><?= e($formErrors['password'] ?? '') ?></div></div>
  <button class="btn btn-primary" type="submit">Se connecter</button>
</form>
<p class="mt-3"><a href="<?= e(url('/forgot-password')) ?>">Mot de passe oublié</a></p>
<p><a href="<?= e(url('/register')) ?>">Créer un compte</a></p>
