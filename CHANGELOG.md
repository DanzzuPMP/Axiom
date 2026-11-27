# Changelog

All notable releases of Axiom follow the `AV{Major}.{Minor}.{Patch}[-{Revision}]` versioning scheme.

## AV1.1.6-1 (2026-11-28)

Fixes a Java Edition `1.21.4` client disconnect (`Invalid entity data item type for field 8`) caused by sending living-entity pose and item-use flags to non-living entities such as boats.

### Fixed

- Non-living entities (such as Oak Boats, minecarts, arrows, snowballs, and dropped items) no longer receive living-entity pose or hand-active metadata flags when spawning or updating near Java Edition `1.21.4` players.
- Thrown splash potion item metadata now only applies to splash potion projectile entities.

<details>
<summary>Files changed (5)</summary>

```
[~] CHANGELOG.md                                        Added AV1.1.6-1 hotfix notes
[~] README.md                                           Lines 24-76 (+2/-2): updated current release reference to AV1.1.6-1
[~] src/Axiom/Java/Translator/OutboundTranslator.php    Lines 135-683 (+20/-14): restricted living pose/using-item metadata (fields 6 and 8) to Living entities and splash potion slot metadata to SplashPotion entities
[~] src/Axiom/Security/integrity.dat                    Lines 2-29 (+3/-3): updated SHA-256 hashes and HMAC manifest signature for AV1.1.6-1
[~] src/pocketmine/VersionInfo.php                      Lines 17-19 (+2/-2): bumped BASE_VERSION to 1.1.6-1 and BUILD_NUMBER to 9
```

</details>

### Download

- `Axiom.phar` / `PocketMine-MP.phar` (`AV1.1.6-1`)
- SHA-256: `7370a68e249a2b59f6a09cf1c8d5a8be7e2d3b760991dea220a2722c7d167b22`

## AV1.1.6 (2026-11-28)

Fixes delayed damage feedback and double knockback overwrites between Java Edition `1.21.4` and Bedrock Edition, completes two-way potion, splash potion, bow, and snowball parity, and tightens `0.15.10` creative inventory item filtering.

### Fixed

- Health updates and damage effects now arrive immediately on the hit tick for Java Edition `1.21.4` and Bedrock Edition targets instead of waiting for the next server tick or TCP packet coalescing.
- Players hit by melee attacks or projectiles now receive a single clean knockback velocity update instead of a duplicate tick-delayed motion packet overwriting their movement arc.
- Melee and projectile damage notifications on Java Edition `1.21.4` now report the real damage source and attacker direction instead of treating every melee hit as an arrow hit.
- Potions and splash potions now keep their real effect types when selected in creative, held, drunk, or thrown instead of turning into plain water bottles, and splash potions now show their flying bottle color, shatter sound, and splash particles.
- Throwing snowballs, eggs, ender pearls, or splash potions from Java Edition `1.21.4` uses your current look direction immediately and no longer leaves the player stuck in an active item-use state.
- Selecting post-`0.15.10` items, modern potion variants, or unimplemented legacy blocks in Java Edition `1.21.4` creative mode now clears both the inventory slot and the held cursor and shows a short action-bar notice instead of leaving phantom items on the cursor.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4 | Live launch stability, block break/place, and Bedrock `0.15.10` + `1.17` cross-play verified in `AV1.1.5`; immediate health sync, single knockback velocity, bow shots, snowball throws, potion drinking, splash potions, and creative `0.15.10` filtering verified in `AV1.1.6` automated tests |
| Bedrock | 0.15.10 | Live cross-play tested in `AV1.1.5`; `AV1.1.6` knockback broadcast fix applies to all Bedrock clients |
| Bedrock | 26.62 | Live cross-play tested alongside `AV1.1.4` |
| Bedrock | 0.16.x - 1.21.x | Partial (live `1.17` cross-play session confirmed normal) |

### Known issues

