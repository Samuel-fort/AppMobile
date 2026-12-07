<h1>Mot de passe oublié</h1>
<p>Saisissez l’adresse e-mail associée à votre compte.</p>
<form method="post" action="<?= e(url('/forgot-password')) ?>"><?= csrf_field() ?>
  <div class="mb-3"><label for="email" class="form-label">Adresse e-mail</label><input id="email" name="email" type="email" class="form-control" required></div>
  <button class="btn btn-primary" type="submit">Envoyer la demande</button>
  <a class="btn btn-secondary" href="<?= e(url('/login')) ?>">Annuler</a>
</form>
