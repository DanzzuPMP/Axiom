# Axiom Feature Roadmap (15 Planned Features)

Dokumen ini menyimpan **15 fitur terencana** untuk pengembangan bertahap **Axiom** (pasca-`AV1.2.6`), dibuat satu per satu secara stabil sebelum rilis ke GitHub.

> **Standar Wajib Setiap Fitur:**
> 1. Kompatibel lintas edisi: **MCPE `0.14.0 – 0.14.3`**, **MCPE `0.15.10`**, **Bedrock `1.26.66+` (RakNet & NetherNet)**, dan **Java `1.21.4 – 26.3`**.
> 2. Aman untuk VPS spek hemat (minim blocking I/O di main tick, fallback aman bila fitur/paket tidak didukung client lawas).
> 3. Pengaturan baru ditambahkan ke `axiom_eng.yml` / `axiom_rus.yml` agar `ConfigUpdater` otomatis memigrasi server lama tanpa install ulang.

---

## Ringkasan 15 Fitur

| No | Fitur | Kategori | Target File Utama | Status |
|---|---|---|---|---|
| 01 | End Dimension Overhaul | World & Gameplay | `level/generator/ender/Ender.php`, `EnderStructurePopulator.php` | Done (`AV1.2.7` local) |
| 02 | Nether Portal & Dimension Link Cross-Edition | World & Gameplay | `PortalBlock`, `Player.php`, `PortalLinker.php` | Done (`AV1.2.7` local) |
| 03 | Java Chunk Packet Cache & `/axiomupdate` | Performance & Admin | `JavaInterface.php`, `AxiomUpdateCommand.php`, `AxiomUpdateTask.php` | Done (`AV1.2.7` local) |
| 04 | Basic Passive & Hostile Vanilla AI Ringan (Opt-in) | World & Gameplay | `entity/Mob.php`, `AnimalSpawner.php`, `axiom.yml` | Done (`AV1.2.7` local) |
| 05 | Survival Progression Parity (Brewing, Enchant, Anvil, Furnace XP) | Gameplay | `Furnace.php`, `BrewingStand.php`, `EnchantInventory.php`, `AnvilInventory.php` | Done (`AV1.2.7` local) |
| 06 | Adaptive Combat & Hit-Registration Profile (`axiom.yml`) | Gameplay & PvP | `Player.php`, `EntityDamageByEntityEvent`, `axiom.yml` | Done (`AV1.2.8`) |
| 07 | Cross-Edition Sound & Particle Synchronization | Gameplay & Immersion | `LevelSoundEventPacket`, `OutboundTranslator.php`, `Player.php` | Done (`AV1.2.8`) |
| 08 | Lightweight Essential Redstone & Hopper Transfer | Gameplay | `block/Hopper.php`, `Piston.php`, `Redstone`, `tile/Hopper.php` | Done (`AV1.2.8`) |
| 09 | Per-World Border (`axiom.yml`) | World & Server Guard | `WorldBorder.php`, `Player.php`, `axiom.yml` | Done (`AV1.2.9`) |
| 10 | External Resource Pack CDN (`cdnUrls`) | Network & Bandwidth | `ResourcePacksInfoPacket.php`, `ResourcePackManager.php`, `axiom.yml` | Done (`AV1.2.9`) |
| 11 | Async World Pre-Generator (`/pregen`) | Performance & Admin | `PregenCommand.php`, `PregenManager.php`, `AsyncPool.php` | Done (`AV1.2.9`) |
| 12 | Adaptive TPS Guard (Auto-Throttle Pintar) | Stability & Performance | `Server.php`, `Level.php`, `axiom.yml` | Pending |
| 13 | Scheduled Auto-Backup World & Rotation (`backups/`) | Reliability & Admin | `BackupTask.php`, `Server.php`, `axiom.yml` | Pending |
| 14 | Enhanced `/lag` Profiler (World & Interface Breakdown) | Diagnostics & Admin | `StatusCommand.php` / `LagCommand.php`, `Network.php` | Pending |
| 15 | Multi-Server Cross-Edition `/transfer` Routing | Scaling & Network | `TransferPacket`, Java `clientbound/transfer` `1.20.5+`, `TransferCommand` | Pending |

