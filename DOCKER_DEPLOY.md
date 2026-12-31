# Panduan Deploy Docker & Central PostgreSQL 16 — Server Debian (`192.168.200.8`)

Arsitektur Docker ini menyiapkan sekaligus **Central PostgreSQL 16** (sebagai pusat database seluruh aplikasi Anda di `192.168.200.8`) dan **Laptop Management Center (LMC)**:

- **`central-postgres` (PostgreSQL 16 — Debian Bookworm)**:
  - Host / Port Eksternal: `192.168.200.8:5432` *(bisa langsung dibuka via DBeaver / pgAdmin / HeidiSQL)*
  - Host Internal Antar-Docker: `central-postgres:5432` *(network bersama: `central-postgres-net`)*
  - Username: `root`
  - Password: `!123qwe`
  - Database LMC: `lmc_db` *(19.458 baris data lama + seluruh gambar Wallpaper sudah terpaket otomatis!)*
- **`lmc-app`**:
  - Nginx + PHP 8.3-FPM (`pdo_pgsql`) + Node.js 20 (`meshctrl.cjs`) + **Supervisor** (1 Worker VIP `queue=default` & 2 Worker Paralel `queue=compliance`).

---

## 1. Langkah Deploy di Server Debian (`192.168.200.8`)

### A. Clone Repository & Siapkan `.env`
```bash
git clone https://github.com/kowiyuliman/laptop_management_center.git
cd laptop_management_center
cp .env.docker .env
nano .env
```
Di dalam `.env`, sesuaikan:
- `MESHCENTRAL_USER=` dan `MESHCENTRAL_PASSWORD=` *(isi kredensial akun MeshCentral Anda)*
- `APP_KEY=` *(opsional: samakan dengan `APP_KEY` laptop lama)*

### B. Build & Jalankan Seluruh Layanan
```bash
docker compose up -d --build
```
Pantau proses migrasi otomatis:
```bash
docker compose logs -f app
```
Saat pertama kali menyala, `lmc-app` otomatis membuat seluruh tabel di PostgreSQL 16, me-restore **19.458 baris data lama** Anda dari `database/snapshots/lmc_migration_snapshot.json.gz`, menyinkronkan *auto-increment sequence* PostgreSQL, dan menyalakan web beserta 3 queue worker.

Akses aplikasi melalui browser:
- **URL**: `http://192.168.200.8:8080` *(login menggunakan akun admin lama Anda)*

---

## 2. Cara Menambahkan Aplikasi ke-2, ke-3, dst. ke `central-postgres`

Karena `central-postgres` memakai jaringan bersama **`central-postgres-net`** dan membuka port **`5432`**:

1. **Buat database baru untuk aplikasi lain** (lewat DBeaver/pgAdmin ke `192.168.200.8:5432`, atau via terminal):
   ```bash
   docker exec -it central-postgres psql -U root -d postgres -c "CREATE DATABASE nama_aplikasi_baru;"
   ```
2. **Jika aplikasi baru berjalan di Docker** pada server `192.168.200.8`, tambahkan network `central-postgres-net` di `docker-compose.yml` aplikasi baru tersebut:
   ```yaml
   networks:
     central-postgres-net:
       external: true
   ```
   Lalu di `.env` aplikasi baru cukup arahkan ke:
   - `DB_CONNECTION=pgsql`
   - `DB_HOST=central-postgres`
   - `DB_PORT=5432`
   - `DB_USERNAME=root`
   - `DB_PASSWORD=!123qwe`
3. **Tips Penting Saat Restart/Update LMC Saja:**
   Agar `central-postgres` tidak ikut mati ketika aplikasi lain sedang memakainya, saat me-restart atau meng-update khusus LMC gunakan nama service `app`:
   ```bash
   git pull
   docker compose up -d --build app
   ```

---

## 3. Perintah Operasional & Backup PostgreSQL

| Kebutuhan | Perintah |
| :--- | :--- |
| Cek status container | `docker compose ps` |
| Cek status 5 proses Supervisor LMC | `docker exec lmc-app supervisorctl -c /etc/supervisor/conf.d/supervisord.conf status` |
| Backup database PostgreSQL `lmc_db` | `docker exec central-postgres pg_dump -U root lmc_db > backup_lmc_$(date +%F).sql` |
| Masuk ke console SQL PostgreSQL | `docker exec -it central-postgres psql -U root -d lmc_db` |
