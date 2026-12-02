# Sistem E-Library Kampus — Tugas Proyek Modul 5–7

Proyek terpadu mata kuliah **Pemrograman Web** (Departemen Teknik Informatika, Fakultas Teknik, Universitas Hasanuddin) yang menggabungkan **Modul 5 (PHP 8 Modern & Keamanan Formulir)**, **Modul 6 (Pemodelan Data & Normalisasi 3NF)**, dan **Modul 7 (SQL, phpMyAdmin, & PDO Prepared Statements)** ke dalam satu sistem peminjaman dan pengembalian buku perpustakaan kampus.

---

## 1. Identitas Mahasiswa dan Perhitungan Parameter NIM

| Parameter | Ketentuan Modul | Hasil untuk NIM `D121241001` |
| --- | --- | --- |
| **Nama Lengkap** | Identitas mahasiswa | **Mohamad Alief Nauval Mohi** |
| **NIM** | Nomor Induk Mahasiswa | **`D121241001`** (digit terakhir = **`1`**) |
| **Entitas Tambahan (Bagian A)** | Digit `0–3`: Denda · `4–6`: Reservasi Buku · `7–9`: Rak & Lokasi Buku | Digit `1` (`0–3`) → **Denda** (tabel `denda`) |
| **Nama Basis Data (Bagian B)** | `db_elib_<NIM>` | `db_elib_D121241001` |
| **Akun Aplikasi (Bagian B)** | `elib_<4 digit terakhir NIM>`, hak `SELECT, INSERT, UPDATE, DELETE` saja | `elib_1001` (tanpa hak DDL/admin) |
| **Batas Pinjam Aktif (Bagian C)** | `(digit terakhir mod 3) + 2` | `(1 mod 3) + 2 = 1 + 2 =` **3 buku aktif** per mahasiswa |
| **Fitur Khusus Aplikasi (Bagian C)** | Ganjil: pencarian judul buku `LIKE` · Genap: paginasi `LIMIT`/`OFFSET` | Digit `1` (ganjil) → **Pencarian judul buku dengan `LIKE`** |
| **Data Uji Minimum** | ≥ 10 buku, ≥ 5 mahasiswa (termasuk diri sendiri), ≥ 8 transaksi | 5 penerbit, **11 buku** (termasuk 1 koleksi internal `id_penerbit = NULL`), **5 mahasiswa** (termasuk `D121241001`), **9 transaksi**, dan **3 catatan denda** |

---

## 2. Struktur Proyek

```text
tugas-proyek-elibrary/
├── README.md                              # Dokumentasi utama, cara jalan, & jawaban 9 pertanyaan
├── docs/
│   ├── perancangan-database.md            # ERD logis, normalisasi UNF → 3NF, tabel spesifikasi, Mermaid
│   └── erd.png                            # Diagram ERD visual (3NF)
├── database/
│   └── elibrary.sql                       # Ekspor SQL phpMyAdmin (struktur, indeks, FK, & data uji)
├── src/
│   ├── Database.php                       # Koneksi PDO (ERRMODE_EXCEPTION, EMULATE_PREPARES = false)
│   ├── Buku.php                           # Entitas OOP Buku (strict_types, constructor promotion)
│   ├── Peminjaman.php                     # Entitas & layanan transaksi ACID, batas 3 buku, denda, match
│   ├── pinjam.php                         # Formulir peminjaman + proteksi CSRF + validasi batas pinjam
│   ├── daftar-peminjaman.php              # Laporan INNER/LEFT JOIN + pencarian judul LIKE + htmlspecialchars
│   └── kembali.php                        # Proses pengembalian (UPDATE) + pencatatan denda + match
└── screenshot/
    ├── 01-phpmyadmin-struktur-tabel.png   # Struktur 5 tabel di phpMyAdmin
    ├── 02-phpmyadmin-relasi-tabel.png     # Diagram relasi (Designer) di phpMyAdmin
    ├── 03-pinjam-berhasil.png             # Peminjaman berhasil dicatat (2/3 → 3/3)
    ├── 04-pinjam-ditolak-batas.png        # Peminjaman ke-4 ditolak karena batas 3 buku aktif
    ├── 05-csrf-token-tidak-cocok.png      # Penolakan HTTP 403 saat token CSRF tidak cocok
    ├── 06-uji-sql-injection-gagal.png     # Uji payload ' OR '1'='1 pada pencarian judul (0 baris)
    ├── 07-daftar-peminjaman.png           # Laporan JOIN, LEFT JOIN penerbit NULL, dan denda
    └── 08-pengembalian-berhasil.png       # Pengembalian buku (UPDATE + label status match + denda)
```