---

## Spesifikasi Detail Tiap Fitur

### 01. End Dimension Overhaul
- **Tujuan:** Memperkaya dimensi End (`Ender.php`) layaknya Nether `AV1.2.6`.
- **Detail Teknis:**
  - Tambah End Obsidian Pillars variatif (tinggi terukur, kristal/beacon), Outer End Island clusters, **End City mini / End Ship mini** memakai blok universal (`END_STONE`, `PURPUR_BLOCK`, `PURPUR_STAIRS`, `END_ROD` / fallback slab/glowstone untuk `< 0.15.10`), dan struktur Chorus-inspired towers.
  - Perbaikan `Ender::getSpawn()` agar aman di atas pulau utama.
  - Chest loot End via `StructureLootHelper` (diamond gear/armor, iron/gold, ender pearl, golden apple).
- **Verifikasi:** Generate 16x16 chunk `Ender`, cek zero block ID invalid di `0.14`/`0.15.10`, cek `getSpawn()` berada di daratan End Stone.

### 02. Nether Portal & Dimension Link Seamless Cross-Edition
- **Tujuan:** Transisi Overworld ↔ Nether (dan End) berjalan mulus untuk semua client tanpa nyangkut di loading screen atau jatuh ke lava.
- **Detail Teknis:**
  - Aktifkan portal Nether dengan Flint & Steel (`Block::PORTAL`), kalkulasi koordinat skala `8:1` (`floor(x/8), floor(z/8)`), pencarian portal existing dalam radius, atau auto-bangun frame portal obsidian di titik gua yang aman (`Nether` / `Normal`).
  - Sinkronkan paket perpindahan dimensi (`ChangeDimensionPacket` untuk Bedrock `0.14–1.26+`, dan `Respawn` + reload chunks/entities untuk Java `1.21.4–26.3` lewat `JavaSession::beginRespawnSequence()`).
- **Verifikasi:** Simulasi teleport `Overworld <-> Nether` pada sesi Bedrock dan Java tanpa stuck chunk atau entity desync.

### 03. Java Chunk Packet Cache & `/axiomupdate` Command
- **Tujuan:** Samakan kecepatan render chunk Java dengan Bedrock dan mudahkan admin mengecek/memperbarui `.phar`.
- **Detail Teknis:**
  - **JavaChunkCache:** Simpan hasil serialisasi `LevelChunkWithLight` per `(level, chunkX, chunkZ, javaProtoBucket)` dengan invalidasi otomatis saat blok chunk berubah (`onChunkChanged`).
  - **`/axiomupdate`:** Command OP/console yang fetch `https://axiommc.bond/data/version.json` secara async, membandingkan `BASE_VERSION` dengan versi terbaru, menampilkan changelog ringkas, dan opsional `/axiomupdate download` dengan verifikasi SHA-256 ke `PocketMine-MP.phar.update` (tidak langsung menimpa `.phar` aktif tanpa backup/konfirmasi aman).
- **Verifikasi:** Hit cache chunk Java ke-2 menghemat serialize ulang; `/axiomupdate check` memverifikasi format JSON & SHA-256.

### 04. Basic Passive & Hostile Vanilla AI Ringan (Opt-in Modular)
- **Tujuan:** Hidupkan world offline/SMP secara bertahap tanpa membebani TPS VPS kecil.
- **Detail Teknis:**
  - AI sederhana untuk Passive Mob (`Cow`, `Pig`, `Sheep`, `Chicken` — wander, flee saat dipukul, follow wheat/breeding dasar) dan Hostile Mob (`Zombie`, `Skeleton`, `Spider`, `Creeper`, `Blaze` di Nether — deteksi target dalam radius aktif & attack cooldown).
  - Cap spawn ketat per chunk/radius player (`max-passive-per-player`, `max-hostile-per-player`, `ai-tick-interval` di `axiom.yml`), default ringan dan bisa diatur di `axiom.yml`.
