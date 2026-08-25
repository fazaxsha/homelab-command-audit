# Rancangan Redesign UI/UX — log.fagamby.cyou
**Material Web (M3) Integration Plan** · disusun 2026-08-17

---

## 1. Kondisi Sekarang & Masalahnya

| Halaman | Baris | Kondisi |
|---|---|---|
| `layouts/base` | 31 | Nav teks polos, tanpa hierarki visual |
| `auth/login` | 36 | Input HTML mentah, tanpa state feedback |
| `dashboard` | 54 | Kartu stat datar, tabel session tanpa density control |
| `commands` | 89 | Filter berupa `<select>` native — paling butuh perbaikan |
| `stats` | 101 | Bar chart div manual, tanpa animasi |
| `session` | 77 | Timeline vertikal, teks padat |
| `live` | 152 | Sudah paling modern, tapi beda bahasa visual |

**Diagnosis UX:**
1. **Tidak ada design system** — setiap halaman punya solusi border/spacing sendiri, sehingga terasa tidak satu produk.
2. **Filter di `/commands` bertele-tele** — 4 dropdown native + tombol submit; padahal filter kategori/risk paling sering diklik → cocok jadi *filter chips* (1 klik, terlihat aktif).
3. **Tidak ada dark mode** — ini alat yang dipakai malam sambil ngoding; tema terang menyala itu melelahkan.
4. **Tidak ada state feedback** — klik tombol, tidak ada ripple/loading; tidak jelas apakah sistem menerima aksi.
5. **Tidak responsif di HP** — padahal use case utamamu "memantau dari HP sambil ngopi".

---

## 2. Keputusan Arsitektur: Hybrid, Bukan Rewrite

### Yang dipakai dari Material Web
Komponen **interaktif** — di sini M3 memberi nilai paling besar (aksesibilitas, ripple, state layer, keyboard nav) dan paling mahal jika dibuat manual:

| Komponen M3 | Dipakai di | Menggantikan |
|---|---|---|
| `md-filled-button`, `md-text-button`, `md-outlined-button` | login, form, aksi | `<button>` + kelas Tailwind |
| `md-outlined-text-field` | login, search | `<input>` mentah |
| `md-filter-chip`, `md-chip-set` | filter `/commands` | `<select>` native |
| `md-outlined-select` | filter session | `<select>` native |
| `md-tabs` / `md-primary-tab` | nav utama | link teks |
| `md-list`, `md-list-item` | daftar session | baris tabel manual |
| `md-icon`, `md-icon-button` | seluruh app | (belum ada ikon) |
| `md-switch` | toggle auto-scroll, dark mode | checkbox |
| `md-linear-progress` | indikator loading live | (belum ada) |
| `md-dialog` | detail output command | collapsible manual |
| `md-elevated-card` (via elevation) | kartu stat | border div |

### Yang TIDAK dipakai dari Material Web
- **Layout & spacing** → tetap Tailwind. Material Web sengaja tidak menyediakan grid system; memaksakannya justru menambah CSS manual.
- **Tabel data** → M3 belum punya data-table stabil (masih di `labs/`). Tabel tetap HTML + Tailwind, hanya di-styling pakai M3 token.
- **Chart** → tetap div bar manual (ringan, tanpa dependency).

### Kenapa hybrid, bukan Material penuh?
Tailwind menangani hal yang tidak disentuh M3 (layout, density, responsive), M3 menangani hal yang buruk jika dibuat sendiri (komponen interaktif + a11y). Rewrite penuh ke Material berarti menulis ulang 817 baris view tanpa manfaat sebanding — dan kehilangan density yang kamu sukai.

---

## 3. Strategi Loading (direvisi setelah temuan di lapangan)

### Rencana awal: selective import — GAGAL
Rencana semula memuat komponen per halaman (`button/filled-button.js/+esm`, `chips/filter-chip.js/+esm`, dst) karena semuanya berbagi Lit dari URL identik (`/npm/lit@3.3.3/+esm`), sehingga tampak paling hemat: ~150 KB total, bukan 432 KB.

**Kenyataannya rusak.** Tombol tidak pernah muncul, dan console memberi jawabannya:

```
Failed to execute 'define' on 'CustomElementRegistry':
the name "md-focus-ring" has already been used with this registry
```