---

## 3. Cara Menjalankan Aplikasi Secara Lokal

### Prasyarat
- **PHP 8.2+** dengan ekstensi `pdo_mysql` aktif (diuji pada PHP 8.3.6)
- **MariaDB / MySQL 10.4+** (serta phpMyAdmin bila ingin mengelola via antarmuka web)

### Langkah Setup Basis Data & Akun Hak Terbatas
1. Buat basis data dan impor berkas `database/elibrary.sql` melalui phpMyAdmin atau CLI:
   ```bash
   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS db_elib_D121241001 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p db_elib_D121241001 < database/elibrary.sql
   ```
2. Buat akun aplikasi berhak terbatas (`elib_1001`) dengan mengganti placeholder sandi:
   ```sql
   CREATE USER IF NOT EXISTS 'elib_1001'@'127.0.0.1' IDENTIFIED BY 'ganti_dengan_sandi_kuat';
   GRANT SELECT, INSERT, UPDATE, DELETE ON `db_elib_D121241001`.* TO 'elib_1001'@'127.0.0.1';
   FLUSH PRIVILEGES;
   ```
   > **Catatan Keamanan:** Berkas `src/Database.php` membaca kredensial melalui variabel lingkungan (`ELIB_DB_HOST`, `ELIB_DB_NAME`, `ELIB_DB_USER`, `ELIB_DB_PASS`) sehingga tidak ada kata sandi asli yang tersimpan di kode sumber maupun berkas ZIP.

### Menjalankan Server Pengembangan PHP
Jalankan perintah berikut dari root folder proyek dengan menyertakan kata sandi lokal akun `elib_1001`:

```bash
ELIB_DB_PASS='ganti_dengan_sandi_kuat' php -S 127.0.0.1:8000 -t src
```

Lalu buka di peramban:
- **Formulir Peminjaman:** `http://127.0.0.1:8000/pinjam.php`
- **Daftar Peminjaman & Pencarian Judul:** `http://127.0.0.1:8000/daftar-peminjaman.php`
- **Pengembalian Buku & Denda:** `http://127.0.0.1:8000/kembali.php`

---

## 4. Jawaban Sembilan Pertanyaan Konseptual (Modul 5, 6, dan 7)

### Modul 5 — Pemrograman Sisi Server Menggunakan PHP Modern

#### Q1. Protokol PHP-FPM
**Peran server web dibanding PHP-FPM pada berkas statis vs kode PHP:**
- Saat klien meminta **berkas statis** (HTML, CSS, gambar `erd.png`, atau berkas media), **server web** (seperti Nginx atau Apache) langsung membaca berkas dari disk dan mengirimkannya ke peramban tanpa menyentuh interpreter PHP. Proses ini sangat cepat dan ringan memori.
- Saat klien meminta **berkas PHP** (misalnya `pinjam.php` atau `daftar-peminjaman.php`), server web mendeteksi ekstensi `.php` lalu meneruskan permintaan tersebut melalui protokol **FastCGI** ke **PHP-FPM (*FastCGI Process Manager*)**. PHP-FPM menyerahkan permintaan ke salah satu *worker process* di dalam *pool* yang selalu siaga; **Zend Engine** mengompilasi skrip menjadi *opcodes* (memanfaatkan OPcache bila sudah terkompilasi), mengeksekusi logika bisnis serta query PDO ke MariaDB, lalu mengembalikan output HTML lewat soket FastCGI ke server web untuk dikirim ke klien.

