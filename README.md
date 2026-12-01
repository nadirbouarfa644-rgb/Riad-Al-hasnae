# Riad Al Hasnae — système de réservation de chambres

PHP 8.1+, MySQL 8 / MariaDB 10.5+, HTML/CSS/JS. Aucune bibliothèque externe, aucune image externe.

## Installation (XAMPP)
1. Copier le dossier `riad-al-hasnae` dans `C:\xampp\htdocs\`.
2. Démarrer Apache et MySQL, ouvrir phpMyAdmin → onglet *Importer* → choisir `database.sql`.
3. Vérifier `config.php` (par défaut : utilisateur `root`, mot de passe vide).
4. Ouvrir http://localhost/riad-al-hasnae/

## Compte administrateur initial
- E-mail : `admin@riad-al-hasnae.ma`
- Mot de passe : `Admin@2026!`
**Changez-le dès la première connexion** (Mon compte → Changer mon mot de passe).

## Rôles
| Rôle | Accès |
|---|---|
| Client | Réserver, voir et annuler ses réservations, changer son mot de passe |
| Réceptionniste | + Espace staff : tableau de bord, check-in/out, paiements, liste des clients |
| Administrateur | + Gestion des chambres et tarifs, création de comptes et rôles |

## Ce qui répond au cahier des charges
- Gestion des chambres (ajout, modification, suppression, type, capacité, prix) → `staff/rooms.php`
- Recherche par dates et nombre de personnes, calcul du total, annulation → `index.php`, `account.php`
- Clients et historique → `staff/clients.php`
- Tableau de bord : arrivées, départs, chambres occupées, encaissements du jour et du mois → `staff/index.php`
- Trois rôles avec contrôle d'accès sur chaque page
- Paiements : suivi par réservation, refus si le montant dépasse le reste à payer
- Sécurité : mots de passe hachés (`password_hash`), requêtes préparées PDO, jeton CSRF sur tous les formulaires, limitation des tentatives de connexion, cookies de session HttpOnly
- Une chambre ne peut jamais être réservée deux fois : vérification en PHP, verrou de transaction, puis trigger SQL `no_overlap`
- Interface adaptée aux mobiles

## Sessions
La session dure 30 jours. L'actualisation (F5) garde la même page : les formulaires utilisent le schéma POST puis redirection, donc rien n'est renvoyé deux fois. Après connexion, vous revenez à la page demandée.

## Pour la soutenance
Les schémas Merise (MCD, MLD) sont à faire dans le rapport : les tables sont `users`, `room_types`, `rooms`, `bookings`, `payments`, `login_attempts`. Hébergement en ligne : activer HTTPS et modifier `config.php`.
