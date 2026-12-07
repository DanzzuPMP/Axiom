# Checklist Pengujian Menyeluruh — Axiom `AV1.3.0`

Gunakan file ini untuk mencentang (`[x]`) setiap skenario uji di server nyata lintas klien (**`MCPE 0.15.10`**, **`Bedrock 26.66`**, **`Java 1.21.4`**, dan **`Java 26.1–26.3`**).

---

## 0. Persiapan Server & Logging Sebelum Tes

Pastikan di `axiom.yml` logging aktif agar semua error, disconnect, atau crash tercatat rapi:

```yaml
network:
 debug: true
 log-level: "deep"
 hex-dump: false
 raw-log: false # Aktifkan true hanya saat merekam bug putus koneksi spesifik (ukuran file besar)

mobs:
 enable-mob-ai: true # Wajib true untuk menguji AI & rotasi Creeper/mob

resource-packs:
 enabled: true
 java:
  enabled: true
  file: ""    # Atau langsung taruh file .zip pack Java ke folder resource_packs/java_packs/ (otomatis terdeteksi!)
  url: ""     # Opsional: isi URL HTTPS langsung jika hosting eksternal
  sha1: ""
  forced: false
  prompt: "Axiom Custom Java Pack"
```

---

## 1. Referensi Format Custom Resource Pack Java Edition

Berbeda dari Bedrock (`.mcpack` / `manifest.json`), Java Edition memakai `.zip` dengan **`pack.mcmeta`** dan folder **`assets/minecraft/`**:

```text
resource_packs/java_packs/Axiom_Java_Pack.zip
├── pack.mcmeta
├── pack.png                      (opsional, PNG 64x64 / 128x128)
└── assets/
    └── minecraft/
        ├── textures/             (gui/, block/, item/, entity/, environment/)
        ├── models/               (item/, block/)
        ├── blockstates/
        ├── lang/
        │   └── en_us.json
        ├── sounds.json
        └── sounds/               (.ogg)
```

Contoh **`pack.mcmeta`** (`1.21.4` = `pack_format: 46`; tambahkan `supported_formats` untuk `26.1–26.3`):

```json
{
  "pack": {
    "pack_format": 46,
    "supported_formats": [46, 99],
    "description": "Axiom Custom Java Resource Pack"
  }
}
```

> **Catatan Jaringan:** Jika memakai file lokal `resource_packs/java_packs/*.zip`, Axiom menyajikan paket melalui `http://<host>:<server-port>/axiom-java-pack.zip`. Pastikan **`server-port` terbuka untuk TCP** (bukan hanya UDP) jika dites dari jaringan luar.

---

## 2. Login, Autentikasi, & Resource Pack

- [ ] **[0.15.10]** Join server -> masuk world lancar tanpa error resource pack.
- [ ] **[26.66]** Join dengan resource pack Bedrock (`bedrock_packs/` / `Axiom_Title.zip`) -> download selesai, title/UI muncul, **tidak muncul error `"Block"`**.
- [ ] **[Java 1.21.4]** Cek custom server icon di server list -> join dengan `forced: false` (uji **Accept** dan **Decline**) -> masuk lancar tanpa disconnect.
- [ ] **[Java 26.1–26.3]** Cek custom server icon & download resource pack Java -> uji `forced: true` (Accept masuk, Decline ditolak aman oleh client/server).

---

## 3. Command Konsolidasi `/axiom` & Fitur Baru (`#12–#15`)

- [ ] **[Console / OP]** Pastikan command standalone `/anti`, `/pregen`, `/axiomupdate` **sudah tidak ada**.
- [ ] **[Console / OP]** Pastikan `/status`, `/version`, `/credits`, `/transferserver` **tetap berfungsi normal**.
- [ ] **[Console / OP]** Uji subcommand `/axiom`:
  - [ ] `/axiom help`
  - [ ] `/axiom info`
  - [ ] `/axiom status`
  - [ ] `/axiom credits`
  - [ ] `/axiom update`
  - [ ] `/axiom anti status` (+ coba toggle `on` / `off` / `level`)
  - [ ] `/axiom pregen world 4` dan `/axiom pregen stop` (cek chunk ter-generate & TPS stabil)
