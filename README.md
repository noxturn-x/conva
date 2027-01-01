```text
          +------------------------------------------------------------------------+
          |   ██████╗ ██████╗ ███╗   ██╗██╗   ██╗ █████╗     by Noxturnity         |
          |  ██╔════╝██╔═══██╗████╗  ██║██║   ██║██╔══██╗    Local Media Vault     |
          |  ██║     ██║   ██║██  ██╗██║██║   ██║███████║    PHP • JSON • Offline  |
          |  ██║     ██║   ██║██╔════██╗╚██╗ ██╔╝██╔══██║                          |
          |  ╚██████╗╚██████╔╝██║    ██║ ╚████╔╝ ██║  ██║                          |
          |   ╚═════╝ ╚═════╝ ╚═╝    ╚═╝  ╚═══╝  ╚═╝  ╚═╝                          |
          +------------------------------------------------------------------------+
```

# ConVa by Noxturnity

[![PHP](https://img.shields.io/badge/PHP-Built--in%20Server-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Storage](https://img.shields.io/badge/Storage-JSON%20Local-2EA44F?logo=json&logoColor=white)](#penyimpanan-metadata-berbasis-json)
[![Mode](https://img.shields.io/badge/Mode-100%25%20Offline-0A0A0A)](#fitur-utama)
[![Platform](https://img.shields.io/badge/Platform-Windows%20(.bat)-0078D6?logo=windows&logoColor=white)](#cara-pakai)
[![GitHub Issues](https://img.shields.io/github/issues/Noxturnity/ConVa)](https://github.com/noxturn-x/ConVa/issues)
[![License](https://img.shields.io/github/license/noxturn-x/ConVa)](https://github.com/Noxturnity/ConVa/blob/main/LICENSE)

**ConVa by Noxturnity** adalah aplikasi galeri foto dan video lokal berbasis browser yang berjalan langsung di perangkat Anda menggunakan PHP. Aplikasi ini memindai media di folder `storage`, merapikannya ke kategori yang sesuai, serta menyimpan metadata seperti judul, tag, status tersembunyi, dan thumbnail ke `storage/db.json` tanpa perlu database eksternal atau koneksi internet.

## Fitur Utama

- **Galeri Lokal Foto & Video Secara Instan:** Menampilkan koleksi foto dan video langsung dari browser melalui server lokal tanpa database terpisah atau layanan cloud. Pengguna bisa mencari berkas dengan mudah dan cepat dibanding file explorer bawaan.
- **Sinkronisasi & Pengelompokan Media Otomatis:** Memindai folder `storage`, `storage/Videos`, dan `storage/Photos` untuk mendeteksi berkas foto (`jpg`, `jpeg`, `png`, `webp`, `gif`, `bmp`, `avif`) serta video (`mp4`, `webm`, `mov`, `mkv`, `m4v`, `ogv`, `avi`) dan menyimpannya ke `storage/db.json`.
- **Penyimpanan Metadata Berbasis JSON:** Mencatat informasi tiap item seperti `id`, jenis media (`photo` atau `video`), nama berkas, `path`, ukuran, waktu tambah/perbarui, serta mempertahankan data saat sinkronisasi ulang.
- **Pengeditan Judul, Tag, & Status Tersembunyi:** Memungkinkan pembaruan judul, normalisasi daftar tag (huruf kecil, tanda hubung, bebas duplikat), serta menyembunyikan atau menampilkan kembali item (`hidden`).
- **Pembuatan & Penyimpanan Thumbnail:** Menerima data gambar base64 untuk disimpan otomatis sebagai berkas thumbnail di `storage/thumbnails/` dan menautkannya ke data media. Bisa mengganti langsung thumbnail di folder thumbnail.
- **Start Lokal Sekali Klik (`.bat`):** Menyiapkan struktur folder `storage` (`Videos`, `Photos`, `thumbnails`, `db.json`), menjalankan built-in PHP web server (`php -S`), dan membuka halaman web secara otomatis.

## Cara Pakai

1. Pindahkan semua media foto dan video yang ingin disimpan dan dikelola ke folder `storage`.
2. Double-click file `.bat`. (*Pilih Portable jika tidak pernah memasang PHP*).
3. Tunggu sampai browser terbuka.
4. Klik **Sinkron Media** untuk membaca, dan media otomatis masuk ke folder sesuai dengan jenisnya.
5. Media sudah siap untuk dikelola dan dinikmati: masukkan tag, edit judul, atur media tersembunyi, dan lainnya.

---

```text
+------------------------------------------------------------------------+
|  ConVa by Noxturnity  •  100% Lokal  •  Tanpa Database Eksternal       |
|  Terima kasih telah menggunakan ConVa.                                 |
+------------------------------------------------------------------------+
```