- Unmodded vanilla Java Edition `1.21.4` clients build their creative catalogue tabs locally, so modern item icons remain visible in the creative menu UI even though Axiom blocks equipping, placing, or dropping them and resets the slot and cursor cleanly.
- Live external testing with real desktop/mobile Java `1.21.4` and Bedrock `0.15.10` clients is still recommended to confirm bow draw feel, snowball throws, potions, and knockback pacing in `AV1.1.6`.

<details>
<summary>Files changed (13)</summary>

```
[~] CHANGELOG.md                                        Added AV1.1.6 release notes
[~] README.md                                           Lines 24-82 (+4/-4): updated compatibility, roadmap, and creative filtering notes for AV1.1.6
[~] src/Axiom/Java/JavaInterface.php                    Lines 151-165 (+10/-0): added enableTcpNoDelay helper for shared-port Java connections
[~] src/Axiom/Java/Network/JavaBinaryStream.php         Lines 286-409 (+20/-4): read and write 1.21.4 potion_contents item components cleanly
[~] src/Axiom/Java/Network/JavaSocketThread.php         Line 153 (+1/-0): enabled TCP_NODELAY on dedicated-port accepted Java sockets
[~] src/Axiom/Java/Protocol/Protocol1214.php            Lines 109, 147, 151 (+3/-0): added SET_CURSOR_ITEM (0x5a), PICK_ITEM_FROM_ENTITY (0x23), and PLAYER_INPUT (0x29)
[~] src/Axiom/Java/Registry/Mappings1214.php            Lines 64-179 (+84/-2): added two-way 1.21.4 potion and tipped arrow mappings while rejecting post-0.15 effects
[~] src/Axiom/Java/Translator/InboundTranslator.php     Lines 92-559 (+62/-19): synced aim yaw/pitch on item use, added player input sprint support, cleared cursor/slots and showed notices on blocked 0.15 items
[~] src/Axiom/Java/Translator/OutboundTranslator.php    Lines 18-1244 (+95/-7): mapped real damage types and hurt tilt, splash world events/sounds, splash potion item metadata, player using-item flags, potion slot components, and cursor clearing
[~] src/Axiom/Security/integrity.dat                    Lines 2-675 (+11/-11): updated SHA-256 hashes and HMAC manifest signature for AV1.1.6
[~] src/pocketmine/Player.php                           Lines 1864-5527 (+29/-3): stopped duplicate tick-delayed knockback sends to self, flushed health immediately on hurt/heal, sent drink-finish status, and avoided stuck using-item state on throwables
[~] src/pocketmine/VersionInfo.php                      Lines 17-19 (+2/-2): bumped BASE_VERSION to 1.1.6 and BUILD_NUMBER to 8
[~] src/pocketmine/item/ItemFactory.php                 Lines 361-363 (+3/-3): excluded remaining post-0.15/unknown block IDs (122, 166, 250, 251) from 0.15 allowlist
```

</details>

### Download

- `Axiom.phar` / `PocketMine-MP.phar` (`AV1.1.6`)
- SHA-256: `317a8ad2ddb80a72340ce304f770ccfcbb2604fe8fc9d45f37b28b53bbfae848`

## AV1.1.5 (2026-11-27)

Fixes the Java Edition `1.21.4` death and respawn screen leaving killed players stuck on a loading screen instead of showing the Respawn button, and removes duplicate initial position syncs and self-target entity move updates.

### Fixed

- Dying or being removed with `/kill` on Java Edition `1.21.4` now shows the Death Screen with working Respawn and Title Screen buttons instead of entering a perpetual terrain loading screen.
- Clicking Respawn on Java Edition `1.21.4` now cleanly reloads the respawn dimension state, view center, starting terrain chunks, surrounding chunk queue, position, and full health.
- Startup on Java Edition `1.21.4` now sends a single clean initial spawn position when spawn completion already handled placement, and skips outgoing relative move updates targeting the player's own entity ID.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4 | Automated RakNet ping, Java status ping, login, initial chunk load, movement parity, `/kill` death screen, respawn button flow, and post-respawn movement checks passed (live external client re-test pending) |
| Bedrock | 26.62 | Live cross-play tested in prior session alongside AV1.1.4; no Bedrock transport changes in AV1.1.5 |
| Bedrock | 0.15.10 | Yes (verified in AV1.0.0) |
| Bedrock | 0.16.x - 1.21.x | Partial |

