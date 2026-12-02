# Perancangan Basis Data Sistem E-Library Kampus

**Nama:** Mohamad Alief Nauval Mohi  
**NIM:** `D121241001`  
**Basis Data:** `db_elib_D121241001`  
**Entitas Tambahan (Digit Terakhir NIM = `1`, rentang `0–3`):** `denda`

---

## 1. Gambaran Sistem dan Konvensi Penamaan

Sistem E-Library Kampus mengelola koleksi buku perpustakaan, data penerbit, anggota mahasiswa, transaksi peminjaman buku (dengan batas maksimal **3 buku aktif** per mahasiswa berdasarkan perhitungan `(1 mod 3) + 2 = 3`), serta pencatatan **denda** keterlambatan pengembalian.

Seluruh tabel dan kolom mengikuti konvensi standar Modul 6:
- Huruf kecil seluruhnya (*lowercase*) dengan pemisah garis bawah (`snake_case`).
- Nama tabel menggunakan kata benda tunggal (*singular*): `penerbit`, `buku`, `mahasiswa`, `peminjaman`, `denda`.
- Penamaan kunci utama (`PRIMARY KEY`) konsisten (`id_<entitas>` atau kunci natural `nim`), dan nama kolom kunci tamu (`FOREIGN KEY`) identik dengan kunci utama rujukannya.

---

## 2. Daftar Entitas, Kunci, Kardinalitas, dan Integritas Referensial

| Entitas | Primary Key | Foreign Key | Kardinalitas Relasi | Aturan `ON DELETE` & `ON UPDATE` | Alasan Pemilihan Aturan |
| --- | --- | --- | --- | --- | --- |
| `penerbit` | `id_penerbit` | — | `1 : N` ke `buku` | — | Satu penerbit dapat menerbitkan banyak judul buku; satu buku diterbitkan oleh paling banyak satu penerbit. |
| `buku` | `id_buku` | `id_penerbit` → `penerbit(id_penerbit)` | `N : 1` ke `penerbit`, `1 : N` ke `peminjaman` | `ON DELETE SET NULL ON UPDATE CASCADE` | Apabila data penerbit dihapus atau diarsipkan, koleksi fisik buku di perpustakaan tetap harus tercatat di katalog (kolom `id_penerbit` menjadi `NULL`) sehingga buku tetap dapat ditampilkan melalui `LEFT JOIN penerbit`. |
| `mahasiswa` | `nim` | — | `1 : N` ke `peminjaman` | — | Satu mahasiswa dapat melakukan banyak transaksi peminjaman dari waktu ke waktu (maksimal 3 buku aktif bersamaan). |
| `peminjaman` | `id_peminjaman` | `nim` → `mahasiswa(nim)`<br>`id_buku` → `buku(id_buku)` | `N : 1` ke `mahasiswa`, `N : 1` ke `buku`, `1 : 0..1` ke `denda` | `ON DELETE RESTRICT ON UPDATE CASCADE` | Mencegah penghapusan data mahasiswa atau buku yang masih memiliki riwayat peminjaman agar jejak audit dan riwayat sirkulasi perpustakaan tidak hilang secara berantai (menghindari bahaya operasional `CASCADE`). |
| `denda` *(entitas NIM)* | `id_denda` | `id_peminjaman` (`UNIQUE`) → `peminjaman(id_peminjaman)` | `0..1 : 1` ke `peminjaman` | `ON DELETE RESTRICT ON UPDATE CASCADE` | Satu transaksi peminjaman yang terlambat menghasilkan paling banyak satu catatan denda. `RESTRICT` menjaga catatan finansial denda tidak pernah terhapus tanpa sengaja jika baris peminjaman dicoba untuk dihapus. |

---

## 3. Simulasi Normalisasi (UNF → 1NF → 2NF → 3NF)

Simulasi di bawah menggunakan sampel data uji aktual proyek E-Library ini (termasuk mahasiswa `D121241001` — Mohamad Alief Nauval Mohi).

### 3.1 Bentuk Tidak Normal (*Unnormalized Form* / UNF)

Pada bentuk awal, seluruh informasi peminjaman buku oleh mahasiswa digabung ke dalam satu tabel lebar dengan **kelompok berulang (*repeating groups*)** pada kolom daftar buku yang dipinjam.

