# SIMRS (Sistem Informasi Manajemen Rumah Sakit)

Aplikasi web manajemen operasional rumah sakit berbasis PHP Native, PDO, dan arsitektur MVC modular tanpa framework eksternal. Mendukung alur layanan klinis, penunjang medis, farmasi, kasir, persediaan, kepegawaian, portal pasien publik, serta bridging BPJS V-Claim dan Kemenkes SATUSEHAT FHIR R4.

---

## Fitur Sistem

### Autentikasi, RBAC, dan Audit
- Multi-role (Admin, Dokter, Perawat, Resepsionis, Analis Lab, Apoteker, Kasir, HR, Pasien) dengan matriks hak akses (`role_permissions`) yang dapat diatur melalui antarmuka admin.
- Rate limiting login per akun dan IP berbasis database, rotasi token CSRF saat login (`X-CSRF-Token` dan form token), serta session timeout otomatis.
- Audit log seluruh aktivitas sensitif (autentikasi, mutasi data klinis/finansial, perubahan permission, dan ekspor/backup).

### Layanan Klinis dan Portal Pasien
- **Portal Publik (`public_site`):** Informasi poliklinik, ketersediaan tempat tidur real-time, jadwal dokter dengan pengecualian libur/cuti, pendaftaran online, dan cek status antrean.
- **Pasien (`patient`):** Registrasi dengan nomor rekam medis otomatis (`sequences` row-lock), riwayat kunjungan, alergi obat/makanan, serta enkripsi NIK dan nomor asuransi/BPJS menggunakan `AES-256-GCM` (`v2:` dengan fallback baca `AES-256-CBC`) dan search hash `HMAC-SHA256`.
- **IGD & Triase (`emergency`):** Pencatatan triase empat level (`red`, `yellow`, `green`, `black`), tanda vital, identifikasi pasien tak dikenal (*unknown patient*), dan disposisi lanjutan ke rawat inap, rawat jalan, rujuk, atau pulang.
- **Rekam Medis Elektronik (`medical_record`):** Catatan SOAP, autolengkap kode diagnosa ICD-10, penguncian/verifikasi dokumen oleh dokter (mengacu Permenkes 24/2022), order resep dengan pemeriksaan alergi (*clinical decision support*), serta order pemeriksaan lab.
- **Persetujuan Pasien (`consent`):** Pencatatan *General Consent*, *Informed Consent* tindakan, penolakan tindakan / pulang paksa (APS), dan persetujuan pemrosesan data pribadi (UU PDP).
- **Rawat Inap (`inpatient`):** Admisi dengan bed locking (`FOR UPDATE`), perhitungan *Bed Occupancy Rate* (BOR), transfer kamar/bed dengan riwayat perpindahan, catatan keperawatan SOAPIE, resume medis pulang (*discharge summary*), dan kalkulasi akomodasi kamar saat pemulangan.
- **Antrean & Janji Temu (`appointment`):** Jadwal dokter per poliklinik, reservasi kunjungan, pemanggilan antrean, dan layar display ruang tunggu dengan polling berkala.

### Penunjang, Keuangan, Logistik, dan SDM
- **Laboratorium (`laboratory`):** Antrean order pemeriksaan, input hasil berbasis template, persetujuan hasil oleh penanggung jawab lab, dan penambahan otomatis biaya pemeriksaan ke invoice kunjungan.
- **Farmasi (`pharmacy`):** Penyerahan resep transaksi-aman dengan pemotongan batch FEFO non-kedaluwarsa (`FOR UPDATE`), validasi stok negatif, master obat, dan pemantauan stok minimum.
- **Billing & Kasir (`billing`):** Pembentukan invoice kunjungan otomatis, master tarif multi-kelas (`general`, `class_3`, `class_2`, `class_1`, `vip`), skema *split billing* penjamin vs pasien, pembayaran multi-metode, void/refund kasir (`payment_refunds`), piutang, cetak invoice A4 PDF, dan kuitansi thermal 80mm PDF.
- **Inventori & Pengadaan (`inventory`):** Master BMHP/barang, supplier, *Purchase Order* (PO) dengan rincian item dan penerimaan barang (*goods receipt*), serta stok opname.
- **Kepegawaian (`hr`):** Direktori pegawai, pemantauan masa berlaku STR/SIP (peringatan kedaluwarsa), penjadwalan shift, presensi kerja, dan pengajuan cuti/lembur.
- **Laporan & Pengaturan (`report`, `settings`, `integration`):** Laporan harian, bulanan, dan keuangan (ekspor PDF via mPDF dan Excel `.xlsx` via PhpSpreadsheet), konsol integrasi BPJS & SATUSEHAT, manajemen user/role, serta backup database terenkripsi AES-256 dengan verifikasi kata sandi saat unduh.

