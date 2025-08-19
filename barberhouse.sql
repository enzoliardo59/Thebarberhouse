-- barberhouse.sql (completo: utenti, barbieri, prenotazioni)
CREATE DATABASE IF NOT EXISTS barberhouse
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE barberhouse;

CREATE TABLE IF NOT EXISTS utenti (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS barbieri (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(100) DEFAULT NULL,
  telefono VARCHAR(30) DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS prenotazioni (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  data_prenotazione DATE NOT NULL,
  orario TIME NOT NULL,
  servizio VARCHAR(100) NOT NULL,
  barbiere_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES utenti(id) ON DELETE CASCADE,
  FOREIGN KEY (barbiere_id) REFERENCES barbieri(id) ON DELETE CASCADE,
  UNIQUE KEY uniq_slot_per_barbiere (data_prenotazione, orario, barbiere_id)
);

-- Admin/barbiere di default (email/username = thomas, password = thomas223)
INSERT INTO utenti (nome, email, password)
VALUES (
  'Thomas',
  'thomas',
  '$2y$10$VrtrP0bYhLhKByvQw/hx5evJ1l4HgTkN2iT2HkGQx2yxmCaklXfo2'
) ON DUPLICATE KEY UPDATE email = email;

-- Un barbiere di default
INSERT INTO barbieri (id, nome, email, telefono)
VALUES (1,'Thomas','thomas@example.com','123456789')
ON DUPLICATE KEY UPDATE nome = VALUES(nome);
