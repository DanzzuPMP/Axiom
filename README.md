<p align="center">
  <img src="image/axiom.png" width="220" alt="Axiom logo">
</p>

<h1 align="center">Axiom</h1>

<p align="center">
  An open-source cross-edition Minecraft server enabling classic Bedrock, modern Bedrock, and Minecraft: Java Edition players to play together in one world without external proxies.
</p>

<p align="center">
  <a href="https://axiommc.bond">Website &amp; Docs</a> |
  <a href="https://axiommc.bond/#downloads">Downloads</a> |
  <a href="https://axiommc.bond/#changelog">Changelog</a> |
  <a href="https://github.com/DanzzuPMP/Axiom/issues">Report a Bug</a>
</p>

---

## What is Axiom?

Axiom is a multi-protocol Minecraft server built to unite players across different client generations and editions inside a single world. Instead of deploying a separate translation proxy, Bedrock (RakNet &amp; NetherNet WebRTC) and Java Edition clients connect directly to one server runtime.

To keep multiplayer progression fair across client generations, gameplay rules follow a unified classic survival ruleset—combat knockback, consumables, projectiles, and item allowlists behave consistently regardless of which edition a player joins from.

Full setup guides, configuration keys, commands, live release digests, and compatibility notes are available on the documentation portal at **[axiommc.bond](https://axiommc.bond)**.

## Supported Editions

Axiom continuously expands protocol coverage across client generations rather than locking the project to a single release target:

| Edition | Scope | Transport | Status |
| --- | --- | --- | --- |
| **Bedrock Classic** | Legacy Bedrock builds | RakNet UDP | Supported |
| **Bedrock Intermediate** | Mid-era Bedrock builds | RakNet UDP | Partial (expanding coverage) |
| **Bedrock Modern** | Current NetherNet Bedrock releases | NetherNet WebRTC + HTTP | Supported |
| **Java Edition** | `1.21.4`, `26.1 – 26.3` (Native PC clients) | TCP (Shared / Dedicated) | Supported |

Check the live compatibility matrix and release notes on **[axiommc.bond](https://axiommc.bond/#editions)** and **[axiommc.bond/#changelog](https://axiommc.bond/#changelog)** for exact tested client versions in each build.

## Features

- **Proxy-free cross-play:** RakNet UDP, NetherNet HTTP/WebRTC signaling, and Java Edition TCP run inside one server process (shared port or optional dedicated `java-port`).
- **Consistent gameplay parity:** Unified knockback, food/potions, bows, offhand rules, and creative item filtering keep gameplay balanced across editions.
- **Built-in diagnostics &amp; commands:** Includes `/version`, `/credits`, `/status`, `/list`, `/help`, `/give`, and `/netdebug` (`network.debug` packet logging).
- **Single-file or source deployment:** Run ready-to-use `Axiom.phar` / `PocketMine-MP.phar` releases with startup update checks and SHA-256 verification, or run directly from source.

## Quick Start

### Requirements

- **PHP 8.2 or newer** (64-bit ZTS CLI runtime)
- Firewall ports forwarded: **UDP** for Bedrock game/WebRTC traffic and **TCP** for shared/Java &amp; HTTP signaling.

<details>
<summary>Required &amp; optional PHP extensions</summary>

- **Required (`PocketMine.php` / core runtime):** `bcmath`, `chunkutils2` (`^0.3.0`), `ctype`, `curl`, `date`, `gmp`, `hash`, `igbinary`, `json`, `mbstring`, `openssl`, `pcre`, `phar`, `pmmpthread` (`^6.0.4`), `reflection`, `sockets`, `spl`, `yaml`, `zip`, `zlib`
- **Optional:** `leveldb` (`>= 0.2.1`, for LevelDB worlds), `ext-webrtc` (required for full modern NetherNet WebRTC sessions)

</details>

### Option 1: Run from Release PHAR

1. Download `Axiom.phar` (or `PocketMine-MP.phar`) from **[axiommc.bond](https://axiommc.bond/#downloads)**.
2. Verify the download against the published **SHA-256** checksum.
3. Place the `.phar` inside an empty folder alongside your PHP ZTS binary and start the server:

```bash
php Axiom.phar
```

### Option 2: Run from Source

Clone the repository and run the server entry point with PHP 8.2+ ZTS:

```bash
git clone https://github.com/DanzzuPMP/Axiom.git
cd Axiom
php src/pocketmine/PocketMine.php
```

> See **[axiommc.bond/#configuration](https://axiommc.bond/#configuration)** for `server.properties` and `pocketmine.yml` keys (`server-port`, `transport`, `enable-java`, `java-port`, `java-online-mode`, `java-username-prefix`, `xbox-auth`, `network.debug`) and plugin edition-detection methods (`$player->isJavaClient()`, `$player->isBedrockClient()`, `$player->getClientEdition()`).

## Roadmap

- [x] Classic and modern NetherNet Bedrock cross-play
- [x] Built-in Java Edition (`1.21.4`, `26.1 – 26.3`) join, chunk streaming, spawn stability, and respawn flow
- [x] Public open-source repository and documentation portal (`axiommc.bond`)
- [ ] Broader live testing across intermediate Bedrock versions
- [ ] Expanded Java Edition gameplay parity and future version support (`26.4+`)

## Known Limitations

- Vanilla Java Edition renders creative tabs client-side, so newer item icons remain visible in the creative menu; selecting, placing, or dropping unsupported items is blocked and cleared on the server.
- Offhand slots are disabled for Java players on the server to maintain combat and inventory parity across editions.
- Classic Bedrock clients cannot hear remote block placements by other players because older protocols lack remote world sound events.
- Intermediate Bedrock versions and Mojang Java `online-mode` authentication remain under active cross-play validation.

## Contributing &amp; Community

Pull requests, bug reports, and cross-edition testing feedback are welcome now that the repository is open to the public:

- **Bug Reports &amp; Suggestions:** Open an issue on **[GitHub Issues](https://github.com/DanzzuPMP/Axiom/issues)** with your client edition/version, Axiom release tag, and reproduction steps.
- **Website &amp; Docs:** **[axiommc.bond](https://axiommc.bond)**
- **Discord:** `danzupmp`

If you fork or modify Axiom, please retain Axiom's built-in project credits and respect the **LGPL-3.0** license.

## Credits &amp; License

- **Axiom** ([axiommc.bond](https://axiommc.bond)) — Maintained by **DanzzuPMP** (Discord: `danzupmp`).
- Core server architecture and runtime components are derived from **PocketMine-MP** and distributed under the **LGPL-3.0** license.
- **Testers:**
  - YouTube: [`@KijangXD`](https://youtube.com/@KijangXD)
