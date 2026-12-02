# Pemrograman Web

Repository ini berisi kumpulan tugas dan proyek mata kuliah Pemrograman Web.

**Mohamad Alief Nauval Mohi** — D121241001

## Isi Repository

| Folder | Topik | Keterangan |
| --- | --- | --- |
| `modul-handson-pemrograman-website-main/` | Modul Hands-On (Minggu 1–11) | Kumpulan latihan praktikum bertahap mulai dari fondasi semantik HTML5, CSS modern (Grid, Flexbox, Bootstrap), pemrograman server-side PHP & PDO, perancangan basis data relasional (SQL), interaktivitas JavaScript & manipulasi DOM, hingga HTML5 Canvas dan aplikasi berbasis React + Vite. |
| `Partisipasi (Terpadu Minggu 4-5)/` | Tugas Terpadu (Minggu 4–6) | Proyek integrasi tiga tahap: perbaikan tata letak dashboard akademik responsif (HTML & CSS Grid/Flexbox), refactoring dan pengamanan aplikasi pendaftaran seminar berbasis OOP PHP, serta perancangan skema basis data relasional laboratorium beserta dokumentasi dan tangkapan layar pengujian. |
| `tugas-media-dan-tata-letak/` | Tugas Media & Tata Letak (Modul 03–04) | Implementasi dashboard portal akademik, optimasi media digital (WebP, video MP4/WebM), dan tata letak responsif CSS Grid/Flexbox. |
| `tugas-proyek-elibrary/` | Tugas Proyek E-Library (Modul 05–07) | Sistem E-Library Kampus terpadu (parameter NIM `D121241001`: entitas `denda`, batas 3 buku aktif, pencarian judul `LIKE`): perancangan database 3NF & ERD, skrip ekspor phpMyAdmin `db_elib_D121241001` dengan akun hak terbatas `elib_1001`, aplikasi PHP 8 PDO aman (PSR-12, CSRF, `match`, `htmlspecialchars`), tangkapan layar pengujian, serta jawaban 9 pertanyaan konseptual. |

## Menjalankan

Cara menjalankan menyesuaikan dengan jenis modul atau tahap yang dibuka:

```bash
# Modul 11 (React + Vite)
cd modul-handson-pemrograman-website-main/11-render-grafis-canvas-dan-framework-react
npm install
npm run dev

# Modul PHP (Modul 05, 07, atau Tahap 2 Tugas Terpadu)
php -S localhost:8000
```

- **Modul statis (HTML/CSS/JS — Modul 01–04, 08–10, dan Tahap 1 Tugas Terpadu)** bisa dibuka langsung melalui berkas `.html` di browser atau menggunakan ekstensi Live Server.
- **Modul PHP & Basis Data (Modul 05–07 dan Tahap 2–3 Tugas Terpadu)** memerlukan PHP lokal (atau Laragon/XAMPP) serta MySQL/MariaDB untuk mengimpor berkas `schema.sql`.
- **Modul 11 (React)** memerlukan Node.js untuk menjalankan server pengembangan Vite, sementara berkas mandiri `canvas-lab.html`, `react-lab.html`, dan `11-tugas-react.html` dapat dibuka langsung di browser.

## Catatan

Seluruh kode dan penyelesaian tugas di repository ini dikerjakan untuk keperluan akademik mata kuliah Pemrograman Web. Data yang digunakan bersifat simulasi atau berasal dari skenario studi kasus perkuliahan.
