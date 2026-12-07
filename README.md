# AgroRuta

Aplicación web desarrollada con **Laravel 13**, **Inertia.js**, **React + TypeScript**, **Tailwind CSS** y **MySQL 8.4**.

## Requisitos

### Opción 1: Docker (recomendado)
- Docker y Docker Compose v2

### Opción 2: Instalación local sin Docker
- PHP 8.4+ (con extensiones `pdo_mysql`, `mbstring`, `openssl`, `xml`, `ctype`, `json`, `fileinfo`)
- Composer 2+
- Node.js 22+ y `pnpm` (o `npm`)
- MySQL 8.4+ (o SQLite para pruebas rápidas)

---

## Ejecución con Docker

1. Copia el archivo de entorno:
   ```bash
   cp .env.example .env
   ```

2. Levanta los contenedores (aplicación, worker, scheduler, MySQL y Mailpit):
   ```bash
   docker compose up -d --build
   ```

3. Instala dependencias, genera la clave de aplicación, ejecuta migraciones/seeders y compila el frontend:
   ```bash
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate --seed
   docker compose exec app pnpm install
   docker compose exec app pnpm run build
   ```

4. Abre la aplicación en tu navegador:
   - **Aplicación:** `http://localhost:8000`
   - **Mailpit (correos locales):** `http://localhost:8025`

Para detener los servicios:
```bash
docker compose down
```

---

## Ejecución local (sin Docker)

1. Copia el archivo de entorno y configura tu conexión a base de datos en `.env`:
   ```bash
   cp .env.example .env
   ```

2. Instala dependencias de PHP y Node:
   ```bash
   composer install
   pnpm install
   ```

3. Genera la clave y prepara la base de datos:
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   ```

4. Inicia el servidor backend y el servidor de desarrollo Vite:
   ```bash
   php artisan serve
   pnpm run dev
   ```

---

## Pruebas

```bash
# Con Docker
docker compose exec app php artisan test

# Local
php artisan test
```
