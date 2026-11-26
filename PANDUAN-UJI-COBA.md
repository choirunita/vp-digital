# Panduan Uji Coba VP Digital PCS

Gunakan dua jendela browser berbeda (atau satu jendela biasa dan satu jendela penyamaran/incognito) agar bisa masuk sebagai dua peran sekaligus. Setiap akun bisa dibuka dari HP.

## Data contoh yang sudah tersedia

| VP | Status awal | Untuk diuji oleh |
|---|---|---|
| Draft #4 · PT Awan Jingga Barokah · Rp245.600.000 | Draft, belum berlampiran | Maker |
| VP/…/0003 · Uang makan on call · 12 penerima (massal) | Menunggu Checker | Checker |
| VP/…/0002 · Saku Anglu dan Angdal · Rp79.000.000 | Menunggu Approver 1 | Approver 1 |
| VP/…/0001 · PT Asuransi Intra Asia · Rp36.450.000 | Disetujui, siap cetak | Sesdir |
| Rekening CV Contoh Teknik Mandiri | Menunggu persetujuan | Checker |

Semua nama, nominal, dan nomor rekening di atas adalah **data contoh**.

## Skenario uji (centang bila sesuai)

### A. Registrasi rekening
- [ ] **A1** Masuk sebagai `maker`, buka **Rekening penerima → + Daftarkan rekening**, lalu isi dan simpan. Status rekening harus *Menunggu persetujuan Checker*.
- [ ] **A2** Masuk sebagai `checker`, buka **Rekening penerima**. Setujui rekening tadi dan tolak *CV Contoh Teknik Mandiri* dengan catatan.
- [ ] **A3** Sebagai `maker`, buka rekening yang aktif lalu **Ajukan perubahan** (misalnya ganti bank). Pastikan data lama tetap berlaku sampai Checker menyetujui.

### B. VP non massal sampai siap cetak
- [ ] **B1** `maker`: buka **Draft #4** di Beranda, lampirkan satu PDF, lalu klik **Ajukan ke Checker**. Nomor `VP/TAHUN/BULAN/0004` harus terbit.
- [ ] **B2** `maker`: coba ubah VP yang sudah diajukan. Sistem harus menolak karena VP terkunci.
- [ ] **B3** `checker`: buka **Pemeriksaan VP**, buka VP tadi, lalu klik **Kembalikan** tanpa catatan. Sistem harus menolak. Isi catatan, lalu kembalikan.
- [ ] **B4** `maker`: catatan Checker harus tampil. Ubah nominal, lalu **Ajukan ulang**. Nomor harus tetap sama dan revisi menjadi 2.
- [ ] **B5** `checker`: klik **Setujui & teruskan ke Approver 1**.
- [ ] **B6** `approver1`: buka **Persetujuan VP**, centang dua VP, lalu klik **Setujui VP terpilih**. Total terpilih harus muncul sebelum Anda menyetujui.
- [ ] **B7** `approver1`: buka VP yang baru disetujui, lalu **Unduh PDF bertanda tangan**. PDF harus memuat pindaian tanda tangan Maker, Checker, dan Approver 1, kolom tanda tangan basah Direktur Utama, serta QR.
- [ ] **B8** Pindai QR di PDF dengan HP. Halaman verifikasi harus menyatakan *isinya cocok*. Agar QR bisa dibuka dari HP, isi `APP_URL` dengan alamat server yang bisa dijangkau HP.

