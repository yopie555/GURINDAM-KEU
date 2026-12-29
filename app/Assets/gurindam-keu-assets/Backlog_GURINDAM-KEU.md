# Backlog GURINDAM-KEU

Gerbang Utama Ringkasan & Informasi Data Anggaran Mandiri Keuangan — Kota Tanjungpinang.
Situs: https://gurindam-keu.ytcode.my.id
Sumber: smoke test 29 Desember 2026 sebagai superadmin (login aman; tombol login cepat dev tidak dipakai).
Tidak ada data yang disimpan, diubah, atau dihapus selama pengujian; formulir dibuka, validasi dicek, lalu dibatalkan. Logout terverifikasi kembali ke portal publik. Responsivitas HP dinilai dari struktur layout karena viewport browser pengujian tidak bisa diubah.

## Ringkasan

Aplikasi luas dan bisa dinavigasi ujung ke ujung tanpa crash atau tautan mati: portal publik, login, dashboard, dan 17 bagian sidebar semuanya terbuka. Belum siap produksi sampai login cepat dev dan kata sandi bawaan dimatikan, zona waktu dan skala data/grafik diperbaiki, dan celah pencarian/CRUD data master ditutup.

## Yang sudah bekerja

- Portal publik (/) cepat: kartu ringkasan (Total Belanja Rp352,84 M, Realisasi Rp143,93 M/40,79%, Target Pendapatan Rp2,77 T, Realisasi Rp2,26 T/81,60%), tren bulanan, Top-10 serapan OPD, tabel per OPD, daftar dokumen APBD; filter tahun 2026→2025 memuat ulang data.
- Login (/login): kartu bersih, label Email/Kata Sandi, validasi wajib isi memblokir submit kosong, masuk ke /admin/dashboard sebagai Super Admin.
- Dashboard: filter TA + OPD dan Refresh Analitik; filter TA 2025 memperbarui kartu/tabel (pagu Rp314,24 M, serapan 39,47%); kartu KPI, grafik tren, donut, Top-10, tabel 30 OPD tampil.
- 17 bagian sidebar terbuka tanpa halaman error: APBD & Anggaran (30 OPD, paginasi 1–3, modal Detail, formulir Input Draft), Pendapatan (40 baris), Belanja (240 baris), Pembiayaan (20 baris), Realisasi (30 baris + formulir Catat Realisasi), OPD (30 + formulir Tambah), Program & Kegiatan (hierarki, paginasi), Kode Rekening (paginasi 1–13), Tahun Anggaran (2024–2026 + formulir buat), Import & Validasi (riwayat batch FAILED/PARTIAL dengan pesan error), Analitik Lanjutan (kartu forecast + grafik + tabel), Laporan (filter jenis/tahun/OPD, tombol ekspor CSV/PDF ada), Publikasi Portal, Pengguna (12 pengguna + formulir Tambah), Role & Permission (5 role dengan chip izin), Audit Trail (filter aksi terverifikasi bekerja), Pengaturan.
- Validasi formulir: mengosongkan "Uraian" wajib di draft APBD memblokir submit; formulir berlabel dengan aksi Batal/Simpan.
- Penanda "DATA SIMULASI" konsisten di halaman publik dan internal — bagus untuk lingkungan data dummy.

## Sprint 0 — Keamanan dan kebenaran data (sebelum dipakai orang lain)

1. Matikan tombol "AKUN SIMULASI CEPAT (DEV ONLY)" di halaman login di luar dev. Saat ini siapa pun bisa masuk sebagai Super Admin, Admin BPKAD, Operator OPD, Auditor, atau Pimpinan tanpa kata sandi.
2. Hapus kata sandi bawaan yang terisi otomatis di formulir Tambah Pengguna.
3. Hapus nilai contoh yang tampak asli di formulir APBD/Realisasi (nominal Rp100.000.000, nomor SP2D, bulan) agar tidak tersimpan tidak sengaja.
4. Ganti kata sandi superadmin yang pernah dikirim lewat chat; ke depan gunakan kartu aman.
5. Perbaiki zona waktu +7 jam: portal menampilkan "Terbit 22.37 WIB" saat waktu sebenarnya 15.58 WIB; audit trail dan import sama. Offset WIB diterapkan dua kali. Tanggal Tahun Anggaran geser sehari (TA 2026 tampil 31 Des 2025–30 Des 2026), kemungkinan akar masalah yang sama.
6. Samakan skala data seed: target pendapatan Rp2,77 T berbanding pagu belanja Rp352,84 M (selisih 8.000x). Akibatnya batang grafik perbandingan analitik tidak terlihat, garis tren pendapatan datar sekitar 188 M/bulan padahal kartu mengklaim Rp2,26 T. Seed harus satu skala yang masuk akal untuk APBD kota.
7. Perbaiki sumbu grafik: bar Top-10 serapan memakai sumbu terpotong sehingga ±41% tampak seperti ±100%. Untuk portal transparansi, sumbu persen harus mulai dari 0.
8. Perbaiki legenda donut dashboard yang menimpa grafik dan terpotong di kanan.
9. Cegah kunci diri sendiri: sembunyikan/nonaktifkan tombol "Nonaktifkan" pada akun yang sedang login.
10. Bedakan izin Super Admin dari Admin BPKAD (saat ini identik), atau gabungkan rolenya secara sadar.

