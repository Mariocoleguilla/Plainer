#!/bin/sh
# Uso (desde la raíz del repo): sh docker/crear-admin.sh <usuario> <contraseña>
# Crea el usuario o le cambia la contraseña (guarda el hash bcrypt, nunca la clave en claro).
[ -z "$2" ] && { echo "Uso: $0 <usuario> <contraseña>"; exit 1; }
docker compose exec -T -e NEW_USER="$1" -e NEW_PASS="$2" web php -r '
$p = new PDO("mysql:host=".getenv("DB_HOST").";dbname=".getenv("DB_NAME"), getenv("DB_USER"), getenv("DB_PASS"));
$p->prepare("REPLACE INTO users (user, password) VALUES (?, ?)")
  ->execute([getenv("NEW_USER"), password_hash(getenv("NEW_PASS"), PASSWORD_DEFAULT)]);
echo "Usuario ".getenv("NEW_USER")." listo\n";'
