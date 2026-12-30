# 🕌 SI-JEMAAH

**Sistem Informasi Manajemen Jamaah - Tangerang Barat**

Aplikasi web untuk mengelola data jamaah dengan fitur multi-level admin, data wilayah (Desa/Kelompok), statistik, dan import/export CSV.

---

## ✨ Fitur Utama

- 📊 **Dashboard Statistik** - Visualisasi data jamaah per wilayah, termasuk status BELUM, MENIKAH, JANDA, dan DUDA
- 🔔 **Notifikasi MUMI** - Peringatan untuk jamaah tepat usia 30 tahun dengan status BELUM, mengikuti cakupan admin
- 👥 **Multi-Level Admin** - Super Admin, Admin Desa, Admin Kelompok
- 🗺️ **Manajemen Wilayah** - Desa dan Kelompok
- 📥 **Import/Export** - Dari/ke file CSV
- 🔐 **Role-Based Access** - Data scoping otomatis per level admin
- **Kategori usia** - Balita (0-5), Caberawit (6-12), Remaja (13-17), MUMI (18-40), Dewasa (41-60), Lansia (61+)

---

## 🚀 Quick Setup

### Opsi 1: Dengan Docker (Recommended)

```bash
# Clone repository
git clone https://github.com/indramaulin76/PPG.git
cd PPG

# Windows
docker-setup.bat

# macOS/Linux
chmod +x docker-setup.sh
./docker-setup.sh
```

**Akses:** http://localhost:8000

---

### Opsi 2: Manual Setup

#### Prerequisites
- PHP 8.2+
- Composer
- Node.js 20.19+ (atau 22.12+)
- MySQL 8.0+

#### Steps

```bash
# 1. Clone & Install
git clone https://github.com/indramaulin76/PPG.git
cd PPG
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Database
# Pastikan MySQL aktif, database "ppg" sudah dibuat, dan sesuaikan DB credentials di .env
php artisan migrate --seed

# 4. Jalankan di dua terminal terpisah
# Terminal 1
php artisan serve

# Terminal 2
npm run dev
```

**Akses:** http://localhost:8000

> Migration aplikasi menggunakan fitur khusus MySQL. Jangan gunakan koneksi SQLite; pastikan `DB_CONNECTION=mysql` di `.env`.

---

## Absensi Pengajian dengan RFID

Halaman **Sistem Absensi RFID** hanya tersedia untuk akun Super Admin. Buat kegiatan pengajian di halaman tersebut sebelum scan. ESP32 mengirim UID melalui API; kartu yang belum dikenal akan masuk antrean pendaftaran untuk dipasangkan ke data jamaah. Scan berulang pada kegiatan yang sama tidak menggandakan kehadiran dan layar menampilkan pemberitahuan bahwa jamaah sudah absen.

### Menyambungkan ESP32 pada jaringan lokal

1. Migrasikan tabel absensi:

   ```powershell
   php artisan migrate
   ```

2. Buat token perangkat acak, lalu simpan nilai yang sama pada `.env` server sebagai `RFID_DEVICE_TOKEN` dan pada berkas rahasia lokal ESP32. Contoh membuat token di PowerShell:

   ```powershell
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```

   Jangan mengirimkan token ke chat atau commit ke GitHub. Setelah mengubah `.env`, jalankan `php artisan config:clear`.

3. Salin template konfigurasi ESP32:

   ```powershell
   Copy-Item ABSENSI\include\secrets.example.h ABSENSI\include\secrets.h
   ```

   Isi SSID/password Wi-Fi, token yang sama, dan `RFID_API_URL` dengan alamat IPv4 komputer server, misalnya `http://192.168.1.10:8000/api/rfid/scan`. Gunakan alamat dari `ipconfig`, bukan `localhost`; komputer dan ESP32 harus tersambung ke Wi-Fi/LAN yang sama.

4. Jalankan server Laravel agar dapat dijangkau di LAN:

   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```

   Jika Windows Firewall meminta izin, izinkan koneksi hanya pada jaringan privat yang dipercaya. Jangan membuka endpoint HTTP ini ke internet.

5. Build dan unggah firmware melalui PlatformIO. Setelah kartu baru ditempelkan, buka halaman absensi untuk menghubungkan UID ke jamaah. Scan ulang kartu setelah pendaftaran agar kehadirannya tercatat.

Berkas `ABSENSI\include\secrets.h` diabaikan Git. Jangan mengubah `.gitignore` agar berkas rahasia tersebut ikut terunggah.

---

## Menjalankan Test

Test suite menggunakan MySQL lokal pada database terpisah bernama `testing`; database aplikasi tidak digunakan. Buat database tersebut satu kali:

```sql
CREATE DATABASE testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Lalu jalankan:

```bash
php artisan test
```

---

## 🔑 Default Login

| Role | Username | Password |
|------|-------|----------|
| Super Admin | `superadmin` | Password acak ditampilkan saat `php artisan migrate --seed` dijalankan. |

> Form login menggunakan username. Untuk menetapkan password sendiri, atur `SUPER_ADMIN_PASSWORD` di `.env` lalu jalankan `php artisan db:seed --class=UserSeeder`. Perintah ini mengganti password akun Super Admin.
> Buat akun tambahan melalui menu **Kelola Admin** setelah login.

---

## 🏗️ Tech Stack

| Layer | Technology |
|-------|------------|
| Backend | Laravel 12, PHP 8.4 |
| Frontend | Vue.js 3, Inertia.js |
| Database | MySQL 8.0 |
| Styling | Tailwind CSS |
| Container | Docker + Nginx |

---

## 📁 Struktur Admin

```
Super Admin (Akses Global)
├── Admin Desa (Per Desa)
│   └── Admin Kelompok (Per Kelompok)
```

Setiap level hanya bisa melihat dan mengelola data sesuai scope-nya.

---

## 📖 Dokumentasi Lengkap

- **[DOKUMENTASI_SISTEM.md](DOKUMENTASI_SISTEM.md)** - Penjelasan detail sistem
- **[DOCKER.md](DOCKER.md)** - Panduan Docker lengkap

---

## 📝 License

MIT License - Bebas digunakan dan dimodifikasi.
