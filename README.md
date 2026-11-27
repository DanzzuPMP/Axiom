<p align="center">
  <img src="image/axiom.png" width="220" alt="Axiom logo">
</p>

<h1 align="center">Axiom</h1>

<p align="center">
  Play classic and modern Minecraft versions together on one shared server, with no extra proxy needed.
</p>

<p align="center">
  <a href="https://github.com/DanzzuPMP/Axiom/releases">Downloads</a> |
  <a href="CHANGELOG.md">Changelog</a> |
  <a href="https://axiommc.bond">Website</a> |
  <a href="https://github.com/DanzzuPMP/Axiom/issues">Report a Bug</a>
</p>

## What is Axiom?

Axiom is a multi-version Minecraft server built to keep friends together across game updates. Instead of forcing everyone onto the exact same client release or setting up an external translation proxy, players on classic and newer devices connect straight into the same world.

At its core, Axiom keeps gameplay faithful to the classic `0.15.10` era. Players on newer clients share the same survival rules, combat feel, and classic item set without introducing modern items that would break balance for older clients.

Bedrock Edition cross-play is available today for tested versions, and built-in Java Edition `1.21.4` support is available for testing in `AV1.1.6-1`.

## Supported versions

| Edition | Version | Status |
| --- | --- | --- |
| Bedrock | 0.15.10 | Supported and tested |
| Bedrock | 26.62 (1.26.60+) | Supported and tested |
| Bedrock | 0.16.x - 1.21.x | Partial coverage (live 1.17 session tested) |
| Java | 1.21.4 | Built-in preview (live spawn & break/place verified; AV1.1.6 combat, bow, potion & creative fixes verified in automated tests) |

## What makes Axiom different

- **One server, multiple versions:** Classic Bedrock devices, modern Bedrock clients, and Java Edition `1.21.4` players join the same world side by side on the shared server port or an optional dedicated Java port.
- **No separate proxy setup:** Translation runs directly inside Axiom, keeping hosting simple and reducing extra network hops.
- **Classic gameplay parity:** Knockback, bows, food, potions, and creative menus stay aligned with `0.15.10` rules so matches stay fair.
- **Protected core branding:** Built-in checks safeguard the Axiom folder structure and file credits against accidental or unauthorized tampering.

## Roadmap

- [x] Bedrock `0.15.10` and `26.62` cross-version gameplay (`AV1.0.0`)
- [ ] Extended live verification across intermediate Bedrock versions (`0.16.x` - `1.21.x`)
- [x] Java Edition `1.21.4` login, registry loading, server list ping, world loading, spawn stability, and block break/place cross-play (`AV1.1.5`)
- [ ] Live cross-edition verification of Java Edition `1.21.4` combat knockback, bows, snowballs, potions, and creative filtering in `AV1.1.6`

## Quick start

### Requirements

- PHP `8.2` or newer (64-bit ZTS CLI runtime with standard server extensions)

### Run a server

1. Download the latest `Axiom.phar` (or `PocketMine-MP.phar`) from [Releases](https://github.com/DanzzuPMP/Axiom/releases).
2. Place the archive in an empty server folder.
3. Start the server:

```bash
php Axiom.phar
```

<details>
<summary>Advanced: verify release download and build requirements</summary>

- Every official release on the [Releases page](https://github.com/DanzzuPMP/Axiom/releases) includes a SHA-256 checksum so you can verify your downloaded archive before running it.
- Server runtime requires PHP `8.2+` with `chunkutils2`, `bcmath`, `curl`, `ctype`, `crypto`, `gmp`, `igbinary`, `json`, `leveldb`, `libdeflate`, `mbstring`, `morton`, `openssl`, `pmmpthread`, `sockets`, `sqlite3`, `xxhash`, `yaml`, `zip`, and `zlib`.
- `src/` and `vendor/` contain everything needed to package a `.phar` archive in a local development environment.

</details>

## Known limitations

<details>
<summary>Current limitations in AV1.1.6-1</summary>

- On unmodded vanilla Java Edition `1.21.4` clients, the creative menu tabs are defined client-side, so modern item icons remain visible in the client palette; Axiom blocks picking, holding, placing, or dropping post-`0.15.10` items and clears the slot and cursor back to empty.
- Built-in Java Edition `1.21.4` combat latency, knockback, bow, snowball, potion, and creative filtering fixes in `AV1.1.6` passed automated tests and await live cross-edition client confirmation.
- Mojang online-mode authentication for Java Edition is implemented and awaits verification against live session servers.
- Live testing for Bedrock has focused on `0.15.10` and `26.62` (plus a `1.17` session); intermediate versions (`0.16.x` through `1.21.x`) and some creative-only blocks still need broader live testing.

</details>

## Contributing and support

Want to help test versions, report a bug, or share feedback?

- Open an issue on [GitHub Issues](https://github.com/DanzzuPMP/Axiom/issues) with your client version, Axiom release version, and steps to reproduce the problem.
- Website: [axiommc.bond](https://axiommc.bond)
- Community chat / Discord: [FILL]

## Credits and license

- Built and maintained by **Axiom** ([axiommc.bond](https://axiommc.bond)).
- Inherited server runtime components are based on **PocketMine-MP** (`LGPL-3.0`), credited unobtrusively at the bottom of inherited source files.
- Project-wide license terms for Axiom are currently pending final decision by the repository owner.
