# ✍️ SKRIPSI-AGENT — Integrasi AI Langsung di Microsoft Word

> Berhenti *copy-paste* bolak-balik dari chatbot AI ke Microsoft Word. **SKRIPSI-AGENT** memungkinkan AI menulis dan menyusun konten langsung ke dalam dokumen Word Anda secara otomatis.

## 🎯 Latar Belakang Masalah
Saat menyusun karya tulis, laporan, atau skripsi dengan bantuan AI, alur kerja manual (*prompt* di browser → salin teks → tempel ke Word → rapikan format yang berantakan) sangat membuang waktu dan memecah fokus.

## 💡 Solusi & Fitur Utama
- **Direct-to-Word Writing:** AI langsung menulis hasil generasi teks ke dokumen Microsoft Word tanpa proses *copy-paste* manual.
- **Alur Kerja Terstruktur:** Mempermudah penyusunan draf per bagian dokumen secara lebih rapi dan konsisten.
- **Antarmuka Ringan:** Dibangun dengan tampilan antarmuka web yang bersih dan mudah dioperasikan.

## 🛠️ Teknologi yang Digunakan
- **Web & Antarmuka:** Laravel, Blade, TypeScript, Tailwind CSS
- **Automasi & AI Engine:** Python, PowerShell, AI / LLM Workflow Integration

## 📸 Tampilan Aplikasi
*(Tempel atau tarik file screenshot antarmuka aplikasi Anda ke baris ini saat mengedit)*

## ⚙️ Instalasi Lokal
```bash
git clone [https://github.com/mfadhilmumin/SKRIPSI-AGENT.git](https://github.com/mfadhilmumin/SKRIPSI-AGENT.git)
cd SKRIPSI-AGENT/word-skripsi-agent
composer install
cp .env.example .env
php artisan key:generate
# Tambahkan API Key AI Anda di file .env
php artisan serve
