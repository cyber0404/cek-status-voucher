# Instalasi Cek Status Voucher

## 1. Quick Install (Docker)

Syarat: Linux, Git, Docker, dan Docker Compose.

```bash
curl -fsSL https://raw.githubusercontent.com/cyber0404/cek-status-voucher/main/install.sh | bash
```

Script akan clone repo ke `~/cek-status-voucher`, menyalin `config.example.php` menjadi `config.php` bila belum ada, lalu menjalankan kontainer di port `8095`.

Buka `http://IP-SERVER:8095/admin.php`, masuk dengan password awal `ganti-password-admin`, **segera ganti password admin**, lalu isi:

- IP/host MikroTik
- Port API, umumnya `8728`
- Username API MikroTik
- Password API MikroTik

Simpan. Panel admin akan menguji koneksi ke MikroTik.

## 2. Docker Compose Manual

```bash
git clone https://github.com/cyber0404/cek-status-voucher.git
cd cek-status-voucher
cp config.example.php config.php
docker compose up -d
```

Ganti port bila perlu di `docker-compose.yml`, misalnya `8095:80` menjadi `8080:80`.

## 3. CasaOS

1. Clone repo ke server, misalnya ke `/root/cek-voucher/html`, atau salin isi repo ke folder tersebut.
2. Di folder itu jalankan `cp config.example.php config.php`.
3. Di CasaOS pilih **Aplikasi > + > Install aplikasi khusus**, lalu pakai:
   - Image: `php:8.2-apache`
   - Nama kontainer: `cek-voucher`
   - Port: `8095` ke `80` (TCP)
   - Volume: `/root/cek-voucher/html` ke `/var/www/html`
   - Environment: `TZ=Asia/Jakarta`
   - Restart: `unless-stopped`
4. Buka aplikasi, masuk `admin.php`, ganti password admin, dan isi data API MikroTik Anda.

## 4. Tanpa Docker (PHP + Apache/Nginx)

- Salin berkas PHP ke document root web server.
- Jalankan `cp config.example.php config.php`.
- Pastikan web server bisa menulis `data_mikrotik.json` di folder aplikasi.
- Pastikan server bisa menjangkau IP MikroTik dan port API-nya.

## MikroTik

Aktifkan layanan API di MikroTik (**IP > Services > api**, port umumnya `8728`) dan buat user API khusus dengan hak seminimal mungkin. Batasi akses port API hanya dari IP server aplikasi bila memungkinkan.

## Keamanan

`config.php` dan `data_mikrotik.json` adalah rahasia instalasi Anda dan tidak boleh di-commit. Repo ini hanya menyediakan `config.example.php` dan `data_mikrotik.example.json` berisi placeholder.