### Known issues

- Live logs from mobile Java launchers show client-side vertical movement steps and camera look oscillation happening on touch input even with zero server position corrections; switching touch/mouse modes or disabling launcher gyroscope sensors may be required on affected mobile launchers while desktop client testing remains pending.
- Crafting recipes and specialized secondary containers (such as furnaces and enchantment tables) on Java Edition need additional live client verification.

<details>
<summary>Files changed (9)</summary>

```
[~] CHANGELOG.md                                        Added AV1.1.5 release notes
[~] README.md                                           Lines 24-77 (+2/-2): updated current release reference for AV1.1.5
[~] src/Axiom/Java/JavaInterface.php                    Lines 21, 141-150 (+11/-0): added prepareJavaRespawn helper
[~] src/Axiom/Java/Protocol/Protocol1214.php            Line 96 (+1/-0): added PLAY_S2C_DEATH_COMBAT_EVENT (0x3e) constant
[~] src/Axiom/Java/Session/JavaSession.php              Lines 19-41, 597-745 (+99/-16): added beginRespawnSequence, sendRespawnPacket, shared writeSpawnInfo, and single initial teleport cleanup
[~] src/Axiom/Java/Translator/OutboundTranslator.php    Lines 21-137, 181, 523-549, 944, 1033-1057 (+36/-25): switched dead-state handling to zero health plus death combat event instead of premature respawn, extracted sendHealthUpdate, and guarded actor moves against viewer ID
[~] src/Axiom/Security/integrity.dat                    Lines 2-29 (+7/-7): updated SHA-256 hashes and HMAC manifest signature for AV1.1.5
[~] src/pocketmine/Player.php                           Lines 346-347, 5294-5317, 5448-5451 (+25/-0): recorded cleaned last death message, reset chunk tracking on respawn, and triggered prepareJavaRespawn
[~] src/pocketmine/VersionInfo.php                      Lines 17-19 (+2/-2): bumped BASE_VERSION to 1.1.5 and BUILD_NUMBER to 7
```

</details>

### Download

- `Axiom.phar` / `PocketMine-MP.phar` (`AV1.1.5`)
- SHA-256: `0ee4c5d91231d24170a310892d3e68cb3a97254e7497ca2f59c95dd453b417f4`

## AV1.1.4 (2026-11-27)

Delivers the player's starting chunk immediately on join, relaxes Java spawn-settle and collision reset thresholds so clients are not snapped back while terrain loads, and adds concise Java movement trace logging.

### Fixed

- Java Edition `1.21.4` clients now receive their spawn chunk right during play initialization and enter the spawned state immediately instead of waiting in mid-air for multiple async chunks.
- Pre-spawn gravity settling and minor block hitbox differences on Java Edition `1.21.4` no longer trigger repeated server position resets during normal movement.
- Added concise, rate-limited Java movement and position-sync tracing to the debug log so any remaining client-specific anomalies on mobile launchers can be diagnosed from server logs.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4 | Automated immediate spawn-chunk delivery, pre-spawn settle, movement tolerance, position reset, camera preservation, multiplayer spawn height, shared-port, dedicated-port, and chat checks passed (live external client check pending) |
| Bedrock | 26.62 | Automated NetherNet signaling and RakNet ping checks passed alongside AV1.1.4 build; live cross-play confirmation pending |
| Bedrock | 0.15.10 | Yes (verified in AV1.0.0; live cross-play with Java pending) |
| Bedrock | 0.16.x - 1.21.x | Partial |

### Known issues

- Live play on external hosting with ZalithLauncher (`1.21.4`) still needs re-testing with `AV1.1.4`; if unexpected lifting persists, the updated logs now record exact incoming client coordinates and server position syncs.
- Crafting recipes and specialized secondary containers (such as furnaces and enchantment tables) on Java Edition need additional live client verification.

<details>
<summary>Files changed (9)</summary>

