<?php
require __DIR__ . '/../config.php';
// Session durable : 30 jours. Le visiteur reste connecté, même après fermeture du navigateur ou actualisation.
const SESSION_DAYS = 30;
if (session_status() !== PHP_SESSION_ACTIVE) {
  ini_set('session.gc_maxlifetime', (string)(SESSION_DAYS * 86400));
  ini_set('session.use_strict_mode', '1');
  session_set_cookie_params(['lifetime' => SESSION_DAYS * 86400, 'path' => '/', 'httponly' => true,
    'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
  session_start();
}
date_default_timezone_set('Africa/Casablanca');

function db(): PDO {
  static $p;
  return $p ??= new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function mad($n): string { return number_format((int)$n, 0, ',', ' ') . ' MAD'; }
function d($date): string { return date('d/m/Y', strtotime($date)); }

// ---- Messages flash ----
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }

// ---- CSRF ----
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_check(): void {
  if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) throw new Exception('Session expirée : rechargez la page et recommencez.');
}

// ---- Authentification et rôles ----
function user(): ?array { return $_SESSION['user'] ?? null; }
function role_is(string ...$roles): bool { $u = user(); return $u && in_array($u['role'], $roles, true); }
function require_role(string $root, string ...$roles): void {
  if (role_is(...$roles)) return;
  if (!user()) {
    $here = ($root === '' ? '' : 'staff/') . basename($_SERVER['SCRIPT_NAME']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
    header('Location: ' . $root . 'login.php?next=' . urlencode($here)); exit;
  }
  http_response_code(403);
  exit('Accès refusé : votre rôle ne permet pas d’ouvrir cette page.');
}
function login(string $email, string $pw): void {
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  $c = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip=? AND at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)');
  $c->execute([$ip]);
  if ($c->fetchColumn() >= 5) throw new Exception('Trop de tentatives. Réessayez dans 15 minutes.');
  $s = db()->prepare('SELECT * FROM users WHERE email=? AND active=1');
  $s->execute([strtolower(trim($email))]);
  $u = $s->fetch();
  if (!$u || !password_verify($pw, $u['password_hash'])) {
    db()->prepare('INSERT INTO login_attempts(ip) VALUES(?)')->execute([$ip]);
    throw new Exception('E-mail ou mot de passe incorrect.');
  }
  session_regenerate_id(true);
  $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'phone' => $u['phone'], 'role' => $u['role']];
  db()->prepare('DELETE FROM login_attempts WHERE ip=?')->execute([$ip]);
}
// Redirection sûre après connexion : uniquement une page .php de ce site (jamais une URL externe).
function safe_next(?string $n): string {
  $n = (string)$n;
  if ($n !== '' && preg_match('~^(staff/)?[a-z0-9_\-]+\.php(\?[a-zA-Z0-9_=&%\-]*)?$~', $n)) return $n;
  return '';
}
function home_for_role(): string {
  return role_is('admin', 'receptionist') ? 'staff/index.php' : 'account.php';
}
// Redirection POST -> GET : une actualisation (F5) ne renvoie jamais un formulaire deux fois.
function go(string $url): never { header('Location: ' . $url); exit; }
function check_password(string $p): void {
  if (strlen($p) < 8) throw new Exception('Le mot de passe doit contenir au moins 8 caractères.');
}

// ---- Disponibilités ----
// Chambres libres sur [in,out[ ; un client checked_in bloque la chambre jusqu'à son vrai départ.
function free_rooms(string $in, string $out, int $g, int $t = 0): array {
  $sql = "SELECT r.id,r.number,r.type_id FROM rooms r JOIN room_types t ON t.id=r.type_id WHERE t.capacity>=:g "
    . ($t ? "AND t.id=:t " : "")
    . "AND NOT EXISTS(SELECT 1 FROM bookings b WHERE b.room_id=r.id AND b.status IN('confirmed','checked_in') AND b.check_in<:o "
    . "AND IF(b.status='checked_in',GREATEST(b.check_out,DATE_ADD(CURDATE(),INTERVAL 1 DAY)),b.check_out)>:i) ORDER BY r.id";
  $a = [':g' => $g, ':o' => $out, ':i' => $in];
  if ($t) $a[':t'] = $t;
  $s = db()->prepare($sql); $s->execute($a);
  return $s->fetchAll();
}

