# Changelog

All notable releases of Axiom follow the `AV{Major}.{Minor}.{Patch}[-{Revision}]` versioning scheme.

## AV1.0.0 (2026-11-26)

First baseline release of Axiom, bringing classic Bedrock 0.15.10 and modern Bedrock 26.62 players together into a single shared server.

### Highlights

- Players on Bedrock 0.15.10 and Bedrock 26.62 can join the same world and play together without an external proxy.
- Combat, food, potions, and projectiles work across both tested versions.
- Newer clients are kept aligned with the 0.15.10 item and enchantment set across creative menus, crafting, pickups, and commands.
- Core folder structure and Axiom file credits are protected against accidental modification.

### Added

- Support for connecting modern Bedrock 26.62 clients alongside classic Bedrock 0.15.10 clients on one server.
- Consistent 0.15.10 item and enchantment filtering across creative inventory, crafting results, item pickups, and commands.
- Startup and runtime integrity checks that protect the internal Axiom folder and credit headers.
- Clean server configuration template (`server.properties.example`), directory map, and licensing documentation.

### Changed

- Standardized clean Axiom headers (`axiommc.bond`), unobtrusive PocketMine-MP attribution where inherited, and concise English source comments across the codebase.

### Fixed

- Players on 26.62 can now hit players on older versions cleanly.
- Eating food, drinking potions, and throwing splash potions now apply effects and update inventory properly on 26.62.
- Arrows now fly smoothly on 26.62 without lagging or crashing the server when hitting a player.
- Fixed projectile jitter caused by client position overrides for entities the player is not riding.
- Calibrated melee and arrow knockback so hits between 26.62 and 0.15.10 match classic 0.15.10 feel.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Bedrock | 26.62 | Yes (pre-packaging test) |
| Bedrock | 0.15.10 | Yes (pre-packaging test) |
| Bedrock | 0.16.x - 1.21.x | Partial |
| Java | 1.21.4 | No (planned) |

### Known issues

- Intermediate Bedrock versions (`0.16.x` through `1.21.x`) and creative-only blocks still need broader live testing.
- The final integrity-protected `AV1.0.0` server build needs a quick live two-client check after deployment.
- Java Edition 1.21.4 support is not included in `AV1.0.0`.

<details>
<summary>Files added in AV1.0.0 baseline (2,648)</summary>

```
[+] .gitignore                 Excludes local configs, keys, runtime binaries, worlds, and logs
[+] CHANGELOG.md               Tracks public release notes using AV versioning
[+] README.md                  Project overview, setup instructions, and roadmap
[+] axiom.yml                  Default server engine configuration
[+] build_phar.php             Validates integrity and packages runnable server builds
[+] pocketmine.yml             Default runtime settings
[+] server.properties.example  Sanitized server configuration template
[+] start.sh                   Startup launch script
[+] docs/architecture.md       Contributor directory map (2 files in docs/)
[+] src/                       Axiom core runtime, integrity guard, and Bedrock translation layer (2,398 files)
[+] vendor/                    Bundled PHP networking and utility dependencies (240 files)
```

</details>

### Download

`PocketMine-MP.phar` and `Axiom.phar` are attached on the [AV1.0.0 release page](https://github.com/DanzzuPMP/Axiom/releases/tag/AV1.0.0).

SHA-256 (`PocketMine-MP.phar` and `Axiom.phar`): `6fa43bec49815c787a318637019fc131bc7e4beac7831435350ab5cf9058b4f8`
