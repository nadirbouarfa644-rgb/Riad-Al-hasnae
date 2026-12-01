<?php
require __DIR__ . '/includes/layout.php';
$u = user();
$isDate = fn($x) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$x);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    csrf_check();
    $ref = book($_POST, $u['id'] ?? null);
    unset($_SESSION['old']);
    flash('ok', 'Réservation confirmée ! Votre référence : ' . $ref . '. Gardez-la pour toute question. Le paiement se fait selon le mode choisi.');
    go($u ? 'account.php' : 'index.php');
  } catch (Exception $e) {
    $_SESSION['old'] = ['name' => trim($_POST['name'] ?? ''), 'phone' => trim($_POST['phone'] ?? ''), 'email' => trim($_POST['email'] ?? '')];
    flash('bad', $e->getMessage());
    go('index.php?' . http_build_query(['in' => $_POST['in'] ?? '', 'out' => $_POST['out'] ?? '', 'g' => (int)($_POST['g'] ?? 2)]) . '#chambres');
  }
}

$in = (string)($_GET['in'] ?? ''); $out = (string)($_GET['out'] ?? '');
$g = ((int)($_GET['g'] ?? 2)) === 1 ? 1 : 2;
$searched = $in !== '' || $out !== '';
$valid = $isDate($in) && $isDate($out) && $out > $in && $in >= date('Y-m-d');
$nights = $valid ? (int)(new DateTime($in))->diff(new DateTime($out))->days : 0;
$free = [];
if ($valid) foreach (free_rooms($in, $out, $g) as $r) $free[$r['type_id']] = ($free[$r['type_id']] ?? 0) + 1;
$types = db()->query('SELECT * FROM room_types ORDER BY id')->fetchAll();
$old = $_SESSION['old'] ?? [];
$fn = $old['name'] ?? ($u['name'] ?? ''); $fp = $old['phone'] ?? ($u['phone'] ?? ''); $fe = $old['email'] ?? ($u['email'] ?? '');

page_head('Chambres d’hôtes à Marrakech', '', 'home');
?>
<section class="hero">
  <div class="hero-in">
    <div class="hero-text">
      <h1>Votre maison au cœur de Marrakech</h1>
      <p>Dix chambres twin et trois suites royales autour d’une piscine. Petit-déjeuner et dîner en buffet, climatisation dans chaque chambre.</p>
      <form method="get" action="index.php#chambres" class="search" aria-label="Vérifier les disponibilités">
        <label>Arrivée<input type="date" name="in" id="in" value="<?= h($in) ?>" required></label>
        <label>Départ<input type="date" name="out" id="out" value="<?= h($out) ?>" required></label>
        <label>Personnes<select name="g"><option value="1" <?= $g === 1 ? 'selected' : '' ?>>1 personne</option><option value="2" <?= $g === 2 ? 'selected' : '' ?>>2 personnes</option></select></label>
        <button class="btn gold">Voir les disponibilités</button>
      </form>
    </div>
    <div class="hero-pic"><?= hero_art() ?></div>
  </div>
</section>

<section class="wrap included" aria-label="Services inclus">
  <ul class="perks">
    <li><?= icon('pool') ?><b>Piscine</b><span>Au centre du riad</span></li>
    <li><?= icon('ac') ?><b>Climatisation</b><span>Dans chaque chambre</span></li>
    <li><?= icon('fridge') ?><b>Réfrigérateur</b><span>Et coin préparation</span></li>
    <li><?= icon('dinner') ?><b>Buffet</b><span>Petit-déjeuner , déjeuner et dîner</span></li>
  </ul>
</section>

<section class="wrap" id="chambres">
  <h2>Nos chambres</h2>
  <?php if ($searched && !$valid): ?>
    <div class="note bad">Dates invalides : choisissez une arrivée à partir d’aujourd’hui et un départ après l’arrivée.</div>
  <?php elseif ($valid): ?>
    <p class="muted">Du <?= d($in) ?> au <?= d($out) ?> · <?= $nights ?> nuit<?= $nights > 1 ? 's' : '' ?> · <?= $g ?> personne<?= $g > 1 ? 's' : '' ?></p>
  <?php else: ?>
    <p class="muted">Choisissez vos dates plus haut pour voir ce qui est libre et réserver.</p>
  <?php endif; ?>
  <div class="cards">
  <?php foreach ($types as $t):
    $n = $free[$t['id']] ?? 0;
    $price = $g === 1 ? $t['price_single'] : $t['price_double']; ?>
    <article class="room">
      <?= room_art($t['art']) ?>
      <div class="room-body">
        <h3><?= h($t['name']) ?></h3>
        <p><?= h($t['descr']) ?></p>
        <p class="price"><?= $t['price_single'] == $t['price_double'] ? mad($t['price_double']) . ' la nuit' : mad($t['price_single']) . ' pour 1 · ' . mad($t['price_double']) . ' pour 2, la nuit' ?></p>
        <?php if ($valid): ?>
          <?php if ($n > 0): ?>
            <p class="avail ok"><?= $n ?> disponible<?= $n > 1 ? 's' : '' ?> · Total <?= mad($nights * $price) ?></p>
            <details class="book">
              <summary class="btn">Réserver cette chambre</summary>
              <form method="post" action="index.php">
                <?= csrf_field() ?>
                <input type="hidden" name="in" value="<?= h($in) ?>"><input type="hidden" name="out" value="<?= h($out) ?>">
                <input type="hidden" name="g" value="<?= $g ?>"><input type="hidden" name="type" value="<?= (int)$t['id'] ?>">
                <label>Nom complet<input name="name" value="<?= h($fn) ?>" autocomplete="name" required></label>
                <label>Téléphone<input name="phone" value="<?= h($fp) ?>" autocomplete="tel" required></label>
                <label>E-mail (facultatif)<input type="email" name="email" value="<?= h($fe) ?>" autocomplete="email"></label>
                <label>Paiement<select name="pay"><?php foreach (PAY as $k => $v): ?><option value="<?= h($k) ?>"><?= h($v) ?></option><?php endforeach; ?></select></label>
                <button class="btn gold">Confirmer la réservation</button>
              </form>
            </details>
          <?php else: ?>
            <p class="avail no">Complet pour ces dates</p>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</section>
<?php page_foot();
