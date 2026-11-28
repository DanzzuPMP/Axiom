<p align="center">
  <img src="image/axiom.png" width="220" alt="Axiom logo">
</p>

<h1 align="center">Axiom</h1>

<p align="center">
  Let classic Bedrock, modern Bedrock, and Java 1.21.4 players play in the same world without external proxies.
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

Bedrock cross-play and built-in Java Edition `1.21.4` support are shipping together in `AV1.1.8` as ready-to-run `.phar` server builds.

## Supported versions

| Edition | Version | Status |
| --- | --- | --- |
| Bedrock | 0.15.10 | Supported and tested |
| Bedrock | 26.62 (1.26.60+) | Supported and tested |
| Bedrock | 0.16.x - 1.21.x | Partial (live sessions tested on `0.16.x`, `1.1.x`, `1.2.10`, and `1.17`) |
| Java | 1.21.4 | Preview (`AV1.1.8` adds sound effects, container menus, collision parity, and combat/movement fixes) |

## What makes Axiom different

- **No proxy needed:** Bedrock and Java `1.21.4` connect straight to the same server process (shared port or optional dedicated Java port).
- **Consistent 0.15.10 rules:** Combat knockback, food, potions, bows, and allowed creative items stay locked to the classic server ruleset.
- **Single-file deployment:** Everything ships inside `Axiom.phar` / `PocketMine-MP.phar`.

## Roadmap

- [x] Bedrock `0.15.10` and `26.62` cross-play (`AV1.0.0`)
- [ ] Broader live testing on `0.16.x` - `1.21.x`
- [x] Java `1.21.4` join, world loading, spawn stability, and death/respawn screen (`AV1.1.5`)
- [ ] Java `1.21.4` gameplay parity (automated Java checks pass in `AV1.1.8`; live cross-edition re-test in progress)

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

- Vanilla Java `1.21.4` renders its creative tabs on the client side, so newer item icons still appear in the UI; picking, placing, or dropping anything outside `0.15.10` is blocked and cleared on the server.
- Offhand usage is intentionally disabled for Java `1.21.4` players to keep gameplay aligned with classic `0.15.10`.
- Live cross-edition checks on real Java and Bedrock devices for the latest `AV1.1.8` fixes (arrows on `0.15.10`, `0.16` skin/offhand sync, `1.2.10` chests, and Java sound/container parity) are pending final hands-on re-testing; automated unit and end-to-end checks on Java `1.21.4` pass.
- Bedrock `0.15.10` cannot hear remote block placements by other players because its protocol does not support remote world sound events.
- Intermediate Bedrock versions (`0.16.x` - `1.21.x`) and Mojang online-mode auth for Java still need wider live testing.

## Feedback and bug reports

- Open an issue on [GitHub Issues](https://github.com/DanzzuPMP/Axiom/issues) with your client version, Axiom release tag, and how to reproduce it.
- Website: [axiommc.bond](https://axiommc.bond)
- Community chat / Discord: [FILL]

## Distribution and credits

- Axiom is developed and maintained privately by **Axiom** ([axiommc.bond](https://axiommc.bond)); public releases are provided as compiled server archives.
- Core runtime components derive from **PocketMine-MP** (`LGPL-3.0`).