---

## Teknologi dan Dependensi

Berdasarkan [composer.json](composer.json):
- **Runtime:** PHP `8.0+` (teruji pada `PHP 8.5.12`) dengan ekstensi `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `gd`, `fileinfo`, `curl`, `zip`.
- **Database:** MySQL `5.7+` atau MariaDB `10.3+` (teruji pada `MariaDB 10.11`).
- **Paket Composer:**
  - `vlucas/phpdotenv` (`^5.6`)
  - `mpdf/mpdf` (`^8.3`)
  - `phpoffice/phpspreadsheet` (`^5.7`)
  - `phpunit/phpunit` (`^11.5`, `require-dev`)
- **Frontend:** HTML5, CSS3 modular (`style.css`, `responsive.css`, `public.css`), JavaScript ES6+ tanpa dependensi build step.

---

## Struktur Direktori

```text
simrs/
├── app/
│   ├── core/              # Inti framework: Router, Database, Auth, Crypt, BpjsService, SatuSehatService, BillingService, VisitService
│   ├── helpers/           # Helper global (sanitasi, format tanggal/rupiah, sequence dokumen, ikon)
│   ├── middleware/        # Auth, Role, dan RateLimit middleware berbasis database
│   ├── modules/           # 18 modul fitur (controller, model, views)
│   │   ├── appointment/
│   │   ├── auth/
│   │   ├── billing/
│   │   ├── consent/
│   │   ├── dashboard/
│   │   ├── emergency/
│   │   ├── hr/
│   │   ├── inpatient/
│   │   ├── integration/
│   │   ├── inventory/
│   │   ├── laboratory/
│   │   ├── master/
│   │   ├── medical_record/
│   │   ├── patient/
│   │   ├── pharmacy/
│   │   ├── public_site/
│   │   ├── report/
│   │   └── settings/
│   ├── templates/         # Layout shell terautentikasi, shell publik, sidebar, header, error pages (403/404/500)
│   └── routes.php         # Definisi seluruh rute aplikasi
├── config/                # Konfigurasi app, db, bpjs, satusehat
├── databases/             # 11 berkas SQL skema dasar dan seed awal
├── docs/                  # Dokumentasi arsitektur teknis (technical_architecture.md)
├── migrations/            # Migrasi inkremental berurutan (0001 s.d. 0006)
├── public/                # Document root web server (index.php, .htaccess, assets/)
├── scripts/               # Utilitas CLI (migrate.php, backup.php, cron-backup.sh, import_icd10.php, encrypt_existing_patients.php)
├── storage/               # Log aplikasi/integrasi dan berkas backup terenkripsi
└── tests/
    ├── unit/              # AuthTest, DatabaseTest, Php85CompatibilityTest, SecurityAndRoutingTest, SIMRSEnhancementsTest, ValidatorTest
    └── integration/       # PatientFlowTest, HospitalWorkflowsP3Test
```

---

## Instalasi Lokal & Server

### 1. Unduh Proyek dan Dependensi
```bash
git clone https://github.com/agstaldhi/simrs.git
cd simrs
composer install
```

### 2. Konfigurasi Environment
Salin `.env.example` menjadi `.env`, lalu isi kredensial database dan kunci kriptografi:
```bash
cp .env.example .env
```

Variabel wajib pada `.env`:
```env
APP_ENV=development
APP_URL=http://localhost/simrs/public
APP_DEBUG=true

DB_DSN="mysql:host=localhost;dbname=simrs;charset=utf8mb4"
DB_USER=root
DB_PASS=""

