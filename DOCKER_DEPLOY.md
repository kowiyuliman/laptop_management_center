# Panduan Migrasi & Deploy Docker — Laptop Management Center (`192.168.200.8`)

Arsitektur Docker ini sudah dikonfigurasi *all-in-one* siap produksi untuk **LMC**:
- **`lmc-app`**: Nginx + PHP 8.3-FPM + Node.js 20 (`meshctrl.cjs`) + **Supervisor** (1 Worker VIP `queue=default` untuk Deploy & 2 Worker Paralel `queue=compliance` untuk Scan Live).
- **`lmc-db`**: MariaDB 10.11 (`utf8mb4`, persistent volume `lmc_db_data`, auto-healthcheck, dan auto-import `.sql`).

---

## 1. Persiapan Data dari Laptop Lama (Opsional jika Migrasi Data Lama)
Jika Anda ingin membawa seluruh histori laptop, user, wallpaper, dan grafik kepatuhan dari laptop lama:
1. **Export Database Lama** ke file `.sql` (misalnya `lmc_db.sql`).
2. **Salin Folder Wallpaper & Installer**:
   Salin isi folder `storage/app/private/wallpapers/` dan `storage/app/public/` dari laptop lama ke folder yang sama di server `192.168.200.8`.
3. **Catat `APP_KEY`** dari file `.env` di laptop lama.

---

## 2. Langkah Deploy di Server Docker (`192.168.200.8`)

### A. Clone Repository di Server
```bash
git clone https://github.com/kowiyuliman/laptop_management_center.git
cd laptop_management_center
```

### B. Siapkan File `.env`
```bash
cp .env.docker .env
nano .env
```
Sesuaikan nilai berikut di dalam `.env`:
- `APP_PORT=8080` *(ubah ke `80` atau port lain jika diinginkan, lalu sesuaikan `APP_URL=http://192.168.200.8:8080`)*
- `APP_KEY=` *(isi dengan `APP_KEY` dari laptop lama jika migrasi database, atau biarkan kosong jika instalasi baru)*
- `MESHCENTRAL_USER=` dan `MESHCENTRAL_PASSWORD=` *(isi kredensial akun MeshCentral Anda)*
- `MESHCENTRAL_URL=https://192.168.200.3` *(jalur LAN cepat ke server MeshCentral)*

### C. (Opsional) Auto-Import Database Lama Sebelum Start Pertama
Taruh file backup `lmc_db.sql` ke dalam folder `docker/mysql/initdb/` **sebelum** menjalankan `docker compose up`:
```bash
cp /lokasi/backup/lmc_db.sql ./docker/mysql/initdb/01-lmc_db.sql
```
*(Catatan: Pastikan di dalam file `lmc_db.sql` tidak ada baris `CREATE DATABASE` / `USE nama_db_lain` yang berbeda dari `lmc_db`, atau import setelah container menyala melalui langkah di Bagian 4).*

### D. Jalankan Build & Start Container
```bash
docker compose up -d --build
```

Pantau proses inisialisasi hingga muncul `Starting Nginx, PHP-FPM, VIP Deploy Worker, and 2 Parallel Scan Workers...`:
```bash
docker compose logs -f app
```

Akses aplikasi melalui browser di jaringan kantor:
- **URL**: `http://192.168.200.8:8080`
- **Login Default** *(jika tanpa import DB lama)*: `superadmin@lmc.local` / password: `password`

---

## 3. Perintah Operasional Sehari-hari di Server

| Kebutuhan | Perintah |
| :--- | :--- |
| Cek status container | `docker compose ps` |
| Lihat log aplikasi & queue worker | `docker compose logs -f app` |
| Cek status semua worker Supervisor | `docker exec lmc-app supervisorctl status` |
| Restart aplikasi setelah ubah `.env` | `docker compose restart app` |
| Update fitur baru dari GitHub | `git pull && docker compose up -d --build` |

---

## 4. Cara Import Database `.sql` Secara Manual (Jika Container Sudah Berjalan)
Jika container sudah terlanjur menyala dan Anda ingin meng-import `lmc_db.sql`:
```bash
docker exec -i lmc-db mariadb -u lmc -p'LmcDatabase2026!' lmc_db < lmc_db.sql
docker exec lmc-app php artisan migrate --force
docker exec lmc-app php artisan optimize:clear
```