```
[~] CHANGELOG.md                                        Added AV1.1.4 release notes
[~] README.md                                           Lines 24-77 (+3/-3): updated current release reference for AV1.1.4
[~] src/Axiom/Java/JavaInterface.php                    Lines 194-211 (+18/-0): added synchronous spawn-chunk delivery helper
[~] src/Axiom/Java/Session/JavaSession.php              Lines 19-681 (+59/-1): delivered spawn chunk immediately on play entry and added rate-limited movement/position diagnostics
[~] src/Axiom/Java/Translator/InboundTranslator.php     Lines 36-47 (+2/-0): traced incoming Java position and position-look updates
[~] src/Axiom/Java/Translator/OutboundTranslator.php    Lines 501-506 (+2/-0): traced server-to-client position reset and teleport packets
[~] src/Axiom/Security/integrity.dat                    Lines 2-1698 (+8/-8): updated integrity manifest hashes for protected PHP source files
[~] src/pocketmine/Player.php                           Lines 642-3208 (+19/-3): spawned Java players on first chunk, ignored minor pre-spawn settle, and relaxed Java hitbox revert threshold
[~] src/pocketmine/VersionInfo.php                      Lines 17-19 (+2/-2): bumped server version metadata to 1.1.4
```

</details>

<details>
<summary>Checksums (SHA-256)</summary>

```
PocketMine-MP.phar   20d66100029e8a33e934ae7783861f8097bb0d9a9a8efdb7094a22732f24bb8d
Axiom.phar           20d66100029e8a33e934ae7783861f8097bb0d9a9a8efdb7094a22732f24bb8d
```

</details>

## AV1.1.3 (2026-11-27)

Fixes abnormal upward floating and camera rubberbanding experienced by Java Edition `1.21.4` players right after entering the world, and aligns remote player spawn heights.

### Fixed

- Java Edition `1.21.4` players no longer float upward step by step or suffer repeated camera snap-backs upon joining the world.
- Initial chunk loading now starts cleanly before positioning the player, reduces spawn chunk wait stalls, and avoids re-queueing Java chunks that are already being encoded.
- Position resets keep the player at exact foot height without millimeter upward creep and preserve the player's current camera angle instead of yanking view rotation backward.
- Ground state (`onGround`) and player eye-to-feet height offsets now stay synchronized between Java Edition clients and the server during movement.
- Remote players spawned on Java Edition screens now appear at ground level instead of below their feet.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4 | Automated spawn, chunk loading, normal movement, position reset, camera preservation, multiplayer spawn height, shared-port, dedicated-port, and chat tests passed (live external client check pending) |
| Bedrock | 26.62 | Automated NetherNet signaling and RakNet ping checks passed alongside AV1.1.3 build; live cross-play confirmation pending |
| Bedrock | 0.15.10 | Yes (verified in AV1.0.0; live cross-play with Java pending) |
| Bedrock | 0.16.x - 1.21.x | Partial |

### Known issues

- Live play on external hosting with a real Java Edition `1.21.4` desktop/mobile launcher (such as ZalithLauncher) and Bedrock `26.62` together still needs confirmation after updating the server archive.
- Crafting recipes and specialized secondary containers (such as furnaces and enchantment tables) on Java Edition need additional live client verification.

<details>
<summary>Files changed (8)</summary>

```
[~] CHANGELOG.md                                        Added AV1.1.3 release notes
[~] README.md                                           Lines 24-77 (+3/-3): updated current release reference and Java checklist for AV1.1.3
[~] src/Axiom/Java/Session/JavaSession.php              Lines 68-651 (+30/-7): sent chunk load start before initial spawn position and gated stale pre-confirm movement packets
[~] src/Axiom/Java/Translator/InboundTranslator.php     Lines 35-185 (+21/-10): synced onGround flags, used exact eye-to-feet offset, and skipped pre-spawn look-only movement updates
[~] src/Axiom/Java/Translator/OutboundTranslator.php    Lines 20-528 (+19/-7): fixed remote player spawn foot height, exact reset feet Y, and relative camera flags on position resets
[~] src/Axiom/Security/integrity.dat                    Lines 13-1698 (+6/-6): updated integrity manifest hashes for protected PHP source files
[~] src/pocketmine/Player.php                           Lines 381-1216 (+9/-2): deduplicated in-flight Java chunks and capped Java spawn chunk threshold
[~] src/pocketmine/VersionInfo.php                      Lines 17-19 (+2/-2): bumped server version metadata to 1.1.3
```