| nim | nama_mhs | program_studi | email | daftar_pinjam (id_pinjam, id_buku, isbn, judul, penulis, penerbit, kota_penerbit, tgl_pinjam, tgl_tempo, tgl_kembali, status, hari_telat, denda) |
| --- | --- | --- | --- | --- |
| `D121241001` | Mohamad Alief Nauval Mohi | Teknik Informatika | alief.mohi@student.unhas.ac.id | `{1, 1, 978-602-01, PHP Modern dan Arsitektur Web, Budi Raharjo, Informatika Bandung, Bandung, 2026-11-05, 2026-11-12, 2026-11-15, dikembalikan, 3, 6000}`, `{2, 2, 978-602-02, Sistem Basis Data Relasional, Fathansyah, Informatika Bandung, Bandung, 2026-11-26, 2026-12-03, NULL, dipinjam, 0, 0}` |
| `D121241002` | Siti Rahmawati | Teknik Informatika | siti.rahma@student.unhas.ac.id | `{4, 4, 978-602-04, Algoritma dan Struktur Data, Rinaldi Munir, Penerbit ITB, Bandung, 2026-11-10, 2026-11-17, NULL, terlambat, 15, 30000}` |

**Masalah pada UNF:** Kolom `daftar_pinjam` menyimpan banyak record sekaligus dalam satu sel (tidak atomik), sehingga tidak dapat diindeks, dicari, atau diagregasi langsung menggunakan SQL standar.

---

### 3.2 Bentuk Normal Pertama (*First Normal Form* / 1NF)

Kelompok berulang dipecah sehingga setiap sel hanya menyimpan satu nilai atomik. Kunci utama sementara adalah `id_peminjaman` (atau komposit `(nim, id_buku, tanggal_pinjam)`).

| id_peminjaman | nim | nama_mhs | prodi | id_buku | judul | id_penerbit | nama_penerbit | kota | tgl_pinjam | status | hari_terlambat | jumlah_denda |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `D121241001` | Mohamad Alief Nauval Mohi | Teknik Informatika | 1 | PHP Modern dan Arsitektur Web | 1 | Informatika Bandung | Bandung | 2026-11-05 | dikembalikan | 3 | 6000 |
| 2 | `D121241001` | Mohamad Alief Nauval Mohi | Teknik Informatika | 2 | Sistem Basis Data Relasional | 1 | Informatika Bandung | Bandung | 2026-11-26 | dipinjam | NULL | NULL |
| 3 | `D121241001` | Mohamad Alief Nauval Mohi | Teknik Informatika | 5 | Keamanan Aplikasi Web Modern | 3 | Andi Offset | Yogyakarta | 2026-11-28 | dipinjam | NULL | NULL |
| 4 | `D121241002` | Siti Rahmawati | Teknik Informatika | 4 | Algoritma dan Struktur Data | 2 | Penerbit ITB | Bandung | 2026-11-10 | terlambat | 15 | 30000 |

**Masalah tersisa pada 1NF:**
- **Redundansi & Anomali Pembaruan:** `nama_mhs`, `prodi`, `email`, serta `nama_penerbit` dan `kota` ditulis berulang di setiap baris peminjaman. Mengubah email Mohamad Alief Nauval Mohi mengharuskan pembaruan di banyak baris.
- **Anomali Sisipan:** Buku baru atau mahasiswa baru tidak dapat dimasukkan sebelum ada transaksi peminjaman.
- **Anomali Hapus:** Menghapus satu-satunya transaksi peminjaman sebuah buku akan ikut menghilangkan informasi katalog buku dan penerbitnya.

---

### 3.3 Bentuk Normal Kedua (*Second Normal Form* / 2NF)

Memenuhi 1NF dan memisahkan seluruh **ketergantungan parsial** (*partial dependency*) dari kunci komposit transaksi `(nim, id_buku, tanggal_pinjam)` ke tabel entitas masing-masing:
- Atribut `nama_mhs`, `program_studi`, `email`, `angkatan` hanya bergantung pada `nim` → dipisah ke tabel **`mahasiswa`**.
- Atribut `isbn`, `judul`, `penulis`, `tahun_terbit`, `stok`, `id_penerbit`, `nama_penerbit`, `kota` hanya bergantung pada `id_buku` → dipisah ke tabel **`buku`**.
- Atribut transaksi (`id_peminjaman`, `nim`, `id_buku`, `tanggal_pinjam`, `tanggal_jatuh_tempo`, `tanggal_kembali`, `status`, `hari_terlambat`, `jumlah_denda`, `status_bayar`, `tanggal_bayar`) tetap berada di **`peminjaman`**.

