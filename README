# Asisten Pemkab Bandung

Portal layanan publik dengan chatbot AI dan fitur laporan kendala warga.

> Proyek prototipe untuk keperluan latihan, bukan website resmi Pemerintah Kabupaten Bandung.

## Fitur

**Warga**
- Chatbot informasi layanan publik (Groq API)
- Penilaian jawaban chatbot
- Laporan kendala beserta lampiran

**Admin**
- Login dan logout
- Ringkasan dashboard
- Detail, ubah status, dan hapus laporan
- Riwayat pertanyaan dan feedback

## Teknologi

PHP native (mysqli), MySQL, JavaScript, CSS.

## Cara Menjalankan

**Kebutuhan:** XAMPP (Apache, MySQL, PHP) dan API key dari Groq.

1. Salin folder proyek ke `C:\xampp\htdocs\asisten_pemkab`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, buat database `asisten_pemkab`, lalu impor `database.sql`.
4. Sesuaikan koneksi database di `config/database.php`.
5. Salin `config/groq.example.php` menjadi `config/groq.php`, lalu isi API key Anda.
6. Buka `http://localhost/asisten_pemkab/`.

## Membuat Akun Admin

1. Di terminal, buat hash password (ganti `PasswordAnda`):

   ```bash
   C:\xampp\php\php.exe -r "echo password_hash('PasswordAnda', PASSWORD_DEFAULT);"
   ```

2. Di phpMyAdmin, jalankan (tempel hasil hash tadi):

   ```sql
   INSERT INTO admin_users (username, password_hash)
   VALUES ('admin', 'TEMPEL_HASH_DI_SINI');
   ```

3. Login di `http://localhost/asisten_pemkab/admin/login.php`.

## Keamanan

- Jangan unggah `config/groq.php` atau API key ke repository.
- Jangan unggah lampiran dan data asli warga.
- Folder `uploads/` dilindungi `.htaccess` (memerlukan Apache).

## Catatan

Jawaban chatbot dibuat oleh AI dan bisa keliru. Pastikan kembali ke dinas terkait.