- **Verifikasi:** Pengujian 20+ mob di dunia uji tetap menjaga TPS ~20 dengan CPU rendah.

### 05. Survival Progression Parity (Brewing, Enchanting, Anvil & Furnace XP)
- **Tujuan:** Lengkapi alur crafting & upgrade item survival lintas edisi.
- **Detail Teknis:**
  - Validasi penuh transaksi inventory & UI server-side untuk **Furnace** (output XP orbs), **Brewing Stand** (Nether Wart + Blaze Powder fuel), **Enchanting Table** (konsumsi Lapis + XP + enchant valid 0.15/Java), dan **Anvil** (repair & rename).
  - Mapping ID enchant & window type konsisten antara `0.14–0.15.10`, `1.26.66+`, dan Java `1.21.4–26.3`.
- **Verifikasi:** Test smelting, brewing awkwards/healing potion, enchanting, dan anvil cost calculation.

### 06. Adaptive Combat & Hit-Registration Profile (`axiom.yml`) [DONE - AV1.2.8]
- **Tujuan:** Duel adil dan responsif antara pemain mobile (`0.14–1.26+`) dan PC Java.
- **Detail Teknis:**
  - Preset di `axiom.yml`: `entity.combat.profile`: `"classic-015"` | `"balanced-crossplay"` | `"modern"`.
  - Pengaturan hit delay (`attack-cooldown-ticks`), knockback horizontal/vertical (`modX`, `modY`, `verticalLimit`), **anti-reach / anti-autoclick CPS guard** dengan toleransi ping player.
- **Verifikasi:** Simulasi combat event `EntityDamageByEntityEvent` antar profil dan batas reach/CPS.

### 07. Cross-Edition Sound & Particle Synchronization [DONE - AV1.2.8]
- **Tujuan:** Semua efek suara & partikel penting konsisten di setiap client.
- **Detail Teknis:**
  - Lengkapi pemetaan `LevelSoundEventPacket`, `LevelEventPacket`, dan `EntityEventPacket` ke packet sound/particle Java di `OutboundTranslator.php` (hit crit, bow shoot/hit, block break/place, chest open/close, explosion, portal travel), plus fallback aman untuk `0.14–0.15.10`.
- **Verifikasi:** Inspeksi packet translation table `OutboundTranslator` untuk Java & Bedrock.

### 08. Lightweight Essential Redstone & Hopper Transfer [DONE - AV1.2.8]
- **Tujuan:** Aktifkan redstone dasar yang paling sering dibutuhkan player survival tanpa lag.
- **Detail Teknis:**
  - Pastikan `redstone.enable` mendukung mekanik esensial yang ringan: iron/wood door, trapdoor, fence gate, lever, button, pressure plate, repeater dasar, TNT ignition, dan **Hopper** item transfer berbasis cooldown (`hopper-transfer-ticks: 8`) tanpa loop flood.
- **Verifikasi:** Uji sirkuit lever -> piston/door & hopper chest-to-chest dalam `Level` test.

### 09. Per-World Border (`axiom.yml`) [DONE - AV1.2.9]
- **Tujuan:** Batasi ukuran map agar file region tidak membengkak dan pemain tidak tersesat keluar area main.
- **Detail Teknis:**
  - Konfigurasi per world di `axiom.yml`: `world-border.<level>.{enabled, center-x, center-z, radius, damage-outside}`.
  - Cek cepat di `PlayerMoveEvent` / `Player::processMostRecentMovements()` dengan dorongan balik halus + pesan ActionBar/Popup aman lintas versi.
- **Verifikasi:** Uji pergerakan melewati batas radius terclamp balik ke dalam border.

### 10. External Resource Pack CDN (`cdnUrls`) [DONE - AV1.2.9]
- **Tujuan:** Hemat bandwidth upload VPS saat menyajikan resource pack ukuran besar ke client modern.
- **Detail Teknis:**
  - Konfigurasi `resource-packs.cdn-urls` di `axiom.yml` (map `<uuid>: "https://cdn.example.com/pack.zip"` atau `<filename>: "<url>"`).
  - Kirim URL CDN di `ResourcePacksInfoPacket` untuk protokol `>= 618` (`618..747` array `cdnUrls`, `>= 748` field `cdnUrl` per entry!) dan tetap fallback transfer lokal bila client tidak mendukung CDN.
