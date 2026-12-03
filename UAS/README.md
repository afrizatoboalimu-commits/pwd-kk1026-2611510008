pada UAS saya melakukan :

1. menyalin artefak UTS untuk di jadikan basline pada UAS
2. melakukan pengujian Artefak UTS apakah masih berjalan dengan baik tanpa eror
3. menembahkan file koneksi.php yang berfungsi sebagai Koneksi basis data MySQLi ke db_pwd_2611510008.
4. membuat file fungsi.php yang berfungis sebagai Fungsi bantu sanitasi keluaran HTML.
5. menguji web setelah kedua file baru di tambahkan, memastikan tidak ada eror
6. menghapus indexget.php karena sudah tidak diperlukan
7. menguji web tetap aman setelah indexget.php dihapus
8. membuat tabel baru "tbl_seminar_2611510008" pada database db_pwd_261151008
   dengan format :

- `id` (`INT UNSIGNED`, Primary Key, `AUTO_INCREMENT`)
- `nama_peserta` (`VARCHAR(50)`)
- `nim_peserta` (`VARCHAR(12)`)
- `prodi_peserta` (`ENUM('SI', 'TI')`)
- `pilihan_seminar` (`VARCHAR(50)`)
- `alasan_seminar` (`TEXT`)

9. menambahakan pengelolaan data (CRUD) pada index.php dengan menggunakan metode POST untuk CREATE, SELECT untuk READ, ?edit_seminar=ID untuk UPDATE dan POST (bukan link GET biasa) untuk DELETE.
10. menambahkan validasi ganda agar saat form seminar diisi semua di cek dan tervalidasi pakah sudah benar mengisi nya atau belum.
11. menerapkan pola PRG (Post-Redirect-Get)
12. menambahkan Flash Message & Old Data menggunakan SESSION untuk menampilkan notifikasi berhasil/gagal sekali muncul, serta menjaga isian form tidak hilang saat terjadi kesalahan input atau saat sedang mengedit data.
13. menguji web setelah beberapa fitur dan metode ditambahkan dan hasilnya sesuai. data yang diisi melalui form masuk ke table didatabase yang dibuat, fitur ubah dan hapus berjalan dengan baik, pola PRG berjalan, dan flash messege muncul serta validasi muncul saat terjadi kesalahan.
14. memperbarui style CSS pada form seminar teknologi dan tetap memperthankan style yang ada sebelumnya.
15. melakukan pengujian terhadap keseluruhan fitur, tetap mempertahankan fitur yang lama dan fitur baru berajalan dengan baik.
16. terjadi eror karena saya lupa maenghapus kode created_at FROM yang tidak ada dalam database.
17. memperbaiki eror dengan mengahpus kode created_at pada baris 249 pada index.html
