<p align="center">
  <img src="image/axiom.png" width="220" alt="Axiom logo">
</p>

<h1 align="center">Axiom</h1>

<p align="center">
  An open-source cross-edition Minecraft server enabling classic Bedrock (<code>0.14.0 – 0.15.10</code>), modern Bedrock (<code>1.26.66.1+</code>), and Minecraft: Java Edition (<code>1.21.4</code>, <code>26.1 – 26.3</code>) players to play together in one world without external proxies.
</p>

<p align="center">
  <a href="https://axiommc.bond">Website &amp; Docs</a> |
  <a href="docs/PLUGIN_DEV_GUIDE.md">Plugin Dev Guide</a> |
  <a href="https://axiommc.bond/#downloads">Downloads</a> |
  <a href="https://axiommc.bond/#changelog">Changelog</a> |
  <a href="https://github.com/DanzzuPMP/Axiom/issues">Report a Bug</a>
</p>

---

## What is Axiom?

Axiom is a high-performance multi-protocol Minecraft server running on **PHP 8.3 ZTS** (`Zend Engine v4.3`) designed to unite multiple client generations and editions inside a single world—without external translation proxies like Geyser or Waterdog.

To keep multiplayer progression fair across client generations, gameplay rules follow a unified classic `0.15.10` survival ruleset—combat knockback, crafting recipes, skins, consumables, projectiles, Overworld height (`Y < 128`), and item allowlists behave consistently across editions.

Full setup guides, configuration keys, commands, live release digests, and compatibility notes are available on **[axiommc.bond](https://axiommc.bond)** and in **[docs/PLUGIN_DEV_GUIDE.md](docs/PLUGIN_DEV_GUIDE.md)**.

## Why Axiom? Modern PHP 8.3 + Classic Plugin Freedom

Axiom gives server owners and plugin developers the best of both worlds—power and compatibility without forcing rewrites:

- **Modern PHP 8.3 Engine Without Breaking Classic Plugin Style:** Core APIs ([PluginBase](src/pocketmine/plugin/PluginBase.php), [CommandExecutor](src/pocketmine/command/CommandExecutor.php), [Task](src/pocketmine/scheduler/Task.php), [AsyncTask](src/pocketmine/scheduler/AsyncTask.php), and [PluginManager](src/pocketmine/plugin/PluginManager.php) accepting APIs `1.0.0 – 3.x`) support **both** classic untyped signatures (`onEnable()`, `onCommand($s, $c, $l, $a)`) **and** modern strict PHP 8.3 syntax (`: void`, `: bool`, `match`, `enum`, typed properties, closures) side by side with zero declaration mismatch errors.
- **Zero Client Restriction on Server Creativity:** Because Bedrock and Java clients only interact through Axiom's protocol translators, developers can freely use modern PHP 8.3 features, async HTTP/curl workers, `gd` image processing, and custom tasks server-side regardless of which game client players use (`0.15.10`, `1.26.66`, or Java `26.3`).
- **Built-In Deep & HEX Diagnostics:** Switch live between `normal`, `deep`, and `hex` binary payload logging in `axiom.yml` or via `/netdebug <off|normal|deep|hex>` to inspect RakNet, NetherNet, and Java frames down to raw HEX + ASCII bytes.

## Supported Editions

| Edition | Scope | Transport | Status |
| --- | --- | --- | --- |
| **Bedrock Classic** | `0.14.0 – 0.15.10` (`41..70`, `81..84` PE) | RakNet UDP | Supported |
| **Bedrock Intermediate** | `0.16.x – 1.21.130+` (protocols `90..999`) | RakNet UDP | Supported |
| **Bedrock Modern** | `1.26.60 – 1.26.66.1+` (`2220+` & derivatives) | NetherNet WebRTC + HTTP | Supported (`Axiom.zip` `bin/` with `ext-webrtc`) |
| **Java Edition** | `1.21.4`, `26.1 – 26.3` (Native PC clients) | TCP (Shared / Dedicated) | Supported |

Check **[axiommc.bond](https://axiommc.bond/#editions)** and **[CHANGELOG.md](CHANGELOG.md)** for full per-release notes.

## Features

- **Proxy-free cross-play:** RakNet UDP, NetherNet HTTP/WebRTC signaling, and Java Edition TCP run inside one server process (shared port or optional dedicated `java-port`).
- **Cross-edition Crafting & Skin Sync:** Full crafting support for Bedrock (`0.14.0`–`26.66+`) and Java (`1.21.4`–`26.3`), plus automatic async Mojang & Bedrock-to-Java skin resolution.
- **Overworld WorldGen (`Y < 128`):** Connected continents, sculpted mountain chains, balanced biome rarity, snowy Ice Plains trees, villages with full rotation, and deterministic `0.15.10`-safe structures.
- **Flexible Diagnostics:** `save-logs` toggle in `server.properties`, `network.log-level` (`normal`/`deep`/`hex`) & `hex-dump` in `axiom.yml`, and `/netdebug`.

## Quick Start

### Requirements

- **PHP 8.2 / 8.3 (64-bit ZTS CLI)** — pre-bundled inside **`Axiom.zip`** (`bin/php7/bin/php`, including built-in `ext-webrtc` + `libdatachannel` for Bedrock `1.26.x`)
- Firewall ports forwarded: **UDP** (`19132` + `19133` WebRTC) and **TCP** (`19132` shared HTTP/Java + optional `25565` dedicated Java).

### Option 1: Run from Official Bundle (`Axiom.zip`, Recommended)

1. Download **`Axiom.zip`** (or standalone `PocketMine-MP.phar` for updates) from **[axiommc.bond/#downloads](https://axiommc.bond/#downloads)**.
2. Extract `Axiom.zip` (preserving symlinks on Linux: `unzip` keeps symlinks automatically), verify the `PocketMine-MP.phar` SHA-256 checksum if updating standalone, and start the server:

```bash
./start.sh
# or directly:
./bin/php7/bin/php PocketMine-MP.phar
```

### Option 2: Run from Source

```bash
git clone https://github.com/DanzzuPMP/Axiom.git
cd Axiom
php src/pocketmine/PocketMine.php
```

> See **[docs/PLUGIN_DEV_GUIDE.md](docs/PLUGIN_DEV_GUIDE.md)** and **[axiommc.bond/#configuration](https://axiommc.bond/#configuration)** for server keys (`server-port`, `transport`, `enable-java`, `java-port`, `java-online-mode`, `xbox-auth`, `save-logs`, `network.log-level`), dual-module (`modern/` + `legacy/`) `.phar` plugin architecture, and per-player capability helpers (`supportsForm()`, `supportsBossBar()`, `supportsTitle()`, `supportsScoreboard()`, `isJavaClient()`, `isLegacyBedrockClient()`).

## Contributing & Community

- **Bug Reports & Suggestions:** Open an issue on **[GitHub Issues](https://github.com/DanzzuPMP/Axiom/issues)** with your client edition/version, Axiom release tag, and `/netdebug hex` diagnostics.
- **Website & Docs:** **[axiommc.bond](https://axiommc.bond)**
- **Discord:** `danzupmp`

If you fork or modify Axiom, please retain Axiom's built-in project credits and respect the **LGPL-3.0** license.

## Credits & License

- **Axiom** ([axiommc.bond](https://axiommc.bond)) — Maintained by **DanzzuPMP** (Discord: `danzupmp`).
- Core server architecture and runtime components are derived from **PocketMine-MP** and distributed under the **LGPL-3.0** license.
- **Testers:**
  - YouTube: [`@KijangXD`](https://youtube.com/@KijangXD)