</details>

<details>
<summary>Checksums (SHA-256)</summary>

```
PocketMine-MP.phar   e85bdfb60ef855bb0d6a4900a08c56127f5c4f30b2a3f141087c430bf8ea549d
Axiom.phar           e85bdfb60ef855bb0d6a4900a08c56127f5c4f30b2a3f141087c430bf8ea549d
```

</details>

## AV1.1.2 (2026-11-27)

Fixes missing Bedrock `26.62` and Java Edition configuration defaults when generating `server.properties`, and resolves a Java Edition `1.21.4` registry loading crash during world join.

### Fixed

- Newly created or updated `server.properties` files now include `server-udp-ports`, `advertised-ip`, `transport`, `enable-java`, `java-port`, `java-online-mode`, and `java-compression-threshold` so hosting admins can configure Bedrock `26.62` and Java access in one place.
- Bedrock `26.62` secondary UDP port (`server-udp-ports`), `advertised-ip`, and `transport` settings in `server.properties` now take priority over fallback defaults in `pocketmine.yml`, fixing servers that previously fell back to an unforwarded UDP port or failed to answer pings.
- Java Edition `1.21.4` clients no longer disconnect on the registry loading screen with unbound enchantment or biome tag errors when finishing configuration.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4 | Automated tag registry validation, shared-port, dedicated-port, chunk loading, and multiplayer tests passed (live external client check pending) |
| Bedrock | 26.62 | Automated NetherNet endpoint, signaling probe, and RakNet ping checks passed; live 26.62 join verification pending |
| Bedrock | 0.15.10 | Yes (verified in AV1.0.0; live cross-play with Java pending) |
| Bedrock | 0.16.x - 1.21.x | Partial |

### Known issues

- Live play on external hosting with a Java Edition `1.21.4` client and Bedrock `26.62` client together still needs confirmation after updating the server archive.
- Crafting recipes and specialized secondary containers (such as furnaces and enchantment tables) on Java Edition need additional live client verification.

<details>
<summary>Files changed (11)</summary>

```
[+] src/Axiom/Java/data/tags_1214.json                              New: vanilla 1.21.4 tag definitions mapped to protocol registry entries
[~] CHANGELOG.md                                                    Added AV1.1.2 release notes
[~] README.md                                                       Updated current release reference and roadmap notes for AV1.1.2
[~] src/Axiom/Java/JavaInterface.php                                Lines 94-95 (+2/-1): prioritized server.properties for transport mode
[~] src/Axiom/Java/Registry/Registry1214.php                        Lines 71-105 (+35/-0): loaded and encoded full 1.21.4 registry tags payload
[~] src/Axiom/Java/Session/JavaSession.php                          Line 494 (+1/-1): sent populated 1.21.4 registry tags during configuration
[~] src/Axiom/Security/integrity.dat                                Regenerated integrity manifest hashes for all protected PHP source files
[~] src/pocketmine/Server.php                                       Lines 1141-1397 (+10/-1): added complete NetherNet and Java defaults to server.properties and checked server.properties transport first
[~] src/pocketmine/VersionInfo.php                                  Lines 17-19 (+2/-2): bumped server version metadata to 1.1.2
[~] src/pocketmine/network/mcpe/RakLibInterface.php                 Lines 74-75 (+2/-1): prioritized server.properties for transport mode
[~] src/pocketmine/network/mcpe/nethernet/NetherNetInterface.php    Lines 145-208 (+9/-5): read server-udp-ports, advertised-ip, transport, server-ip, and server-portv6 from server.properties first
```

</details>

### Download

