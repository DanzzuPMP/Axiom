<p align="center">
  <img src="image/axiom.png" width="220" alt="Axiom logo">
</p>

<h1 align="center">Axiom</h1>

<p align="center">
  An open-source cross-edition Minecraft server enabling classic Bedrock, modern Bedrock, and Minecraft: Java Edition players to play together in one world without external proxies.
</p>

<p align="center">
  <a href="https://axiommc.bond">Website &amp; Docs</a> |
  <a href="https://axiommc.bond/#servers">Active Servers</a> |
  <a href="https://axiommc.bond/#downloads">Downloads</a> |
  <a href="https://axiommc.bond/#changelog">Changelog</a> |
  <a href="https://github.com/DanzzuPMP/Axiom/issues">Report a Bug</a>
</p>

---

## What is Axiom?

Axiom is a high-performance multi-protocol Minecraft server running on **PHP 8.3 ZTS**, engineered to unite classic Bedrock, modern Bedrock, and Java Edition players inside a single shared world—without external translation proxies like Geyser or Waterdog.

Full setup documentation, supported client version lists, plugin development guides, configuration references, live server statistics, and release checksums are hosted directly on **[axiommc.bond](https://axiommc.bond)**.

## Key Highlights

- **Proxy-Free Cross-Play:** Runs RakNet, NetherNet WebRTC/HTTP signaling, and Java Edition TCP inside a single server process.
- **Unified World & Gameplay Parity:** Keeps survival rules, crafting, skins, combat balance, Overworld & Nether generation, and server resource packs synchronized across editions.
- **Built-In Protection & Diagnostics:** Includes Axiom Shield Anti-DDoS & Anti-McBot (`axiom.yml` & `/anti`), non-destructive config auto-migration on updates, and live packet debugging (`/netdebug`).

## Quick Start

1. Download **`Axiom.zip`** (pre-bundled with PHP 8.3 ZTS + required extensions) or standalone **`PocketMine-MP.phar`** from **[axiommc.bond/#downloads](https://axiommc.bond/#downloads)** or **[GitHub Releases](https://github.com/DanzzuPMP/Axiom/releases)**.
2. Extract `Axiom.zip` and start the server:

```bash
./start.sh
# or directly:
./bin/php7/bin/php PocketMine-MP.phar
```

For full configuration (`server.properties`, `pocketmine.yml`, `axiom.yml`) and plugin documentation, visit **[axiommc.bond](https://axiommc.bond)**.

## Contributing & Community

- **Bug Reports & Suggestions:** Open an issue on **[GitHub Issues](https://github.com/DanzzuPMP/Axiom/issues)** with your Axiom release tag, client edition, and reproduction steps.
- **Website & Docs:** **[axiommc.bond](https://axiommc.bond)**
- **Discord:** `danzupmp`

If you fork or modify Axiom, please retain Axiom's built-in project credits and respect the **LGPL-3.0** license.

## Credits & License

- **Axiom** ([axiommc.bond](https://axiommc.bond)) — Maintained by **DanzzuPMP** (Discord: `danzupmp`). See **[axiommc.bond/#credits](https://axiommc.bond/#credits)** for full project credits.
- Core server architecture and runtime components are derived from **PocketMine-MP** and distributed under the **LGPL-3.0** license.
