# Fakta penelitian — sumber yang diberikan pemilik proyek

> Catatan provenance: poin-poin di bawah adalah informasi yang diberikan untuk
> proyek ini dan belum diverifikasi secara independen oleh aplikasi. Cocokkan
> dengan dokumen, data lapangan, dan sumber resmi sebelum dimasukkan ke skripsi.

## Objek dan lokasi

- Nama perumahan: Perumahan Griya Putri Tattakang Permai 3.
- Pengembang: PT. Basrah Surya Pratama.
- Asosiasi yang disebut: APERSI.
- ID SiKumbang yang disebut: SGM0710032024T001.
- Lokasi yang disebut: Desa Parangbanoa, Kecamatan Pallangga, Kabupaten Gowa,
  Sulawesi Selatan.

## Informasi unit dan pembiayaan

- Tipe rumah subsidi: Tipe 36.
- Harga yang disebut: Rp 173.000.000.
- KPR FLPP disebut menggunakan bunga flat 5% dengan cicilan sekitar Rp 1,1 juta
  per bulan.
- Total unit: 348; status yang disebut: 314 terjual, 19 ready stock,
  10 proses bank, dan 5 booking.
- Disebut lebih dari 280 KK telah menghuni perumahan.

## Sistem informasi SIGPT

- Nama sistem: Sistem Informasi Griya Putri Tattakang (SIGPT).
- Teknologi yang disebut: Laravel, SQLite, Blade, Tailwind CSS, Lenis, dan GSAP.
- Terdapat tiga peran:
  - Pengunjung: kalkulator KPR dengan asumsi bunga 5% dan panduan KPR.
  - Warga: login menggunakan Nomor Blok, wajib mengganti sandi melalui
    `is_password_changed`, pengaduan dengan foto, dan kontak darurat.
  - Admin: pengelolaan administrasi serta Landing Page Editor.

## Pengujian

- Pengujian PHPUnit yang disebut mencakup 11 skenario dan 117 assertions.
- Hasil yang disebut: seluruh pengujian lulus (100%).
