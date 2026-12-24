# Panduan Lengkap Deployment SIPERKEPEGAWAIAN ke AWS EC2

Panduan ini mencakup langkah dari awal hingga akhir: setup GitHub & SSH Key, membuat instance AWS EC2, setup server (PHP 8.4/8.3, Composer, Node.js, Nginx, MySQL), deploy project Laravel, import data `siper_kepegawaian_v2.sql` via seeder, hingga SSL (HTTPS).

---

## Tahap 1: Setup GitHub Repository & Push Project

### 1.1 Buat Repository di GitHub
1. Login ke GitHub → **New repository**.
2. Isi nama repo (mis. `siperkepegawaian-digital`), pilih **Private** (disarankan karena mengandung data/proses internal instansi).
3. Jangan centang *Add a README file* jika project lokal sudah ada.

### 1.2 Generate SSH Key di Komputer Lokal (untuk Push)
Jika belum punya SSH key di komputer lokal (PowerShell / Git Bash):
```bash
ssh-keygen -t ed25519 -C "email-github-anda@example.com"
```
Tekan Enter untuk lokasi default, isi passphrase jika diinginkan.

Tampilkan public key:
```bash
cat ~/.ssh/id_ed25519.pub
```
Salin seluruh outputnya, lalu tambahkan di GitHub:
- **Settings** → **SSH and GPG keys** → **New SSH key** → tempel public key → **Add SSH key**.

### 1.3 Pastikan `.gitignore` Aman & Push ke GitHub
Pastikan `.env`, `vendor/`, `node_modules/`, dan isi `storage/app/private/*` **tidak** ikut ter-commit.

```bash
git init
git add .
git commit -m "Initial commit SIPERKEPEGAWAIAN"
git branch -M main
git remote add origin git@github.com:<username>/<nama-repo>.git
git push -u origin main
```

---

## Tahap 2: Membuat Instance AWS EC2

1. Login ke **AWS Management Console** → buka layanan **EC2**.
2. Klik **Launch instance**.
3. Konfigurasi utama:
   - **Name:** `siperkepegawaian-prod`
   - **OS / AMI:** **Ubuntu Server 24.04 LTS (HVM)**, 64-bit (x86)
   - **Instance type:** minimal `t3.small` (2 vCPU, 2 GB RAM) agar `npm run build` dan PHP-FPM berjalan lancar (`t3.micro` juga bisa dengan swap 2 GB).
   - **Key pair (login):** Klik **Create new key pair** → nama `siperkepegawaian-key`, tipe **RSA**, format **`.pem`** → download dan simpan di tempat aman.
   - **Network / Security Group:**
     - Centang **Allow SSH traffic** (port `22`) — sebaiknya batasi ke *My IP*.
     - Centang **Allow HTTP traffic** (port `80`).
     - Centang **Allow HTTPS traffic** (port `443`).
     - *(Jangan buka port `3306` / `3308` ke publik).*
   - **Storage:** minimal `20 GB gp3`.
4. Klik **Launch instance**.
5. *(Opsional namun disarankan)* Buat **Elastic IP** di menu **Network & Security → Elastic IPs**, lalu **Associate** ke instance EC2 agar IP publik tidak berubah saat instance di-restart.

---

## Tahap 3: Login SSH ke Server EC2

Dari komputer lokal (PowerShell / terminal):
```bash
ssh -i "path/ke/siperkepegawaian-key.pem" ubuntu@<PUBLIC_IP_EC2>
```
*(Di Linux/macOS, jalankan `chmod 400 siperkepegawaian-key.pem` terlebih dahulu.)*

Update sistem:
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y git curl unzip software-properties-common supervisor certbot python3-certbot-nginx
```

*(Opsional jika memakai `t3.micro` 1 GB RAM, tambahkan swap 2 GB agar `npm run build` tidak OOM):*
```bash
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

---

## Tahap 4: Install PHP, Composer, Node.js, Nginx & MySQL

### 4.1 Install PHP 8.4 (atau 8.3) + Ekstensi Wajib
```bash
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml \
  php8.4-curl php8.4-zip php8.4-bcmath php8.4-intl php8.4-gd \
  php8.4-sqlite3 php8.4-readline
php -v
```

### 4.2 Install Composer
```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
composer --version
```

### 4.3 Install Node.js 22 LTS & npm
```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
node -v && npm -v
```