**Mengapa pemisahan server web dan interpreter lebih skalabel dibanding memuat interpreter di dalam server web (`mod_php`):**
- Bila interpreter dimuat langsung di dalam proses server web (seperti model `mod_php` klasik), **setiap proses pekerja server web harus menanggung beban memori penuh interpreter PHP** bahkan ketika hanya melayani gambar atau CSS statis. Hal ini memboroskan RAM dan membatasi jumlah koneksi konkuren.
- Dengan memisahkan server web dan PHP-FPM, server web berbasis *event-driven* (seperti Nginx) dapat menangani ribuan koneksi statis dengan jejak memori minimal, sementara ukuran *pool* PHP-FPM diatur terpisah sesuai kapasitas CPU/RAM untuk beban dinamis. Keduanya bahkan dapat dijalankan di mesin/kontainer berbeda (skala horizontal) dan memakai hak akses pengguna sistem operasi yang terisolasi.

#### Q2. Keamanan CSRF (*Cross-Site Request Forgery*)
**Alur eksploitasi pada formulir ubah kata sandi tanpa token CSRF:**
1. Korban masuk (*login*) ke aplikasi web sehingga peramban menyimpan cookie sesi aktif (misalnya `PHPSESSID`).
2. Tanpa menutup sesi tersebut, korban membuka situs berbahaya milik penyerang (misalnya lewat tautan phishing).
3. Halaman penyerang memuat formulir HTML tersembunyi yang menargetkan endpoint `POST https://aplikasi-target/ubah-sandi.php` dengan nilai `password_baru` pilihan penyerang, lalu mengeksekusi `form.submit()` otomatis via JavaScript.
4. Peramban korban mengeksekusi permintaan lintas situs tersebut dan **melampirkan cookie `PHPSESSID` secara otomatis** karena domain tujuan cocok dengan cookie yang tersimpan.
5. Server menerima permintaan `POST` beserta cookie sesi sah, menganggapnya berasal dari pengguna asli, lalu langsung mengubah kata sandi korban.

**Mengapa pengecekan cookie saja tidak cukup, dan implementasi di proyek E-Library:**
- Cookie adalah mekanisme otentikasi implisit yang **dikirim otomatis oleh peramban pada setiap permintaan ke domain terkait**, baik permintaan itu dipicu secara sadar oleh pengguna maupun dipicu secara diam-diam oleh situs pihak ketiga.
- Oleh karena itu, aplikasi harus memverifikasi bahwa permintaan berasal dari formulir sah miliknya sendiri menggunakan **token CSRF acak** (`bin2hex(random_bytes(32))`) yang disimpan di `$_SESSION['csrf_token']` dan disisipkan ke input tersembunyi formulir. Situs penyerang tidak dapat membaca token ini karena kebijakan *Same-Origin Policy*. Pada proyek E-Library ini (`src/pinjam.php` dan `src/kembali.php`), setiap `POST` diverifikasi dengan `hash_equals()` (perbandingan waktu konstan untuk mencegah *timing attack*), menolak permintaan dengan HTTP `403` bila tidak cocok, serta meregenerasi token setelah transaksi sukses.

#### Q3. Enkapsulasi OOP dan Jaminan Integritas Data
**Mengapa properti `private` dengan *getter* lebih aman daripada properti `public`:**
- Properti `public` membuka keadaan internal objek untuk dibaca dan **diubah sembarangan dari kode luar tanpa validasi**. Misalnya, bila properti `$stok` atau `$nim` pada objek `Buku` dan `Peminjaman` dibuat `public`, kode lain bisa saja menulis `$buku->stok = -5` atau mengganti `$peminjaman->nim = ''` di tengah eksekusi, merusak konsistensi objek (*broken invariant*).
- Dengan mendeklarasikan properti sebagai `private` (seperti pada `src/Buku.php` dan `src/Peminjaman.php` melalui PHP 8 *Constructor Property Promotion*) dan menyediakan metode *getter* bertipe ketat (`declare(strict_types=1)`), kontrol penuh atas inisialisasi serta mutasi data berada di dalam kelas itu sendiri. Perubahan nilai hanya dapat dilakukan melalui metode terkendali (misalnya `simpanTransaksi()` yang memeriksa stok dan batas 3 buku), sehingga **integritas data** terjamin sepanjang siklus hidup objek sekaligus memudahkan refaktorisasi internal tanpa merusak pemanggil eksternal.

---

### Modul 6 — Pemodelan Data dan Konsep Basis Data Relasional

