<?php
require __DIR__ . '/../includes/layout.php';
require_role('../', 'admin');
$db = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    csrf_check();
    $a = $_POST['act'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'type_save') {
      $name = trim((string)($_POST['name'] ?? '')); $cap = (int)($_POST['capacity'] ?? 0);
      $p1 = (int)($_POST['price_single'] ?? 0); $p2 = (int)($_POST['price_double'] ?? 0);
      $art = ($_POST['art'] ?? '') === 'suite' ? 'suite' : 'twin';
      if ($name === '' || $cap < 1 || $cap > 2 || $p1 <= 0 || $p2 <= 0) throw new Exception('Nom, capacité (1 ou 2) et prix positifs obligatoires.');
      $descr = mb_substr(trim((string)($_POST['descr'] ?? '')), 0, 255);
      if ($id) $db->prepare('UPDATE room_types SET name=?,capacity=?,price_single=?,price_double=?,descr=?,art=? WHERE id=?')->execute([$name, $cap, $p1, $p2, $descr, $art, $id]);
      else $db->prepare('INSERT INTO room_types(name,capacity,price_single,price_double,descr,art) VALUES(?,?,?,?,?,?)')->execute([$name, $cap, $p1, $p2, $descr, $art]);
      flash('ok', 'Type de chambre enregistré.');
    } elseif ($a === 'type_del') {
      $db->prepare('DELETE FROM room_types WHERE id=?')->execute([$id]); flash('ok', 'Type supprimé.');
    } elseif ($a === 'room_add') {
      $num = trim((string)($_POST['number'] ?? '')); $t = (int)($_POST['type_id'] ?? 0);
      if ($num === '' || strlen($num) > 10) throw new Exception('Numéro de chambre obligatoire (10 caractères maximum).');
      $db->prepare('INSERT INTO rooms(number,type_id) VALUES(?,?)')->execute([$num, $t]); flash('ok', 'Chambre ajoutée.');
    } elseif ($a === 'room_save') {
      $num = trim((string)($_POST['number'] ?? '')); $t = (int)($_POST['type_id'] ?? 0);
      if ($num === '' || strlen($num) > 10) throw new Exception('Numéro de chambre obligatoire.');
      $db->prepare('UPDATE rooms SET number=?,type_id=? WHERE id=?')->execute([$num, $t, $id]); flash('ok', 'Chambre modifiée.');
    } elseif ($a === 'room_del') {
      $db->prepare('DELETE FROM rooms WHERE id=?')->execute([$id]); flash('ok', 'Chambre supprimée.');
    }
  } catch (PDOException $e) {
    flash('bad', ($e->errorInfo[1] ?? 0) == 1451 ? 'Suppression impossible : des réservations ou des chambres utilisent cet élément.' : (($e->errorInfo[1] ?? 0) == 1062 ? 'Ce numéro de chambre existe déjà.' : 'Erreur de base de données.'));
  } catch (Exception $e) { flash('bad', $e->getMessage()); }
  go('rooms.php');
}
$types = $db->query('SELECT * FROM room_types ORDER BY id')->fetchAll();
$rooms = $db->query('SELECT r.*,t.name tname FROM rooms r JOIN room_types t ON t.id=r.type_id ORDER BY r.id')->fetchAll();
function type_form(array $t = []): void { $v = fn($k, $d = '') => h($t[$k] ?? $d); ?>
  <form method="post" class="grid-form">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $v('id', 0) ?>">
    <label>Nom<input name="name" value="<?= $v('name') ?>" required></label>
    <label>Capacité<select name="capacity"><option value="1" <?= ($t['capacity'] ?? 2) == 1 ? 'selected' : '' ?>>1</option><option value="2" <?= ($t['capacity'] ?? 2) == 2 ? 'selected' : '' ?>>2</option></select></label>
    <label>Prix 1 pers. (MAD)<input type="number" min="1" name="price_single" value="<?= $v('price_single') ?>" required></label>
    <label>Prix 2 pers. (MAD)<input type="number" min="1" name="price_double" value="<?= $v('price_double') ?>" required></label>
    <label>Illustration<select name="art"><option value="twin" <?= ($t['art'] ?? '') === 'twin' ? 'selected' : '' ?>>Chambre twin</option><option value="suite" <?= ($t['art'] ?? '') === 'suite' ? 'selected' : '' ?>>Suite</option></select></label>
    <label class="wide">Description<input name="descr" value="<?= $v('descr') ?>" maxlength="255"></label>
    <button class="btn sm" name="act" value="type_save"><?= $t ? 'Enregistrer' : 'Ajouter' ?></button>
    <?php if ($t): ?><button class="btn ghost sm" name="act" value="type_del" onclick="return confirm('Supprimer ce type ?')">Supprimer</button><?php endif; ?>
  </form>
<?php }
page_head('Chambres et tarifs', '../', 'staff');
?>
<section class="wrap">
  <div class="page-title"><h1>Chambres et tarifs</h1></div>
  <?php staff_nav('rooms'); ?>
  <h2>Types de chambres</h2>
  <?php foreach ($types as $t): ?><div class="panel"><h3 class="flat"><?= h($t['name']) ?></h3><?php type_form($t); ?></div><?php endforeach; ?>
  <details class="panel"><summary class="btn gold sm">Ajouter un type</summary><?php type_form(); ?></details>

  <h2>Chambres</h2>
  <div class="scroll"><table><tr><th>Numéro</th><th>Type</th><th></th></tr>
  <?php foreach ($rooms as $r): $fid = 'rf' . (int)$r['id']; ?>
    <tr>
      <td><form method="post" id="<?= $fid ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"></form>
        <input form="<?= $fid ?>" name="number" value="<?= h($r['number']) ?>" maxlength="10" aria-label="Numéro" required></td>
      <td><select form="<?= $fid ?>" name="type_id" aria-label="Type"><?php foreach ($types as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $t['id'] == $r['type_id'] ? 'selected' : '' ?>><?= h($t['name']) ?></option><?php endforeach; ?></select></td>
      <td class="acts"><button form="<?= $fid ?>" class="btn sm" name="act" value="room_save">Enregistrer</button> <button form="<?= $fid ?>" class="btn ghost sm" name="act" value="room_del" onclick="return confirm('Supprimer cette chambre ?')">Supprimer</button></td>
    </tr>
  <?php endforeach; ?></table></div>
  <form method="post" class="panel grid-form"><?= csrf_field() ?><input type="hidden" name="act" value="room_add">
    <label>Nouveau numéro<input name="number" maxlength="10" required></label>
    <label>Type<select name="type_id"><?php foreach ($types as $t): ?><option value="<?= (int)$t['id'] ?>"><?= h($t['name']) ?></option><?php endforeach; ?></select></label>
    <button class="btn">Ajouter la chambre</button></form>
</section>
<?php page_foot('../');
