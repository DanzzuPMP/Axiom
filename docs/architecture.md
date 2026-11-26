# Axiom Directory and Code Map

This guide maps where core systems live inside Axiom so contributors can locate and modify modules without guesswork.

## Top-Level Layout

- `src/Axiom/` - Axiom brand metadata, integrity protection, and upcoming Java Edition modules
  - `src/Axiom/Brand.php` - Canonical server identity (`Axiom`, `axiommc.bond`) and target edition constants
  - `src/Axiom/Security/IntegrityGuard.php` - Startup and runtime verification for internal folder naming and file credits
  - `src/Axiom/Security/integrity.dat` - Signed integrity manifest verified during boot and PHAR packaging
  - `src/Axiom/Java/` - Reserved namespace for Java Edition `1.21.4` (protocol `769`) implementation
- `src/pocketmine/` - Compatible server runtime, world state, gameplay logic, and Bedrock multiversion layer
  - `src/pocketmine/PocketMine.php` - Entry bootstrap, dependency checks, autoloader, and startup integrity check
  - `src/pocketmine/VersionInfo.php` - Core name, website, and version constants
  - `src/pocketmine/Server.php` - Tick loop, world/plugin management, and network interface registration
  - `src/pocketmine/Player.php` - Session state, gameplay actions, combat, item consumption, and protocol hooks
  - `src/pocketmine/network/Network.php` - Transport registry and interface polling (`SourceInterface`)
  - `src/pocketmine/network/NetworkDebugger.php` - Filtered packet and gameplay diagnostics
  - `src/pocketmine/network/mcpe/` - Bedrock transports (`RakLibInterface`, `NetherNetInterface`), adapters, protocol packets, and caches
  - `src/pocketmine/network/mcpe/multiversion/` - Block, item, actor, metadata, biome, and protocol translators across Bedrock `81..2225`
  - `src/pocketmine/nethernet/` - Built-in WebRTC / HTTP signaling transport for Bedrock `1.26.x`
  - `src/pocketmine/entity/` - Living entities, projectiles, drops, and knockback physics
  - `src/pocketmine/item/` and `src/pocketmine/inventory/` - Item registry, `0.15.10` filtering, potions, crafting, and transactions
  - `src/pocketmine/block/` and `src/pocketmine/level/` - Blocks, chunks, lighting, and world persistence
- `vendor/` - Composer PSR-4 libraries (`raklib`, `nbt`, `math`, `binaryutils`, `snooze`, `spl`)
- `docs/` - Architecture map, licensing status, and release records
- `build_phar.php` - Validates integrity and packages `src/` and `vendor/` into runnable `.phar` builds
- `server.properties.example` - Sanitized server configuration template
