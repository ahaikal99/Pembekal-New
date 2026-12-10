# Sistem Pembekal — Pengurusan Air Pahang Berhad

| Komponen    | Versi                         |
|-------------|-------------------------------|
| CodeIgniter | 4.7.7 (stable)                |
| PHP         | 8.5.13 + Apache (Debian trixie) |
| MariaDB     | 11.8.10 (LTS)                 |
| phpMyAdmin  | 5.2.3                         |

## Struktur

```
app/ public/ writable/ ...       # Projek CodeIgniter 4
docker/php/Dockerfile            # Image PHP 8.5.13-apache (target: dev / prod)
docker/php/*.ini                 # Tetapan PHP (umum / dev / prod)
docker/apache/                   # VirtualHost + hardening Apache dalam container
docker/mariadb/my.cnf            # Tetapan MariaDB (utf8mb4, +08:00, strict)
docker/mariadb/init/             # Skrip .sql yang dijalankan semasa DB pertama kali dicipta
docker/deploy/                   # Contoh konfigurasi server production
docker-compose.yml               # Stack development
docker-compose.prod.yml          # Override production
```

## Development (local)

```bash
cp .env.example .env          # isi kata laluan DB (sudah dijana jika .env wujud)
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php spark key:generate   # jika encryption.key kosong

# Aset frontend (Tailwind CSS v4 + SweetAlert2) - dijalankan melalui container Node
docker compose run --rm node npm install
docker compose run --rm node npm run build
```

### Frontend

| Fail | Keterangan |
|------|------------|
| `resources/css/app.css` | Sumber Tailwind (tema warna, font, komponen `btn-*`) |
| `resources/js/app.js` | Skrip halaman (menu, animasi, SweetAlert2) |
| `public/assets/img/` | Ilustrasi SVG |
| `public/assets/{css,js,vendor,fonts}/` | **Dijana** oleh `npm run build` — tidak di-commit |

Semasa membangunkan view, jalankan `docker compose run --rm node npm run watch` supaya CSS dijana semula secara automatik.
Semua aset di-host sendiri (tiada CDN) supaya serasi dengan Content-Security-Policy di production.
Image production membina aset secara automatik (stage `assets` dalam Dockerfile).

- Aplikasi: http://localhost:8080
- phpMyAdmin: http://localhost:8081 (log masuk dengan `DB_USERNAME` / `DB_PASSWORD`)
- MariaDB dari host: `127.0.0.1:3307`

Semua port hanya bind ke `127.0.0.1` — tidak terdedah ke rangkaian luar.

Arahan berguna:

```bash
docker compose exec app php spark migrate
docker compose exec app php spark make:controller Pembekal
docker compose exec app vendor/bin/phpunit
docker compose logs -f app
```

## Production — Ubuntu 24.04.5 LTS + Apache

Seni bina: **Apache pada host** (SSL, port 80/443) → reverse proxy → **container app** (`127.0.0.1:8080`) → **MariaDB** (rangkaian Docker dalaman sahaja).

1. Pasang Docker Engine + Compose plugin (repo rasmi Docker) dan Apache:
   ```bash
   sudo apt install apache2
   sudo a2enmod ssl proxy proxy_http headers rewrite
   ```
2. Salin projek ke server (cth. `/opt/pembekal`), kemudian:
   ```bash
   cp docker/deploy/.env.production.example .env
   chmod 600 .env
   # isi DB_PASSWORD, DB_ROOT_PASSWORD (openssl rand -base64 32), domain & encryption.key
   ```
3. Jalankan:
   ```bash
   docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
   docker compose -f docker-compose.yml -f docker-compose.prod.yml exec app php spark migrate --all
   ```
4. Konfigurasi Apache host: salin `docker/deploy/apache-host-reverse-proxy.conf` ke
   `/etc/apache2/sites-available/pembekal.conf`, tukar domain, kemudian
   `sudo a2ensite pembekal && sudo systemctl reload apache2`.
5. Firewall: `sudo ufw allow OpenSSH && sudo ufw allow 'Apache Full' && sudo ufw enable`.

phpMyAdmin **tidak** dihidupkan secara default di production. Bila perlu:
```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml --profile tools up -d phpmyadmin
# dari PC anda:
ssh -L 8081:127.0.0.1:8081 user@server   # buka http://localhost:8081
```
Matikan semula selepas guna: `... stop phpmyadmin`.

> Nota: Docker memintas UFW untuk port yang di-publish. Sebab itu semua port
> dalam compose bind ke `127.0.0.1` sahaja — jangan ubah kepada `0.0.0.0`.

### Alternatif: tanpa Docker di server
Pasang PHP 8.5 (PPA `ondrej/php`) + `libapache2-mod-php8.5` + extension `intl mysqli mbstring zip gd`,
set `DocumentRoot` ke `/var/www/pembekal/public`, guna tetapan dalam `docker/apache/` dan `docker/php/php-prod.ini`.

## Keselamatan yang telah dikonfigurasi

- CI4: filter global `csrf` (token randomize), `invalidchars`, `secureheaders` (`app/Config/Filters.php`)
- Production: `forceGlobalSecureRequests`, CSP, cookie `Secure`/`HttpOnly`/`SameSite=Lax`
- Apache: `ServerTokens Prod`, `ServerSignature Off`, `TraceEnable Off`, tiada directory listing,
  hanya `public/` boleh diakses, fail tersembunyi (`.env`, `.git`) disekat, header keselamatan
- PHP: `expose_php Off`, `display_errors Off` (prod), session strict mode, fungsi shell dimatikan (prod)
- MariaDB: `local-infile=0`, `skip-name-resolve`, tidak di-publish di production, user app bukan root
- Image prod: kod dimiliki root (read-only untuk `www-data`), hanya `writable/` boleh ditulis, `no-new-privileges`
- `.env` tidak masuk ke image atau git; `composer audit` bersih

Sentiasa jalankan `composer audit` dan kemas kini image (`docker compose pull && ... up -d --build`) secara berkala.
