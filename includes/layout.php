<?php
require_once __DIR__ . '/boot.php';
require_once __DIR__ . '/art.php';

// $root = '' pour les pages à la racine, '../' pour celles du dossier staff/
function page_head(string $title, string $root = '', string $body = ''): void {
  $u = user();
  ?><!doctype html>
<html lang="fr"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#151a3d">
<title><?= h($title) ?> · Riad Al Hasnae</title>
<link rel="stylesheet" href="<?= $root ?>assets/style.css">
</head><body class="<?= h($body) ?>">
<a class="skip" href="#main">Aller au contenu</a>
<header class="top"><div class="top-in">
  <a class="brand" href="<?= $root ?>index.php"><?= logo(42) ?><span><b>Riad Al Hasnae</b><small>Marrakech</small></span></a>
  <input type="checkbox" id="nav-t" class="nav-t" aria-label="Menu"><label for="nav-t" class="burger" aria-hidden="true"><i></i></label>
  <nav class="nav" aria-label="Navigation principale">
    <a href="<?= $root ?>index.php">Accueil</a>
    <a href="<?= $root ?>index.php#chambres">Chambres</a>
    <?php if ($u): ?>
      <?php if (role_is('admin', 'receptionist')): ?><a href="<?= $root ?>staff/index.php">Espace staff</a><?php endif; ?>
      <a href="<?= $root ?>account.php">Mon compte</a>
      <form method="post" action="<?= $root ?>logout.php" class="nav-out"><?= csrf_field() ?><button class="link">Se déconnecter</button></form>
    <?php else: ?>
      <a href="<?= $root ?>login.php">Connexion</a>
      <a class="btn gold sm" href="<?= $root ?>register.php">Créer un compte</a>
    <?php endif; ?>
  </nav>
</div></header>
<?php
  if (!empty($_SESSION['flash'])) {
    echo '<div class="flashes" role="status">';
    foreach ($_SESSION['flash'] as [$t, $m]) echo '<div class="note ' . h($t) . '">' . h($m) . '</div>';
    echo '</div>';
    unset($_SESSION['flash']);
  }
  echo '<main id="main">';
}

function page_foot(string $root = ''): void {
  ?></main>
<footer class="foot"><div class="foot-in">
  <div class="foot-brand"><?= logo(54) ?><div><b>Riad Al Hasnae</b><p>Une maison au cœur de Marrakech.<br>Piscine, climatisation, petit-déjeuner et dîner buffet.</p></div></div>
  <div><b>Liens</b><p><a href="<?= $root ?>index.php#chambres">Réserver une chambre</a><br><a href="<?= $root ?>login.php">Connexion</a><br><a href="<?= $root ?>register.php">Créer un compte</a></p></div>
</div><div class="foot-end">© <?= date('Y') ?> Riad Al Hasnae · Marrakech, Maroc</div></footer>
<script src="<?= $root ?>assets/app.js"></script>
</body></html>
<?php }

// Sous-menu de l'espace staff
function staff_nav(string $active): void {
  $items = ['index' => ['Tableau de bord', 'index.php'], 'clients' => ['Clients', 'clients.php']];
  if (role_is('admin')) { $items['rooms'] = ['Chambres et tarifs', 'rooms.php']; $items['users'] = ['Équipe et comptes', 'users.php']; }
  echo '<nav class="subnav" aria-label="Espace staff">';
  foreach ($items as $k => [$l, $f]) echo '<a href="' . $f . '"' . ($k === $active ? ' aria-current="page"' : '') . '>' . h($l) . '</a>';
  echo '</nav>';
}
