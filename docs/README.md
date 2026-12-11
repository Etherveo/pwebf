# Indeks Dokumentasi Proyek

Direktori `docs/` memuat dokumentasi codebase Cloraamine saat ini, catatan kerja, dokumen UI yang sudah digantikan, dan arsip baseline `iraweb`. Arsip baseline dipertahankan sebagai referensi sejarah dan tidak menggambarkan aplikasi aktif.

---

## 1. Dokumen Aktif dan Referensi Proyek

| Dokumen | Isi Utama | Status |
| --- | --- | --- |
| [audit-iraweb.md](audit-iraweb.md) | Audit historis struktur dan modul baseline `Etherveo/iraweb`. | Referensi audit baseline |
| [roadmap-transformasi.md](roadmap-transformasi.md) | Status transformasi: Fase 0–5 selesai; Fase 6 perapihan dokumentasi sedang berjalan. | Aktif (status fase) |
| [database-baru.md](database-baru.md) | Rancangan skema database greenfield untuk aplikasi baru. | Referensi skema |
| [tema-sticker.md](tema-sticker.md) | Ringkasan token warna, tipografi, dan bentuk tema Hallmark Sticker dari implementasi. | Aktif (tema UI) |
| [midtrans-sandbox.md](midtrans-sandbox.md) | Konfigurasi dan perilaku integrasi Midtrans Snap Sandbox serta cakupan tes otomatis. | Aktif (integrasi pembayaran) |
| [codex/](codex/) | Tugas dan jawaban Codex yang disimpan sebagai catatan kerja, bukan spesifikasi produk. | Catatan kerja |

---

## 2. Dokumen UI yang Digantikan

| Dokumen | Status |
| --- | --- |
| [ui-minimalist-spec.md](ui-minimalist-spec.md) | Digantikan oleh tema Hallmark Sticker; dipertahankan sebagai catatan desain sebelumnya. |
| [DESIGN.md](DESIGN.md) | Panduan desain sebelumnya; arahan visualnya digantikan oleh tema Hallmark Sticker. |

## 3. Dokumen Baseline `iraweb` (Arsip Sejarah)

File-file di bawah ini adalah arsip dokumen baseline `iraweb` (*Ira Stationery*):

| Dokumen | Keterangan Baseline |
| --- | --- |
| [PRD.md](PRD.md) | Spesifikasi 208 fitur `iraweb` (ACC, CAT, PRD, SHP, CRT, STK, ORD, EVT, PAY simulator, SIM developer, ANL FR-01–FR-06). |
| [blueprint.md](blueprint.md) | Arsitektur teknis `iraweb` (SQLite, WITA, 2 guard + 3 aktor, Payment Simulator + InternalDispatcher, Engine Simulator, kontrak servis Python). |
| [ira-system-workflow.md](ira-system-workflow.md) | Diagram UML (Use Case, Aktivitas, Sekuens, Kelas, Mesin Status) kondisi baseline `iraweb`. |
| [Blueprint-Workflow.md](Blueprint-Workflow.md) | Peta alur W1–W11 dan inventaris layar konseptual `iraweb`. |
| [discussion.md](discussion.md) | Catatan keputusan awal sistem simulator `iraweb`. |
| [payment-gateway-simulator.md](payment-gateway-simulator.md) | Spesifikasi simulator pembayaran `iraweb` (6 metode dummy, QR URL `/pay/sim/{token}`, panel HTTP trace). |
| [UI.md](UI.md) | Spesifikasi visual lama (*Light Neumorphism + Motion*, lavender `#6655F5`, 4 permukaan termasuk Panel Developer & Payment Simulator). |
| [UI-CLAUDE.md](UI-CLAUDE.md) | Catatan kerja UI lama (termasuk aturan popup 5-ketukan untuk panel HTTP tersembunyi). |
| [figma-mapping.md](figma-mapping.md) | Pemetaan frame Figma `Ira-IPPL` (export gambar lokal di-gitignore). |
