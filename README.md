<p align="center">
  <img src="image/axiom.png" width="220" alt="Axiom logo">
</p>

<h1 align="center">Axiom</h1>

<p align="center">
  Allow classic Bedrock, modern Bedrock, and Minecraft: Java Edition players to join the same world without external proxies.
</p>

<p align="center">
  <a href="https://github.com/DanzzuPMP/Axiom/releases">Downloads</a> |
  <a href="CHANGELOG.md">Changelog</a> |
  <a href="https://axiommc.bond">Website</a> |
  <a href="https://github.com/DanzzuPMP/Axiom/issues">Report a Bug</a>
</p>

## What is Axiom?

Axiom is a cross-version Minecraft server built to keep everyone on one world even when friends play on very different versions. Instead of setting up an extra translation proxy, clients connect directly to the server.

Gameplay and survival progression follow the classic `0.15.10` era. Newer clients share the same combat rules, items, and world limits so nobody walks in with modern gear that breaks balance for older versions.

Built-in Bedrock cross-play and Java Edition support ship directly inside ready-to-run `.phar` server builds. See [CHANGELOG.md](CHANGELOG.md) or [Releases](https://github.com/DanzzuPMP/Axiom/releases) for per-release details.

## Supported editions

| Edition | Range | Status |
| --- | --- | --- |
| Bedrock | `0.15.10` | Supported |
| Bedrock | `0.16.x` - `1.21.x` | Partial (selected versions tested; expanding coverage) |
| Bedrock | Modern releases (`1.26.x+`) | Supported |
| Java Edition | Preview (`1.21.4`+) | Active development (expanding gameplay parity and version coverage) |

## What makes Axiom different

- **No proxy needed:** Bedrock and Java Edition clients connect straight to the same server process (shared port or optional dedicated Java port).
- **Consistent gameplay rules:** Combat knockback, food, potions, bows, and allowed creative items follow the classic server ruleset so newer clients stay balanced alongside older ones.
- **Single-file deployment:** Everything ships inside `Axiom.phar` / `PocketMine-MP.phar`.

## Roadmap

- [x] Classic and modern Bedrock cross-play
- [ ] Broader live testing across intermediate Bedrock versions
- [x] Built-in Java Edition join, world loading, spawn stability, and respawn flow
- [ ] Full Java Edition gameplay parity and expanded multi-version support

## Quick start

### Requirements

- PHP `8.2` or newer (64-bit ZTS CLI with standard server extensions)

### Run a server

1. Grab `Axiom.phar` (or `PocketMine-MP.phar`) from [Releases](https://github.com/DanzzuPMP/Axiom/releases).
2. Drop it into an empty folder.
3. Start the server:

```bash
php Axiom.phar
```

<details>
<summary>Runtime extension checklist & release verification</summary>

- Compare your downloaded archive against the SHA-256 checksum listed on the [Releases page](https://github.com/DanzzuPMP/Axiom/releases).
- Required PHP extensions: `chunkutils2`, `bcmath`, `curl`, `ctype`, `crypto`, `gmp`, `igbinary`, `json`, `leveldb`, `libdeflate`, `mbstring`, `morton`, `openssl`, `pmmpthread`, `sockets`, `sqlite3`, `xxhash`, `yaml`, `zip`, `zlib`.

</details>

## Known limitations

- Vanilla Java Edition renders creative tabs on the client side, so newer item icons still appear in the UI; picking, placing, or dropping anything outside the server's classic ruleset is blocked and cleared on the server.
- Offhand usage is intentionally disabled for Java players to keep gameplay aligned across editions.
- Classic `0.15.10` Bedrock clients cannot hear remote block placements by other players because that protocol lacks remote world sound events.
- Intermediate Bedrock versions and Mojang online-mode authentication for Java still need wider live testing.

## Feedback and bug reports

- Open an issue on [GitHub Issues](https://github.com/DanzzuPMP/Axiom/issues) with your client version, Axiom release tag, and how to reproduce it.
- Website: [axiommc.bond](https://axiommc.bond)
- Discord: `danzupmp`

## Distribution and credits

- Axiom is developed and maintained privately by **Axiom** ([axiommc.bond](https://axiommc.bond)); public releases are provided as compiled server archives.
- Core runtime components derive from **PocketMine-MP** (`LGPL-3.0`).

### Tester credits

- **Slot 1:** YouTube [`@KijangXD`](https://youtube.com/@KijangXD)
- **Slot 2:** Open tester slot
- **Slot 3:** Open tester slot
- **Slot 4:** Open tester slot
- **Slot 5:** Open tester slot
