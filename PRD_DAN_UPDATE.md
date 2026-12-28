# PRD & Update — SI-JEMAAH (PPG Tangerang Barat)

## 1. PRD — Project Requirements Document

### 1.1 Overview

**SI-JEMAAH** adalah aplikasi untuk mengelola data jamaah di wilayah Tangerang Barat secara rapi dan teratur. Aplikasi ini membantu admin daerah, admin desa, dan admin kelompok untuk:

- Mencatat dan melihat data jamaah berdasarkan wilayah **Desa → Kelompok → Keluarga → Jamaah**.
- Mencari dan menyaring data jamaah dengan cepat.
- Membagikan tautan isi data yang sederhana agar jamaah, termasuk orang tua yang kurang paham teknologi, bisa mengisi atau memperbarui datanya sendiri.
- Mengunduh data untuk laporan dan arsip.
- Mengatur siapa saja yang boleh mengakses data tertentu.

Hierarki pengelolaan dimulai dari **Admin Daerah** sebagai level tertinggi, kemudian **Admin Desa**, lalu **Admin Kelompok**. Role `developer` merupakan role teknis terpisah untuk pengelolaan sistem, bukan tingkatan admin wilayah.

### 1.2 Requirements

- Aplikasi bisa diakses dari komputer dan HP, terutama lewat browser.
- Tampilan harus sederhana, jelas, dan hurufnya besar agar ramah untuk orang tua.
- Ada tiga tingkatan admin wilayah dengan hierarki: **Admin Daerah** (level tertinggi), **Admin Desa**, dan **Admin Kelompok**. Developer memiliki hak teknis sistem dan bukan bagian dari hierarki wilayah.
- Setiap admin memiliki cakupan akses berjenjang.
- Data jamaah tersusun berjenjang: Desa → Kelompok → Keluarga → Jamaah.
- Data jamaah mencakup DESA, KELOMPOK, NAMA LENGKAP, TEMPAT LAHIR, TANGGAL LAHIR, JENIS KELAMIN, GOLONGAN DARAH, KELAS GENERUS, STATUS PERNIKAHAN, KATEGORI SODAQOH, DAPUKAN, PEKERJAAN, DEWAN GURU/STATUS MUBALIGH, PENDIDIKAN TERAKHIR, MINAT KBM, PENDIDIKAN/AKTIVITAS, dan NOMOR TELEPON. Umur dihitung dari tanggal lahir.
- Admin bisa membuat tautan untuk satu kelompok atau satu jamaah tertentu.
- Data yang dikirim lewat tautan harus otomatis dicocokkan dengan data yang sudah ada supaya tidak dobel.
- Data bisa diunduh dalam bentuk Excel dan CSV.
- Akun admin bisa dibuat, dibatasi, dan dinonaktifkan oleh admin di level atasnya.

### 1.3 Core Features

#### Fase 1 — Daftar Jamaah

- **Daftar Lengkap** — Melihat data jamaah dalam tabel; kolom wilayah ditampilkan sesuai cakupan akses admin.
- **Pencarian Nama** — Mencari jamaah hanya dengan mengetik beberapa huruf namanya.
- **Filter Wilayah** — Menyaring daftar berdasarkan desa, kelompok, atau keluarga.
- **Ringkasan Jumlah** — Melihat total jamaah per desa atau kelompok langsung di bagian atas daftar.

#### Fase 2 — Catat & Ubah Data

- **Tambah Jamaah Baru** — Mengisi data jamaah baru melalui form yang jelas.
- **Ubah Data Jamaah** — Memperbaiki data yang salah atau berubah tanpa menghapus dan menulis ulang.
- **Pilih Wilayah & Keluarga** — Menentukan desa, kelompok, dan keluarga saat menyimpan jamaah.
- **Form Data Jamaah** — Form tambah/ubah jamaah mencakup identitas, wilayah, data keluarga, pendidikan, dan atribut jamaah yang didukung aplikasi.

#### Atur Struktur Wilayah

- **Kelola Desa** — Tambah, ubah, atau hapus desa.
- **Kelola Kelompok** — Buat, ubah, atau hapus kelompok di bawah desa.
- **Kelola Keluarga** — Atur nama keluarga dan anggotanya supaya data yang serumah terkelompok rapi.
- **Susun Urutan** — Direncanakan sebagai fitur lanjutan; belum ada kolom urutan atau antarmuka pengaturan urutan pada implementasi saat ini.

#### Fase 3 — Tautan Isi Data

