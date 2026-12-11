# Tema Hallmark Sticker

Dokumen ini merangkum tema yang dipakai oleh layout aplikasi. Sumber tokennya adalah `resources/css/tokens.css`, komponen dan aturan tampilannya ada di `resources/css/app.css`, dan font web dimuat oleh `resources/views/layouts/app.blade.php`.

## Warna dan token

Palet memakai warna kertas hangat dan tinta gelap sebagai dasar, dengan aksen hot pink dan lime. Nilai di bawah disalin dari token CSS; warnanya dinyatakan dalam format OKLCH.

| Peran | Token | Nilai |
| --- | --- | --- |
| Kertas utama / latar halaman | `--color-paper` / `--bg-page` | `oklch(95.7% 0.013 82)` |
| Kertas sekunder / latar inset | `--color-paper-2` / `--bg-subtle` | `oklch(92.8% 0.021 79)` |
| Permukaan kartu | `--color-paper-3` / `--bg-surface` | `oklch(99.4% 0.007 89)` |
| Tinta utama | `--color-ink` / `--text-primary` | `oklch(21% 0.011 81)` |
| Tinta sekunder | `--color-ink-2` / `--text-secondary` | `oklch(30% 0.013 78)` |
| Aksen hot pink | `--color-accent` / `--brand` | `oklch(52% 0.22 2)` |
| Pink lebih gelap | `--color-accent-deep` / `--brand-hover` | `oklch(46% 0.205 2)` |
| Aksen lime | `--color-accent-2` | `oklch(87.6% 0.179 119)` |

## Tipografi

- Display: `Bowlby One SC`, dengan fallback `Plus Jakarta Sans` dan sans-serif sistem (`--font-display`).
- Heading dan body: `Sofia Sans`, dengan fallback `Inter` dan sans-serif sistem (`--font-heading`, `--font-body`).
- Monospace: token `--font-mono` memakai `JetBrains Mono` dan fallback monospace sistem.
- Layout memuat Google Fonts Bowlby One SC dan Sofia Sans dengan bobot 400, 600, dan 700.

## Bentuk dan elevasi

Komponen menggunakan garis tegas berwarna tinta, sudut membulat, dan bayangan offset tanpa blur untuk efek potongan stiker. Contoh tokennya adalah `--shadow-card: 3px 4px 0 var(--color-ink)`, `--shadow-diecut: 5px 6px 0 var(--color-ink)`, serta `--radius-card: 18px`. Tombol utama memakai warna aksen; tombol sekunder memakai permukaan terang dan garis tinta.

Detail lengkap dan implementasi terbaru tetap berada di file CSS dan layout yang dirujuk di atas.