**Sebabnya:** setiap bundle `/+esm` jsDelivr **meng-inline salinan komponen internalnya sendiri** (`md-focus-ring`, `md-ripple`). Lit memang dibagi, tapi internal ini tidak. Begitu bundle kedua dimuat, `define()` gagal — dan karena error itu menghentikan eksekusi modul, **seluruh komponen di bundle tersebut tidak ter-hydrate**. Gejalanya menipu: text field (dimuat pertama) tampil normal, button (sesudahnya) hilang total karena aturan `:not(:defined)`.

### Keputusan: satu bundle tunggal

| Pendekatan | Ukuran | Hasil |
|---|---|---|
| Selective import multi-bundle | ~150 KB | ❌ konflik registry, komponen mati |
| `all.js/+esm` tunggal | 432 KB (**70 KB gzip**) | ✅ **dipakai** |

```html
<script type="module" src="https://cdn.jsdelivr.net/npm/@material/web@2.5.0/all.js/+esm"></script>
```

Satu entry point di base layout → internal didefinisikan sekali, semua halaman memakai file yang sama sehingga cache browser dipakai penuh. 70 KB gzip untuk seluruh design system masih jauh lebih murah daripada biaya menulis ulang komponen beraksesibilitas.

Diload sebagai `<script type="module">` — otomatis `defer`, tidak memblokir render. Sebelum hydration, `md-*` disembunyikan lewat aturan `:not(:defined)` agar tidak tampil mentah (FOUC).

> **Catatan untuk masa depan:** selective import baru masuk akal jika membangun lewat bundler (Vite/Rollup) dengan `node_modules`, karena di sana internal ter-dedup sungguhan. Untuk CDN tanpa build step, bundle tunggal adalah satu-satunya cara yang benar.

---

## 4. Design System: Token M3

Sumber kebenaran tunggal di `public/css/m3.css` — semua warna/radius/tipografi merujuk ke variabel ini, tidak ada hex tersebar di view.

### Palet — "Terminal Indigo", dark-first
Alat ini dipakai malam sambil ngoding, jadi **dark adalah default**, light tersedia via toggle (tersimpan di `localStorage`).

```
Dark (default)                    Light
surface       #131318            #FBFAFF
surface-container #1E1E24        #F1F0F7
primary       #B7C4FF            #4A5BAB   ← indigo: aksi, tab aktif
tertiary      #7EE0B0            #006C4E   ← hijau: sukses / status done
error         #FFB4AB            #BA1A1A   ← merah: gagal / dangerous
```

### Warna semantik audit (konsisten lintas halaman)
Ini kosakata visual produk — sekali lihat, langsung paham:

| Makna | Token | Dipakai untuk |
|---|---|---|
| aman | `--audit-safe` netral abu | risk safe |
| perlu perhatian | `--audit-moderate` amber | risk moderate |
| berbahaya | `--audit-danger` merah | risk dangerous |
| sukses | `--audit-done` hijau | exit 0 |
| gagal | `--audit-failed` merah | exit ≠ 0 |
| berjalan | `--audit-running` indigo + pulse | status running |

### Tipografi
- UI: **Roboto Flex** (M3 default) — fallback system-ui
- Command & output: **JetBrains Mono** → ini identitas produk; command harus terlihat sebagai command
- Skala dipadatkan: label 11px, body 13px, title 15px (tetap dense sesuai preferensimu)

### Density
M3 default terlalu lapang untuk alat audit. Semua komponen dikompres via token:
`--md-*-container-height: 32px` (default 40–56px), radius 8px (bukan 20px penuh).

---

## 5. Rancangan Per Halaman

### 5.1 Base Layout — Top App Bar + Tabs
```
┌──────────────────────────────────────────────────────────┐
│ ⌘ COMMAND AUDIT          [◐ tema]  fagamby  [⏻ logout]  │  ← app bar
├──────────────────────────────────────────────────────────┤
│  Sessions │ Commands │ Statistik │ ● Live                │  ← md-tabs
└──────────────────────────────────────────────────────────┘
```
- Ikon Material Symbols di setiap tab
- Tab aktif otomatis dari `request()->routeIs()`
- Dot hijau berdenyut di Live saat daemon sinkron
- Mobile: tab scroll horizontal, app bar sticky

