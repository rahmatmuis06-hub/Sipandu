# Dokumentasi Integrasi WhatsApp Bot SIPANDU (Link Khusus `/wa-bot`)

Modul **WhatsApp Bot SIPANDU** dijalankan langsung pada domain utama SIPANDU melalui **path link khusus `/wa-bot`**, tanpa perlu membuat subdomain/DNS/SSL baru di Plesk Obsidian dan **tanpa mengubah atau menambahkan tautan apa pun di dashboard awal (`welcome.blade.php`) maupun sidebar portal utama**.

## 1. Alamat Akses Link Khusus (Domain Utama)
- **Portal Login & Konsol Bot (Produksi):** `https://sipandu.bpmpgorontalo.id/wa-bot`
- **Portal Login & Konsol Bot (Lokal Laragon):** `http://sipandu.test/wa-bot` *(atau `http://localhost:8000/wa-bot` via `php artisan serve`)*
- **Endpoint Webhook Meta Cloud API:** `https://sipandu.bpmpgorontalo.id/api/whatsapp/webhook`
- **Health Check API:** `https://sipandu.bpmpgorontalo.id/api/whatsapp/health`

> **Tersembunyi dari Web Asli & Mudah Dimatikan:** Pengunjung biasa di `https://sipandu.bpmpgorontalo.id` tidak melihat tombol atau menu bot sama sekali. Setelah tugas selesai, modul ini dapat dimatikan instan cukup dengan mengubah `WA_BOT_ENABLED=false` di file `.env` hosting (seluruh link `/wa-bot*` dan `/api/whatsapp/*` langsung mengembalikan `404`).

## 2. Langkah Deploy di Plesk Obsidian (Domain Utama)
1. Buka domain `sipandu.bpmpgorontalo.id` di Plesk Obsidian → menu **Git** → klik **Pull Updates**.
2. Jalankan migrasi 3 tabel baru (`wa_bot_configs`, `wa_sessions`, `wa_message_logs`) tanpa mengganggu tabel lama:
   - Login sebagai **Super Admin** di `https://sipandu.bpmpgorontalo.id`, lalu akses `https://sipandu.bpmpgorontalo.id/clear-cache` *(otomatis membersihkan cache dan menjalankan `php artisan migrate --force`)*, **atau** jalankan `php artisan migrate --force` lewat Terminal/SSH.
3. Akses `https://sipandu.bpmpgorontalo.id/wa-bot` untuk membuka halaman login & Live Console WhatsApp Bot.