- **Verifikasi:** Encode `ResourcePacksInfoPacket` untuk protokol `618`, `748`, `766`, `2225` dan cek payload byte-nya.

### 11. Async World Pre-Generator (`/pregen`) [DONE - AV1.2.9]
- **Tujuan:** Render chunk radius besar sebelumnya agar TPS stabil 20 saat server ramai.
- **Detail Teknis:**
  - Command `/pregen <world> <radiusChunks> [batchSize]` dan `/pregen stop`.
  - Antrekan `PopulationTask` secara bertahap per tick saat antrean `AsyncPool` longgar + auto-save periodik tiap N chunk agar RAM tetap aman.
- **Verifikasi:** Jalankan `/pregen world 4` pada server uji dan cek memory usage + chunk saved count.

### 12. Adaptive TPS Guard (Auto-Throttle Pintar) [DONE - AV1.3.0]
- **Tujuan:** Mencegah TPS anjlok atau crash saat lonjakan player/entity tiba-tiba.
- **Detail Teknis:**
  - `TpsGuardManager` memonitor rata-rata TPS di `Server::tick()`: jika TPS `< threshold-tps` (`17.5`) selama `sustain-seconds` (`10s`), otomatis kurangi rasio `chunk-ticking`, perlebar `mob-ai-tick-interval`, dan pangkas cap view-distance efektif; pulihkan otomatis saat TPS `>= recover-tps` (`19.5`).
- **Verifikasi:** Unit/integration test transisi state throttle & restore tanpa mengganggu player online.

### 13. Scheduled Auto-Backup World & Rotation (`backups/`) [DONE - AV1.3.0]
- **Tujuan:** Lindungi data world dari kerusakan mendadak atau kesalahan admin.
- **Detail Teknis:**
  - Konfigurasi `backups.{enabled, interval-minutes, max-keep, worlds, exclude-logs}` via `BackupManager` + `BackupTask`.
  - Saat backup berjalan: `save-all` sinkron singkat -> kompres folder world ke `backups/backup-*.zip` di background `AsyncTask` -> hapus arsip tertua melebihi `max-keep`, plus command manual `/axiom backup now|list`.
- **Verifikasi:** Jalankan `/axiom backup now` dan cek jumlah arsip terotasi maksimal sesuai `max-keep`.

### 14. Enhanced `/axiom lag` Profiler (World & Interface Breakdown) [DONE - AV1.3.0]
- **Tujuan:** Bantu server owner langsung tahu penyebab lag dalam 1 detik.
- **Detail Teknis:**
  - Subcommand `/axiom lag`: tampilkan TPS & tick ms, status TPS Guard, memory main/thread/peak, per-world (chunk loaded, entity count, tile count, tick ms), dan per-interface breakdown (RakNet, NetherNet, Java active sessions).
- **Verifikasi:** Jalankan command `/axiom lag` pada server uji dan validasi semua metrik terbaca bersih.

### 15. Multi-Server Cross-Edition `/axiom transfer` Routing [DONE - AV1.3.0]
- **Tujuan:** Memungkinkan pemisahan Lobby ↔ Survival ↔ Minigame antar server Axiom tanpa proxy eksternal.
- **Detail Teknis:**
  - Command `/axiom transfer <player> <host> [bedrockPort] [javaPort]` (serta `/transferserver`) dan API `Player::transferCrossEdition(string $host, int $bedrockPort, int $javaPort)`.
  - Bedrock `>= 1.0` mengirim `TransferPacket`, Java (`1.21.4` & `26.1–26.3`) mengirim packet `clientbound/transfer` (`configuration`/`play` state sesuai `JavaProtocol`).
- **Verifikasi:** Validasi encoding `TransferPacket` Bedrock dan Java `transfer` packet ID across supported Java protocols.
