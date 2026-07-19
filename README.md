# SMK ICP PAY

Sistem Informasi Pembayaran SPP untuk SMK Insan Cendekia Parung Panjang. Dibangun menggunakan **PHP Native**, **MySQL/MariaDB**, **Bootstrap 5**, **JavaScript**, **SweetAlert2 lokal**, dan **QR Code lokal**.

## Fitur utama

- Login multi-user: admin, petugas, dan siswa.
- Dashboard modern dengan statistik, aktivitas terbaru, perhatian tagihan, serta progress pembayaran per kelas.
- Dark mode yang tersimpan di browser.
- Pencarian global untuk siswa, transaksi, serta tagihan.
- CRUD siswa, kelas, dan tarif SPP.
- Import data siswa dari CSV dan export data siswa ke Excel kompatibel.
- Transaksi pembayaran, upload bukti, verifikasi pending, cetak bukti, dan QR Code verifikasi transaksi.
- Tagihan SPP otomatis, jatuh tempo, status tagihan, dan denda harian otomatis.
- Riwayat pembayaran berbasis role.
- Laporan, cetak laporan, dan export PDF native.
- Pengaturan sekolah, upload logo, tahun ajaran manual, profil akun, manajemen admin/petugas, dan log aktivitas.
- Notifikasi database dinamis untuk pembayaran serta tagihan.

## Instalasi awal

1. Extract folder `smk-icp-pay` ke:

   ```text
   C:\xampp\htdocs\
   ```

2. Jalankan Apache dan MySQL melalui XAMPP Control Panel.
3. Buka phpMyAdmin: `http://localhost/phpmyadmin`.
4. Import file database awal:

   ```text
   smk-icp-pay/database/smk_icp_pay.sql
   ```

5. Buka aplikasi:

   ```text
   http://localhost/smk-icp-pay/
   ```

## Wajib: migration fitur lanjutan

Untuk fitur **Tagihan SPP, Notifikasi Dinamis, dan Log Aktivitas**, import file berikut **satu kali** melalui phpMyAdmin:

```text
smk-icp-pay/database/migration_fitur_lanjutan.sql
```

Migration ini tidak menghapus data lama. File tersebut menambahkan tabel:

- `tagihan_spp`
- `notifikasi`
- `log_aktivitas`

## Akun demo

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `admin123` |
| Petugas | `petugas` | `admin123` |
| Siswa | `24050101` | `admin123` |

## Konfigurasi database

File: `config/database.php`

| Konfigurasi | Nilai default |
|---|---|
| Host | `localhost` |
| User | `root` |
| Password | kosong |
| Database | `smk_icp_pay` |

## Tagihan dan denda otomatis

1. Admin membuka menu **Tagihan SPP**.
2. Klik **Generate Tagihan**.
3. Tentukan bulan, tahun, dan jatuh tempo.
4. Sistem membuat tagihan untuk seluruh siswa aktif berdasarkan tarif yang sesuai.
5. Denda otomatis dihitung saat pembayaran dilakukan setelah tanggal jatuh tempo.

Nilai denda per hari diatur pada:

```text
config/config.php
```

Konstanta default:

```php
DAILY_LATE_FEE = 5000
```

## Tahun ajaran manual

Admin dapat membuat tahun ajaran sendiri melalui:

```text
Pengaturan → Tambah Tahun Ajaran
```

Format tahun ajaran:

```text
2026/2027
```

## Import siswa

1. Buka **Data Siswa**.
2. Klik **Import CSV**.
3. Download template CSV.
4. Isi data dengan kolom wajib:

```text
nis, nama_siswa, jenis_kelamin, id_kelas
```

5. Upload file CSV UTF-8.

## Migration UI dan fitur premium

Setelah mengimpor `migration_fitur_lanjutan.sql`, import juga file berikut satu kali:

```text
database/migration_ui_fitur_premium.sql
```

Migration ini menambahkan:

- `konfigurasi_sistem`
- `pengumuman`
- `kalender_akademik`
- `reminder_log`
- `keringanan_spp`
- Kolom `diskon` pada `tagihan_spp`

## Fitur premium tambahan

- **Reminder WhatsApp/email:** buka Tagihan SPP lalu gunakan tombol reminder.
- **QRIS Simulation:** tersedia dari aksi tagihan untuk kebutuhan demo kampus.
- **Kalender Akademik:** `Pengaturan → Kalender Akademik`.
- **Diskon, Beasiswa, Cicilan:** `Pengaturan → Diskon & Beasiswa`.
- **Pengaturan Denda:** `Pengaturan → Pengaturan Denda`.
- **Backup & Restore:** `Pengaturan → Backup & Restore`.
- **Command Palette:** tekan `Ctrl + K` untuk membuka perintah cepat.
- **PWA:** gunakan tombol Install Aplikasi bila browser mendukung.
- **Tema warna:** buka Profil Saya → Tampilan Aplikasi.
