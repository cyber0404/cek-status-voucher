# Cek Status Voucher

Aplikasi web PHP sederhana untuk mengecek status voucher MikroTik Hotspot lewat RouterOS API. Pengguna memasukkan kode voucher, lalu aplikasi menampilkan status voucher beserta informasi pemakaiannya.

Dibagikan untuk umum agar bermanfaat. Repo ini **tanpa rahasia**: tidak ada IP, username, password MikroTik, hash password admin, atau data asli pemilik. Semua nilai contoh berupa placeholder yang wajib diganti saat instalasi.

## Fitur

- Cek kode voucher Hotspot MikroTik
- Menampilkan status voucher dan sisa pemakaian
- Panel admin untuk mengatur IP/host, port API, username, dan password MikroTik
- Ganti password admin dari panel admin
- Tes koneksi ke MikroTik saat pengaturan disimpan
- Berjalan di PHP 8.2 + Apache, cocok untuk Docker dan CasaOS

## Quick Install

Di server Linux yang sudah ada Docker dan Git:

```bash
curl -fsSL https://raw.githubusercontent.com/cyber0404/cek-status-voucher/main/install.sh | bash
```

Lalu buka:

```text
http://IP-SERVER:8095
http://IP-SERVER:8095/admin.php
```

Password admin awal: `ganti-password-admin` — **segera ganti** di `admin.php`, lalu isi IP, port API (umumnya `8728`), username, dan password API MikroTik Anda.

Panduan lengkap, termasuk CasaOS dan instalasi manual, ada di [INSTALL.md](INSTALL.md).

## Struktur

| Berkas | Keterangan |
| --- | --- |
| `index.php` | Halaman cek status voucher |
| `admin.php` | Panel pengaturan MikroTik dan password admin |
| `config.example.php` | Contoh konfigurasi aman, disalin menjadi `config.php` saat instalasi |
| `data_mikrotik.example.json` | Contoh struktur data konfigurasi |
| `routeros_api.class.php` | Library RouterOS PHP API class v1.6 (MIT) |
| `docker-compose.yml` | Menjalankan aplikasi dengan Docker Compose |
| `install.sh` | Quick install |

## Keamanan

- `config.php` dan `data_mikrotik.json` berisi rahasia instalasi Anda. Keduanya sudah masuk `.gitignore`; jangan pernah commit atau membagikannya.
- Gunakan user API MikroTik khusus dengan hak seminimal mungkin.
- Ganti password admin awal segera setelah instalasi.
- Jika dipublikasikan ke internet, gunakan HTTPS/reverse proxy dan batasi akses `admin.php`.

## Lisensi

`routeros_api.class.php` berlisensi MIT sesuai keterangan di berkas tersebut. Kode aplikasi dibagikan untuk dipakai dan dimodifikasi seperlunya.
