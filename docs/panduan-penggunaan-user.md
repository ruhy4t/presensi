# Panduan Penggunaan E-Presensi — Role User

Panduan ini ditujukan untuk **operator dengan akun role `user`**. Contoh pada diagram menggunakan data fiktif. Jangan membagikan kata sandi atau token peserta kepada pihak yang tidak berwenang.

## Daftar isi

1. [Masuk ke aplikasi](#1-masuk-ke-aplikasi)
2. [Mengenal dashboard](#2-mengenal-dashboard)
3. [Membuat kegiatan](#3-membuat-kegiatan)
4. [Membagikan tautan dan QR](#4-membagikan-tautan-dan-qr)
5. [Alur peserta mengisi biodata dan konfirmasi hadir](#5-alur-peserta-mengisi-biodata-dan-konfirmasi-hadir)
6. [Mengelola peserta dan token](#6-mengelola-peserta-dan-token)
7. [Melihat dan mengunduh laporan](#7-melihat-dan-mengunduh-laporan)
8. [Melihat riwayat peserta](#8-melihat-riwayat-peserta)
9. [Mengubah status dan mengakhiri sesi](#9-mengubah-status-dan-mengakhiri-sesi)
10. [Fitur tambahan](#10-fitur-tambahan)
11. [Pemecahan masalah](#11-pemecahan-masalah)

## 1. Masuk ke aplikasi

1. Buka alamat aplikasi yang diberikan administrator, lalu pilih **Login Admin** atau buka halaman `/login`.
2. Masukkan **username** dan **password** akun role `user` yang diberikan administrator.
3. Tekan **Masuk Aplikasi**. Jika kredensial benar, aplikasi membuka dashboard.

![Halaman login E-Presensi](./images/login.png)

> Jangan gunakan atau membagikan akun orang lain. Jika akun belum aktif atau lupa kata sandi, hubungi administrator aplikasi.

## 2. Mengenal dashboard

Role `user` dapat mengelola kegiatan yang dibuat oleh akunnya sendiri. Menu **Kelola User** hanya tersedia untuk administrator; menu yang umumnya tersedia untuk user adalah **Dashboard**, **Laporan**, **Riwayat Peserta**, dan **Logout**.

![Ilustrasi dashboard role user dengan data contoh](./images/dashboard-user.svg)

- **Total Kegiatan, Aktif, Non-Aktif, Diarsipkan**: ringkasan sekaligus filter cepat. Klik kartu status untuk menyaring daftar.
- **Cari kegiatan**: mencari kegiatan berdasarkan nama.
- **Tambah**: membuka formulir kegiatan baru.
- **Menu titik tiga pada kartu kegiatan**: memuat tindakan seperti edit, ubah status, tampilkan/cetak QR, membuka **Peserta & Token**, mencetak laporan, dan ekspor.
- **Kartu kegiatan**: menampilkan jadwal, status, jumlah presensi, registrasi, peserta hadir, dan peserta yang belum konfirmasi.

Dashboard hanya menampilkan kegiatan yang dapat diakses oleh akun Anda. Jika daftar kosong, gunakan **Tambah** untuk membuat kegiatan.

## 3. Membuat kegiatan

1. Dari dashboard, tekan **Tambah**.
2. Isi informasi kegiatan. Tanda `*` menunjukkan isian wajib sesuai pilihan formulir.
3. Atur fitur opsional bila diperlukan.
4. Periksa kembali tanggal, nomor surat, jadwal, dan pengaturan lokasi/gelombang sebelum menyimpan.
5. Tekan tombol simpan pada bagian bawah formulir. Pesan berhasil atau alasan gagal akan ditampilkan di dashboard.

![Ilustrasi formulir tambah kegiatan](./images/form-kegiatan.svg)

| Isian | Cara mengisi |
|---|---|
| Nama Kegiatan | Masukkan nama yang mudah dikenali peserta. |
| Jenis Kegiatan | Pilih **Daring** atau **Luring**. |
| Perlu Biodata | Pilih **Ya** jika peserta wajib mengisi biodata lengkap saat reservasi; pilih **Tidak** agar peserta mengisi data dasar reservasi saja. Pengaturan ini ditentukan operator, bukan peserta. |
| Perlu Reservasi | Pilih **Ya** jika peserta wajib reservasi terlebih dahulu dan tentukan batas akhir reservasi. Pilih **Tidak** agar peserta langsung mengisi kehadiran tanpa token. |
| Nomor Surat Undangan | Wajib diisi jika **Perlu Biodata** bernilai **Ya**. Berikan nomor yang benar kepada peserta karena akan dipakai saat konfirmasi. |
| Tanggal Mulai / Selesai | Isi tanggal kegiatan. Tanggal selesai opsional untuk kegiatan lebih dari satu hari. Untuk kegiatan satu hari, cukup isi tanggal mulai. |
| Jam Pelaksanaan | Isi rentang waktu yang mudah dipahami, misalnya `08:00–12:00 WIB`. |
| Batas Akhir Reservasi | Wajib diisi jika **Perlu Reservasi** bernilai **Ya**. Nilai default adalah 90 menit sebelum kegiatan, tetapi admin dapat mengubahnya selama tidak melewati jam mulai kegiatan. |
| Tempat Pelaksanaan | Isi lokasi kegiatan atau keterangan pertemuan daring. |
| Radius lokasi | Opsional. Aktifkan hanya jika peserta harus melakukan presensi di sekitar lokasi tertentu. Isi koordinat dan radius dalam meter. Rentang radius yang diterima adalah 10–5.000 meter. |
| Gelombang | Opsional dan hanya untuk kegiatan yang menggunakan biodata. Atur nama gelombang, tanggal, jam kegiatan, jendela waktu presensi, dan kuota bila diperlukan. |

### Catatan jadwal dan fitur lokasi

- Jam pelaksanaan kegiatan berbeda dari **waktu buka/tutup presensi** pada setiap gelombang. Pastikan jendela presensi sudah benar agar peserta tidak mencoba konfirmasi di luar waktu.
- Jika radius diaktifkan, gunakan lokasi perangkat yang benar atau koordinat tempat kegiatan. Fitur lokasi browser memerlukan izin lokasi dan situs **HTTPS**. Peserta juga perlu mengizinkan lokasi saat konfirmasi.
- Jadwal kegiatan tanpa gelombang mengikuti tanggal mulai dan selesai. Sistem mengelola status otomatis berdasarkan jadwal, kecuali statusnya diubah secara manual.

## 4. Membagikan tautan dan QR

1. Temukan kartu kegiatan pada dashboard.
2. Buka menu **titik tiga**.
3. Pilih **Tampilkan QR Code** untuk melihat QR dan tautan presensi.
4. Bagikan tautan melalui kanal resmi atau pilih **Cetak QR / PDF** untuk membuat poster.
5. Minta peserta memastikan nama dan jadwal kegiatan pada halaman yang terbuka sudah benar.

Tautan/QR dapat digunakan peserta tanpa login operator. Untuk kegiatan yang perlu biodata, kirim juga nomor surat undangan yang tepat. Jangan menyebarkan token peserta secara terbuka.

![Tampilan aktual beranda publik saat belum ada kegiatan aktif](./images/home.png)

> Screenshot beranda di atas diambil dari database lokal yang sedang tidak memiliki kegiatan aktif. Setelah kegiatan aktif dibuat, kartu kegiatan akan tampil pada halaman tersebut.

## 5. Alur reservasi dan konfirmasi kehadiran peserta

![Diagram alur peserta dari tautan kegiatan sampai konfirmasi kehadiran](./images/alur-peserta.svg)

Alur peserta mengikuti pilihan **Perlu Reservasi**:

- **Ya:** peserta reservasi terlebih dahulu, menerima token, lalu mengonfirmasi kehadiran pada jadwal presensi.
- **Tidak:** peserta tidak menerima token dan langsung mengisi kehadiran saat jendela kehadiran dibuka.

### Jika kegiatan memerlukan biodata

1. Peserta membuka tautan/QR dan mengisi biodata lengkap sesuai pengaturan operator. NIK yang pernah digunakan dapat membantu mengisi data sebelumnya; peserta tetap perlu memeriksa dan memperbarui data yang berubah.
2. Jika reservasi diperlukan, biodata tersimpan sebagai registrasi dan sistem memberikan token. Peserta menyimpan token tersebut.
3. Jika reservasi tidak diperlukan, peserta langsung melanjutkan ke formulir kehadiran saat jendela presensi dibuka.
4. Pemilik token dapat mengonfirmasi kehadiran pada jadwal presensi. Sebelum konfirmasi, peserta menekan **Cek Reservasi** dan memeriksa data serta nomor surat undangan.
5. Hanya konfirmasi yang lolos pemeriksaan jadwal dan radius yang mencatat peserta sebagai hadir. Jika radius lokasi aktif, izinkan akses lokasi dan lakukan konfirmasi dari area yang memenuhi radius.

Jika kegiatan memiliki gelombang, peserta memilih gelombang sesuai undangan saat mengisi biodata. Perhatikan tanggal, jam, serta jendela presensi yang tertera.

### Jika kegiatan tidak memerlukan biodata tetapi memerlukan reservasi

Sejak kegiatan disimpan, peserta dapat mengisi nama, instansi, jabatan, dan nomor HP, menyatakan bersedia hadir, lalu membubuhkan tanda tangan untuk reservasi. Sistem menampilkan batas terakhir reservasi beserta hitung mundur dan memberikan token; reservasi belum dihitung sebagai hadir. Reservasi ditutup saat jadwal presensi kegiatan dibuka (90 menit sebelum kegiatan), sementara pemilik token dapat mengonfirmasi kehadiran. Sebelum konfirmasi, peserta memasukkan token dan nomor surat undangan, kemudian menekan **Cek Reservasi** untuk memeriksa nama, jabatan, unit kerja, nomor HP, serta nomor surat. Tombol konfirmasi hanya aktif setelah data hasil pemeriksaan cocok. Jika token atau nomor surat diubah setelah pemeriksaan, hasil lama otomatis dibersihkan dan peserta harus menekan **Cek Reservasi** lagi. Mulai 90 menit sebelum kegiatan, peserta yang belum reservasi dapat mengisi formulir kehadiran langsung di lokasi. Sistem mencatat kehadiran aktual setelah pemeriksaan jadwal dan radius.

### Jika kegiatan tidak memerlukan reservasi

Peserta tidak perlu mengambil token. Pada jendela kehadiran yang ditentukan, peserta langsung mengisi biodata atau data dasar sesuai pengaturan **Perlu Biodata**, lalu mengonfirmasi kehadiran di lokasi. Sistem tetap memeriksa jadwal dan radius.

## 6. Mengelola peserta dan token

1. Pada kartu kegiatan, buka menu titik tiga lalu pilih **Peserta & Token**.
2. Gunakan pencarian atau filter status untuk menemukan reservasi. Halaman ini juga menampilkan ringkasan total reservasi, hadir, belum hadir, dan dibatalkan.
3. Lihat token pada kolom **Token**. Sampaikan token hanya kepada peserta yang bersangkutan melalui kanal yang sesuai.
4. Pilih **Kelola** pada baris peserta untuk mencetak biodata atau, jika diperlukan, melakukan tindakan yang tersedia.

Tindakan yang tersedia dapat mencakup:

- **Pindahkan Gelombang** untuk peserta yang belum hadir pada kegiatan bergelombang. Pilih gelombang tujuan yang masih sesuai kuota dan isi alasan.
- **Konfirmasi Manual** jika kehadiran sudah diverifikasi tetapi peserta tidak dapat menyelesaikan konfirmasi mandiri. Tindakan ini tidak memakai pemeriksaan waktu/radius, sehingga gunakan hanya setelah verifikasi.
- **Batalkan Kehadiran** jika catatan hadir perlu dibatalkan. Pembatalan memerlukan alasan dan tetap tercatat dalam riwayat.

Alasan tindakan harus berisi minimal 5 karakter. Periksa nama, status, dan gelombang sebelum menyimpan perubahan.

## 7. Melihat dan mengunduh laporan

1. Buka menu **Laporan** pada sidebar.
2. Cari kegiatan atau gunakan filter status dan rentang tanggal, lalu tekan **Terapkan Filter**.
3. Pada baris kegiatan, pilih tindakan yang diperlukan:
   - **Peserta & Token** untuk kembali ke daftar peserta.
   - **Cetak / Download PDF** untuk membuka daftar hadir yang siap dicetak.
   - **Export Excel** atau **Export CSV** untuk mengunduh data.
4. Tinjau hasil sebelum dibagikan atau dicetak, terutama bila memuat informasi peserta.

## 8. Melihat riwayat peserta

1. Buka menu **Riwayat Peserta**.
2. Cari peserta berdasarkan nama, NIK, NIP, unit kerja, atau nama kegiatan; gunakan filter status bila diperlukan.
3. Pilih **Lihat di kegiatan** untuk membuka data peserta di kegiatan terkait.
4. Gunakan halaman berikutnya untuk melihat hasil lain.

Sebagian nomor identitas ditampilkan tersamarkan pada daftar untuk membantu menjaga privasi.

## 9. Mengubah status dan mengakhiri sesi

- Dari menu titik tiga pada kartu kegiatan, gunakan **Aktifkan** atau **Non-Aktifkan** sesuai kebutuhan.
- **Arsipkan** kegiatan yang sudah selesai agar statusnya jelas. Selama berstatus diarsipkan, tautan presensinya tidak dibuka untuk peserta.
- Penghapusan dibatasi jika kegiatan sudah memiliki data peserta. Arsipkan kegiatan sebagai pilihan yang lebih aman bila hanya ingin menutupnya.
- Setelah selesai bekerja, pilih **Logout** di bagian bawah sidebar dan tutup browser jika menggunakan perangkat bersama.

## 10. Fitur tambahan

- **Jadwal beberapa hari**: isi tanggal mulai dan selesai.
- **Gelombang**: jadwal dan kuota presensi dapat dibedakan per kelompok peserta.
- **Pembatasan radius**: validasi jarak dilakukan saat presensi; koordinat, akurasi, dan jarak dapat menjadi informasi pendukung pada catatan hadir.
- **Pencarian dan filter**: tersedia pada dashboard, daftar peserta, laporan, dan riwayat peserta.
- **Cetak PDF dan ekspor**: tersedia untuk QR, biodata, daftar hadir, serta laporan kegiatan sesuai tindakan pada halaman.
- **Koreksi kehadiran**: perubahan manual disertai alasan dan disimpan pada riwayat koreksi.

## 11. Pemecahan masalah

| Kendala | Yang dapat dilakukan |
|---|---|
| Login ditolak | Periksa username/password, pastikan Caps Lock sesuai, lalu hubungi administrator jika akun nonaktif atau terkunci sementara. |
| Kegiatan tidak terlihat | Pastikan Anda login dengan akun pembuat kegiatan. Role user hanya mengelola kegiatannya sendiri. Periksa juga filter status dan kata pencarian. |
| Peserta tidak menemukan kegiatan | Pastikan tautan/QR benar dan kegiatan tidak diarsipkan atau ditutup secara manual. |
| Token atau nomor surat tidak cocok | Cocokkan dengan data di halaman **Peserta & Token** dan formulir kegiatan. Jangan memasukkan spasi tambahan. |
| Tombol konfirmasi belum aktif | Periksa tanggal/jam kegiatan dan jendela presensi gelombang. Konfirmasi dapat dibatasi sampai waktu yang ditentukan. |
| Lokasi ditolak atau di luar radius | Aktifkan GPS, izinkan lokasi untuk browser, gunakan koneksi HTTPS, dan lakukan konfirmasi di area kegiatan. |
| Biodata lama terisi | Periksa kembali seluruh isian; perbarui data bila sudah berubah sebelum mengirim reservasi. |
| Data peserta salah | Jangan menghapus atau mengubah data tanpa verifikasi. Hubungi administrator bila koreksi berada di luar tindakan yang tersedia. |

### Privasi dan keamanan operasional

- Jaga kerahasiaan password akun operator dan token peserta.
- Bagikan tautan serta nomor undangan melalui kanal resmi.
- Jangan mengirim daftar peserta, NIK, alamat, atau nomor HP ke grup publik.
- Logout setelah selesai, terutama pada komputer bersama.

---

**Catatan gambar:** tangkapan layar login dan beranda berasal dari aplikasi lokal tanpa kredensial atau data peserta. Diagram dashboard/formulir/alur peserta adalah ilustrasi berlabel dengan data contoh, bukan tangkapan layar database produksi.
