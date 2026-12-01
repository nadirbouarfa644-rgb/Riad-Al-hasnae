-- Riad Al Hasnae — base de données (MySQL 8 / MariaDB 10.5+)
CREATE DATABASE IF NOT EXISTS riad_al_hasnae CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE riad_al_hasnae;

CREATE TABLE users(
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(120) NOT NULL UNIQUE,
 phone VARCHAR(30) NULL,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('client','receptionist','admin') NOT NULL DEFAULT 'client',
 active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE room_types(
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(40) NOT NULL,
 capacity TINYINT NOT NULL,
 price_single INT NOT NULL,
 price_double INT NOT NULL,
 descr VARCHAR(255) NOT NULL DEFAULT '',
 art ENUM('twin','suite') NOT NULL DEFAULT 'twin'
);

CREATE TABLE rooms(
 id INT AUTO_INCREMENT PRIMARY KEY,
 number VARCHAR(10) NOT NULL UNIQUE,
 type_id INT NOT NULL,
 FOREIGN KEY(type_id) REFERENCES room_types(id)
);

CREATE TABLE bookings(
 id INT AUTO_INCREMENT PRIMARY KEY,
 ref CHAR(8) NOT NULL UNIQUE,
 room_id INT NOT NULL,
 user_id INT NULL,
 guest_name VARCHAR(100) NOT NULL,
 email VARCHAR(120) NULL,
 phone VARCHAR(30) NOT NULL,
 guests TINYINT NOT NULL,
 check_in DATE NOT NULL,
 check_out DATE NOT NULL,
 total INT NOT NULL,
 status ENUM('confirmed','checked_in','checked_out','cancelled') NOT NULL DEFAULT 'confirmed',
 pay_method ENUM('cash','card_onsite','bank_transfer','online_card') NOT NULL DEFAULT 'cash',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CHECK(check_out>check_in),
 INDEX(room_id,check_in,check_out),
 FOREIGN KEY(room_id) REFERENCES rooms(id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE payments(
 id INT AUTO_INCREMENT PRIMARY KEY,
 booking_id INT NOT NULL,
 amount INT NOT NULL,
 method VARCHAR(20) NOT NULL,
 note VARCHAR(120) NOT NULL DEFAULT '',
 paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(booking_id) REFERENCES bookings(id)
);

CREATE TABLE login_attempts(ip VARCHAR(45) NOT NULL, at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(ip,at));

-- Prix en MAD par nuit (modifiables depuis l'espace admin)
INSERT INTO room_types(name,capacity,price_single,price_double,descr,art) VALUES
('Chambre Twin',2,500,850,'Deux lits, climatisation, réfrigérateur et petit coin préparation. 500 MAD pour 1 personne, 850 MAD pour 2.','twin'),
('Suite Royale',2,1300,1300,'Grande suite pour couples avec une belle vue. 1 300 MAD la nuit.','suite');
INSERT INTO rooms(number,type_id) VALUES ('R01',1),('R02',1),('R03',1),('R04',1),('R05',1),('R06',1),('R07',1),('R08',1),('R09',1),('R10',1),('S1',2),('S2',2),('S3',2);

-- Compte administrateur initial : admin@riad-al-hasnae.ma / Admin@2026!  (à changer dès la première connexion)
INSERT INTO users(name,email,password_hash,role) VALUES ('Administrateur','admin@riad-al-hasnae.ma','$2b$10$Q95KZDMIBcFYAHQysYMGZOdxYfIPT2on9ywoKPxY4s5IAgojqi0Vu','admin');

-- Dernier rempart : la base refuse elle-même deux réservations qui se chevauchent.
-- Un client "checked_in" garde la chambre tant qu'il n'a pas fait son check-out.
DELIMITER //
CREATE TRIGGER no_overlap BEFORE INSERT ON bookings FOR EACH ROW
BEGIN
 IF NEW.status IN('confirmed','checked_in') AND EXISTS(
  SELECT 1 FROM bookings b WHERE b.room_id=NEW.room_id AND b.status IN('confirmed','checked_in')
  AND b.check_in<NEW.check_out
  AND IF(b.status='checked_in',GREATEST(b.check_out,DATE_ADD(CURDATE(),INTERVAL 1 DAY)),b.check_out)>NEW.check_in)
 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Cette chambre est déjà réservée ou occupée à ces dates.'; END IF;
END//
DELIMITER ;