- **Buat Tautan** — Membuat tautan khusus untuk satu kelompok atau satu jamaah, lalu menyalinnya untuk dibagikan lewat WhatsApp.
- **Form Sederhana** — Jamaah mengisi data lewat form besar dan simpel, tanpa perlu login, dengan kolom-kolom data jamaah. Kolom `KATAGORI SODAQOH` tidak ditampilkan dan tidak dapat diisi lewat tautan.
- **Cocokkan Data Otomatis** — Data yang dikirim lewat tautan otomatis disamakan dengan data yang sudah ada supaya tidak dobel.
- **Perbarui Data** — Jamaah bisa mengubah datanya sendiri sehingga informasi selalu terbarui.

#### Fase 4 — Unduh Data

- **Pilih Cakupan** — Menentukan data yang ingin diunduh: semua jamaah, per desa, atau per kelompok.
- **Unduh Excel** — Menyimpan data jamaah dalam format Excel.
- **Unduh CSV** — Menyimpan data jamaah dalam format CSV.

**Format ekspor:** Ekspor Excel dan CSV menggunakan 18 kolom dalam urutan yang sama. Selain atribut jamaah, ekspor menyertakan UMUR (hasil perhitungan dari tanggal lahir) dan PENDIDIKAN/AKTIVITAS.

#### Kelola Akun Admin

- **Daftar Admin** — Melihat akun admin yang dapat dikelola beserta wilayah yang mereka tangani.
- **Tambah Admin** — Developer dapat membuat semua tingkatan admin wilayah; Admin Daerah dapat membuat Admin Desa atau Admin Kelompok; Admin Desa dapat membuat Admin Kelompok hanya di desanya.
- **Atur Hak Akses** — Membatasi admin agar hanya bisa melihat atau mengedit data di wilayahnya sendiri.
- **Nonaktifkan Admin** — Admin pada level yang berwenang dapat menonaktifkan akun di bawah cakupannya.
- **Otorisasi Berjenjang** — Setiap akun admin memiliki peran yang jelas: Admin Daerah > Admin Desa > Admin Kelompok.

### 1.4 Tech Stack

| Layer | Teknologi |
|-------|------------|
| Backend | Laravel 12, PHP 8.4 |
| Frontend | Vue.js 3, Inertia.js |
| Database | MySQL 8.0 |
| Styling | Tailwind CSS |
| Container | Docker + Nginx |

---

## 2. Fitur yang Sudah Ada (Terverifikasi)

| Fitur | Controller | Routes | Views |
|-------|------------|--------|-------|
| Dashboard Statistik | `DashboardController` | `GET /` | `Dashboard/SuperAdmin.vue`, `Dashboard/AdminDesa.vue`, `Dashboard/AdminKelompok.vue` |
| Data Jamaah (CRUD) | `JamaahController` | `resource jamaah` | `Jamaah/Index.vue`, `Jamaah/Create.vue`, `Jamaah/Edit.vue`, `Jamaah/Show.vue` |
| Manajemen Wilayah | `WilayahController` | `wilayah/desa`, `wilayah/kelompok` | `Wilayah/Desa/Index.vue`, `Wilayah/Kelompok/Index.vue` |
| Import/Export | `ImportController` | `import/*`, `export/*` | `Import/Index.vue`, `Laporan/Index.vue` |
| Kelola Admin | `AdminManagementController` | `admin/*` | `Admin/Index.vue` |
| Profile | `ProfileController` | `profile/*` | `Profile/Index.vue` |
| Settings | `SettingController` | `settings/*` | `Settings/Index.vue` |

---

## 3. Fitur yang Baru Ditambahkan

### 3.1 Kelola Keluarga (CRUD)

| Komponen | File |
|----------|------|
| Controller | `app/Http/Controllers/KeluargaController.php` |
| Routes | `resource keluarga` (index, create, store, edit, update, destroy) |
| Views | `resources/js/Pages/Keluarga/Index.vue`, `Create.vue`, `Edit.vue` |
| Model | `app/Models/Keluarga.php` (sudah ada) |

**Fitur:**
- Tambah, edit, hapus keluarga
- Set kepala keluarga dari daftar jamaah
- Filter by desa/kelompok
- Search by No KK atau nama kepala keluarga
- Validasi: tidak bisa hapus keluarga yang masih punya anggota

### 3.2 Tautan Isi Data (Share Links)

| Komponen | File |
|----------|------|
| Migration | `database/migrations/2026_10_01_000000_create_share_links_table.php` |
| Model | `app/Models/ShareLink.php` |
| Controller (Admin) | `app/Http/Controllers/ShareLinkController.php` |
| Controller (Public) | `app/Http/Controllers/PublicFormController.php` |
| Routes (Admin) | `share-link/*` (index, create, store, toggle, destroy) |
| Routes (Public) | `form/{token}` (show, store) |
| Views (Admin) | `resources/js/Pages/ShareLink/Index.vue`, `ShareLink/Create.vue` |
| Views (Public) | `resources/js/Pages/PublicForm/Form.vue`, `PublicForm/Expired.vue` |