// ---- Réservation (transaction + verrou + trigger SQL) ----
function book(array $x, ?int $userId = null): string {
  $in = (string)($x['in'] ?? ''); $out = (string)($x['out'] ?? '');
  $g = (int)($x['g'] ?? 0); $t = (int)($x['type'] ?? 0);
  $a = DateTime::createFromFormat('Y-m-d', $in); $b = DateTime::createFromFormat('Y-m-d', $out);
  if (!$a || !$b || $a->format('Y-m-d') !== $in || $b->format('Y-m-d') !== $out) throw new Exception('Dates invalides.');
  if ($in < date('Y-m-d') || $out <= $in) throw new Exception('Le départ doit être après l’arrivée, et l’arrivée ne peut pas être dans le passé.');
  $nights = $a->diff($b)->days;
  if ($nights > MAX_NIGHTS) throw new Exception('Séjour limité à ' . MAX_NIGHTS . ' nuits. Contactez-nous pour plus longtemps.');
  $name = trim((string)($x['name'] ?? '')); $phone = trim((string)($x['phone'] ?? '')); $email = trim((string)($x['email'] ?? ''));
  $pm = (string)($x['pay'] ?? 'cash');
  if ($name === '' || $phone === '') throw new Exception('Le nom et le téléphone sont obligatoires.');
  if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception('Adresse e-mail invalide.');
  if (!isset(PAY[$pm])) throw new Exception('Mode de paiement invalide.');
  $p = db(); $p->beginTransaction();
  try {
    $s = $p->prepare('SELECT * FROM room_types WHERE id=?'); $s->execute([$t]); $type = $s->fetch();
    if (!$type || $g < 1 || $g > $type['capacity']) throw new Exception('Type de chambre ou nombre de personnes invalide.');
    $s = $p->prepare('SELECT id FROM rooms WHERE type_id=? ORDER BY id FOR UPDATE'); $s->execute([$t]); $s->fetchAll(); // sérialise les réservations simultanées
    $room = free_rooms($in, $out, $g, $t)[0] ?? null;
    if (!$room) throw new Exception('Désolé, plus de chambre de ce type pour ces dates.');
    $total = $nights * ($g == 1 ? $type['price_single'] : $type['price_double']);
    $ref = strtoupper(bin2hex(random_bytes(4)));
    $p->prepare('INSERT INTO bookings(ref,room_id,user_id,guest_name,email,phone,guests,check_in,check_out,total,pay_method) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
      ->execute([$ref, $room['id'], $userId, $name, $email === '' ? null : $email, $phone, $g, $in, $out, $total, $pm]);
    $p->commit();
    return $ref;
  } catch (Throwable $e) {
    if ($p->inTransaction()) $p->rollBack();
    throw new Exception($e instanceof PDOException ? 'Cette chambre vient d’être réservée, relancez la recherche.' : $e->getMessage());
  }
}

// ---- Annulation ----
function cancel_booking(int $id, ?int $onlyUser = null): void {
  $s = db()->prepare('SELECT * FROM bookings WHERE id=?'); $s->execute([$id]); $b = $s->fetch();
  if (!$b || ($onlyUser !== null && (int)$b['user_id'] !== $onlyUser)) throw new Exception('Réservation introuvable.');
  if ($b['status'] !== 'confirmed') throw new Exception('Seule une réservation confirmée peut être annulée.');
  if ($onlyUser !== null && $b['check_in'] <= date('Y-m-d')) throw new Exception('L’arrivée est aujourd’hui ou passée : appelez la réception pour annuler.');
  db()->prepare("UPDATE bookings SET status='cancelled' WHERE id=?")->execute([$id]);
}
