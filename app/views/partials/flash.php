<?php foreach ($messages as $message): $type = in_array($message['type'], array('success','error','information'), true) ? $message['type'] : 'information'; ?>
<div class="alert alert-<?= $type === 'error' ? 'danger' : ($type === 'information' ? 'info' : 'success') ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
  <strong><?= $type === 'error' ? 'Erreur :' : ($type === 'success' ? 'Succès :' : 'Information :') ?></strong> <?= e($message['message']) ?>
</div>
<?php endforeach; ?>
