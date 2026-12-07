<h1>Nouveau mot de passe</h1>
<?php $formErrors = isset($errors) ? $errors : array(); ?>
<?php if (count(array_filter($formErrors))): ?><p role="alert">Le formulaire contient <?= count(array_filter($formErrors)) ?> erreur(s). Corrigez les champs indiqués.</p><?php endif; ?>
<form method="post" action="<?= e(url('/reset-password/' . rawurlencode($token))) ?>"><?= csrf_field() ?>
  <?php foreach (array('password' => 'Nouveau mot de passe', 'confirm_password' => 'Confirmer le mot de passe') as $field => $label): ?>
    <div class="mb-3"><label for="<?= e($field) ?>" class="form-label"><?= e($label) ?></label><input id="<?= e($field) ?>" name="<?= e($field) ?>" type="password" class="form-control" autocomplete="new-password"><div class="text-danger"><?= e($formErrors[$field] ?? '') ?></div></div>
  <?php endforeach; ?>
  <button class="btn btn-primary" type="submit">Modifier le mot de passe</button>
  <a class="btn btn-secondary" href="<?= e(url('/login')) ?>">Annuler</a>
</form>
