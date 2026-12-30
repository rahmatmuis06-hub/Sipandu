# Dokumentasi Integrasi WhatsApp Bot SIPANDU (Subdomain Terisolasi)

Modul **WhatsApp Bot SIPANDU** telah diimplementasikan secara terpisah dan **tidak mengubah atau mengganggu dashboard awal maupun portal utama SIPANDU**. Tidak terdapat tautan apa pun dari halaman depan maupun sidebar portal utama ke subdomain WhatsApp Bot.

## 1. Alamat Akses Subdomain Terisolasi
- **Lingkungan Produksi:** `https://wa.sipandu.bpmpgorontalo.id`
- **Lingkungan Lokal (Laragon / Apache):** `http://wa.sipandu.test` *(sudah tercakup oleh wildcard `ServerAlias *.Sipandu.test` di Laragon; tinggal tambahkan `127.0.0.1 wa.sipandu.test` di file `hosts` Windows bila memakai Laragon)*
- **Lingkungan Uji Lokal (`php artisan serve`):** `http://wa.localhost:8000`
- **Endpoint Webhook Meta Cloud API:** `https://wa.sipandu.bpmpgorontalo.id/api/whatsapp/webhook` (atau `http://wa.localhost:8000/api/whatsapp/webhook`)

> **Isolasi Akses:** Mengakses `/console`, `/admin`, `/api/whatsapp/webhook`, atau `/api/whatsapp/health` lewat domain utama (`sipandu.bpmpgorontalo.id`, `sipandu.test`, atau `localhost`) otomatis mengembalikan `404 Not Found`.

## 2. Aktivasi Database (Produksi MySQL)
Jalankan perintah migrasi berikut pada direktori `c:\laragon\www\Sipandu\Sipandu` saat layanan MySQL aktif:

```bash
php artisan migrate
```

Migrasi baru `2026_12_30_000001_create_wa_bot_tables.php` menambahkan 3 tabel baru tanpa mengubah tabel eksisting:
1. `wa_bot_configs` — Kredensial WhatsApp Business Cloud API (Meta), mode operasi (`hybrid` / `cloud_api` / `simulator`), serta saklar fitur bot.
2. `wa_sessions` — State machine percakapan aktif pengguna.
3. `wa_message_logs` — Log audit seluruh pesan masuk & keluar beserta referensi ID transaksi.

## 3. Fitur Utama di Subdomain
- **`/` atau `/login`:** Halaman masuk khusus subdomain WhatsApp Bot.
- **`/console`:** Live Console chat bergaya WhatsApp Business yang terhubung langsung ke tabel `aset_tetap`, `peminjaman_barang`, `detail_peminjaman_barang`, `ajuan_mutasi`, `mutasi_barang`, `persediaan`, `permintaan_persediaan`, dan `kerusakan`.
- **`/admin`:** Panel konfigurasi Meta Cloud API (`Phone Number ID`, `WABA ID`, `Access Token`, `Verify Token`, `App Secret HMAC-SHA256`), saklar fitur, uji loopback webhook, serta pemantauan log pesan secara real-time.
- **`/bast/{peminjaman}`:** Unduhan BAST PDF bertanda tangan digital dari tautan pesan WhatsApp Bot setelah disetujui Kasubag Umum.
