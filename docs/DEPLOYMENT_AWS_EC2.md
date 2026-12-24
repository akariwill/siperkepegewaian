# Panduan Deployment SIPERKEPEGAWAIAN di AWS EC2 (Mulai dari SSH & `git clone`)

Panduan ringkas & siap copy-paste untuk deploy **`https://github.com/akariwill/siperkepegewaian.git`** di **Ubuntu Server 24.04 LTS (AWS EC2)** dari login SSH hingga aplikasi live.

---

## 1. Login SSH ke AWS EC2

Dari komputer lokal (PowerShell / terminal):
```bash
ssh -i "path/ke/siperkepegawaian-key.pem" ubuntu@<PUBLIC_IP_EC2>
```
*(Khusus Linux/macOS, jalankan `chmod 400 siperkepegawaian-key.pem` dulu.)*

Update paket sistem:
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y git curl unzip software-properties-common certbot python3-certbot-nginx
```

*(Opsional jika memakai `t3.micro` 1 GB RAM, buat swap 2 GB agar `npm run build` tidak gagal karena kehabisan RAM):*
```bash
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

---

## 2. Install PHP 8.4, Composer, Node.js, MySQL & Nginx

### 2.1 PHP 8.4 + Ekstensi Wajib
```bash
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml \
  php8.4-curl php8.4-zip php8.4-bcmath php8.4-intl php8.4-gd \
  php8.4-sqlite3 php8.4-readline
php -v
```

### 2.2 Composer
```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
composer --version
```

### 2.3 Node.js 22 LTS & npm
```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
node -v && npm -v
```

### 2.4 MySQL Server
```bash
sudo apt install -y mysql-server
sudo systemctl enable --now mysql
sudo mysql
```
Jalankan SQL berikut (ganti `PASSWORD_KUAT_ANDA`):
```sql
CREATE DATABASE siper_kepegawaian CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'siper_user'@'localhost' IDENTIFIED BY 'PASSWORD_KUAT_ANDA';
GRANT ALL PRIVILEGES ON siper_kepegawaian.* TO 'siper_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 2.5 Nginx
```bash
sudo apt install -y nginx
sudo systemctl enable --now nginx
```

---

## 3. Clone Repository dari GitHub

### 3.1 Siapkan Folder Project
```bash
sudo mkdir -p /var/www/siperkepegawaian
sudo chown -R $USER:www-data /var/www/siperkepegawaian
```

### 3.2 Pilih Salah Satu: Repo Public (HTTPS) atau Private (Deploy Key SSH)

**Opsi A — Jika repo Public (HTTPS):**
```bash
git clone https://github.com/akariwill/siperkepegewaian.git /var/www/siperkepegawaian
```

**Opsi B — Jika repo Private (SSH Deploy Key):**
```bash
ssh-keygen -t ed25519 -C "ec2-siperkepegawaian" -f ~/.ssh/id_ed25519 -N ""
cat ~/.ssh/id_ed25519.pub
```
Salin outputnya ke GitHub:
**Repo → Settings → Deploy keys → Add deploy key** (biarkan *Allow write access* tidak dicentang).

Tes koneksi lalu clone:
```bash
ssh -T git@github.com
git clone git@github.com:akariwill/siperkepegewaian.git /var/www/siperkepegawaian
```

Masuk ke folder project:
```bash
cd /var/www/siperkepegawaian
```

---

## 4. Install Dependencies & Setup `.env`

```bash
cd /var/www/siperkepegawaian
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
nano .env
```

Sesuaikan nilai berikut di `.env`:
```dotenv
APP_NAME="SIPERKEPEGAWAIAN"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://<PUBLIC_IP_EC2>   # ganti https://domain-anda.go.id jika sudah pakai domain

APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siper_kepegawaian
DB_USERNAME=siper_user
DB_PASSWORD=PASSWORD_KUAT_ANDA

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

---

## 5. Migrate Database & Isi Data dengan Seeder Standalone

Tidak perlu file `.sql` di server — seluruh data sudah ada di `database/seeders/SiperKepegawaianV2Seeder.php` (19 tabel, menggunakan `INSERT IGNORE`).

```bash
cd /var/www/siperkepegawaian
php artisan migrate --force
php artisan db:seed --class=SiperKepegawaianV2Seeder --force
```

Verifikasi cepat (opsional):
```bash
mysql -u siper_user -p siper_kepegawaian -e "SELECT COUNT(*) AS total_users FROM users; SELECT COUNT(*) AS total_employees FROM employees;"
```

---

## 6. Build Frontend, Storage Link & Permission

```bash
cd /var/www/siperkepegawaian
npm ci
npm run build
php artisan storage:link

sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

php artisan optimize
```

---

## 7. Konfigurasi Nginx

```bash
sudo nano /etc/nginx/sites-available/siperkepegawaian
```

Tempel konfigurasi ini (ganti `server_name` dengan domain atau IP publik EC2):
```nginx
server {
    listen 80;
    server_name <PUBLIC_IP_EC2>;
    root /var/www/siperkepegawaian/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;
    client_max_body_size 25M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan konfigurasi & reload Nginx:
```bash
sudo ln -s /etc/nginx/sites-available/siperkepegawaian /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

Sekarang aplikasi bisa diakses di `http://<PUBLIC_IP_EC2>`!

---

## 8. Aktifkan HTTPS / SSL (Jika Sudah Punya Domain)

Arahkan DNS **A Record** domain ke IP Publik / Elastic IP EC2, lalu:
```bash
sudo certbot --nginx -d domain-anda.go.id -d www.domain-anda.go.id
```

---

## 9. Perintah Update Deploy di Masa Depan

```bash
cd /var/www/siperkepegawaian
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
sudo systemctl reload php8.4-fpm
```

---

## Troubleshooting Cepat

| Masalah | Solusi |
|---|---|
| `500 Internal Server Error` | Cek `storage/logs/laravel.log` dan pastikan `storage/` & `bootstrap/cache/` dimiliki `www-data`. |
| `413 Request Entity Too Large` | Naikkan `client_max_body_size` di Nginx dan `upload_max_filesize` / `post_max_size` di `/etc/php/8.4/fpm/php.ini`, lalu reload `php8.4-fpm` & `nginx`. |
| CSS/JS tidak tampil | Pastikan `npm run build` selesai tanpa error dan `APP_URL` di `.env` sudah benar. |
| Permission denied saat `git pull` | Gunakan `sudo chown -R $USER:www-data /var/www/siperkepegawaian` lalu kembalikan folder writable ke `www-data` untuk `storage` & `bootstrap/cache`. |