- [ ] **[#14 Profiler]** Jalankan `/axiom lag` -> cek apakah tampil: TPS & tick ms, status `TPS Guard`, penggunaan RAM, statistik per-world (chunks/entities/tiles), dan jumlah sesi per-interface (`RakNet`, `NetherNet`, `Java`).
- [ ] **[#13 Auto-Backup]** Jalankan `/axiom backup now` -> cek file `backups/axiom_backup_*.zip` berhasil dibuat & valid dibuka -> jalankan `/axiom backup list` -> uji batas rotasi `backups.max-keep`.
- [ ] **[#12 TPS Guard]** Saat server diberi beban berat (`TPS < 17.5` selama `10 detik`), cek `/axiom status` atau `/axiom lag` masuk mode throttled, lalu otomatis pulih saat `TPS >= 19.5`.
- [ ] **[#15 Cross-Edition Transfer]** Uji `/axiom transfer <player> <host> [bedrockPort] [javaPort]` (dan `/transferserver`):
  - [ ] **[26.66]** Terkirim paket transfer Bedrock dengan port Bedrock.
  - [ ] **[Java 1.21.4 / 26.x]** Terkirim paket `transfer` Java dengan port Java.
  - [ ] **[0.15.10]** Menampilkan pesan penolakan aman (tidak crash server maupun client).

---

## 4. Worldgen, Spawn, Portal, & Dimensi (`ender` / `nether`)

- [ ] **Spawn Awal World Baru (`worldgen.mode: "axiom"` & `"vanilla"`):** Buat world baru -> spawn di daratan aman (bukan di tengah lautan luas).
- [ ] **Struktur Overworld:**
  - [ ] Cek **Village** -> kepadatan rumah cukup, pintu tidak terbalik, jalan tersambung rapi.
  - [ ] Cek jarak antar struktur langka -> tidak bertumpuk/berdempetan.
  - [ ] **[0.15.10]** Temukan **Woodland Mansion** -> klik **Enchanting Table** -> pastikan client `0.15.10` **tidak crash**.
- [ ] **Nether Portal:**
  - [ ] Nyalakan frame obsidian dengan Flint & Steel (coba klik alas, sisi tiang kiri/kanan, atas) -> portal menyala di **[0.15.10]**, **[26.66]**, dan **[Java]**.
  - [ ] Masuk ke `nether` dari ketiga klien -> muncul aman di gua Nether (bukan di atas atap bedrock Y=128) -> balik ke Overworld lewat portal.
- [ ] **Dimensi The End (`ender`):**
  - [ ] **[0.15.10]** Jalankan `/mw tp ender` -> layar `"Building terrain"` cepat selesai (tidak macet lama) -> spawn di **Main End Island** yang ada Pillar Obsidian.
  - [ ] **[0.15.10]** Saat berada di `ender`, tutup paksa game (hapus dari recent apps) -> buka ulang & **rejoin server** -> pastikan masuk lagi dengan aman (**tidak force-close**).
  - [ ] **[26.66] & [Java 1.21.4 / 26.x]** Jalankan `/mw tp ender` -> cek Main End Island, End Gateway, & perpindahan kembali ke Overworld.

---

## 5. Plugin PHP 7 / Lawas (`NPC_v1`, `Slapper`) & Cross-Play PvP

- [ ] **`/npc add floating world Hello` (`NPC_v1`):**
  - [ ] **[0.15.10]** Hanya muncul teks melayang (**tidak muncul skin player/kamu di bawahnya**).
  - [ ] **[26.66]** Hanya muncul teks melayang.
  - [ ] **[Java 1.21.4 / 26.x]** Hanya muncul teks melayang (Marker ArmorStand).
- [ ] **NPC Human & Klik Interaksi (`NPC_v1` / `Slapper`):**
  - [ ] Spawn NPC human biasa -> cek skin & nametag tampil normal di **[0.15.10]**, **[26.66]**, dan **[Java]**.
  - [ ] **[0.15.10]** Pukul biasa & jump-hit `/slapper` dan `/npc` -> pastikan **tidak bisa di-damage, tidak berkedip merah permanen, dan tidak keluar efek critical**.
- [ ] **Cross-Play PvP & Creative Protection:**
  - [ ] Buat akun **`26.66` (Creative)** dan **`Java` (Creative)**.
  - [ ] Pakai akun **`0.15.10` (Survival)** lalu pukul & jump-hit kedua akun Creative tersebut -> pastikan di layar **`26.66`** & **`Java`** **tidak ada animasi kena hit, tidak ada efek critical, dan tidak kena knockback/damage**.
  - [ ] Uji PvP normal **Survival vs Survival** (`0.15.10` <-> `26.66` <-> `Java`) -> cek hit registration & knockback.

---

## 6. Mob AI, Creeper, & Rotasi Entity

*(Pastikan `mobs.enable-mob-ai: true`)*

- [ ] **Creeper (`[0.15.10]`, `[26.66]`, `[Java]`):**
  - [ ] Spawn Creeper dengan Spawn Egg -> cek kepala menghadap searah badan (**kepala tidak muter/terpelintir ke dalam badan**).
  - [ ] Ubah gamemode ke **Survival** -> pastikan Creeper mendeteksi & mengejar player.
  - [ ] Dekati `< 3` blok -> Creeper mendesis/membesar (`ignited`) lalu **meledak**.
  - [ ] Uji menjauh `> 7` blok sebelum meledak lalu mendekat lagi -> Creeper tetap mengejar (tidak diam mematung).
- [ ] **Mob Lain (`Zombie`, `Skeleton`, `Spider`, `Enderman`, `Cow`, `Pig`, `Sheep`):**
  - [ ] Cek arah kepala vs badan saat diam & berjalan di semua klien.
  - [ ] Cek serangan ke Survival & animasi hurt/mati tanpa membuat server crash/close.

---

## 7. Khusus Java Edition (`1.21.4` & `26.1–26.3`) — Sound, Potion, Item, & Gameplay

- [ ] **Block & Action Sound:**
  - [ ] Break, place, dan hit blok **Wood/Planks, Grass/Leaves, Dirt/Gravel, Sand, Glass, Stone, Iron/Metal, Wool** -> cek suara cocok sesuai material (bukan suara batu semua).
  - [ ] Buka/tutup **Chest** & **Door/Trapdoor/Fence Gate** -> cek suara sesuai.
  - [ ] Nyalakan **Piston** -> cek suara piston extend/contract (bukan iron door).
  - [ ] Masuk **Nether Portal** & lihat **Enderman teleport** -> cek suara portal/teleport benar (bukan splash potion).
- [ ] **Potion & Status Effect (Minum & Splash):**
  - [ ] **Swiftness / Slowness / Leaping / Strength / Weakness** -> cek efek yang masuk & durasinya cocok di inventory Java.
  - [ ] **Healing / Harming / Regeneration / Long Regeneration / Poison / Long Poison** -> cek durasi & ikon/damage benar (`Long Poison` & `Long Regen` `1:30` = `1800 ticks`).
  - [ ] **Fire Resistance / Water Breathing / Invisibility / Night Vision** -> cek aktif di tubuh & tidak ketukar efek lain.
  - [ ] **Potion of Decay (`WITHER`, meta `36`)** -> cek tampilan nama/warna & efek Wither II (`40 detik`).
- [ ] **Penolakan Item Modern (`> 0.15.10`):**
  - [ ] Buka Creative Java -> coba ambil **Netherite, Mace, Copper, Cherry, Armor Trim**, dll. ke hotbar/inventory -> server langsung menghapusnya & mengirim notice `"Item is not available in 0.15.10"`.
  - [ ] Coba drop (`Q`), shift-click, number-key swap, atau taruh di tangan utama item modern -> tidak boleh tersisa item ghost di server/slot.
- [ ] **Survival & Redstone Dasar:**
  - [ ] Crafting Table, Furnace (smelting), Brewing Stand, Anvil, Enchanting Table, Chest, Bed (set spawn & tidur).
  - [ ] Lever / Button / Pressure Plate -> Door / Trapdoor / TNT, serta **Hopper** memindahkan item ke Chest.

---

## 8. Template Catatan Jika Ada Bug / Error

Jika ada bug atau crash saat pengujian, catat singkat seperti ini dan kirim bersama log terbaru (`logs/server.log`, `logs/debug/...`, dan `crashdumps/`):

```text
- Klien & Versi : (misal: MCPE 0.15.10 / Bedrock 26.66 / Java 1.21.4 / Java 26.3)
- Bagian Tes    : (misal: Seksi 4 - /mw tp ender)
- Langkah Repro : (apa yang diklik / command yang dijalankan)
- Hasil Aktual  : (keluhan yang terjadi / pesan error / crash)
- Nama File Log : (nama file terbaru di logs/debug/ & crashdumps/ jika ada)
```