**Masalah tersisa pada 2NF (Ketergantungan Transitif):**
1. Di tabel `buku`: `id_buku → id_penerbit → (nama_penerbit, kota, email_kontak)`. Informasi penerbit bergantung pada `id_penerbit` (atribut non-kunci), bukan langsung pada `id_buku`.
2. Di tabel `peminjaman`: atribut denda (`hari_terlambat`, `jumlah_denda`, `status_bayar`, `tanggal_bayar`) hanya relevan apabila terjadi keterlambatan (menimbulkan banyak nilai `NULL` pada peminjaman tepat waktu) dan secara semantik membentuk entitas tersendiri dengan ketergantungan `id_denda → (hari_terlambat, jumlah_denda, status_bayar, tanggal_bayar)` serta `hari_terlambat → jumlah_denda`.

---

### 3.4 Bentuk Normal Ketiga (*Third Normal Form* / 3NF)

Memenuhi 2NF dan menghilangkan seluruh **ketergantungan transitif** dengan memecah entitas `penerbit` dari `buku` dan memisahkan entitas `denda` dari `peminjaman`:

1. **`penerbit`**(`id_penerbit` PK, `nama_penerbit`, `kota`, `email_kontak`)
2. **`buku`**(`id_buku` PK, `isbn`, `judul`, `penulis`, `tahun_terbit`, `stok`, `id_penerbit` FK)
3. **`mahasiswa`**(`nim` PK, `nama_mhs`, `program_studi`, `email`, `angkatan`)
4. **`peminjaman`**(`id_peminjaman` PK, `nim` FK, `id_buku` FK, `tanggal_pinjam`, `tanggal_jatuh_tempo`, `tanggal_kembali`, `status`)
5. **`denda`**(`id_denda` PK, `id_peminjaman` FK UNIQUE, `hari_terlambat`, `jumlah_denda`, `status_bayar`, `tanggal_bayar`)

Seluruh atribut bukan kunci pada kelima tabel kini bergantung penuh dan langsung pada Primary Key masing-masing tanpa ketergantungan transitif, bebas anomali sisip, ubah, dan hapus.

---

## 4. Spesifikasi Skema Tabel Akhir (3NF)

### 4.1 Tabel `penerbit`

| Kolom | Tipe Data | Constraint | Keterangan |
| --- | --- | --- | --- |
| `id_penerbit` | `INT UNSIGNED` | `PRIMARY KEY AUTO_INCREMENT` | Identitas unik penerbit |
| `nama_penerbit` | `VARCHAR(120)` | `NOT NULL` | Nama resmi penerbit |
| `kota` | `VARCHAR(80)` | `NOT NULL` | Kota domisili penerbit |
| `email_kontak` | `VARCHAR(120)` | `NULL` | Email korespondensi penerbit |

### 4.2 Tabel `buku`

| Kolom | Tipe Data | Constraint | Keterangan |
| --- | --- | --- | --- |
| `id_buku` | `INT UNSIGNED` | `PRIMARY KEY AUTO_INCREMENT` | Identitas unik buku |
| `isbn` | `VARCHAR(20)` | `NOT NULL UNIQUE` | Nomor ISBN buku |
| `judul` | `VARCHAR(180)` | `NOT NULL`, `INDEX (idx_buku_judul)` | Judul buku (diindeks untuk pencarian `LIKE`) |
| `penulis` | `VARCHAR(120)` | `NOT NULL` | Nama penulis utama |
| `tahun_terbit` | `SMALLINT UNSIGNED` | `NOT NULL` | Tahun publikasi |
| `stok` | `INT UNSIGNED` | `NOT NULL DEFAULT 1` | Jumlah eksemplar tersedia |
| `id_penerbit` | `INT UNSIGNED` | `NULL`, `FK → penerbit(id_penerbit) ON DELETE SET NULL ON UPDATE CASCADE`, `INDEX (idx_buku_penerbit)` | Boleh `NULL` untuk koleksi internal/tanpa penerbit tercatat |

### 4.3 Tabel `mahasiswa`

