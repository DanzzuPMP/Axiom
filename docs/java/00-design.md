# Java Edition Support Design (`1.21.4` / Protocol `769`)

## 1. Objective and Constraints

- Target version: Minecraft Java Edition `1.21.4` (protocol `769`), chosen because `PrismarineJS/minecraft-data` (`MIT`) provides full schemas (`protocol`, `blocks`, `items`, `entities`, `biomes`, `recipes`, `commands`, `enchantments`, `effects`, `foods`, `particles`, `sounds`) and `1.21.4` already uses the modern `Handshake -> Status -> Login -> Configuration -> Play` pipeline, making future `1.21.x` / `26.1` additions incremental.
- Built-in architecture: Runs natively inside Axiom (`src/Axiom/Java/`) with zero external proxies or standalone helper processes.
- Single server state: World chunks, blocks, entities, inventory, and combat logic remain unified inside Axiom (`Server`, `Level`, `Entity`, `Player`, `Inventory`). Java and Bedrock act purely as network and protocol boundary adapters.
- Tick safety: TCP framing, VarInt decoding, AES-128-CFB8 stream ciphering, Zlib compression, and Java chunk section palette encoding must run off the main 20 TPS tick thread.
- Integrity compatibility: Any generated runtime lookup tables or non-PHP assets stay cleanly separate or under `src/Axiom/Java/` while `src/Axiom/Security/IntegrityGuard.php` and `integrity.dat` continue covering all `src/` PHP files.

## 2. Internal State and Network Mounting Points

### 2.1 Existing Axiom Hooks Verified in Source
- Interface registration: `Server::__construct()` (`src/pocketmine/Server.php`) registers network transports via `$this->network->registerInterface(SourceInterface $interface)` alongside `RakLibInterface` and `NetherNetInterface`.
- Tick polling: `Network::processInterfaces()` (`src/pocketmine/network/Network.php`) calls `$interface->process()` every server tick.
- Outbound packet dispatch: `Player::sendDataPacket()` (`src/pocketmine/Player.php`) triggers `DataPacketSendEvent` and invokes `$this->interface->putPacket($this, $packet, $needACK, $immediate)`.
- Chunk storage: `Level` stores `Chunk` (`src/pocketmine/level/format/Chunk.php`) and `SubChunk` (`SubChunk.php`) block data in legacy ID/meta arrays (`16x16x16` subchunks, `y` `0..255`), already translated for modern Bedrock via `Chunk::networkSerialize()`.

### 2.2 Proposed Java Interface & Threading Model (`src/Axiom/Java/`)

```
Java Client (TCP 25565)
   |
   v  (Dedicated Socket / Crypto / Zlib Thread + SleeperNotifier)
JavaSocketThread
   |  Handles non-blocking TCP I/O, VarInt packet framing, Zlib compression,
   |  AES-128-CFB8 encryption, Handshake/Status ping, and RSA/Auth prep.
   v  (ThreadSafeQueue -> Main Thread)
JavaInterface (implements AdvancedSourceInterface / SourceInterface)
   |  Mounts via Server::__construct() when java-enabled is true.
   |  Creates a JavaPlayerSession per connection and binds to Player.
   +---> Inbound translator: Java Play packets -> Player API calls / events
   +---> Outbound translator: putPacket(Player, DataPacket) -> Java 769 packets
   |
   v  (Offloaded Chunk Conversion)
JavaChunkTask (extends AsyncTask on Server AsyncPool)
      Converts internal 16x16x16 SubChunks (legacy ID:meta) to Java 1.21.4
      global palette chunk sections + heightmaps + light bitmasks.
```

### 2.3 Planned Module Structure
- `src/Axiom/Java/JavaInterface.php` - Implements `SourceInterface` (`start`, `process`, `putPacket`, `close`, `shutdown`), manages sessions and `JavaSocketThread`.
- `src/Axiom/Java/Network/JavaSocketThread.php` - Non-blocking PHP `socket`/`stream` TCP loop, VarInt packet framing, Zlib threshold compression, AES-128-CFB8 OpenSSL stream cipher.
- `src/Axiom/Java/Network/JavaBinaryStream.php` - Big-endian Java types (VarInt, VarLong, UTF-8 string, Position 64-bit `x/z/y`, UUID, BitSet, NBT network rootless compound for `1.21.4`).
- `src/Axiom/Java/Session/JavaSession.php` - State machine (`HANDSHAKING`, `STATUS`, `LOGIN`, `CONFIGURATION`, `PLAY`), keep-alive tracking, teleport ID ack table, entity metadata/equipment cache.
- `src/Axiom/Java/Registry/Registry1214.php` and `data/` - Generated from `PrismarineJS/minecraft-data` (`1.21.4` / `769`) for packet IDs, block state mapping (`legacyId:meta -> javaStateId`), item mapping (`0.15.10` subset), entity type IDs, biomes, and dimension/registry tags.
- `src/Axiom/Java/Translator/OutboundPacketTranslator.php` - Maps Bedrock/PMMP `DataPacket` outbound calls in `putPacket()` to Java `769` packets without altering Bedrock players.
- `src/Axiom/Java/Translator/InboundPacketTranslator.php` - Translates Java `Play` packets into unified `Player` movement, block actions, interactions, inventory actions, combat, and chat.
- `src/Axiom/Java/World/JavaChunkTask.php` - Async chunk conversion and caching into `Level` / `JavaSession`.

