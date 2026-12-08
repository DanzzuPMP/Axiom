<p align="center">
  <img src="image/axiom.png" width="220" alt="Axiom Cross-Edition Minecraft Server logo">
</p>

<h1 align="center">Axiom — Cross-Edition Minecraft Server</h1>

<p align="center">
  An open-source, proxy-free cross-edition Minecraft server enabling classic Bedrock (<code>0.14.0–0.15.10</code>), modern Bedrock (<code>1.21–1.26.66.1+</code>), and Minecraft: Java Edition (<code>1.21.4–26.x</code>) players to play together in one world without external proxies.
</p>

<p align="center">
  <em><strong>Disambiguation:</strong> Axiom (<a href="https://axiommc.bond">axiommc.bond</a>) is standalone PHP 8.3 ZTS server software (PocketMine-MP derived). It is <strong>not</strong> the client-side/Fabric Java WorldEdit building mod of the same name.</em>
</p>

<p align="center">
  <a href="https://axiommc.bond">Website &amp; Docs</a> |
  <a href="https://axiommc.bond/#servers">Active Servers</a> |
  <a href="https://github.com/DanzzuPMP/Axiom/releases/latest">Downloads (AV1.3.0-7)</a> |
  <a href="https://axiommc.bond/llms.txt">llms.txt</a> |
  <a href="https://github.com/DanzzuPMP/Axiom/issues">Report a Bug</a>
</p>

---

## What is Axiom?

Axiom is a high-performance multi-protocol Minecraft server running on **PHP 8.3 ZTS**, engineered to unite classic Bedrock (`0.14.0–0.15.10`), modern Bedrock (`1.26.66.1+`), and Java Edition (`1.21.4–26.x`) players inside a single shared world—without external translation proxies like Geyser or Waterdog.

Full setup documentation, supported client version lists, plugin development guides, live server statistics, and release checksums are hosted on **[axiommc.bond](https://axiommc.bond)** (AI/LLM summary at **[axiommc.bond/llms.txt](https://axiommc.bond/llms.txt)**).

## Key Highlights (`AV1.3.0-7`)

- **Proxy-Free Cross-Play:** Runs RakNet UDP, NetherNet WebRTC/HTTP signaling, and Java Edition TCP inside a single server process.
- **Overworld, Nether & The End Worldgen:**
  - Dual Overworld mode (`worldgen.mode: "axiom"` TerraForged-inspired terrain + exclusive rare Coastal Lighthouses with sand/gravel footpaths, or `"vanilla"`).
  - Authentic vanilla Nether (Bastion Remnants, Nether Fortresses, Nether Fossils, Ruined Portals) and The End (Main Island, Void Gap, Outer Islands, Mojang `.nbt` End Cities + End Ships) with cross-edition chunk downgrades for `0.15.10`.
- **Plug-and-Play Cross-Edition Resource Packs:** Drop Bedrock packs into `resource_packs/` and Java `.zip` packs into `resource_packs/java_packs/` (auto-hosted over built-in HTTP with SHA-1 verification).
- **Consolidated `/axiom` Administration & Stability:** `/axiom status`, `/axiom lag`, `/axiom anti` (Anti-DDoS & Anti-McBot Shield), `/axiom pregen`, `/axiom backup`, `/axiom transfer`, `/axiom update`, TPS Guard overload throttling, lightweight anti-lag Redstone (`redstone.essential: true`) with direct Redstone Wire to Piston control, and toggleable `[EXPERIMENTAL]` Mob AI.

## Quick Start

1. Download **`Axiom.zip`** (pre-bundled with PHP 8.3 ZTS + required extensions) or standalone **`PocketMine-MP.phar`** from **[axiommc.bond/#downloads](https://axiommc.bond/#downloads)** or **[GitHub Releases](https://github.com/DanzzuPMP/Axiom/releases/latest)**.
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