DB_ENCRYPTION_KEY="string_acak_minimal_32_karakter"
DB_BACKUP_KEY="string_acak_berbeda_minimal_32_karakter"
```

Jangan mengganti `DB_ENCRYPTION_KEY` setelah data pasien produksi terisi tanpa proses re-enkripsi terlebih dahulu, karena NIK dan nomor BPJS tidak akan dapat didekripsi dengan kunci berbeda.

### 3. Inisialisasi Database dan Migrasi
Buat database kosong lalu impor skema dasar dari `databases/` sesuai urutan nama berkas:
```bash
mysql -u root -p -e "CREATE DATABASE simrs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
for f in databases/*.sql; do mysql -u root -p simrs < "$f"; done
```

Jalankan runner migrasi agar tabel pelacakan `migrations` mencatat setiap berkas di `migrations/` (`0001` hingga `0006`):
```bash
php scripts/migrate.php
```

Jika sudah terdapat baris pasien plaintext sebelum migrasi, jalankan enkripsi backfill:
```bash
php scripts/encrypt_existing_patients.php
```

Untuk memuat daftar kode diagnosa ICD-10:
```bash
php scripts/import_icd10.php
```

### 4. Hak Akses Direktori (Linux/Nginx/Apache)
Pastikan web server menunjuk ke folder `public/` sebagai document root, dan folder `storage/` tidak diekspos ke publik:
```bash
mkdir -p storage/logs storage/backups public/uploads
sudo chown -R www-data:www-data storage public/uploads
chmod -R 750 storage public/uploads
```

Panduan virtual host Apache/Nginx, PHP-FPM, dan SSL tersedia di [docs/technical_architecture.md](docs/technical_architecture.md).

---

## Akun Bawaan Seed Data

| Role | Email | Password |
| :--- | :--- | :--- |
| Administrator | `admin@simrs.local` | `Admin123!` |
| Dokter | `dokter@simrs.local` | `Dokter123!` |

Ubah seluruh kata sandi bawaan segera setelah login pertama melalui menu manajemen pengguna.

---

## Pengujian Otomatis

Seluruh suite pengujian menggunakan PHPUnit dan membungkus perubahan database di dalam transaksi agar tidak mengotori data uji (kecuali log/sequence terpisah yang dikelola bersih):

```bash
# Jalankan seluruh unit test dan integration test
./vendor/bin/phpunit --configuration phpunit.xml --testdox

# Jalankan berkas pengujian tertentu
./vendor/bin/phpunit tests/integration/HospitalWorkflowsP3Test.php --testdox
```

Daftar suite pengujian:
- **Unit (`tests/unit/`):** `AuthTest`, `DatabaseTest`, `Php85CompatibilityTest`, `SecurityAndRoutingTest`, `SIMRSEnhancementsTest`, `ValidatorTest`.
- **Integration (`tests/integration/`):** `PatientFlowTest`, `HospitalWorkflowsP3Test`.

Untuk pemeriksaan sintaks seluruh berkas PHP:
```bash
find app config public scripts tests -name "*.php" -exec php -l {} +
```

---

## Operasional, Pemeliharaan, dan Kesiapan Produksi

### Backup & Restore
- Backup manual melalui CLI: `php scripts/backup.php`
- Backup terjadwal cron harian (Linux): `0 2 * * * /var/www/simrs/scripts/cron-backup.sh >> /var/www/simrs/storage/logs/cron.log 2>&1`
- Backup melalui antarmuka Admin tersedia di Pengaturan Sistem (unduhan otomatis mendekripsi berkas setelah verifikasi password admin).
- Restore hasil unduhan SQL biasa ke database:
  ```bash
  mysql -u simrs_user -p simrs < backup_simrs_YYYY-MM-DD_HH-II-SS.sql
  ```

### Checklist Sebelum Go-Live Rumah Sakit
1. Atur `APP_ENV=production`, `APP_DEBUG=false`, dan pastikan `ALLOW_WEB_MIGRATE=false` (atau tidak diset) pada `.env`.
2. Aktifkan HTTPS di web server serta pastikan `DB_ENCRYPTION_KEY` dan `DB_BACKUP_KEY` unik per lingkungan.
3. Perbarui profil dan deskripsi rumah sakit pada **Pengaturan Sistem -> Profil RS** (`settings/general?tab=business`).
4. Isi kredensial produksi BPJS V-Claim dan Kemenkes SATUSEHAT di `.env` serta uji koneksi dari menu integrasi sebelum mengaktifkan `BPJS_ENABLED=true` dan `SATUSEHAT_ENABLED=true`.
5. Jadwalkan rotasi log di `storage/logs/` (`app_errors.log`, `php_errors.log`, `bpjs.log`, `satusehat.log`) dan backup berkala ke penyimpanan di luar server utama.
