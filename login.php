<?php
require __DIR__ . '/includes/layout.php';
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
if (user()) go($next ?: home_for_role());
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    csrf_check();
    $_SESSION['old_email'] = trim((string)($_POST['email'] ?? ''));
    login($_POST['email'] ?? '', $_POST['password'] ?? '');
    unset($_SESSION['old_email']);
    flash('ok', 'Bienvenue ' . user()['name'] . ' !');
    go($next ?: home_for_role());           // retour à la page où l'on était
  } catch (Exception $e) {
    flash('bad', $e->getMessage());
    go('login.php' . ($next ? '?next=' . urlencode($next) : ''));
  }
}
$old = $_SESSION['old_email'] ?? ''; unset($_SESSION['old_email']);
page_head('Connexion', '', 'auth');
?>
<section class="auth-wrap">
  <div class="auth-art"><?= hero_art() ?></div>
  <form method="post" class="panel auth-card">
    <h1>Connexion</h1>
    <p class="muted">Retrouvez vos réservations ou accédez à l’espace staff.</p>
    <?= csrf_field() ?><input type="hidden" name="next" value="<?= h($next) ?>">
    <label>E-mail<input type="email" name="email" value="<?= h($old) ?>" autocomplete="username" required autofocus></label>
    <label>Mot de passe<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="btn">Se connecter</button>
    <p class="muted small">Pas encore de compte ? <a href="register.php">Créer un compte</a></p>
  </form>
</section>
<?php page_foot();
