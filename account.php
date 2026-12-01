<?php
require __DIR__ . '/includes/layout.php';
require_role('', 'client', 'receptionist', 'admin');
$u = user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    csrf_check();
    $act = $_POST['act'] ?? '';
    if ($act === 'cancel') { cancel_booking((int)($_POST['id'] ?? 0), $u['id']); flash('ok', 'Réservation annulée.'); }
    elseif ($act === 'pw') {
      $s = db()->prepare('SELECT password_hash FROM users WHERE id=?'); $s->execute([$u['id']]);
      if (!password_verify((string)($_POST['old'] ?? ''), (string)$s->fetchColumn())) throw new Exception('Mot de passe actuel incorrect.');
      $new = (string)($_POST['new'] ?? ''); check_password($new);
      db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
      session_regenerate_id(true);
      flash('ok', 'Mot de passe modifié.');
    }
  } catch (Exception $e) { flash('bad', $e->getMessage()); }
  go('account.php');
}
$s = db()->prepare('SELECT b.*,r.number,t.name tname FROM bookings b JOIN rooms r ON r.id=b.room_id JOIN room_types t ON t.id=r.type_id WHERE b.user_id=? ORDER BY b.check_in DESC');
$s->execute([$u['id']]); $bks = $s->fetchAll();
$labels = ['confirmed' => 'Confirmée', 'checked_in' => 'En séjour', 'checked_out' => 'Terminée', 'cancelled' => 'Annulée'];
page_head('Mon compte', '', 'page');
?>
<section class="wrap">
  <div class="page-title"><h1>Bonjour <?= h($u['name']) ?></h1><a class="btn gold" href="index.php#chambres">Nouvelle réservation</a></div>
  <h2>Mes réservations</h2>
  <?php if (!$bks): ?>
    <div class="panel empty"><p>Vous n’avez pas encore de réservation.</p><a class="btn" href="index.php#chambres">Chercher une chambre</a></div>
  <?php else: ?>
  <div class="scroll"><table>
    <tr><th>Référence</th><th>Chambre</th><th>Séjour</th><th>Total</th><th>Statut</th><th></th></tr>
    <?php foreach ($bks as $b): ?>
    <tr><td><b><?= h($b['ref']) ?></b></td><td><?= h($b['tname']) ?> · <?= h($b['number']) ?></td>
      <td><?= d($b['check_in']) ?> au <?= d($b['check_out']) ?></td><td><?= mad($b['total']) ?></td>
      <td><span class="tag s-<?= h($b['status']) ?>"><?= h($labels[$b['status']]) ?></span></td>
      <td><?php if ($b['status'] === 'confirmed' && $b['check_in'] > date('Y-m-d')): ?>
        <form method="post" onsubmit="return confirm('Annuler cette réservation ?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn ghost sm" name="act" value="cancel">Annuler</button></form>
      <?php endif; ?></td></tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
  <h2>Changer mon mot de passe</h2>
  <form method="post" class="panel narrow">
    <?= csrf_field() ?><input type="hidden" name="act" value="pw">
    <label>Mot de passe actuel<input type="password" name="old" autocomplete="current-password" required></label>
    <label>Nouveau mot de passe<input type="password" name="new" minlength="8" autocomplete="new-password" required></label>
    <button class="btn">Enregistrer</button>
  </form>
</section>
<?php page_foot();
