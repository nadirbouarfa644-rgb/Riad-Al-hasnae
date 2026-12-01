<?php
require __DIR__ . '/../includes/layout.php';
require_role('../', 'admin');
$db = db(); $me = user();
$roles = ['client' => 'Client', 'receptionist' => 'Réceptionniste', 'admin' => 'Administrateur'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    csrf_check();
    $a = $_POST['act'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'create') {
      $name = trim((string)($_POST['name'] ?? '')); $email = strtolower(trim((string)($_POST['email'] ?? ''))); $role = (string)($_POST['role'] ?? '');
      if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !isset($roles[$role])) throw new Exception('Nom, e-mail valide et rôle obligatoires.');
      check_password((string)($_POST['password'] ?? ''));
      try { $db->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)')->execute([$name, $email, password_hash($_POST['password'], PASSWORD_DEFAULT), $role]); }
      catch (PDOException $e) { throw new Exception('Un compte existe déjà avec cet e-mail.'); }
      flash('ok', 'Compte créé pour ' . $name . '.');
    } elseif ($a === 'role' || $a === 'toggle') {
      if ($id === $me['id']) throw new Exception('Vous ne pouvez pas modifier votre propre compte ici.');
      if ($a === 'role') {
        $role = (string)($_POST['role'] ?? ''); if (!isset($roles[$role])) throw new Exception('Rôle invalide.');
        $db->prepare('UPDATE users SET role=? WHERE id=?')->execute([$role, $id]); flash('ok', 'Rôle modifié.');
      } else { $db->prepare('UPDATE users SET active=1-active WHERE id=?')->execute([$id]); flash('ok', 'Statut du compte modifié.'); }
    }
  } catch (Exception $e) { flash('bad', $e->getMessage()); }
  go('users.php');
}
$users = $db->query('SELECT * FROM users ORDER BY FIELD(role,\'admin\',\'receptionist\',\'client\'), name')->fetchAll();
page_head('Équipe et comptes', '../', 'staff');
?>
<section class="wrap">
  <div class="page-title"><h1>Équipe et comptes</h1></div>
  <?php staff_nav('users'); ?>
  <h2>Créer un compte staff</h2>
  <form method="post" class="panel grid-form"><?= csrf_field() ?><input type="hidden" name="act" value="create">
    <label>Nom<input name="name" required></label><label>E-mail<input type="email" name="email" required></label>
    <label>Mot de passe<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
    <label>Rôle<select name="role"><?php foreach ($roles as $k => $l): ?><option value="<?= $k ?>" <?= $k === 'receptionist' ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
    <button class="btn">Créer</button></form>
  <h2>Tous les comptes</h2>
  <div class="scroll"><table><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>État</th><th></th></tr>
  <?php foreach ($users as $x): $self = (int)$x['id'] === $me['id']; ?>
    <tr><td><?= h($x['name']) ?><?= $self ? ' (vous)' : '' ?></td><td><?= h($x['email']) ?></td>
    <td><?php if ($self): ?><?= h($roles[$x['role']]) ?><?php else: ?>
      <form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="act" value="role"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
        <select name="role" aria-label="Rôle"><?php foreach ($roles as $k => $l): ?><option value="<?= $k ?>" <?= $k === $x['role'] ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select><button class="btn ghost sm">Changer</button></form><?php endif; ?></td>
    <td><span class="tag <?= $x['active'] ? 's-checked_in' : 's-cancelled' ?>"><?= $x['active'] ? 'Actif' : 'Désactivé' ?></span></td>
    <td><?php if (!$self): ?><form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="btn ghost sm"><?= $x['active'] ? 'Désactiver' : 'Réactiver' ?></button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></table></div>
</section>
<?php page_foot('../');
