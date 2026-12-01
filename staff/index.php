<?php
require __DIR__ . '/../includes/layout.php';
require_role('../', 'receptionist', 'admin');
$db = db(); $today = date('Y-m-d');
$filters = ['' => 'Récentes', 'today' => 'Aujourd’hui', 'confirmed' => 'Confirmées', 'checked_in' => 'En séjour', 'checked_out' => 'Terminées', 'cancelled' => 'Annulées'];
$f = (string)($_GET['s'] ?? ''); if (!isset($filters[$f])) $f = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $back = (string)($_POST['s'] ?? ''); if (!isset($filters[$back])) $back = '';
  try {
    csrf_check();
    $a = $_POST['act'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'new') {
      flash('ok', 'Réservation créée : ' . book($_POST, null));
    } else {
      $s = $db->prepare('SELECT * FROM bookings WHERE id=?'); $s->execute([$id]); $b = $s->fetch();
      if (!$b) throw new Exception('Réservation introuvable.');
      if ($a === 'in') {
        if ($b['status'] !== 'confirmed') throw new Exception('Ce n’est pas une réservation confirmée.');
        if ($b['check_in'] > $today) throw new Exception('Trop tôt : l’arrivée est prévue le ' . d($b['check_in']) . '.');
        $c = $db->prepare("SELECT COUNT(*) FROM bookings WHERE room_id=? AND status='checked_in' AND id<>?"); $c->execute([$b['room_id'], $id]);
        if ($c->fetchColumn()) throw new Exception('Le client précédent n’a pas encore quitté cette chambre.');
        $db->prepare("UPDATE bookings SET status='checked_in' WHERE id=?")->execute([$id]);
        flash('ok', 'Check-in effectué.');
      } elseif ($a === 'out') {
        $db->prepare("UPDATE bookings SET status='checked_out' WHERE id=? AND status='checked_in'")->execute([$id]);
        flash('ok', 'Check-out effectué : la chambre est libre.');
      } elseif ($a === 'cancel') {
        cancel_booking($id); flash('ok', 'Réservation annulée.');
      } elseif ($a === 'pay') {
        $paid = (int)$db->query('SELECT COALESCE(SUM(amount),0) FROM payments WHERE booking_id=' . $id)->fetchColumn();
        $amt = (int)($_POST['amount'] ?? 0); $m = (string)($_POST['pay'] ?? '');
        if ($b['status'] === 'cancelled') throw new Exception('Réservation annulée : paiement impossible.');
        if ($amt <= 0) throw new Exception('Le montant doit être positif.');
        if ($amt > $b['total'] - $paid) throw new Exception('Le montant dépasse le reste à payer (' . mad($b['total'] - $paid) . ').');
        if (!isset(PAY[$m])) throw new Exception('Mode de paiement invalide.');
        $db->prepare('INSERT INTO payments(booking_id,amount,method,note) VALUES(?,?,?,?)')->execute([$id, $amt, $m, mb_substr(trim((string)($_POST['note'] ?? '')), 0, 120)]);
        flash('ok', 'Paiement de ' . mad($amt) . ' enregistré.');
      }
    }
  } catch (Exception $e) { flash('bad', $e->getMessage()); }
  go('index.php' . ($back ? '?s=' . urlencode($back) : ''));
}

// ---- Chiffres du jour ----
$one = fn($sql) => (int)$db->query($sql)->fetchColumn();
$arrivals = $one("SELECT COUNT(*) FROM bookings WHERE status='confirmed' AND check_in=CURDATE()");
$leaving = $one("SELECT COUNT(*) FROM bookings WHERE status='checked_in' AND check_out<=CURDATE()");
$occupied = $one("SELECT COUNT(DISTINCT room_id) FROM bookings WHERE status='checked_in'");
$totalRooms = $one('SELECT COUNT(*) FROM rooms');
$cashToday = $one('SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE(paid_at)=CURDATE()');
$cashMonth = $one('SELECT COALESCE(SUM(amount),0) FROM payments WHERE YEAR(paid_at)=YEAR(CURDATE()) AND MONTH(paid_at)=MONTH(CURDATE())');
$due = $one("SELECT COALESCE(SUM(b.total-IFNULL(p.paid,0)),0) FROM bookings b LEFT JOIN (SELECT booking_id,SUM(amount) paid FROM payments GROUP BY booking_id) p ON p.booking_id=b.id WHERE b.status<>'cancelled'");

$rooms = $db->query('SELECT r.id,r.number,t.name FROM rooms r JOIN room_types t ON t.id=r.type_id ORDER BY r.id')->fetchAll();
$cur = [];
foreach ($db->query("SELECT room_id,status,guest_name FROM bookings WHERE status='checked_in' OR (status='confirmed' AND check_in<=CURDATE() AND check_out>CURDATE())") as $x)
  if (!isset($cur[$x['room_id']]) || $x['status'] === 'checked_in') $cur[$x['room_id']] = $x;

$where = match ($f) {
  'today' => "WHERE (b.status='confirmed' AND b.check_in=CURDATE()) OR (b.status='checked_in' AND b.check_out<=CURDATE())",
  '' => '', default => "WHERE b.status='" . $f . "'",
};
$bks = $db->query("SELECT b.*,r.number,IFNULL((SELECT SUM(amount) FROM payments WHERE booking_id=b.id),0) paid FROM bookings b JOIN rooms r ON r.id=b.room_id $where ORDER BY b.check_in DESC, b.id DESC LIMIT 100")->fetchAll();
$types = $db->query('SELECT * FROM room_types ORDER BY id')->fetchAll();
$labels = ['confirmed' => 'Confirmée', 'checked_in' => 'En séjour', 'checked_out' => 'Terminée', 'cancelled' => 'Annulée'];

