<?php
// ---- À MODIFIER selon votre serveur (XAMPP : laisser tel quel) ----
const DB_HOST = 'localhost';
const DB_NAME = 'riad_al_hasnae';
const DB_USER = 'root';
const DB_PASS = '';

// Modes de paiement (clé => libellé)
const PAY = [
  'cash'          => 'Espèces à l’arrivée',
  'card_onsite'   => 'Carte bancaire sur place',
  'bank_transfer' => 'Virement bancaire',
  'online_card'   => 'Carte en ligne (CMI)',
];
const MAX_NIGHTS = 30;