### 4.4 Install & Amankan MySQL Server
```bash
sudo apt install -y mysql-server
sudo systemctl enable --now mysql
```
Masuk ke MySQL dan buat database serta user aplikasi:
```bash
sudo mysql
```
Jalankan query berikut (ganti `PASSWORD_KUAT_ANDA`):
```sql
CREATE DATABASE siper_kepegawaian CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'siper_user'@'localhost' IDENTIFIED BY 'PASSWORD_KUAT_ANDA';
GRANT ALL PRIVILEGES ON siper_kepegawaian.* TO 'siper_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 4.5 Install Nginx
```bash
sudo apt install -y nginx
sudo systemctl enable --now nginx
```

---

## Tahap 5: Deploy Key GitHub & Clone Project ke EC2

### 5.1 Generate SSH Key di EC2
```bash
ssh-keygen -t ed25519 -C "ec2-siperkepegawaian" -f ~/.ssh/id_ed25519 -N ""
cat ~/.ssh/id_ed25519.pub
```

### 5.2 Tambahkan sebagai Deploy Key di GitHub
1. Buka repository di GitHub → **Settings** → **Deploy keys** → **Add deploy key**.
2. Isi **Title:** `EC2 Production`.
3. Tempel public key dari EC2.
4. *(Biarkan Allow write access tidak dicentang — server cukup read-only.)*
5. Klik **Add key**.

Test koneksi dari EC2:
```bash
ssh -T git@github.com
```

### 5.3 Clone Project ke `/var/www/siperkepegawaian`
```bash
sudo mkdir -p /var/www/siperkepegawaian
sudo chown -R $USER:www-data /var/www/siperkepegawaian
git clone git@github.com:<username>/<nama-repo>.git /var/www/siperkepegawaian
cd /var/www/siperkepegawaian
```

---

## Tahap 6: Konfigurasi Aplikasi & `.env`

```bash
cd /var/www/siperkepegawaian
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edit `.env`:
```bash
nano .env
```
Sesuaikan nilai produksi:
```dotenv
APP_NAME="SIPERKEPEGAWAIAN"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.go.id   # atau http://<PUBLIC_IP_EC2> jika belum ada domain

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

## Tahap 7: Migration & Import Data via Seeder Standalone

Project sudah dilengkapi seeder standalone: `database/seeders/SiperKepegawaianV2Seeder.php` (hasil konversi penuh dari `siper_kepegawaian_v2.sql` untuk 19 tabel). **Tidak perlu meng-upload file `.sql` ke server.**

> **Catatan:** Seeder menggunakan `INSERT IGNORE INTO` dan menonaktifkan sementara `FOREIGN_KEY_CHECKS` sehingga aman dijalankan ulang dan tidak bentrok dengan tabel `migrations`.

Jalankan:
```bash
cd /var/www/siperkepegawaian
php artisan migrate --force
php artisan db:seed --class=SiperKepegawaianV2Seeder --force
```

Verifikasi jumlah data (opsional):
```bash
mysql -u siper_user -p siper_kepegawaian -e "SHOW TABLES; SELECT COUNT(*) AS total_users FROM users; SELECT COUNT(*) AS total_employees FROM employees;"
```

---

## Tahap 8: Build Frontend, Storage Link & Permission

```bash
cd /var/www/siperkepegawaian
npm ci
npm run build
php artisan storage:link

# Permission folder writable oleh Nginx / PHP-FPM
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

# Cache konfigurasi untuk performa produksi
php artisan optimize
```

---

## Tahap 9: Konfigurasi Nginx

Buat konfigurasi site baru:
```bash
sudo nano /etc/nginx/sites-available/siperkepegawaian
```
Isi dengan (sesuaikan `server_name` dan versi PHP-FPM jika memakai 8.3):
```nginx
server {
    listen 80;
    server_name domain-anda.go.id www.domain-anda.go.id;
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

Aktifkan site dan restart Nginx:
```bash
sudo ln -s /etc/nginx/sites-available/siperkepegawaian /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

---

## Tahap 10: SSL / HTTPS (Jika Sudah Ada Domain)

Arahkan DNS record **A** domain Anda ke **Elastic IP EC2**, lalu jalankan:
```bash
sudo certbot --nginx -d domain-anda.go.id -d www.domain-anda.go.id
```
Certbot akan otomatis mengaktifkan HTTPS dan auto-renewal.

---

## Tahap 11: Update Aplikasi di Masa Depan

Setiap kali ada perubahan kode di GitHub, cukup jalankan di server EC2:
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

## Troubleshooting Singkat

- **500 Internal Server Error:** Cek log di `storage/logs/laravel.log` dan pastikan permission `storage/` & `bootstrap/cache/` dimiliki `www-data`.
- **Upload file gagal (413):** Naikkan `client_max_body_size` di Nginx dan `upload_max_filesize` / `post_max_size` di `/etc/php/8.4/fpm/php.ini`, lalu reload `php8.4-fpm` dan `nginx`.
- **Css/JS tidak muncul:** Pastikan `npm run build` sudah berhasil dan `APP_URL` di `.env` sesuai URL yang diakses.