### 5.2 Login — fokus & bersih
- Kartu terangkat (elevation 2) di tengah
- 2 × `md-outlined-text-field` dengan leading icon (`person`, `lock`)
- Tombol reveal password (`md-icon-button` toggle)
- `md-filled-button` full-width + ripple
- Error sebagai kartu `error-container` M3, bukan teks merah polos

### 5.3 Dashboard — Sessions
- 4 kartu stat: elevation, ikon besar, angka `display-small`, ada `md-linear-progress` untuk rasio
- Daftar session pakai `md-list` — tiap item: judul, waktu, jumlah command sebagai badge, trailing `chevron_right`
- Hover state layer M3 (bukan `hover:bg-gray-50` manual)

### 5.4 Commands — perubahan UX terbesar
**Sebelum:** 4 dropdown native + tombol Filter → 3 klik minimum
**Sesudah:** search field + baris filter chip → 1 klik

```
┌──────────────────────────────────────────────────────────┐
│ 🔍 Cari command, reasoning, output...            [Cari]  │
│ Kategori:  (docker 335) (files 247) (network 207) ...    │  ← md-filter-chip
│ Risk:      (safe) (moderate) (dangerous)                 │
│ Status:    (done) (failed) (running)                     │
│ Session:   [dropdown ▾]           1.150 hasil  [✕ Reset] │
└──────────────────────────────────────────────────────────┘
```
- Chip aktif tampil terisi + ikon centang, klik = toggle → submit otomatis
- Chip menampilkan jumlah item (sudah ada datanya di controller)
- Output command → `md-dialog` (bisa dibaca lebar penuh, scrollable) alih-alih collapsible sempit
- Setiap baris: chip risk berwarna, chip status, tombol ikon "ke session"

### 5.5 Stats — bar chart bertoken
- Bar pakai warna M3 primary + overlay error untuk porsi gagal
- Animasi tumbuh saat load (CSS transition, bukan JS)
- Kartu "Top 10 gagal" pakai `md-list` dengan trailing angka
- Ring donat komposisi risk pakai `conic-gradient` (tanpa library chart)

### 5.6 Session Detail — timeline naratif
- Rail vertikal dengan node ikon: 💭 reasoning → `terminal` command → hasil
- Command dalam blok mono dengan tombol copy (`md-icon-button`)
- Output collapsible via `<details>` + styling M3

### 5.7 Live — pertahankan, samakan bahasa visual
- Filter chip menggantikan tombol filter manual (konsisten dengan `/commands`)
- `md-switch` untuk auto-scroll
- `md-linear-progress` indeterminate tipis di atas saat fetch berjalan
- Kartu event: border-left warna semantik + state layer

---

## 6. Aksesibilitas & Performa

- Komponen M3 sudah membawa ARIA role, focus ring, dan keyboard nav — gratis dibanding div manual
- Kontras: semua pasangan warna ≥ 4.5:1 (token M3 memang dirancang begitu)
- `prefers-reduced-motion` dihormati: animasi bar & pulse dimatikan
- `:not(:defined)` mencegah FOUC sebelum hydration
- Tailwind CDN tetap (migrasi Vite di luar lingkup; bukan bottleneck saat ini)

---

## 7. Rencana Eksekusi

| Tahap | Isi | Risiko |
|---|---|---|
| **A** | `m3.css` (token) + base layout (app bar, tabs, dark mode) | rendah — fondasi |
| **B** | Login (textfield, button) | rendah — halaman terisolasi |
| **C** | Dashboard (kartu stat, md-list) | rendah |
| **D** | Commands (filter chips, dialog) — **nilai UX tertinggi** | sedang — logika filter berubah |
| **E** | Stats + Session | rendah |
| **F** | Live (chip, switch, progress) | rendah — hati-hati jangan merusak polling |

Setiap tahap diverifikasi: `php -l` → `view:clear` → curl status → screenshot. Rollback mudah karena tiap view berdiri sendiri.

---

## 8. Yang TIDAK diubah (agar tidak merusak yang sudah jalan)

- Skema DB, ETL collector, daemon live-sync — nol perubahan
- Rute & logika controller — hanya `commands` yang menerima param chip (tetap kompatibel dengan URL lama)
- Auth flow & session — tidak disentuh (ingat insiden 419)
- Redaksi kredensial — tidak disentuh
