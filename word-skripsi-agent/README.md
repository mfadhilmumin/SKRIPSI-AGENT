# Word AI Agent Skripsi

Add-in Microsoft Word untuk menyusun draf BAB I–BAB III dengan sumber proyek,
kutipan pedoman yang benar-benar diekstrak dari PDF, dan hasil pencarian artikel
dari OpenAlex/Crossref. Fakta pada `data_referensi/fakta_penelitian.md` adalah
data yang diberikan pemilik proyek; keberadaannya di file tersebut bukan bukti
verifikasi independen.

## Prasyarat Windows

- Windows 10/11 dan Microsoft Word desktop (Microsoft 365 atau Word yang
  mendukung Office Add-ins dan WordApi 1.5 atau lebih baru).
- Python 3.10+ dan Node.js 20+.
- API key Google Gemini Developer API untuk pembuatan teks. Model default
  `gemini-3.5-flash-lite`; pencarian jurnal tetap dapat dipakai tanpa API key LLM.

## 1. Siapkan sumber kebenaran

Letakkan PDF pedoman kampus yang asli di
`data_referensi/pedoman_skripsi.pdf`, menggantikan instruksi placeholder.
Backend tidak mengarang aturan ketika PDF tidak ada atau tidak berisi teks yang
bisa diekstrak. PDF hasil scan perlu OCR terlebih dahulu.

Periksa dan koreksi `data_referensi/fakta_penelitian.md` sebelum digunakan.
Backend hanya dapat membatasi jawaban pada sumber yang diberikan; ia tidak dapat
membuktikan bahwa isi sumber tersebut benar.

## 2. Jalankan backend

Buka PowerShell pada folder `word-skripsi-agent`:

```powershell
cd backend
py -3 -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install -r requirements.txt
Copy-Item .env.example .env
notepad .env
uvicorn main:app --reload --host 127.0.0.1 --port 8000
```

Isi `GEMINI_API_KEY` di `.env` bila ingin mengaktifkan generasi. Model dapat
diubah dengan `GEMINI_MODEL` (default `gemini-3.5-flash-lite`). Jangan commit file
`.env`. Backend menggunakan keluaran JSON terstruktur dengan schema yang
divalidasi Pydantic. Endpoint dokumentasi lokal tersedia di
`http://127.0.0.1:8000/docs`.

Nilai lama `GEMINI_MODEL=gemini-2.5-flash` otomatis dinormalisasi ke model
default agar konfigurasi `.env` sebelumnya tidak memicu 404 berulang. Nilai
model lain tetap digunakan sesuai konfigurasi akun Anda.

## 3. Jalankan Word Add-in dengan HTTPS

Buka PowerShell kedua di `word-skripsi-agent`:

```powershell
cd word-addin
npm install
npm run dev
```

Pasang sertifikat pengembangan Office untuk pengguna Windows saat ini, lalu
verifikasi sebelum menjalankan Vite:

```powershell
npm exec -- office-addin-dev-certs install
npm exec -- office-addin-dev-certs verify
npm run dev
```

Jalankan sertifikat ini dalam akun Windows yang sama dengan Word. Jangan
menonaktifkan validasi TLS. URL task pane adalah
`https://localhost:5173/`.

## 4. Sideload ke Microsoft Word Windows