| Kolom | Tipe Data | Constraint | Keterangan |
| --- | --- | --- | --- |
| `nim` | `VARCHAR(15)` | `PRIMARY KEY` | Nomor Induk Mahasiswa (contoh: `D121241001`) |
| `nama_mhs` | `VARCHAR(120)` | `NOT NULL` | Nama lengkap mahasiswa |
| `program_studi` | `VARCHAR(100)` | `NOT NULL` | Program studi mahasiswa |
| `email` | `VARCHAR(120)` | `NOT NULL UNIQUE` | Alamat email akademik |
| `angkatan` | `YEAR` | `NOT NULL` | Tahun masuk mahasiswa |

### 4.4 Tabel `peminjaman`

| Kolom | Tipe Data | Constraint | Keterangan |
| --- | --- | --- | --- |
| `id_peminjaman` | `INT UNSIGNED` | `PRIMARY KEY AUTO_INCREMENT` | Identitas unik transaksi |
| `nim` | `VARCHAR(15)` | `NOT NULL`, `FK → mahasiswa(nim) ON DELETE RESTRICT ON UPDATE CASCADE` | Peminjam |
| `id_buku` | `INT UNSIGNED` | `NOT NULL`, `FK → buku(id_buku) ON DELETE RESTRICT ON UPDATE CASCADE`, `INDEX (idx_peminjaman_buku)` | Buku yang dipinjam |
| `tanggal_pinjam` | `DATE` | `NOT NULL` | Tanggal transaksi peminjaman |
| `tanggal_jatuh_tempo` | `DATE` | `NOT NULL` | Batas akhir pengembalian tanpa denda |
| `tanggal_kembali` | `DATE` | `NULL` | Tanggal aktual pengembalian (`NULL` bila belum kembali) |
| `status` | `ENUM('dipinjam','dikembalikan','terlambat')` | `NOT NULL DEFAULT 'dipinjam'`, `INDEX (idx_peminjaman_nim_status)` | Status siklus peminjaman |

### 4.5 Tabel `denda` *(Entitas Tambahan NIM Berakhiran `1`)*

| Kolom | Tipe Data | Constraint | Keterangan |
| --- | --- | --- | --- |
| `id_denda` | `INT UNSIGNED` | `PRIMARY KEY AUTO_INCREMENT` | Identitas unik catatan denda |
| `id_peminjaman` | `INT UNSIGNED` | `NOT NULL UNIQUE`, `FK → peminjaman(id_peminjaman) ON DELETE RESTRICT ON UPDATE CASCADE` | Satu denda per transaksi terlambat |
| `hari_terlambat` | `INT UNSIGNED` | `NOT NULL` | Jumlah hari keterlambatan |
| `jumlah_denda` | `DECIMAL(10,2)` | `NOT NULL` | Total nominal denda (Rp2.000 × hari terlambat) |
| `status_bayar` | `ENUM('belum_lunas','lunas')` | `NOT NULL DEFAULT 'belum_lunas'`, `INDEX (idx_denda_status)` | Status pelunasan denda |
| `tanggal_bayar` | `DATE` | `NULL` | Tanggal pelunasan (`NULL` bila belum lunas) |

---

## 5. Diagram Relasi Entitas (ERD — Mermaid)

Diagram visual beresolusi tinggi juga tersedia pada [erd.png](erd.png).

```mermaid
erDiagram
    penerbit {
        INT id_penerbit PK
        VARCHAR nama_penerbit
        VARCHAR kota
        VARCHAR email_kontak
    }

    buku {
        INT id_buku PK
        VARCHAR isbn UK
        VARCHAR judul
        VARCHAR penulis
        SMALLINT tahun_terbit
        INT stok
        INT id_penerbit FK
    }

    mahasiswa {
        VARCHAR nim PK
        VARCHAR nama_mhs
        VARCHAR program_studi
        VARCHAR email UK
        YEAR angkatan
    }

    peminjaman {
        INT id_peminjaman PK
        VARCHAR nim FK
        INT id_buku FK
        DATE tanggal_pinjam
        DATE tanggal_jatuh_tempo
        DATE tanggal_kembali
        ENUM status
    }

    denda {
        INT id_denda PK
        INT id_peminjaman FK, UK
        INT hari_terlambat
        DECIMAL jumlah_denda
        ENUM status_bayar
        DATE tanggal_bayar
    }

    penerbit ||--o{ buku : "menerbitkan (ON DELETE SET NULL)"
    mahasiswa ||--o{ peminjaman : "meminjam (ON DELETE RESTRICT)"
    buku ||--o{ peminjaman : "dipinjam_dalam (ON DELETE RESTRICT)"
    peminjaman ||--o| denda : "dikenakan (ON DELETE RESTRICT)"
```