### C. VP massal dengan unggah CSV/Excel
- [ ] **C1** `maker`: di Beranda klik **+ VP massal**, lalu klik **Unduh template CSV**. Isi 3–5 baris, dengan minimal satu rekening baru yang belum terdaftar.
- [ ] **C2** Unggah berkas tersebut. Rekening baru harus otomatis berstatus *Menunggu Checker*, dan VP belum bisa diajukan.
- [ ] **C3** `checker`: setujui rekening baru. `maker`: ajukan VP massal tersebut.
- [ ] **C2a** Ubah berkas: pada baris rekening yang sudah terdaftar, ganti nama atau atas nama, lalu unggah. Berkas harus ditolak dengan daftar baris yang tidak sesuai, dan tidak ada baris yang masuk.
- [ ] **C2b** Pada isian manual, ketik sebagian nama, bank, atau nomor rekening di kotak cari. Daftar rekening harus tersaring.
- [ ] **C4** `checker` dan `approver1`: daftar persetujuan harus menampilkan total VP massal, dan rincian penerima bisa dibuka langsung di daftar lewat "lihat rincian". `checker` coba **Setujui** per baris dan centang beberapa VP lalu **Setujui & teruskan VP terpilih**.

- [ ] **C5** `checker` atau `approver1`: buka VP, lalu klik **Pratinjau** pada lampiran PDF. Isi lampiran harus tampil di halaman tanpa diunduh. Di HP, gunakan **Buka di tab baru** bila pratinjau tidak tampil.

### D. Approver 1 dari HP
- [ ] **D1** Buka alamat aplikasi di HP, masuk sebagai `approver1`, lalu setujui satu VP. Tampilan harus terbaca tanpa perlu menggeser ke samping.

### E. Sesdir dan Approver 2
- [ ] **E1** `sesdir`: buka **Cetak VP**. Hanya VP yang sudah disetujui Approver 1 yang tampil. Klik **Cetak PDF** pada satu VP, atau centang beberapa VP lalu klik **Cetak VP terpilih**. PDF harus berisi VP bertanda tangan pindaian, tanpa halaman rekap.
- [ ] **E2** `sesdir`: centang VP lalu klik **Tandai sudah dicetak**. Status harus menjadi *Dicetak*, menunggu Direktur Utama.
- [ ] **E3** `approver2`: Beranda harus menampilkan VP yang menunggu tanda tangan basah (hanya bisa dilihat).
- [ ] **E4** `sesdir` (opsional): centang VP lalu klik **Tandai sudah ditandatangani Direktur Utama**. Status harus menjadi *Selesai*.

### F. Tracking, audit, dan admin
- [ ] **F1** `checker` atau `approver1`: buka **Daftar & tracking VP**, lalu buka satu VP. Tahapan dan riwayat (siapa, kapan, catatan) harus lengkap.
- [ ] **F2** `approver1`: buka **Jejak audit**. Semua login dan aksi tercatat dengan waktu WIB.
- [ ] **F3** `admin`: **Pengguna & peran → Tambah pengguna**. Kata sandi sementara muncul satu kali. Masuk dengan akun baru, dan sistem harus memaksa penggantian kata sandi.
- [ ] **F4** `maker`, `checker`, `approver1`: buka **Profil saya**, unggah pindaian tanda tangan Anda sendiri (PNG), lalu setujui VP baru. Tanda tangan baru harus tampil di PDF.
- [ ] **F5** `guest`: semua halaman hanya bisa dilihat, nomor rekening disamarkan, dan tidak ada tombol aksi.
- [ ] **F6** Masuk dengan kata sandi salah 5 kali berturut-turut. Akun harus terkunci sementara selama 10 menit, dan percobaan tercatat di jejak audit.
- [ ] **F7** `admin`: **Pengguna & peran → Reset sandi** untuk satu akun, lalu masuk dengan sandi sementara. Sandi harus wajib diganti, dan reset tercatat di jejak audit.

## Mengulang dari awal
Tim TI dapat menjalankan `php artisan vp:reset-demo --ya` di server uji untuk menghapus semua data dan mengisi ulang data contoh.

## Lembar uji
Skenario yang sama tersedia sebagai lembar kerja *Matriks & Uji VP Digital* (sheet UAT) dengan kolom status, penguji, tanggal, dan catatan.

## Catat temuan
Untuk setiap temuan, catat nomor skenario, akun yang dipakai, apa yang terjadi, dan apa yang diharapkan. Sertakan tangkapan layar bila ada.