`PocketMine-MP.phar` and `Axiom.phar` are attached on the [AV1.1.2 release page](https://github.com/DanzzuPMP/Axiom/releases/tag/AV1.1.2).

SHA-256 (`PocketMine-MP.phar` and `Axiom.phar`): `a8d8822c42c1972d826837dcfecebc74d4b92a1fe4fd72a1e3ef130acdbfe63b`

## AV1.1.1 (2026-11-27)

Fixes Java Edition 1.21.4 server list ping and connection errors on single-port hosting setups by allowing Java players to connect directly on the main server port as well as a dedicated Java port.

### Fixed

- Java Edition 1.21.4 clients can now ping and join directly on the shared server port without hitting the internal signaling responder or timing out on server status checks.
- Unavailable or already-used dedicated Java ports no longer stop startup when shared-port handling is active.
- Fixed status list text encoding for server descriptions containing non-ASCII characters and expanded creative item component handling so modern item clicks do not drop connections.

### Added

- Automatic sharing of the main server port between Bedrock signaling requests and incoming Java Edition handshakes.
- Legacy server list ping responses so older server-status checkers and client fallbacks also see the server online.
- Support for reading Java listener settings (`enable-java`, `java-port`, `java-online-mode`, `java-compression-threshold`) from both `server.properties` and `pocketmine.yml`, plus default entries in `pocketmine.yml`.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4 | Automated connection, shared-port, dedicated-port, and multiplayer tests passed (live client check pending) |
| Bedrock | 26.62 | Yes (verified in AV1.0.0; live cross-play with Java pending) |
| Bedrock | 0.15.10 | Yes (verified in AV1.0.0; live cross-play with Java pending) |
| Bedrock | 0.16.x - 1.21.x | Partial |

### Known issues

- Live play on external hosting with a desktop or mobile Java Edition 1.21.4 client, live Bedrock cross-play, and live Mojang online-mode authentication still need confirmation after updating the server archive.
- Crafting recipes and specialized secondary containers (such as furnaces and enchantment tables) on Java Edition need additional live client verification.

<details>
<summary>Files changed (13)</summary>

```
[+] src/Axiom/Java/Network/JavaFrameCodec.php                  New (+193): shared Java framing, compression, handshake sniffing, and legacy ping codec
[~] CHANGELOG.md                                               Added AV1.1.1 release notes
[~] README.md                                                  Updated current release info and shared-port note for AV1.1.1
[~] src/Axiom/Java/JavaInterface.php                           Lines 13-571 (+332/-40): added shared-port adoption, dual config lookup, legacy ping reply, and port fallback
[~] src/Axiom/Java/Network/JavaBinaryStream.php                Lines 333-347 (+14/-3): added parsing support for additional item stack components
[~] src/Axiom/Java/Network/JavaSocketThread.php                Lines 15-294 (+44/-135): reused shared Java framing codec and added shutdown status helper
[~] src/Axiom/Java/Session/JavaSession.php                     Line 322 (+1/-1): added UTF-8 safe JSON flags for status ping replies
[~] src/Axiom/Security/integrity.dat                           Regenerated integrity manifest hashes for all protected PHP source files
[~] src/pocketmine/Server.php                                  Line 1395 (+1/-1): allowed toggling Java support from server.properties as well as pocketmine.yml
[~] src/pocketmine/VersionInfo.php                             Lines 17-19 (+2/-2): bumped server version metadata to 1.1.1
[~] src/pocketmine/nethernet/signaling/http/HttpConnection.php Lines 68-369 (+31/-1): detected Java handshakes early and detached sockets without closing them
[~] src/pocketmine/nethernet/signaling/http/HttpSignaling.php  Line 91 (+13/-1): forwarded detached Java sockets to the built-in Java interface
[~] src/pocketmine/resources/pocketmine.yml                    Line 194 (+6/-0): documented default Java listener configuration keys
```

</details>

### Download

`PocketMine-MP.phar` and `Axiom.phar` are attached on the [AV1.1.1 release page](https://github.com/DanzzuPMP/Axiom/releases/tag/AV1.1.1).

SHA-256 (`PocketMine-MP.phar` and `Axiom.phar`): `140249d2ef57c0f8afd920ac3e949be2120f3bef9692f23fe5d5a9632d342fa1`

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
