# Plainer

Planificador de eventos con vistas de año, mes y lista de eventos. Hecho con PHP, jQuery y Materialize, con MySQL o MariaDB como base de datos.

## Puesta en marcha con Docker

No hace falta instalar PHP, Apache, MySQL ni phpMyAdmin: Docker lo descarga y arranca todo, y la base de datos con sus tablas se crea sola la primera vez.

### Requisitos

- **Docker**
  - Windows o Mac: instala [Docker Desktop](https://www.docker.com/products/docker-desktop/) y ábrelo una vez.
  - Linux (Debian o Ubuntu): `curl -fsSL https://get.docker.com | sh`, después `sudo usermod -aG docker $USER` y vuelve a iniciar sesión.
  - Compruébalo con `docker compose version`.
- **Git** para clonar el repositorio (o descarga el ZIP desde GitHub).

### Pasos

```bash
git clone https://github.com/Mariocoleguilla/Plainer.git
cd Plainer

# Contraseñas de la base de datos: copia la plantilla y cámbialas
cp .env.example .env

# Arranca la web, MariaDB y phpMyAdmin
docker compose up -d --build

# Crea el usuario administrador (espera unos 20 segundos a que MariaDB arranque)
sh docker/crear-admin.sh admin 'tu_contraseña'
```

> **Importante**: MariaDB solo lee las contraseñas de `.env` la **primera vez** que arranca, cuando crea el volumen `db_data`. Si cambias `.env` después, el usuario sigue con la contraseña antigua y `crear-admin.sh` falla con `Access denied for user 'plainer'`. Si aún no tienes datos, bórralo todo y vuelve a arrancar con `docker compose down -v` y `docker compose up -d --build`. Evita también el carácter `$` en las contraseñas de `.env`, porque Docker Compose lo interpreta como una variable (o escríbelo como `$$`).

- **Plainer**: http://localhost:8080
- **phpMyAdmin**: http://localhost:8081, con `DB_USER` y `DB_PASS` de tu `.env` (o `root` y `DB_ROOT_PASS`). Solo escucha en tu propio equipo.

### Qué hay en cada fichero

| Fichero | Para qué sirve |
|---|---|
| `Dockerfile` | Imagen `php:8.3-apache` con `pdo_mysql`. Copia solo `index.php` y `src/`, así `.env`, `misc/` y `docker/` no se sirven por web. |
| `docker-compose.yml` | Servicios `web` (Plainer), `db` (MariaDB 11, datos en el volumen `db_data`) y `phpmyadmin`. |
| `docker/initdb/01-plainer.sql` | Crea las tablas `events` y `users` la primera vez que arranca MariaDB. |
| `docker/crear-admin.sh` | Crea un usuario o cambia su contraseña, guardando el hash bcrypt. |
| `.env.example` | Plantilla de las contraseñas. `.env` no se sube a Git. |

### Uso habitual

- **Tras cambiar el código**: `docker compose up -d --build` (el código va dentro de la imagen).
- **Parar**: `docker compose down`. Los datos se conservan.
- **Empezar de cero**: `docker compose down -v` borra también la base de datos.
- **Copia de seguridad**: *Exportar* en phpMyAdmin, o `docker compose exec db sh -c 'mariadb-dump -u root -p"$MARIADB_ROOT_PASSWORD" plainer' > backup.sql`.

### Notas

- La web lee la conexión de las variables de entorno `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASS`, así que también puede ejecutarse fuera de Docker o como add-on de Home Assistant definiendo esas variables.
- El navegador necesita Internet: jQuery, Materialize, moment.js y las fuentes se cargan desde CDN.
- Los volcados de `misc/Ficheros_000webhost/` son de la versión antigua y `events.sql` no se importa tal cual (declara la clave primaria dos veces). Usa `docker/initdb/01-plainer.sql`.
