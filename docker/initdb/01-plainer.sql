-- Esquema de Plainer. Se ejecuta solo la primera vez que arranca MariaDB (volumen vacío).
-- Basado en misc/Ficheros_000webhost/*.sql, corrigiendo la clave primaria duplicada
-- que hace fallar la importación del volcado original.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS events (
  id    INT          NOT NULL AUTO_INCREMENT,
  date  VARCHAR(30)  NOT NULL,   -- timestamp en milisegundos, como texto
  event VARCHAR(200) NOT NULL,
  hours VARCHAR(500) NOT NULL,   -- JSON con las 24 horas {"1":"true",...}
  color VARCHAR(20)  NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  user     VARCHAR(30)  NOT NULL,
  password VARCHAR(255) NOT NULL,   -- hash bcrypt de password_hash()
  PRIMARY KEY (user)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