**Fitur:**
- Admin buat tautan untuk satu kelompok atau satu jamaah
- Tautan bisa diaktifkan/dinonaktifkan
- Tautan bisa dihapus
- Tautan bisa disalin ke clipboard
- Tanggal kedaluwarsa opsional
- Jamaah isi data lewat form public (tanpa login)
- Data otomatis dicocokkan dengan data yang sudah ada (by nama)
- Kolom KATAGORI SODAQOH tidak ditampilkan di form public
- Halaman expired untuk tautan yang sudah tidak berlaku

### 3.3 Sidebar Update

Menu baru ditambahkan di Sidebar:
- **Data Keluarga** (di Group 1: Dashboard & Data)
- **Tautan Isi Data** (di Group 3: Sistem & Laporan)

---

## 4. Cara Testing

1. **Migration**: Jalankan `php artisan migrate` untuk membuat tabel `share_links` dan menambahkan relasi kelompok pada tabel `keluargas`
2. **Login** sebagai Super Admin
3. **Menu Keluarga**: Klik "Data Keluarga" di sidebar → tambah keluarga baru
4. **Menu Tautan**: Klik "Tautan Isi Data" di sidebar → buat tautan baru
5. **Test Public Form**: Buka tautan yang sudah dibuat di browser (logout dulu) → isi form → kirim

---

## 5. Struktur Database

### Tabel `users`
| Kolom | Tipe | Kegunaan |
|---|---|---|
| id | bigint | Kunci utama |
| username | string | Dipakai untuk login |
| password | string | Kata sandi (hashed) |
| role | enum | 'super_admin' / 'admin_desa' / 'admin_kelompok' / 'developer' |
| desa_id | foreign key | Lingkup wilayah jika admin desa |
| kelompok_id | foreign key | Lingkup wilayah jika admin kelompok |
| is_active | boolean | Status akun aktif atau nonaktif |

### Tabel `desas`
| Kolom | Tipe | Kegunaan |
|---|---|---|
| id | bigint | Kunci utama |
| nama_desa | string | Nama desa, unik |
| kode_desa | string | Kode desa opsional |

### Tabel `kelompoks`
| Kolom | Tipe | Kegunaan |
|---|---|---|
| id | bigint | Kunci utama |
| desa_id | foreign key | Desa tempat kelompok berada |
| nama_kelompok | string | Nama kelompok |

### Tabel `keluargas`
| Kolom | Tipe | Kegunaan |
|---|---|---|
| id | bigint | Kunci utama |
| no_kk | string | Nomor Kartu Keluarga (unique) |
| alamat_rumah | text | Alamat lengkap keluarga |
| kepala_keluarga_id | foreign key | ID jamaah yang menjadi kepala keluarga |
| kelompok_id | foreign key | Kelompok tempat keluarga berada |

### Tabel `jamaahs`
| Kolom | Tipe | Kegunaan |
|---|---|---|
| id | bigint | Kunci utama |
| kelompok_id | foreign key | Kelompok tempat jamaah terdaftar |
| keluarga_id | foreign key | Keluarga tempat jamaah terdaftar |
| nama_lengkap | string | Nama lengkap jamaah |
| tgl_lahir | date | Tanggal lahir |
| jenis_kelamin | enum | L / P |
| status_pernikahan | enum | BELUM / MENIKAH / JANDA / DUDA |
| pendidikan_aktivitas | string | Pendidikan/Aktivitas |
| no_telepon | string | Nomor telepon/HP |
| role_dlm_keluarga | enum | KEPALA / ISTRI / ANAK / LAINNYA |

### Tabel `share_links` (BARU)
| Kolom | Tipe | Kegunaan |
|---|---|---|
| id | bigint | Kunci utama |
| token | string | Kode unik di dalam tautan |
| kelompok_id | foreign key | Jika tautan untuk satu kelompok |
| jamaah_id | foreign key | Jika tautan untuk satu jamaah |
| dibuat_oleh | foreign key | Admin pembuat tautan |
| aktif | boolean | Status tautan masih berlaku |
| kedaluwarsa | timestamp | Waktu kedaluwarsa tautan |

---

## 6. Pilihan Kolom `jamaahs`

- `jenis_kelamin`: `L`, `P`
- `status_pernikahan`: `BELUM`, `MENIKAH`, `JANDA`, `DUDA`
- `role_dlm_keluarga`: `KEPALA`, `ISTRI`, `ANAK`, `LAINNYA`

---

## 7. Catatan

- Kolom `KATAGORI SODAQOH` tidak pernah diisi melalui tautan isi data; nilainya hanya dikelola oleh admin melalui dashboard.
- Tautan isi data tidak menyertakan kolom KATAGORI SODAQOH.
- Data yang dikirim lewat tautan otomatis dicocokkan dengan data yang sudah ada berdasarkan nama lengkap.
