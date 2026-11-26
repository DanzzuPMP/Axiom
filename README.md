# Axiom

Axiom is a multi-version Minecraft server core built in PHP for cross-version Bedrock Edition play (`0.15.10` through `1.26.60+`), with native Java Edition `1.21.4` support in active planning and development.

## Current Capabilities

- Multi-protocol Bedrock Edition support spanning legacy RakNet (`0.15.10` / protocol `81` through `1.21.x`) and modern NetherNet WebRTC DataChannel transport (`1.26.60+` / protocol `2225`).
- Shared server-side world, entity, combat, and inventory state with protocol-level translation at the network boundary.
- Vanilla `0.15.10` item and enchantment filtering across creative catalogs, commands, crafting, pickups, and entity drops to prevent out-of-era item leaks.
- Focused network diagnostics (`NetworkDebugger`) with filtered console logs for packet and gameplay troubleshooting.

## Planned Roadmap

- Native built-in Java Edition support targeting `1.21.4` (protocol `769`) first, without external proxies or separate runtime processes.
- Phased Java rollout covering transport, authentication, configuration registries, chunk translation, movement sync, block interaction, entities, inventory, and combat parity.

## Requirements

- PHP `8.2` or newer (64-bit ZTS CLI build recommended)
- Required PHP extensions: `chunkutils2`, `bcmath`, `curl`, `ctype`, `crypto`, `gmp`, `igbinary`, `json`, `leveldb`, `libdeflate`, `mbstring`, `morton`, `openssl`, `pmmpthread`, `sockets`, `sqlite3`, `xxhash`, `yaml`, `zip`, `zlib`

## Setup and Building

1. Copy `server.properties.example` to `server.properties` and configure ports, world settings, and RCON password if enabled.
2. Package a runnable server PHAR using the build script:

```bash
php -dphar.readonly=0 build_phar.php
```

This generates `PocketMine-MP.phar` and `Axiom.phar` from `src/` and `vendor/`.
3. Start the server using `./start.sh` or directly via PHP CLI (`php PocketMine-MP.phar --no-wizard`).

## Documentation

- [docs/architecture.md](docs/architecture.md) provides a directory map for navigating `src/Axiom/` and `src/pocketmine/`.
- [CHANGELOG.md](CHANGELOG.md) tracks versioned releases (`AV` versioning scheme).
- [docs/licenses.md](docs/licenses.md) documents licensing status and third-party dependency attributions.

## License

Project-wide licensing for Axiom is currently pending final decision by the repository owner. Inherited third-party source files retain their existing copyright and license headers.
