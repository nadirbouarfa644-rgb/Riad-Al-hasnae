<?php
require __DIR__ . '/../includes/layout.php';
require_role('../', 'receptionist', 'admin');
$db = db();
$k = (string)($_GET['k'] ?? '');
$labels = ['confirmed' => 'Confirmée', 'checked_in' => 'En séjour', 'checked_out' => 'Terminée', 'cancelled' => 'Annulée'];
$detail = null; $hist = [];
if (preg_match('/^(u|p):(.+)$/', $k, $m)) {
  $s = $m[1] === 'u'
    ? $db->prepare('SELECT b.*,r.number FROM bookings b JOIN rooms r ON r.id=b.room_id WHERE b.user_id=? ORDER BY b.check_in DESC')
    : $db->prepare('SELECT b.*,r.number FROM bookings b JOIN rooms r ON r.id=b.room_id WHERE b.user_id IS NULL AND b.phone=? ORDER BY b.check_in DESC');
  $s->execute([$m[2]]); $hist = $s->fetchAll();
  if ($hist) $detail = $hist[0];
}
$q = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT IF(user_id IS NULL,CONCAT('p:',phone),CONCAT('u:',user_id)) k, MAX(guest_name) name, MAX(email) email, MAX(phone) phone,
        COUNT(*) n, COALESCE(SUM(CASE WHEN status<>'cancelled' THEN total END),0) spent, MAX(check_in) last_stay, MAX(user_id IS NOT NULL) has_account
        FROM bookings " . ($q !== '' ? 'WHERE guest_name LIKE :q OR phone LIKE :q OR email LIKE :q ' : '') . 'GROUP BY k ORDER BY last_stay DESC LIMIT 200';
$s = $db->prepare($sql); $q !== '' ? $s->execute([':q' => '%' . $q . '%']) : $s->execute();
$clients = $s->fetchAll();
page_head('Clients', '../', 'staff');
?>
<section class="wrap">
  <div class="page-title"><h1>Clients</h1></div>
  <?php staff_nav('clients'); ?>
  <?php if ($detail): ?>
    <div class="panel">
      <h2 class="flat"><?= h($detail['guest_name']) ?></h2>
      <p class="muted"><?= h($detail['phone']) ?><?= $detail['email'] ? ' · ' . h($detail['email']) : '' ?></p>
      <div class="scroll"><table><tr><th>Réf.</th><th>Chambre</th><th>Séjour</th><th>Total</th><th>Statut</th></tr>
      <?php foreach ($hist as $b): ?><tr><td><b><?= h($b['ref']) ?></b></td><td><?= h($b['number']) ?></td><td><?= d($b['check_in']) ?> → <?= d($b['check_out']) ?></td><td><?= mad($b['total']) ?></td><td><span class="tag s-<?= h($b['status']) ?>"><?= h($labels[$b['status']]) ?></span></td></tr><?php endforeach; ?>
      </table></div>
      <p><a class="btn ghost sm" href="clients.php">Retour à la liste</a></p>
    </div>
  <?php endif; ?>
  <form method="get" class="searchbar"><input name="q" value="<?= h($q) ?>" placeholder="Rechercher un nom, un téléphone ou un e-mail" aria-label="Rechercher"><button class="btn">Rechercher</button></form>
  <?php if (!$clients): ?><div class="panel empty"><p>Aucun client trouvé.</p></div><?php else: ?>
  <div class="scroll"><table><tr><th>Client</th><th>Contact</th><th>Séjours</th><th>Dépensé</th><th>Dernier séjour</th><th></th></tr>
  <?php foreach ($clients as $c): ?>
    <tr><td><?= h($c['name']) ?> <?= $c['has_account'] ? '<span class="tag s-checked_in">Compte</span>' : '' ?></td><td><?= h($c['phone']) ?><br><small><?= h($c['email']) ?></small></td>
    <td><?= (int)$c['n'] ?></td><td><?= mad($c['spent']) ?></td><td><?= d($c['last_stay']) ?></td>
    <td><a class="btn ghost sm" href="clients.php?k=<?= urlencode($c['k']) ?>">Historique</a></td></tr>
  <?php endforeach; ?></table></div>
  <?php endif; ?>
</section>
<?php page_foot('../');
