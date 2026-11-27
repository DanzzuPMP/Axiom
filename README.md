# Axiom

Axiom lets players on classic and modern versions of Minecraft Bedrock Edition play together on one server, with built-in support for Java Edition 1.21.4 on the way.

## What is Axiom?

Running a classic Minecraft server usually forces players to install an exact older client version just to join. Modern mobile and desktop devices keep updating automatically, which leaves friends split across incompatible versions.

Axiom solves this inside a single server runtime. Older and newer Bedrock clients connect directly to the same world, share inventories and combat mechanics, and play side by side without needing an external proxy or a second server process.

To keep classic gameplay balanced across versions, Axiom keeps items, enchantments, and combat physics aligned with the classic 0.15.10 baseline while translating newer client connections at the network edge.

## Supported versions

| Edition | Version | Status |
| --- | --- | --- |
| Bedrock | 0.15.10 | Tested |
| Bedrock | 26.62 (1.26.60+) | Tested |
| Bedrock | 0.16.x - 1.21.x | Partial coverage (needs live testing) |
| Java | 1.21.4 | Planned |

## Key features

- Cross-version Bedrock play in one shared world for both classic and modern devices.
- Classic 0.15.10 gameplay balance, preventing newer clients from spawning or receiving out-of-era items and enchantments.
- Consistent melee knockback, eating, potion effects, and smooth projectile behavior across tested versions.
- Single runnable server package with no external proxy required.
- Built-in integrity checks that protect Axiom folder structure and file credits from accidental or unauthorized edits.

## Roadmap

- [x] Establish cross-version Bedrock foundation (`0.15.10` and `26.62` combat, eating, potions, projectiles, and item filtering)
- [ ] Run broader live verification across intermediate Bedrock versions (`0.16.x` through `1.21.x`)
- [ ] Java Edition 1.21.4 Phase 1: Architecture and license audit (design draft in progress)
- [ ] Java Edition 1.21.4 Phase 2: Server list ping, handshake, login, and configuration flow
- [ ] Java Edition 1.21.4 Phase 3: World chunks, block state mapping, and lighting
- [ ] Java Edition 1.21.4 Phase 4: Player movement and cross-edition visibility sync
- [ ] Java Edition 1.21.4 Phase 5-9: Block interaction, entities, inventory, combat parity, chat, and commands

## Getting started

### Requirements

- PHP 8.2 or newer (64-bit ZTS CLI build recommended)
- Required PHP extensions: `chunkutils2`, `bcmath`, `curl`, `ctype`, `crypto`, `gmp`, `igbinary`, `json`, `leveldb`, `libdeflate`, `mbstring`, `morton`, `openssl`, `pmmpthread`, `sockets`, `sqlite3`, `xxhash`, `yaml`, `zip`, `zlib`

### Configure and build

1. Copy the template configuration file and adjust ports, world settings, and RCON password if enabled:

```bash
cp server.properties.example server.properties
```

2. Build a runnable server package:

```bash
php -dphar.readonly=0 build_phar.php
```

This checks project integrity and generates `PocketMine-MP.phar` and `Axiom.phar`.

3. Start the server:

```bash
./start.sh
```

Or launch the built archive directly with PHP CLI:

```bash
php PocketMine-MP.phar --no-wizard
```

## Known limitations

- Only Bedrock 0.15.10 and 26.62 have been tested together in live sessions so far; intermediate Bedrock versions (`0.16.x` through `1.21.x`) have not been broadly tested.
- Creative-only blocks and less common items need wider live regression testing.
- Live multi-client testing of the final integrity-protected `AV1.0.0` server build still needs to be run after deployment.
- Java Edition 1.21.4 support is not implemented yet.

## Documentation

- [Changelog](CHANGELOG.md)
- [Releases](https://github.com/DanzzuPMP/Axiom/releases)
- [Directory and code guide](docs/architecture.md)
- [Licensing and attributions](docs/licenses.md)

## Contributing and reporting bugs

Bug reports, test results, and pull requests are welcome. When reporting an issue, please include:

- Your client edition and exact game version.
- The Axiom version or release tag you are running.
- Clear steps to reproduce what happened and what you expected instead.
- Any console errors with passwords, private keys, and server addresses removed.

Community and support channels:

- Website: [axiommc.bond](https://axiommc.bond)
- Discord or community support: [FILL]

## Credits and license

- Axiom (`axiommc.bond`)
- Inherited server runtime portions are based on PocketMine-MP (`LGPL-3.0`), credited unobtrusively at the bottom of inherited source files.
- Project-wide license for Axiom itself is currently pending final selection by the repository owner.