1. Pastikan backend dan Vite sedang berjalan.
2. Salin `word-addin/manifest.xml` ke folder katalog add-in pribadi:
   `%LOCALAPPDATA%\Microsoft\Office\16.0\Wef\`.
   Buat folder `Wef` jika belum ada.
3. Tutup dan buka kembali Word. Dari **Insert > Add-ins > My Add-ins** pilih
   **Word Skripsi Agent**. Bila tidak muncul, periksa kembali folder manifest,
   kepercayaan sertifikat `localhost`, dan log Vite.

Alternatif organisasi adalah menerapkan manifest melalui Integrated Apps/
Centralized Deployment Microsoft 365. Nama menu dapat berbeda antarversi Word.

## Mulai otomatis

Dari PowerShell pada folder proyek, jalankan:

```powershell
Set-ExecutionPolicy -Scope Process Bypass
.\start_agent.ps1
```

Skrip menyiapkan `.venv`, dependensi Python/Node, sertifikat lokal tepercaya
melalui `office-addin-dev-certs`, menjalankan backend dan HTTPS Vite, lalu
mencoba sideload ke Word desktop. Sertifikat dipasang untuk pengguna Windows
saat ini, tidak mematikan pemeriksaan TLS. Sebelum membuka Word, skrip
mengirim prompt uji ke `/chat` dan mencetak JSON respons; salinannya disimpan
di `logs/chat-smoke-test.json`. Gunakan `.\start_agent.ps1 -SkipWord` untuk
menjalankan server dan uji tanpa membuka Word. Log server ada di folder `logs`.

Skrip tidak membuat PDF pedoman atau API key. Tanpa `pedoman_skripsi.pdf`,
aturan margin/font tidak dapat diverifikasi. Tanpa `GEMINI_API_KEY`, pencarian
DOI dan pemeriksaan sumber masih berjalan tetapi teks skripsi tidak digenerasi.

## Filter Pedoman UNM 2025

Loader mengambil bagian sistematika tugas akhir **Sarjana (S1)** untuk
Penelitian dan Pengembangan (R&D), Bab V (bahasa, pengetikan, penomoran,
tabel/gambar, kutipan dan daftar pustaka), serta Bab VII 7.2 tentang etika
Generative AI. Bagian sistematika Prototipe yang ditemukan pada pedoman adalah
format **proposal S1**, sehingga ditampilkan dengan label proposal dan tidak
dianggap sebagai format skripsi final. Ketentuan tesis S2 dan disertasi S3
tidak digunakan.

Add-in dapat menerapkan format seluruh dokumen: margin atas/kiri 4 cm dan
bawah/kanan 3 cm, Times New Roman 12 pt (judul BAB 14 pt, subbab A./B./C.
tebal 12 pt), spasi isi 1,5, indentasi paragraf 1,27 cm, serta spasi tabel 1,0.
Fitur ini tersedia melalui tombol **Rapikan Format UNM** atau perintah chat
yang sama. Nomor halaman dan ketentuan lain yang tidak dapat dipastikan dari
format teks tetap perlu diperiksa terhadap pedoman.

## Fitur di Word

- **Chat multi-turn dan penulisan langsung:** add-in mengirim hingga 20 pesan
  sebelumnya bersama instruksi baru, agar jawaban lanjutan dapat memakai data
  yang sudah diberikan. Draf insert otomatis diketik ke Word; revisi selection
  mengganti teks yang dipilih.
- **Klarifikasi data sampul dan jadwal:** bila informasi seperti judul, nama,
  NIM, prodi, jurusan, fakultas, pembimbing, atau rentang jadwal belum tersedia,
  agen menanyakannya sebelum menyusun blok dokumen. Riwayat yang memuat
  informasi tersebut dikirim ke Google Gemini untuk menghasilkan jawaban.
- **Pencarian jurnal sesuai konteks:** OpenAlex/Crossref hanya dipanggil untuk
  permintaan teori, tinjauan pustaka, atau penelitian terdahulu. Bila sumber
  ber-DOI tidak ditemukan, agen tetap dapat menyusun bagian non-sitasi yang
  diminta dan tidak boleh mengarang referensi.
- **Revisi selection:** pilih teks, minta revisi/parafrase/perbaikan, dan add-in
  mengganti pilihan setelah hasil tersedia. Pilihan diverifikasi ulang sebelum
  penggantian untuk mencegah revisi pada teks yang berbeda. Perintah hapus yang
  eksplisit menghapus teks terpilih.
- **Ketik bertahap dan tabel:** draf dimasukkan per blok/paragraf dengan
  pemformatan UNM; blok tabel memiliki judul di atas tabel, header tebal, dan
  spasi sel 1,0.
- **Daftar pustaka:** sumber artikel yang memiliki DOI dari hasil pencarian atau
  percakapan digabungkan, dideduplikasi berdasarkan DOI, diurutkan alfabetis,
  lalu diformat dengan hanging indent 1,27 cm. Periksa kembali metadata dan
  format sitasi sebelum naskah final.
- **Undo:** tombol Undo membatalkan aksi pengetikan add-in terakhir pada Word
  desktop yang mendukung WordApiDesktop 1.4. Jika isi dokumen berubah sesudah
  pengetikan, fitur menolak Undo agar tidak membatalkan perubahan lain.
- **Audit BAB I–III:** membaca teks dokumen penuh dan mengirimkannya ke Gemini
  hanya setelah konfirmasi. Batas permintaan audit adalah 60.000 karakter.
  Hasil menilai koherensi, sitasi/DOI, dan memberi saran parafrase yang
  mempertahankan makna serta atribusi. Audit tidak menghitung, menjanjikan,
  atau mengoptimalkan skor Turnitin di bawah persentase tertentu; DOI yang
  terdeteksi dari teks belum tentu valid.

## Batasan anti-halusinasi

- Jawaban teori/penelitian terdahulu memicu pencarian API dan hanya menampilkan
  artikel dengan DOI yang dikembalikan penyedia; kegagalan API dilaporkan.
- Tidak adanya hasil jurnal tidak membatalkan seluruh draf; bagian yang
  memerlukan dukungan literatur tetap harus ditinjau dan tidak boleh diberi
  sitasi yang tidak ditemukan.
- Model diberi hanya fakta dan kutipan sumber yang tersedia. Verifikasi fakta
  bersifat pencocokan teks dengan sumber lokal, bukan penilaian kebenaran.
- Model generatif tidak dapat dijamin bebas halusinasi secara matematis.
  Karena itu hasil adalah draf untuk ditinjau, tidak ada sitasi yang dianggap
  sah tanpa DOI dan sumber yang ditampilkan.
- Artikel pencarian dan abstrak berasal dari API publik, bukan salinan naskah
  penuh. Periksa isi sumber asli sebelum mengutip substansi artikel.