## Sprint 1 — Kelengkapan fungsional

1. Pencarian dan filter di semua daftar besar: Pendapatan, Belanja (240 baris, perlu kolom/filter OPD), Pembiayaan, Realisasi (filter OPD/bulan/status), OPD, Program, Kode Rekening, Pengguna. Tambahkan baris total dan paginasi Belanja/Realisasi seperti APBD.
2. CRUD yang masih hanya-baca: Pendapatan/Belanja/Pembiayaan (tambah/edit), Program (tambah/edit/lipat/cari), Kode Rekening (tambah/edit), Tahun Anggaran (edit/aktifkan/tutup), Role (buat/edit izin), Pengaturan (edit, bukan JSON mentah), Publikasi (pratinjau/detail/batal terbit/riwayat).
3. Pengguna: edit, reset kata sandi, pencarian.
4. Filter tahun portal publik konsisten: memilih 2025 harus mengubah subjudul dan daftar dokumen; dokumen APBD diberi tautan unduh/pratinjau.
5. Keadaan kosong di semua tabel: pesan "tidak ada data" (filter audit tanpa hasil saat ini menampilkan tabel kosong total), idealnya dengan ilustrasi Pak Gurindam.
6. Indikator loading/skeleton saat filter dashboard berubah; saat ini kartu/grafik tahun lama tampil ±2 detik tercampur nilai tabel baru.
7. Sidebar: "Pengaturan" di bawah lipatan tertutup footer "Portal Publik" yang sticky; sorotan item aktif salah (Role tersorot di halaman Pengaturan); klik navigasi kadang perlu dua kali.
8. Import: template unduhan, detail error per baris yang bisa diunduh, indikator progres. Tiga batch yang ada semuanya FAILED/PARTIAL dengan error generik (mis. duplicate key) — perbaiki ketidakcocokan template/seed agar jalur sukses bisa didemokan.
9. Laporan: verifikasi hasil ekspor CSV/PDF, tambahkan total, stylesheet cetak, dan cap waktu pembuatan.
10. Audit Trail: filter pengguna dan rentang tanggal, ringkasan yang bisa dibaca manusia, ekspor.

## Sprint 2 — Formulir dan lokalisasi

1. Ganti dropdown native 240 item (kode rekening, subkegiatan) dengan combobox yang bisa dicari.
2. Multi-select role pengguna menjadi checkbox dengan petunjuk.
3. Input nominal dengan pemisah ribuan dan format Rupiah saat mengetik.
4. Bulan bawaan Realisasi mengikuti bulan berjalan (saat pengujian terisi Maret).
5. Validasi inline berbahasa Indonesia, termasuk umpan balik kode duplikat.
6. Lokalkan nilai mentah: EXPENDITURE/RECEIPT, REVENUE/EXPENDITURE/FINANCING, LOGIN_SUCCESS, blob JSON di Audit dan Pengaturan, pesan validasi browser bahasa Inggris.
7. Satu format angka di semua halaman (saat ini campur Rp352,84 M, Rp352.839.000.000,00, dan 1230000000.00 di Laporan).
8. Urutan Pembiayaan diperbaiki dan ditambah total pembiayaan neto.
9. Bahasa menu konsisten Indonesia (Import, Role & Permission, Audit Trail diselaraskan).

## Sprint 3 — Desain dan identitas

1. Pakai ikon gerbang-grafik-buku dan maskot Pak Gurindam (paket aset sudah jadi: ikon 1024–32px, 4 pose transparan). Saat ini logo masih glyph bank generik biru dan maskot tidak muncul di mana pun.
2. Jadikan emerald warna aksi utama dan emas aksen hemat, navy untuk struktur; biru primer saat ini terasa SaaS generik, bukan identitas navy-emerald-emas.
3. Portal publik diberi blok hero bermerek (Pak Gurindam, tagline "Bijak Mengelola, Amanah Membangun Tanjungpinang") sebelum kartu KPI.
4. Naikkan ukuran dan kontras teks kecil 11–12px abu-abu (label grup sidebar, meta tabel, legenda grafik); nama OPD panjang diberi tooltip saat terpotong.
5. Status chip distandarkan di semua enum, bukan hanya FAILED/PARTIAL/AKTIF.
6. Toast konfirmasi setelah aksi simpan/ubah/hapus.
7. Halaman 404 bermerek dengan Pak Gurindam.

## Sprint 4 — Aksesibilitas dan responsivitas

1. Sidebar responsif dengan hamburger di HP; kartu KPI/grafik bertumpuk; tabel gulir horizontal dengan kolom pertama sticky. Layout saat ini sidebar tetap 240px + grid multi-kolom + tabel lebar akan meluber di HP.
2. Fokus keyboard terlihat jelas, aria-label pada aksi ikon saja (Rincian), skip-to-content.
3. Grafik diberi alternatif tabel data/deskripsi; status dan seri tidak hanya dibedakan warna.
4. Hindari wilayah gulir dalam tabel yang menjebak pengguna keyboard/screen reader.

## Catatan pengujian

- Ekspor CSV/PDF Laporan belum diunduh dalam pengujian ini untuk menghindari efek samping; verifikasi isinya pada sprint laporan.
- Responsivitas dinilai dari struktur layout, belum diuji langsung di viewport HP.
- Akun pengujian: superadmin; kata sandi tidak dicatat di dokumen ini.
