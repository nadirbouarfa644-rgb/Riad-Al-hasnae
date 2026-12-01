<?php
require __DIR__ . '/includes/boot.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try { csrf_check(); } catch (Exception $e) { go('index.php'); }
  $_SESSION = [];
  session_regenerate_id(true);
  flash('ok', 'Vous êtes déconnecté. À bientôt !');
}
go('index.php');