## 3. Translation Boundaries (Single Core, Dual Edge)

1. **Authentication and Player Identity:**
   - Java offline mode derives UUID v3 (`OfflinePlayer:<name>`) and opens `Player` via `Server::addPlayer()` / `LoginPacket`-equivalent initialization on `JavaSession` without requiring Xbox JWTs when `xbox-auth=off` or `java-online-mode=off`.
   - Online mode (`java-online-mode=true`) performs RSA encryption verification + Mojang `hasJoined` HTTP verification asynchronously in `AsyncTask` (never blocking the main tick).
2. **Coordinates and Physics Parity:**
   - Bedrock eye height (`1.62` standing, `+1.62` offset in `MovePlayerPacket`) vs Java feet position (`MovePlayerPacket` minus eye height on outbound Java, and Java `Y` plus `1.62` when feeding `Player` internal Bedrock-calibrated coordinates or using canonical feet `Player::$y`). Careful verification in Phase 4 ensures `Player::getPosition()` stays consistent so both clients see identical positions and eye angles.
3. **World Height (`0..255` vs `-64..319`):**
   - Axiom worlds use `0..255` (`16` vertical subchunks). The Java `1.21.4` `minecraft:overworld` registry codec sent during `Configuration` can configure `min_y: 0, height: 256, logical_height: 256` cleanly (`16` sections), matching Axiom's internal height with zero void offset bugs.
4. **0.15.10 Era Item Consistency:**
   - Java `1.21.4` creative/inventory sync reuses `ItemFactory::isAllowedItemIn015()` so Java players receive and use the same `0.15.10` vanilla item & enchantment set as Bedrock players.

## 4. Phased Delivery and Measurable Exit Criteria

Each checkpoint ships as a dedicated branch/commit, tested simultaneously with a real Java `1.21.4` client and a Bedrock client, with before/after logs stored under `docs/java/`:

- **Phase 1 (Current):** Architecture audit, license audit, and design approval (`docs/java/00-design.md`).
- **Phase 2 (Transport, Status, Login, Configuration):**
  - Criteria: Java `1.21.4` server list shows MOTD/player count/icon; client completes `Handshake -> Login (encryption/compression) -> Configuration (registries/tags/known_packs)` -> enters `Play` login packet without disconnect; Bedrock clients unaffected (`0` errors).
- **Phase 3 (World & Chunks):**
  - Criteria: Java `1.21.4` client receives spawn chunks within view distance, renders `0.15.10` blocks accurately (slabs, stairs, doors, torches, water, leaves, chests), sky/block light displays without black chunks, main server TPS stays >= 19.5 during chunk burst.
- **Phase 4 (Movement & Cross-Edition Sync):**
  - Criteria: Java and Bedrock players see each other move smoothly in real time with matching positions, yaw/pitch, sneaking, sprinting, and server-initiated teleports (`ConfirmTeleportation`).
- **Phase 5 (Blocks & Interaction):**
  - Criteria: Break and place blocks by Java `1.21.4` update server state, drop items, play matching sounds/particles, and replicate instantaneously to Bedrock `0.15.10` and `26.62` clients.
- **Phase 6 (Entities & Projectiles):**
  - Criteria: Spawn/despawn, item drops, arrows, snowballs, potions, and metadata flags (`on fire`, `sneaking`, `invisible`) sync accurately across Java and Bedrock.
- **Phase 7 (Inventory, Food & Effects):**
  - Criteria: Window clicks, hotbar switching, creative mode (`0.15.10` items), basic crafting, eating, potion drinking/throwing, and `MobEffect` icons/durations function cleanly on Java `1.21.4`.
- **Phase 8 (Combat Parity):**
  - Criteria: Java `1.21.4` melee and bow hits register damage, hurt animation, and calibrated knockback consistently in both directions with Bedrock `0.15.10` / `26.62` without fatal exceptions.
- **Phase 9 (Chat, Commands, Tab List & Scoreboard):**
  - Criteria: Bidirectional chat, command completion (`Commands` packet), `PlayerInfoUpdate` tab list, and plugin scoreboards operate without protocol violations.

## 5. Open Design Decisions for Owner Approval

1. Default Java TCP listen port (`25565`) and configuration keys in `server.properties.example` (`enable-java=true`, `java-port=25565`, `java-online-mode=false`, `java-compression-threshold=256`).
2. Confirmation to proceed to Phase 2 implementation (`Handshake`, `Status`, `Login`, `Configuration`) on a new feature branch (`feat/java-handshake-login`).
