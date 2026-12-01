<?php
require __DIR__ . '/includes/layout.php';
if (user()) go(home_for_role());
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $_SESSION['old'] = ['name' => trim($_POST['name'] ?? ''), 'email' => trim($_POST['email'] ?? ''), 'phone' => trim($_POST['phone'] ?? '')];
  try {
    csrf_check();
    $o = $_SESSION['old']; $pw = (string)($_POST['password'] ?? '');
    if ($o['name'] === '') throw new Exception('Le nom est obligatoire.');
    if (!filter_var($o['email'], FILTER_VALIDATE_EMAIL)) throw new Exception('Adresse e-mail invalide.');
    check_password($pw);
    if ($pw !== ($_POST['password2'] ?? '')) throw new Exception('Les deux mots de passe ne sont pas identiques.');
    try {
      db()->prepare("INSERT INTO users(name,email,phone,password_hash,role) VALUES(?,?,?,?, 'client')")
        ->execute([$o['name'], strtolower($o['email']), $o['phone'] ?: null, password_hash($pw, PASSWORD_DEFAULT)]);
    } catch (PDOException $e) { throw new Exception('Un compte existe déjà avec cet e-mail.'); }
    login($o['email'], $pw);
    unset($_SESSION['old']);
    flash('ok', 'Compte créé. Bienvenue au Riad Al Hasnae !');
    go('index.php#chambres');
  } catch (Exception $e) { flash('bad', $e->getMessage()); go('register.php'); }
}
$old = $_SESSION['old'] ?? ['name' => '', 'email' => '', 'phone' => ''];
page_head('Créer un compte', '', 'auth');
?>
<section class="auth-wrap">
  <div class="auth-art"><?= hero_art() ?></div>
  <form method="post" class="panel auth-card">
    <h1>Créer un compte</h1>
    <p class="muted">Réservez plus vite et retrouvez l’historique de vos séjours.</p>
    <?= csrf_field() ?>
    <label>Nom complet<input name="name" value="<?= h($old['name']) ?>" autocomplete="name" required></label>
    <label>E-mail<input type="email" name="email" value="<?= h($old['email']) ?>" autocomplete="email" required></label>
    <label>Téléphone<input name="phone" value="<?= h($old['phone']) ?>" autocomplete="tel"></label>
    <label>Mot de passe (8 caractères minimum)<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
    <label>Confirmer le mot de passe<input type="password" name="password2" minlength="8" autocomplete="new-password" required></label>
    <button class="btn">Créer mon compte</button>
    <p class="muted small">Déjà inscrit ? <a href="login.php">Se connecter</a></p>
  </form>
</section>
<?php page_foot();
