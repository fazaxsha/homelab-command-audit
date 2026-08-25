# 📋 Command Audit — Live Agent Activity Dashboard

> **Audit log real-time untuk aktivitas command AI agent** — pantau apa yang agent jalankan, kapan, dan hasilnya.

<div align="center">

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-3-003B57?logo=sqlite&logoColor=white)

</div>

## ✨ Fitur

- 📊 **Dashboard** — ringkasan aktivitas agent
- 🔴 **Live Activity Feed** — streaming real-time (poll WAL SQLite tiap 3 detik)
- 🔍 **Pencarian & filter** command
- 📈 **Statistik** — frekuensi command, kategori, tren
- 🔔 **Alert Telegram** — notifikasi real-time saat command berbahaya dijalankan

## 🏗️ Arsitektur

```
Hermes agent (state.db WAL)
        │  audit-live-sync daemon (poll 3s, read-only)
        ▼
activity_feed ──► /live (streaming)
```

## 🚀 Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

## 📝 Pelajaran Teknis

- **SQLite WAL** dibaca `:ro` oleh daemon terpisah — aman tanpa lock.
- **HasUuids** (Laravel) bisa **menimpa ID eksplisit** — pitfall saat import data.
- ETL collector dijalankan via cron (`*/15`), snapshot lalu `DELETE`.

---

<div align="center">

**Dibangun untuk transparansi & keamanan homelab — tahu persis apa yang agent lakukan.** 🔍

</div>