page_head('Tableau de bord', '../', 'staff');
?>
<section class="wrap">
  <div class="page-title"><h1>Tableau de bord</h1><span class="muted"><?= d($today) ?></span></div>
  <?php staff_nav('index'); ?>

  <div class="kpis">
    <div class="kpi"><span>Arrivées aujourd’hui</span><b><?= $arrivals ?></b></div>
    <div class="kpi"><span>Départs à faire</span><b><?= $leaving ?></b></div>
    <div class="kpi"><span>Chambres occupées</span><b><?= $occupied ?><small> / <?= $totalRooms ?></small></b></div>
    <div class="kpi gold"><span>Encaissé aujourd’hui</span><b><?= mad($cashToday) ?></b></div>
    <div class="kpi gold"><span>Encaissé ce mois</span><b><?= mad($cashMonth) ?></b></div>
    <div class="kpi"><span>Reste à encaisser</span><b><?= mad($due) ?></b></div>
  </div>

  <h2>Chambres aujourd’hui</h2>
  <div class="board">
  <?php foreach ($rooms as $r): $c = $cur[$r['id']] ?? null; $cl = !$c ? 'free' : ($c['status'] === 'checked_in' ? 'occ' : 'res'); ?>
    <div class="rm <?= $cl ?>"><b><?= h($r['number']) ?></b><small><?= $cl === 'free' ? 'Libre' : ($cl === 'occ' ? 'Occupée' : 'Réservée') ?></small><small><?= h($c['guest_name'] ?? '') ?></small></div>
  <?php endforeach; ?>
  </div>

  <h2>Nouvelle réservation (téléphone ou sur place)</h2>
  <form method="post" class="panel grid-form">
    <?= csrf_field() ?><input type="hidden" name="act" value="new"><input type="hidden" name="s" value="<?= h($f) ?>">
    <label>Type<select name="type"><?php foreach ($types as $t): ?><option value="<?= (int)$t['id'] ?>"><?= h($t['name']) ?></option><?php endforeach; ?></select></label>
    <label>Arrivée<input type="date" name="in" id="in" min="<?= $today ?>" required></label>
    <label>Départ<input type="date" name="out" id="out" min="<?= $today ?>" required></label>
    <label>Personnes<select name="g"><option value="1">1</option><option value="2" selected>2</option></select></label>
    <label>Nom<input name="name" required></label>
    <label>Téléphone<input name="phone" required></label>
    <label>Paiement prévu<select name="pay"><?php foreach (PAY as $k => $v): ?><option value="<?= h($k) ?>"><?= h($v) ?></option><?php endforeach; ?></select></label>
    <button class="btn">Créer</button>
  </form>

  <h2>Réservations</h2>
  <div class="chips"><?php foreach ($filters as $k => $l): ?><a class="chip" href="index.php<?= $k ? '?s=' . $k : '' ?>" <?= $k === $f ? 'aria-current="true"' : '' ?>><?= h($l) ?></a><?php endforeach; ?></div>
  <?php if (!$bks): ?><div class="panel empty"><p>Aucune réservation dans cette vue.</p></div><?php else: ?>
  <div class="scroll"><table>
    <tr><th>Réf.</th><th>Chambre</th><th>Client</th><th>Séjour</th><th>Statut</th><th>Payé / Total</th><th>Actions</th></tr>
    <?php foreach ($bks as $b): $late = $b['status'] === 'checked_in' && $b['check_out'] < $today; ?>
    <tr>
      <td><b><?= h($b['ref']) ?></b></td><td><?= h($b['number']) ?></td>
      <td><?= h($b['guest_name']) ?><br><small><?= h($b['phone']) ?></small></td>
      <td><?= d($b['check_in']) ?> → <?= d($b['check_out']) ?></td>
      <td><span class="tag s-<?= h($b['status']) ?>"><?= h($labels[$b['status']]) ?></span><?= $late ? '<br><small class="late">Dépassement : toujours dans la chambre</small>' : '' ?></td>
      <td><?= mad($b['paid']) ?> / <?= mad($b['total']) ?></td>
      <td class="acts">
        <?php foreach ([['confirmed', 'in', 'Check-in'], ['confirmed', 'cancel', 'Annuler'], ['checked_in', 'out', 'Check-out']] as [$st, $act, $lbl]) if ($b['status'] === $st): ?>
          <form method="post" class="inl"<?= $act === 'cancel' ? ' onsubmit="return confirm(\'Annuler cette réservation ?\')"' : '' ?>><?= csrf_field() ?><input type="hidden" name="s" value="<?= h($f) ?>"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn <?= $act === 'cancel' ? 'ghost' : '' ?> sm" name="act" value="<?= $act ?>"><?= $lbl ?></button></form>
        <?php endif; ?>
        <?php if ($b['status'] !== 'cancelled' && $b['paid'] < $b['total']): ?>
          <form method="post" class="inl pay"><?= csrf_field() ?><input type="hidden" name="s" value="<?= h($f) ?>"><input type="hidden" name="act" value="pay"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
            <input name="amount" type="number" min="1" max="<?= (int)($b['total'] - $b['paid']) ?>" value="<?= (int)($b['total'] - $b['paid']) ?>" aria-label="Montant">
            <select name="pay" aria-label="Mode"><?php foreach (PAY as $k => $v): ?><option value="<?= h($k) ?>"><?= h($v) ?></option><?php endforeach; ?></select>
            <button class="btn gold sm">Encaisser</button></form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</section>
<?php page_foot('../');
