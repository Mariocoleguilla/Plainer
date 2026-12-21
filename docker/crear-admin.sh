#!/bin/sh
# Uso (desde la raíz del repo): sh docker/crear-admin.sh <usuario> <contraseña>
# Crea el usuario o le cambia la contraseña (guarda el hash bcrypt, nunca la clave en claro).
# Si MariaDB aún está arrancando, espera hasta 2 minutos a que acepte conexiones.
[ -z "$2" ] && { echo "Uso: sh docker/crear-admin.sh <usuario> <contraseña>"; exit 1; }
docker compose exec -T -e NEW_USER="$1" -e NEW_PASS="$2" web php -r '
$dsn = "mysql:host=".getenv("DB_HOST").";dbname=".getenv("DB_NAME");
for ($i = 1; ; $i++) {
    try {
        $p = new PDO($dsn, getenv("DB_USER"), getenv("DB_PASS"), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        break;
    } catch (PDOException $e) {
        // 2002: el servidor no acepta conexiones todavía (sigue arrancando)
        if ($e->getCode() != 2002 || $i >= 60) {
            fwrite(STDERR, "Error al conectar con la base de datos: ".$e->getMessage()."\n");
            if ($e->getCode() == 1045) {
                fwrite(STDERR, "La contraseña no coincide: MariaDB solo lee .env la primera vez. Mira la sección Importante del README.\n");
            }
            exit(1);
        }
        if ($i == 1) echo "Esperando a que MariaDB termine de arrancar...\n";
        sleep(2);
    }
}
$p->prepare("REPLACE INTO users (user, password) VALUES (?, ?)")
  ->execute([getenv("NEW_USER"), password_hash(getenv("NEW_PASS"), PASSWORD_DEFAULT)]);
echo "Usuario ".getenv("NEW_USER")." listo\n";'
