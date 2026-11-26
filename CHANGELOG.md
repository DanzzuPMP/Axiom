# Changelog

All notable releases of Axiom follow the `AV{Major}.{Minor}.{Patch}[-{Revision}]` versioning scheme.

## AV1.0.0

### Summary
Initial repository baseline of Axiom supporting cross-version Minecraft Bedrock Edition gameplay from `0.15.10` through `1.26.60+` over RakNet and NetherNet transports.

### Changes
#### Added
- Added multi-version Bedrock Edition network support covering RakNet legacy protocols (`81` onward) and NetherNet WebRTC DataChannel transport (`2225` / `1.26.60+`).
- Added ZigZag signed VarInt decoding and encoding on inventory transaction sub-data (`actionType`) for Bedrock `>= 2225`, restoring melee attacks, item consumption, and splash potion throwing.
- Added unified consumable handling, potion drinking event dispatch, and stricter `MoveActorAbsolutePacket` validation restricted to ridden vehicles.
- Added unified `0.15.10` item and enchantment filtering across the creative cache, commands, crafting output, pickups, inventory transactions, and item drops.
- Added `src/Axiom/` core namespace with runtime folder, brand (`Axiom` / `axiommc.bond`), and signed credit integrity verification (`IntegrityGuard`), along with directory architecture documentation (`docs/architecture.md`).
- Added focused network gameplay diagnostics (`NetworkDebugger`) and sanitized repository configuration (`server.properties.example`, `.gitignore`).

#### Changed
- Standardized Axiom credit headers (`axiommc.bond`), unobtrusive PocketMine-MP (LGPL-3.0) attribution footers where applicable, and concise symbol-free English source comments across `src/`.

#### Fixed
- Fixed fatal `Arrow::getName()` crash when projectiles hit players by checking living entity instances before reading display names in combat debug logs.
- Fixed projectile delay and rubber-banding on `26.62` by restoring `SetActorMotionPacket::$tick = 0`, skipping `DATA_FLAG_IMMOBILE` toggling on active projectiles, and preserving item-use state when equipment slot index has not changed.
- Calibrated cross-version knockback forces (`0.40` base, `0.44` sprint, `0.40` vertical) and directional arrow knockback so `26.62` and `0.15.10` combat match vanilla behavior.

### Compatibility
- Verified by full PHP syntax lint (`1,683` files), PHAR and runtime integrity tamper tests, packet roundtrip CLI checks, and pre-refactor live two-client test logs (`0.15.10` and `26.62`) with zero server errors.

### Known Issues
- Creative-only blocks/items and extended gameplay edge cases outside melee, bow, snowballs, XP bottles, and food still require broader live regression coverage across intermediate Bedrock versions.
- Live two-client sanity run with the updated `AV1.0.0` integrity-protected PHAR should be executed on the target server after deployment.
- Java Edition (`1.21.4` / protocol `769`) support is not yet implemented in `AV1.0.0`.

### Release Artifacts
- PocketMine-MP.phar - SHA-256: 6fa43bec49815c787a318637019fc131bc7e4beac7831435350ab5cf9058b4f8
- Axiom.phar - SHA-256: 6fa43bec49815c787a318637019fc131bc7e4beac7831435350ab5cf9058b4f8