#### Q1. Transaksi ACID pada Transfer Dana
Misalkan Akun A mengirim dana ke Akun B melalui dua operasi berurutan (`UPDATE rekening SET saldo = saldo - X WHERE id = 'A'` diikuti `UPDATE rekening SET saldo = saldo + X WHERE id = 'B'`), lalu listrik padam tepat di antara kedua operasi tersebut:
- **Atomicity (*All or Nothing*):** Karena kedua operasi dibungkus dalam satu transaksi (`BEGIN ... COMMIT`), kegagalan daya sebelum `COMMIT` menyebabkan seluruh transaksi dianggap gagal. Saat RDBMS kembali menyala, mekanisme pemulihan (*crash recovery* berbasis *undo log*) otomatis melakukan **`ROLLBACK`**, mengembalikan saldo Akun A ke nilai semula sehingga tidak ada dana yang "hilang".
- **Consistency:** Aturan bisnis dan integritas (total saldo sistem tetap konstan sebelum dan sesudah transaksi) tetap terjaga; basis data tidak pernah berhenti pada keadaan parsial yang tidak sah.
- **Isolation:** Selama transaksi berjalan sebelum `COMMIT`, transaksi konkuren lain tidak dapat melihat saldo A yang sudah terpotong sementara saldo B belum bertambah (*dirty read* dicegah).
- **Durability:** Sebaliknya, bila listrik padam **tepat setelah** `COMMIT` berhasil, perubahan permanen sudah ditulis ke *redo log*/*write-ahead log* di penyimpanan non-volatil sehingga hasil transfer tetap utuh saat server pulih.
- **Kaitan dengan E-Library:** Pola ACID yang sama diterapkan di `src/Peminjaman.php` (`$pdo->beginTransaction()`, penguncian baris buku `FOR UPDATE`, `INSERT peminjaman`, `UPDATE buku SET stok = stok - 1`, lalu `commit()` atau `rollBack()`), sehingga stok buku tidak akan pernah berkurang bila pencatatan transaksi peminjaman gagal.

#### Q2. Evaluasi Aturan `ON DELETE CASCADE`
**Dampak `ON DELETE CASCADE` pada relasi `mahasiswa` dan `krs`:**
- Jika relasi `krs.nim → mahasiswa.nim` memakai `ON DELETE CASCADE`, maka penghapusan satu baris mahasiswa di tabel `mahasiswa` akan **otomatis menghapus seluruh riwayat pengambilan mata kuliah (KRS) mahasiswa tersebut** di tabel `krs`.

**Bahaya operasional:**
1. **Hilangnya jejak historis & audit secara berantai:** Dalam sistem akademik maupun perpustakaan, riwayat KRS, transkrip, transaksi peminjaman, dan catatan denda adalah arsip legal/keuangan yang wajib dipertahankan. Satu perintah `DELETE` yang keliru pada tabel induk dapat memusnahkan puluhan hingga ribuan catatan anak secara permanen tanpa peringatan tambahan.
2. **Dampak domino lintas tabel:** Bila tabel anak memiliki cucu (contoh di E-Library: `mahasiswa → peminjaman → denda`), `CASCADE` dapat menghapus data denda yang bahkan belum lunas.

**Alternatif penegakan integritas yang lebih aman:**
- **`ON DELETE RESTRICT` (atau `NO ACTION`):** Menolak penghapusan baris induk selama masih ada baris anak yang merujuknya. Aturan inilah yang diterapkan pada `peminjaman(nim)`, `peminjaman(id_buku)`, dan `denda(id_peminjaman)` di basis data `db_elib_D121241001`.
- **`ON DELETE SET NULL`:** Cocok hanya untuk relasi opsional, seperti `buku(id_penerbit)` agar koleksi buku tetap ada walau data penerbit dihapus.
- **Pola *Soft Delete*:** Menambahkan kolom seperti `status_aktif` atau `deleted_at` untuk menonaktifkan akun mahasiswa tanpa menghapus baris fisik dan riwayat relasionalnya.

#### Q3. Analisis 3NF pada Tabel `karyawan`
Diberikan tabel `karyawan(id_karyawan, nama_karyawan, id_departemen, lokasi_departemen)` dengan Primary Key `id_karyawan`:
- **Penilaian:** Tabel tersebut **belum memenuhi Third Normal Form (3NF)**, meskipun sudah memenuhi 1NF (atribut atomik) dan 2NF (Primary Key tunggal sehingga tidak ada ketergantungan parsial).
- **Analisis Ketergantungan Fungsional:**
  - `id_karyawan → nama_karyawan` (langsung pada PK)
  - `id_karyawan → id_departemen` (langsung pada PK)
  - `id_departemen → lokasi_departemen` (**ketergantungan transitif**: atribut bukan kunci `lokasi_departemen` bergantung pada atribut bukan kunci lain `id_departemen`, yaitu `id_karyawan → id_departemen → lokasi_departemen`).
- **Anomali yang terjadi:** Nama lokasi departemen terduplikasi di setiap karyawan dalam departemen yang sama (anomali pembaruan bila lokasi berpindah), departemen baru tanpa karyawan tidak dapat dicatat (anomali sisipan), dan menghapus karyawan terakhir di suatu departemen akan menghilangkan info lokasi departemen tersebut (anomali hapus).
- **Perbaikan menuju 3NF:** Pecah menjadi dua tabel:
  1. `departemen(id_departemen PK, lokasi_departemen)`
  2. `karyawan(id_karyawan PK, nama_karyawan, id_departemen FK → departemen.id_departemen)`
- **Kaitan dengan E-Library:** Kasus ini identik dengan pemisahan tabel `penerbit` dari tabel `buku` pada Tahap 3NF di `docs/perancangan-database.md`, agar `nama_penerbit` dan `kota` tidak bergantung secara transitif pada `id_buku`.

---

### Modul 7 — Manipulasi Data Menggunakan SQL dan Manajemen phpMyAdmin

#### Q1. *Prepared Statements* vs *String Concatenation*
- **Perbandingan Keamanan:**
  - Pada *string concatenation* (`"SELECT ... WHERE judul LIKE '%" . $_GET['q'] . "%'"`), perintah SQL dan data masukan pengguna melebur menjadi satu string sebelum dikirim ke parser SQL. Masukan berbahaya seperti `' OR '1'='1` dapat menutup tanda kutip dan mengubah struktur logika query (*SQL Injection*).
  - Pada *prepared statements* (dengan `PDO::ATTR_EMULATE_PREPARES => false` seperti di `src/Database.php`), kerangka SQL (`WHERE b.judul LIKE :judul`) dikirim dan dikompilasi oleh server MariaDB **terlebih dahulu**, baru kemudian nilai parameter dikirim terpisah pada fase `execute()`. Struktur sintaksis query sudah terkunci sehingga masukan `' OR '1'='1` selalu diperlakukan sebagai teks literal biasa, bukan perintah SQL.
- **Perbandingan Kinerja (mengapa lebih cepat pada eksekusi berulang dalam satu sesi):**
  - Saat query yang sama dieksekusi berulang dengan parameter berbeda (misalnya memasukkan banyak baris dalam loop atau mencari berbagai NIM dalam satu koneksi), *string concatenation* memaksa mesin RDBMS melakukan **parsing, validasi sintaksis, dan penyusunan *execution plan* dari awal pada setiap eksekusi**.
  - Sebaliknya, *prepared statement* cukup melalui fase *parse* dan optimasi *execution plan* **satu kali saat `prepare()`**, lalu server hanya menukar paket nilai parameter biner pada setiap `execute()`, sehingga menghemat CPU parser dan lalu lintas jaringan.

#### Q2. Dampak Fatal SQL Injection dengan Akun Administratif Tertinggi (`root`)
Apabila aplikasi web terhubung ke basis data memakai akun administratif tertinggi (`root`) dan memiliki celah SQL Injection, dampak kerusakannya jauh melampaui kebocoran satu tabel:
1. **Eksfiltrasi lintas basis data:** Penyerang dapat memakai `UNION SELECT` ke `information_schema` dan basis data lain di server yang sama (termasuk tabel `mysql.user` yang menyimpan hash kredensial seluruh akun).
2. **Penghancuran skema & data (*DDL/DML destructive*):** Penyerang dapat menjalankan `DROP TABLE`, `DROP DATABASE`, `TRUNCATE`, atau mengubah data inti secara massal.
3. **Eskalasi hak akses & *backdoor*:** Akun `root` memiliki `GRANT OPTION`, sehingga penyerang dapat membuat akun administrator baru untuk akses jarak jauh.
4. **Kompromi sistem berkas / server:** Jika konfigurasi server mengizinkan hak `FILE`, penyerang dapat membaca berkas sensitif (`LOAD_FILE('/etc/passwd')`) atau menulis skrip PHP berbahaya (*webshell*) ke direktori web melalui `SELECT ... INTO OUTFILE`.
- **Mitigasi di E-Library:** Selain memakai *prepared statements*, proyek ini menerapkan **prinsip hak akses terkecil (*least privilege*)** dengan akun khusus `elib_1001` yang hanya memiliki hak `SELECT, INSERT, UPDATE, DELETE` pada `db_elib_D121241001.*`. Upaya `DROP TABLE` atau akses database lain langsung ditolak oleh MariaDB (`ERROR 1142: DROP command denied`).

#### Q3. Perbandingan `LEFT JOIN` vs `INNER JOIN`
Misalkan **Mahasiswa A** sudah terdaftar di tabel `mahasiswa`, tetapi belum mengambil mata kuliah apa pun sehingga belum memiliki satu pun baris di tabel `krs`:
- **Pada `INNER JOIN`** (`FROM mahasiswa m INNER JOIN krs k ON m.nim = k.nim`):
  - Data Mahasiswa A **tidak akan muncul**. `INNER JOIN` bekerja seperti operasi irisan himpunan: hanya mengembalikan baris yang memiliki pasangan nilai kunci yang cocok di **kedua** tabel. Karena tidak ada baris `k.nim` yang cocok dengan NIM Mahasiswa A, baris tersebut gugur.
- **Pada `LEFT JOIN`** (`FROM mahasiswa m LEFT JOIN krs k ON m.nim = k.nim`):
  - Data Mahasiswa A **tetap muncul**. `LEFT JOIN` mempertahankan **seluruh baris dari tabel kiri (`mahasiswa`)** terlepas dari ada atau tidaknya pasangan di tabel kanan (`krs`). Untuk Mahasiswa A, kolom dari tabel `mahasiswa` tampil normal, sedangkan seluruh kolom yang berasal dari `krs` (`kode_mk`, `tanggal_ambil`) diisi nilai `NULL`.
- **Kaitan dengan E-Library:** Mekanisme identik dipakai pada `src/daftar-peminjaman.php` (`INNER JOIN mahasiswa`, `INNER JOIN buku`, namun **`LEFT JOIN penerbit`** dan **`LEFT JOIN denda`**). Hasilnya, buku koleksi internal #11 (`Modul Praktikum Pemrograman Web Internal`) yang memiliki `id_penerbit = NULL` dan peminjaman tepat waktu yang belum memiliki baris di `denda` **tetap tampil utuh** di laporan peminjaman (tidak hilang seperti bila memakai `INNER JOIN`).

---

## 5. Sumber Referensi

1. **PHP Group — PHP Manual (PHP 8.x):** *Strict Typing, Constructor Property Promotion, Match Expressions, PDO & Prepared Statements*, https://www.php.net/manual/en/
2. **PHP-FIG:** *PSR-1 Basic Coding Standard* & *PSR-12 Extended Coding Style*, https://www.php-fig.org/psr/psr-12/
3. **MariaDB Foundation:** *MariaDB Server Documentation — InnoDB Transactions, Foreign Keys, Indexes, and User Privileges*, https://mariadb.com/kb/en/documentation/
4. **OWASP Foundation:** *Cross-Site Request Forgery (CSRF) Prevention Cheat Sheet*, *Cross Site Scripting (XSS) Prevention Cheat Sheet*, & *SQL Injection Prevention Cheat Sheet*, https://cheatsheetseries.owasp.org/
5. **Departemen Teknik Informatika Universitas Hasanuddin:** *Slide Perkuliahan Pemrograman Web Modul 05–07 (PHP Modern, Pemodelan Data Relasional, SQL & phpMyAdmin)*.
