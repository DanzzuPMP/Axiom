# Changelog

All notable releases of Axiom follow the `AV{Major}.{Minor}.{Patch}[-{Revision}]` versioning scheme.

## AV1.1.0 (2026-11-27)

Adds built-in Java Edition 1.21.4 support directly inside Axiom so Java and Bedrock players can connect to the same world with no external proxy required.

### Highlights

- Java Edition 1.21.4 players can now ping the server, sign in, load terrain chunks, move around, chat, run commands, break and place blocks, fight, and manage their inventory on the shared world.
- New items added after Minecraft 0.15.10 are filtered out in creative menus and mapped to classic equivalents so Java and Bedrock players stay on equal footing.
- Encrypted Java sessions with Mojang authentication and compressed transport are built directly into the server core.

### Added

- Built-in Java network listener, encrypted sessions, compressed transport, server list ping, and version mismatch checks (`1.21.4` required).
- Background Java world chunk encoding, lighting, heightmaps, and view-distance streaming.
- Two-way gameplay translation for player movement, block edits, chat, commands, combat, health, hunger, experience, status effects, scoreboards, titles, sounds, and openable containers.
- Automatic item enforcement keeping Java Edition 1.21.4 creative actions limited to the 0.15.10 item set.

### Changed

- Updated the shared packet broadcaster so world events, block updates, and entity movement reach connected Java clients directly without an external proxy.
- Enabled Java players to trigger crafting table windows and timed food consumption on the server loop.
- Updated internal version metadata for `AV1.1.0`.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4 | Automated connection and multiplayer tests passed (live desktop client pending) |
| Bedrock | 26.62 | Yes (verified in AV1.0.0; live cross-play with Java pending) |
| Bedrock | 0.15.10 | Yes (verified in AV1.0.0; live cross-play with Java pending) |
| Bedrock | 0.16.x - 1.21.x | Partial |

### Known issues

- Live play with a desktop Java Edition `1.21.4` client, live cross-edition sessions alongside Bedrock players, and Mojang online-mode verification against live session servers still need testing on target hardware.
- Crafting recipes and specialized secondary containers (such as furnaces and enchantment tables) on Java Edition need additional live client verification.
- Intermediate Bedrock versions (`0.16.x` through `1.21.x`) remain partially tested.

<details>
<summary>Files changed (22)</summary>

```
[+] src/Axiom/Java/Auth/JavaAuthVerifyTask.php         New (+67): verifies Java online-mode sessions asynchronously against Mojang session servers
[+] src/Axiom/Java/JavaInterface.php                   New (+291): integrates the built-in Java listener, chunk queue, and packet router into the server
[+] src/Axiom/Java/Network/JavaBinaryStream.php        New (+390): encodes and decodes Java VarInts, positions, NBT components, and item slots
[+] src/Axiom/Java/Network/JavaCipher.php              New (+154): provides AES stream cipher, RSA keypair generation, and Mojang auth hashing
[+] src/Axiom/Java/Network/JavaSocketThread.php        New (+399): runs non-blocking Java TCP I/O with optional encryption and Zlib framing on a worker thread
[+] src/Axiom/Java/Protocol/Protocol1214.php           New (+154): defines Java Edition 1.21.4 clientbound and serverbound packet identifiers
[+] src/Axiom/Java/Registry/Mappings1214.php           New (+128): translates block states, items (enforcing 0.15.10 limits), entities, effects, biomes, and sounds
[+] src/Axiom/Java/Registry/Registry1214.php           New (+178): builds configuration feature flags, known packs, tags, and dynamic world registries
[+] src/Axiom/Java/Session/JavaSession.php             New (+666): manages connection state transitions, chunk batching, keep-alives, and entity/window tracking
[+] src/Axiom/Java/Translator/InboundTranslator.php    New (+517): handles incoming Java movement, block digging, placement, combat, chat, commands, and clicks
[+] src/Axiom/Java/Translator/OutboundTranslator.php   New (+1170): translates server gameplay, world, inventory, scoreboard, and entity updates to Java 1.21.4
[+] src/Axiom/Java/World/JavaChunkEncoder.php          New (+299): converts Axiom chunks into paletted sections, heightmaps, biomes, and lighting arrays
[+] src/Axiom/Java/World/JavaChunkTask.php             New (+43): encodes Java chunk payloads off the main tick thread
[+] src/Axiom/Java/data/mappings_1214.json             New (+1): stores precomputed Java 1.21.4 block, item, entity, effect, biome, and sound lookup tables
[+] src/Axiom/Java/data/registries_1214.json           New (+351): stores dynamic 1.21.4 registry keys required during login configuration
[~] CHANGELOG.md                                       Added AV1.1.0 release notes
[~] README.md                                          Updated supported versions, roadmap, and known limitations for AV1.1.0
[~] src/Axiom/Security/integrity.dat                   Regenerated integrity manifest hashes for all protected PHP source files
[~] src/pocketmine/Player.php                          Lines 344-5279 (+220/-4): wired Java login init, async chunk loading, consumables, block use, and entity actions
[~] src/pocketmine/Server.php                          Lines 1395-1611 (+17/-1): registered the built-in Java interface and direct Java packet broadcast routing
[~] src/pocketmine/VersionInfo.php                     Lines 17-19 (+2/-2): bumped server version metadata to 1.1.0
[~] src/pocketmine/block/CraftingTable.php             Line 44 (+1/-1): enabled crafting table window open notifications for Java players
```

</details>

### Download

`PocketMine-MP.phar` and `Axiom.phar` are attached on the [AV1.1.0 release page](https://github.com/DanzzuPMP/Axiom/releases/tag/AV1.1.0).

SHA-256 (`PocketMine-MP.phar` and `Axiom.phar`): `e62d328b3b61c8355ce1c4507d7e1f11e89696a9bc4f6e52b43cf1c5ada2a432`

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
<summary>Repository contents in baseline</summary>

```
[+] .gitignore       Excludes local configs, build scripts, keys, binaries, worlds, and logs
[+] CHANGELOG.md     Tracks public release notes using AV versioning
[+] README.md        Project overview, quick start, and roadmap
[+] image/axiom.png  Axiom brand logo for the repository homepage
[+] src/             Axiom core runtime, integrity guard, and Bedrock translation layer (2,398 files)
[+] vendor/          Bundled PHP networking and utility dependencies (240 files)
```

</details>

### Download

`PocketMine-MP.phar` and `Axiom.phar` are attached on the [AV1.0.0 release page](https://github.com/DanzzuPMP/Axiom/releases/tag/AV1.0.0).

SHA-256 (`PocketMine-MP.phar` and `Axiom.phar`): `6fa43bec49815c787a318637019fc131bc7e4beac7831435350ab5cf9058b4f8`
