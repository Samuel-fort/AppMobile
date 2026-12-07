<h1>Inscription</h1>
<?php $formErrors = isset($errors) ? $errors : array(); $formValues = isset($values) ? $values : array(); ?>
<?php if (count(array_filter($formErrors))): ?><p role="alert">Le formulaire contient <?= count(array_filter($formErrors)) ?> erreur(s). Corrigez les champs indiqués.</p><?php endif; ?>
<form id="registerForm" method="post" action="<?= e(url('/register')) ?>" data-ajax-validation="<?= e(url('/api/validate/register')) ?>">
  <?= csrf_field() ?>
  <p id="formStatus" role="status"></p>
  <?php foreach (array('nom' => 'Nom', 'prenom' => 'Prénom', 'email' => 'Adresse e-mail', 'telephone' => 'Téléphone') as $field => $label): ?>
    <div class="mb-3">
      <label class="form-label" for="<?= e($field) ?>"><?= e($label) ?></label>
      <input class="form-control<?= !empty($formErrors[$field]) ? ' is-invalid' : '' ?>" id="<?= e($field) ?>" name="<?= e($field) ?>" value="<?= e($formValues[$field] ?? '') ?>" <?= $field === 'email' ? 'type="email"' : ($field === 'telephone' ? 'type="tel"' : 'type="text"') ?>>
      <div class="invalid-feedback" id="<?= e($field) ?>Error"><?= e($formErrors[$field] ?? '') ?></div>
    </div>
  <?php endforeach; ?>
  <?php foreach (array('password' => 'Mot de passe', 'confirm_password' => 'Confirmer le mot de passe') as $field => $label): ?>
    <div class="mb-3">
      <label class="form-label" for="<?= e($field) ?>"><?= e($label) ?></label>
      <input class="form-control<?= !empty($formErrors[$field]) ? ' is-invalid' : '' ?>" id="<?= e($field) ?>" name="<?= e($field) ?>" type="password" autocomplete="new-password">
      <div class="invalid-feedback" id="<?= e($field) ?>Error"><?= e($formErrors[$field] ?? '') ?></div>
    </div>
  <?php endforeach; ?>
  <button class="btn btn-primary" type="submit">Créer mon compte</button>
</form>
<p class="mt-3"><a href="<?= e(url('/login')) ?>">J’ai déjà un compte</a></p>
