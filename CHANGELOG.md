# Changelog

All notable releases of Axiom follow the `AV{Major}.{Minor}.{Patch}[-{Revision}]` versioning scheme.

## AV1.3.2-3

Boat buoyancy & `0.15.10` steering, Horse inventory container UI mapping & gallop speed calibration, End Portal cooldown guard, and balanced Overworld biome distribution.

### Fixed & Improved

- **Boat Buoyancy & Legacy Steering (`ActorMetadataList`, `entity/vehicle/Boat`):**
  - Added `DATA_FALL_DAMAGE_MULTIPLIER` (`111`), `DATA_NAME_RAW_TEXT` (`112`), `DATA_CAN_RIDE_TARGET` (`113`), `DATA_IS_BUOYANT` (`119`), and `DATA_BUOYANCY` (`121`) to `ActorMetadataList::METADATA[PROTOCOL_428]` so modern Bedrock clients (`1.21+` / `26.70`) receive full boat buoyancy metadata instead of sinking.
  - Expanded `Boat::findWaterSurfaceY()` upward scan (`+16` blocks) so submerged boats always recover to the water surface.
  - Added `< PROTOCOL_649` (`0.15.10`–`1.20.x`) boat steering via `PlayerInputPacket` inside `Boat::onUpdate()` and enabled `broadcastLink()` for `< PROTOCOL_90` viewers.
- **Horse Equipment UI & Speed Calibration (`BaseInventory`, `ArmorInventory`, `AbstractHorse`):**
  - Added `BaseInventory::getContainerUIId()` (`HorseInventory=27`, `ArmorInventory=6`, `OffHand=34`, `PlayerInventory=29`, `Cursor=59`, `ShulkerBox=30`, `Chest/Container=7`, etc.) and populated `FullContainerName` in `InventoryContentPacket` & `InventorySlotPacket` for `PROTOCOL_729+` (`26.70`), fixing horse saddle/armor slot interaction.
  - Scaled `< PROTOCOL_649` server-driven horse gallop speed in `AbstractHorse::moveWithHeading()` (`0.50x`) to prevent excessive speed on `0.15.10`, and updated `onBehaviorUpdate()` while ridden.
- **End Portal & Biome Balance (`Player`, `level/generator/normal/Normal`):**
  - Guarded `Player::isInsideOfEndPortal()` with `portalCooldownTick` (`100`-tick cooldown) to prevent double `ChangeDimensionPacket` transitions across End/Overworld portals.
  - Tuned `Normal::sampleColumn()` mountain/climate thresholds so `Forest`, `Birch Forest`, and `Plains` appear in natural ratios alongside `Mountains`, `Taiga`, `Ice Plains`, `Desert`, and `Swamp`.

## AV1.3.2-2

Cross-edition fixes across MCPE `0.15`/`0.17`, Java `1.21.4`, Bedrock `26.70`, worldgen ore placement, and documentation web cleanup.

### Fixed & Improved

- **MCPE `0.17` (`proto=91`) Terrain & Legacy End Gateway (`Chunk`, `LevelChunkPacket`, `Player`):**
  - Aligned `getDimensionChunkBounds()` and `networkSerialize()` chunk serialization on `PROTOCOL_91` and removed the extra `LevelChunkPacket` `$order` byte on `< PROTOCOL_91` so `0.17` clients load terrain instead of falling into the void.
  - Extended legacy `0.14`/`0.15` upward End Gateway beam particles up toward sky height.
- **Entity Death & Dismount Safety (`Living`, `Player`, `Horse`, `Entity`):**
  - Added `$this->level` null/closed guards before dropping items, XP, and horse contents during `onDeath()`.
  - Granted AntiCheat movement grace on `dismountEntity()` to prevent false dismount rubber-banding.
- **Java `1.21.4` Parity (`Level`, `JavaChunkEncoder`, `OutboundTranslator`, `JavaSession`, `JavaSkinHelper`):**
  - Excluded the placing Java player from duplicate server `SOUND_PLACE` broadcasts in `Level::useItemOn()`.
  - Added synthetic `END_PORTAL` (`14`) and `END_GATEWAY` (`22` with `Age`/`ExactTeleport` NBT) block entities to Java chunk snapshots and block updates so End exit portals and gateway beams render properly.
  - Fixed NPC spawned equipment packets (`set_equipment`), persisted hologram ArmorStand EID state in `JavaSession` to stop nametag flicker, and cached signed Mojang skin hashes for synchronous NPC skin resolution.
- **Horse & Boat Movement (`ContainerOpenPacket`, `HorseInventory`, `AbstractHorse`, `item/Boat`, `entity/vehicle/Boat`, `Player`):**
  - Enabled `entityUniqueId` in `ContainerOpenPacket` starting at `PROTOCOL_81` with integer block coordinates in `HorseInventory::onOpen()` so MCPE `0.15` opens horse inventories.
  - Enabled smooth client-predicted rider movement on tamed+saddled horses (`>= PROTOCOL_649`) and clamped ridden boat Y above water surfaces (`findWaterSurfaceY()`), plus fluid raycast placement in `item\Boat::onClickAir()` so boats can be placed directly on water from Java `1.21.4`.
- **Worldgen Ores & Docs Web (`Ore`, `docs/app.js`, `docs/index.html`):**
  - Added `Ore::isSurfaceOrWaterExposed()` to avoid exposed surface/underwater ore blocks.
  - Rendered bold/inline-code markdown cleanly across changelog and release notes in `docs/app.js` and removed asset download boxes from `#downloads`.

## AV1.3.2-1

Dedicated Bedrock `26.70` (`proto=2259`) block palette, item palette, data-driven block entries, and voxel shape binary alignment, plus classic MCPE `< 0.16` block-place sound cleanup.

### Fixed & Improved

- **Bedrock `26.70` (`proto=2259`) Block & Item Palette Parity (`BlockPalette2259`, `ItemPalette2259`, `BlockPalette`, `ItemPalette`, `ChunkRequestTask`, `StartGamePacket`, `VoxelShapesPacket`):**
  - Added dedicated `BlockPalette2259` backed by `vanilla/palette/2259/runtime_block_states.dat` (`3,185` legacy block states mapped to exact `1.26.70` `runtimeId` indices including `air=19888`, `stone=3524`, `grass_block=17307`, `dirt=15657`) and updated `ChunkRequestTask` worker fallback for `>= PROTOCOL_2259`, resolving shifted solid-air/wrong-block rendering and client chunk-mesh stalls.
  - Added protocol-specific `vanilla/palette/2259/data_driven_blocks.nbt` (`125` entries) and `vanilla/palette/2259/voxel_shapes.bin` (`287` shapes) selection in `StartGamePacket` and `VoxelShapesPacket`.
  - Added `ItemPalette2259` backed by `vanilla/items/2259/required_item_list.json` (`2,109` entries for `1.26.70`) and registered it in `ItemPalette`.
- **Classic MCPE `< 0.16` (`< PROTOCOL_90`) Sound Fallback (`Level`):**
  - Removed the mismatched `EVENT_SOUND_DOOR_BUMP` (`1010`) fallback on `LevelSoundEventPacket::SOUND_PLACE` for `< PROTOCOL_90` viewers.

## AV1.3.2

Bedrock `26.50–26.70` protocol support & persona/NetherNet fixes, `1.21.130` (`proto=898`) Creative category regression fix, classic MCPE `0.14.0`/`0.14.3` chunk-hack stability, and `0.15.10` block-place sound fallback.

### Fixed & Improved

- **Bedrock `26.70` (`proto=2259`) Wire Alignment (`ProtocolInfo`, `ProtocolConvertor`, `PacketPool`, `PacketsIds2259`, `NetworkSettingsPacket`, `TextPacket`, `PlaySoundPacket`, `TransferPacket`, `CommandOutputPacket`, `CommandBlockUpdatePacket`, `StructureBlockUpdatePacket`):**
  - Added native `PROTOCOL_2259` mapping and packet ID table (removing deprecated `ADD_VOLUME_ENTITY_PACKET` and `REMOVE_VOLUME_ENTITY_PACKET`).
  - Added trailing protocol `2259` wire fields (`NetworkSettingsPacket::$sctpRecoveryProfile`, `TextPacket::$queue` on translation/popup messages, `PlaySoundPacket`, `TransferPacket`, `CommandOutputMessage`, `CommandBlockUpdatePacket`, `StructureBlockUpdatePacket`).
- **Bedrock `26.50` (`proto=2193`) Compatibility & Transaction Split (`ProtocolInfo`, `ProtocolConvertor`, `PacketPool`, `BlockPalette`, `ItemPalette`, `CommandArgumentTypeIds`, `PlayerListPacket`, `PlayerSkinPacket`, `StartGamePacket`, `LevelChunkPacket`, `NetworkBinaryStream`, transaction data):**
  - Enabled `PROTOCOL_2193` pre-login acceptance, palette fallback, and packet routing while preserving `< 2225` vs `>= 2225` field boundaries (`Skin.PlayFabId`, `StartGamePacket`, `LevelChunkPacket`, `UseItemTransactionData`, `ReleaseItemTransactionData`, `UseItemOnEntityTransactionData`, `PlayerAuthInputPacket`).
- **Bedrock `26.40+` / `26.60–26.66` Persona Tint Wire Mapping & NetherNet Stability (`NetworkBinaryStream`, `Session`, `Player`):**
  - Mapped persona tint piece types on `>= PROTOCOL_2193` (`personaPieceTintWireType` / `personaPieceTintLoginType`) so wire packets emit `mouth` / `eyes` instead of raw `persona_mouth`, eliminating `PlayerListPacket` (`0x3f`) validation disconnects.
  - Guarded closed WebRTC channels in `Session::send()` (both pre-send and on `TransportException`) to report `PEER_DISCONNECT` / `CONNECTION_FAILED` instead of `SEND_FAILED`, and capped `NetherNetInterface` initial chunk bursts in `Player::sendNextChunk()`.
- **Bedrock `1.21.130` (`proto=898`) `CreativeGroupEntry` Fix (`CreativeGroupEntry`):**
  - Restricted 1-byte `categoryId` encoding/decoding to `>= PROTOCOL_2193`, restoring `int32` (`getLInt`/`putLInt`) for protocols `776–1001` (`1.21.60–1.26.35`, including `1.21.130` `proto=898`).
- **Classic MCPE `0.14.0`/`0.14.3` Stability & `0.15.10` Place Sound (`Player`, `Level`):**
  - Fixed operator precedence in `Player::onUpdate()` (`!$this->getProtocol() < ProtocolInfo::PROTOCOL_130` -> `$this->getProtocol() < ProtocolInfo::PROTOCOL_130`) and gated `< PROTOCOL_130` `chunkHack` with `$chunkHackDone` to trigger once after initial spawn chunks finish instead of spamming `ChunkRadiusUpdatedPacket` on every chunk.
  - Added `LevelEventPacket::EVENT_SOUND_DOOR_BUMP` fallback in `Level::broadcastLevelSoundEvent()` for non-Java `< PROTOCOL_90` viewers when placing blocks.

## AV1.3.1-6

Multi-version regression & stability fixes across classic MCPE (`0.14–0.15`), Bedrock (`1.21.50–1.26.66+`, especially `1.21.130` protocol `898`), Java Edition windows, and AntiCheat/Entity tick safety.

### Fixed & Improved

- **MCPE `0.15` (`proto=81`) `BatchPacket` Login Framing (`BatchPacket`):**
  - Restored `BatchPacket::getPackets()` to `UnsignedVarInt` sub-packet framing (`getString()`) instead of reading 4-byte `getInt()` lengths on `< PROTOCOL_90`, resolving `Not enough bytes left in buffer` immediately after handshake.
- **MCPE `0.14` (`proto=70`) Chunk Radius & Terrain Loading (`PacketsIds70`, `Player`):**
  - Registered missing `0xc4–0xca` protocol 70 packet IDs including `REQUEST_CHUNK_RADIUS_PACKET (0xc8)` and `CHUNK_RADIUS_UPDATED_PACKET (0xc9)` so `0.14` clients set `viewDistance` and receive chunks instead of stalling on *Building Terrain*.
  - Included RakNet protocol `<= 7` in initial `Player` constructor protocol detection for `0.14` clients.
- **Bedrock `1.21.130` (`proto=898`) & Modern Wire Parity (`AvailableCommandsPacket`, `CommandRequestPacket`, `CommandOutputPacket`, `InteractPacket`, `NetworkBinaryStream`, `MobEffectPacket`, `PacketsIds818`):**
  - Fixed `AvailableCommandsPacket`, `InteractPacket`, `CommandRequestPacket`, and `CommandOriginData` gating so `>= PROTOCOL_898` (`1.21.130+`) uses string command permissions, 32-bit enum/subcommand indexes, optional `Interact` vector position, and string command origins/versions instead of waiting until `PROTOCOL_2225`.
  - Updated `CommandOutputPacket` for `>= PROTOCOL_898`, constrained `MobEffectPacket::$ambient` to `>= PROTOCOL_898` (protecting `1.21.50–1.21.124`), and restored `PacketsIds800` entries (including `SERVERBOUND_LOADING_SCREEN_PACKET = 0x138`) in `PacketsIds818`.
- **Java Edition Container Close & Server Stability (`InboundTranslator`, `AntiCheatManager`, `Entity`, `Player`):**
  - Skipped `Player::removeWindow()` when closing fixed window `0` (`PlayerInventory`) on Java `container_close`.
  - Replaced invalid `Block::isFullBlock()` call in `AntiCheatManager::checkMovement()` with `!$block->isTransparent() && $block->isSolid()`.
  - Added `$this->level === null` guards in `Entity::isInsideOfSolid()` / `isInsideOfLava()` / `isInsideOfWater()` and early disconnect exit in `Player::onUpdate()` after `processMostRecentMovements()` to prevent post-kick crashes.

## AV1.3.1-5

Bedrock `1.21.50–1.26.66+` protocol & handshake fixes (`ResourcePackStackPacket` / `StartGamePacket` / `BiomeDefinitionData` / `TextPacket` / `AnimatePacket`), pre-login disconnect crash guard, and cross-version MCPE `0.14–1.26+` item/palette/crafting parity.

### Fixed & Improved

- **Bedrock `1.21.50` (`proto=766`) Broken Packet & Early Disconnect Crash (`ResourcePackStackPacket`, `Player`, `Entity`, `AntiCheatManager`, `WorldBorder`):**
  - Fixed `ResourcePackStackPacket` omitting `behaviorPackStack` starting at `>= PROTOCOL_729`; Bedrock `1.21.30–1.21.124` (`729–859`) still requires `behaviorPackStack` on the wire and only removes it at `PROTOCOL_898` (`1.21.130`).
  - Added `Entity::hasId()` and null-ID guards in `Player::close()`, `AntiCheatManager::removePlayer()`, and `WorldBorder::forgetPlayer()` so disconnects occurring before `completeLoginSequence()` no longer trigger `Entity::getId()` `TypeError` crashes.
- **Full Bedrock `1.21.90–1.26.66.1+` Protocol & Palette Alignment (`ProtocolInfo`, `ProtocolConvertor`, `StartGamePacket`, `TextPacket`, `AnimatePacket`, `BiomeDefinitionData`, `NetworkBinaryStream`):**
  - Added explicit `PROTOCOL_827`, `PROTOCOL_844`, `PROTOCOL_859`, `PROTOCOL_898`, and `PROTOCOL_924` mappings in `ProtocolInfo` / `ProtocolConvertor`, and expanded `ProtocolInfo::isAcceptedProtocol()` across `818–1199` so `819` (`1.21.93/94`) and `1.26.0–1.26.30` connect on their native protocol instead of falling back to `0.15`.
  - Updated `StartGamePacket` (`ownerIdentifier` for `818..<924`, `enableTickDeathSystems` for `827..859`, and `ServerJoinInformation` + `ServerTelemetryData` for `924..<2225`), `BiomeDefinitionData` (`foliageSnow` + non-optional biome ID at `>= 844`), `GameRules` (`IntGameRule` LE integer encoding for non-StartGame packets at `>= 844`), `TextPacket` (`categoryDummyStrings` at `898..<924`), and `AnimatePacket` (`859` & `898..924`).
  - Fixed `ItemPalette` duplicate `PROTOCOL_475` key restoring `ItemPalette486`, registered `BlockPalette408` in `BlockPalette`, and registered `PacketsIds630` in `PacketPool`.
- **Cross-Version Item IDs, Shields, Crafting & Classic MCPE `0.14–0.15` Wire Fixes (`NetworkBinaryStream`, `CraftingDataPacket`, `CraftingDataBuildTask`, `BatchPacket`, `ContainerOpenPacket`, `DisconnectPacket`, `MultiversionEnums`):**
  - Fixed `NetworkBinaryStream::putSlot()` (`< 429`) and `putItemStack()` (`>= 429`) to check legacy item ID for `SHIELD` extra data instead of runtime network ID (resolving `419..428` Nether Brick runtime `513` collisions and `429..568` Shield extra data mismatches).
  - Fixed `NetworkBinaryStream::getAttributeList()` `< 90` short strings + legacy attribute name reverse lookup (`MultiversionEnums::getAttributeIdByName()`), fixed `ContainerOpenPacket` hardcoded `CONTAINER` slot count (`27`) for `<= 105`, and initialized `DisconnectPacket::$reason = 0` for `>= 622`.
  - Fixed `CraftingDataBuildTask` missing `ProtocolInfo` import, `CraftingDataPacket` entry header `< 90` / `priority >= 361` / furnace data masking, signed `getRecipeIngredient()` net IDs (`>= 553`), and `BatchPacket::getPackets()` `< 90` framing.

## AV1.3.1-4

Cross-edition Java & Bedrock Horse/Workbench/Chest/Rail parity, AntiCheat & disconnect stability, MCPE `0.15` mount/rotation alignment, and Minecart slope physics.

### Fixed & Improved

- **Java Edition Windows, Block Entities, Rails & Horses (`JavaProtocol`, `JavaMappings`, `JavaChunkEncoder`, `InboundTranslator`, `OutboundTranslator`):**
  - Fixed Crafting Table crash caused by missing `$player` argument in `OutboundTranslator::sendOpenWindow()`, and fixed reopening Chests/containers a second time by calling `$player->removeWindow()` on Java `container_close`.
  - Emitted chunk `blockEntities` (`JavaChunkEncoder::snapshotChunk()`, `encodeMapChunkPayload()`) and `block_entity_data` on `UpdateBlockPacket` so Chests, Furnaces, Signs, and other block entities render reliably instead of turning invisible.
  - Mapped all shapes and powered states for Rails (`66`), Powered Rails (`27`), Detector Rails (`28`), Activator Rails (`126`), and Stone/Wood/Weighted Pressure Plates (`70`, `72`, `147`, `148`) across `1.21.4` and `26.1 – 26.3`.
  - Added full Java Horse support (`open_horse_window`, `update_attributes` for jump strength and speed, horse metadata/flags/variant, body armor slot `6`, and `player_command` actions across `1.21.4` and `26.x`).
- **MCPE `0.15` & Modern Bedrock Horse Parity (`AbstractHorse`, `Horse`, `HorseInventory`, `MoveActorAbsolutePacket`, `Player`, `PlayerNetworkSessionAdapter`, `Entity`):**
  - Fixed `0.15` (`proto=81`) `MoveActorAbsolutePacket` rotation order to `($pitch, $yaw, $headYaw)`, filtered `DATA_OWNER_EID` from `< PROTOCOL_90` horse metadata, prevented server horse positions from being overwritten by client `MoveActorAbsolute` / `PlayerAuthInput` packets, stopped `mountEntity()` from flicking rider camera, preserved `rearingCounter` on `throwRider()`, synced `HorseInventory` slot `0` saddle state, and cleared horizontal motion on `onRiderLeave()`.
  - Scaled Bedrock `26.66+` Horse jump strength cleanly via `tickJumpCharge()` / `setJumpPower()` and prevented hold-to-jump from restarting `beginJumpCharge()` mid-charge.
- **AntiCheat, Null Inventory Safety & Minecart Slope Physics (`Player`, `Minecart`):**
  - Merged duplicate `ACTION_CONTINUE_BREAK` cases and recorded `AntiCheatManager::recordStartBreak()` when player aim drags onto a new block mid-swing, eliminating `FastBreak` false positives.
  - Added null/connection guards in `Player::sendContents()` and `Player::doCloseInventory()` to prevent fatal crashes on early disconnect or AntiCheat kick.
  - Added `y + 1` track checks in `Minecart::findCurrentRail()` and sub-step movement so carts climb ascending slopes smoothly without clipping, and capped manual rider push below `0.20` on normal rails so `PoweredRail` stays distinctly faster.

## AV1.3.1-3

PHP 7-to-8 legacy plugin PHAR runtime compatibility improvement.

### Fixed & Improved

- **PHAR Plugin Compatibility Loader (`ThreadSafeClassLoader`, `LegacyPhpCompat`):**
  - Preserved `Phar::running()` return values for `.phar` plugin files rewritten through Axiom's runtime PHP 7 compatibility cache (`v4` cache key) via `LegacyPhpCompat::pharRunning()`, preventing false-positive unpacked execution checks in packaged plugins.

## AV1.3.1-2

Undefined sound constant crash fixes, full MCPE `0.15` & modern Bedrock Horse parity (tamed inventory opening, hold-to-charge Horse jump bar on XP HUD, coat/marking variants, and head/neck rotation alignment).

### Fixed & Improved

- **Sound Constant Crash & Event Fixes (`OutboundTranslator`, `Player`, `Furnace`):**
  - Removed undefined `LevelSoundEventPacket::SOUND_ITEM_BREAK` reference causing fatal crashes when Java and Bedrock clients share sound events, and fixed undefined `SOUND_ANVIL_BREAK` (`Player`) & `SOUND_ORB` (`Furnace`) to use `LevelEventPacket::EVENT_SOUND_ANVIL_BREAK` and `LevelEventPacket::EVENT_SOUND_ORB`.
- **Tamed Horse Inventory Opening (`Player`, `Horse`, `HorseInventory`, `AbstractHorse`):**
  - Added legacy `0.15` (`proto=81`) `DATA_HORSE_FLAGS` (`0x02` tamed, `0x04` saddled, `0x08` chested, `0x40` rearing) translation, `ContainerOpenPacket` horse entity ID binding (`x = entityId`) for `< PROTOCOL_90`, sneak-interact priority when tamed, and `InteractPacket::ACTION_OPEN_INVENTORY` handling for `target === 0`, player ID, or riding horse ID.
- **Hold-to-Charge Horse Jump & XP Bar Meter (`AbstractHorse`, `AttributeNameIds`, `RiderJumpPacket`, `Player`, `PlayerNetworkSessionAdapter`):**
  - Registered `Attribute::HORSE_JUMP_STRENGTH => "horse.jumpStrength"` for `PROTOCOL_81`, synced `HORSE_JUMP_STRENGTH` on spawn (`< PROTOCOL_90`) and mount (`onRiderMount`), fixed `RiderJumpPacket` `getInt()`/`putInt()` decoding for `< PROTOCOL_90`, and replaced instant max-jump triggers in `PlayerInputPacket` / `PlayerAuthInputPacket` with hold-to-charge release + `RiderJumpPacket` integration.
- **Horse Variant Variety & Head/Neck Alignment (`AbstractHorse`, `Mob`, `Entity`, `EntityMetadataProperties`):**
  - Mapped legacy packed Horse variant `color | (markVariant << 8)` to wire ID `20` (`DATA_BOAT_COLOR`) and horse type `0` to wire ID `19` (`DATA_SWELL`) for `0.15`, kept `DATA_VARIANT` + `DATA_MARK_VARIANT` for `>= PROTOCOL_90`, sent initial `headYaw` via `MoveActorAbsolutePacket` on mob spawn for `< PROTOCOL_273`, and clamped horse pitch while ridden/idle/AI-looking so the head no longer clips into the torso.

## AV1.3.1-1

Horse dismount & inventory opening, Minecart curve rail tracking, Fishing casting/loot polish, balanced climate & deeper natural oceans, Medieval Plains oak groves, sky/block lighting under structures/trees, and MCPE 0.15 End/End City crash fixes.

### Fixed & Improved

- **Horse Dismount & Inventory (`PlayerNetworkSessionAdapter`, `Player`, `HorseInventory`, `InboundTranslator`):**
  - Fixed crouching/sneaking failing to dismount Horses/Minecarts (`PlayerInputPacket::$sneaking` for `0.14/0.15` & `Player::toggleSneak()` for modern Bedrock) and added `ContainerOpenPacket` (`WindowTypes::HORSE`) + riding-target support in `HorseInventory::onOpen()` / `ACTION_OPEN_INVENTORY` (plus Java `action === 7`).
- **Minecart Curved Corner Rail Tracking (`entity\vehicle\Minecart`):**
  - Fixed curved corner rail entry/exit vector math and added sub-stepped rail traversal so carts follow curved corners smoothly without derailing off tracks.
- **Fishing Casting & Catch Polish (`FishingRod`, `FishingHook`):**
  - Added `FishingRod::onActivate()` for shoreline/block-aimed casting & reeling, prevented `FishingHook::onHitBlock()` from locking bobbers on submerged blocks, tuned bite timing (`60..220` ticks), and lifted caught item trajectories so catches reach the player cleanly.
- **Climate Balance, Deep Natural Oceans & Medieval Plains Groves (`Normal`, `OceanReef`, `PlainBiome`, `Tree`):**
  - Balanced `Normal` Overworld climate thresholds (temperate `Plains`/`Forest`/`Taiga` buffer separating `Ice Plains` from `Desert`, coastal-only sand shorelines, deeper `Y = 20..56` ocean basins) and replaced circular reef rings in `OceanReef` with natural underwater kelp-like foliage stalks, mossy outcrops, and rare deep trench vents.
  - Added clustered Medieval oak groves mixing branching `BigTree` and `OakTree` alternating with open meadows in `PlainBiome` / `Tree`.
- **Sky & Block Light Diffusion Under Structures/Trees (`Chunk`, `PopulationTask`, `Level`):**
  - Added multi-pass horizontal skylight diffusion under canopies/overhangs + initial exposed emitter block-light propagation in `Chunk::populateSkyLight()`, and relit changed neighbor chunks in `PopulationTask` and `Level::populateChunkSync()`.
- **MCPE `0.15` (`proto=81`) End & End City Stability (`ChunkConverter`, `ChunkRequestTask`, `Spawnable`):**
  - Downgraded `Purpur Pillar` (`202` -> `155:2`), `Double Purpur Slab` (`204` -> `43:7`), `Ender Chest` (`130` -> `54`), `Banner` (`176`/`177` -> `0`), and `Beetroot` (`207` -> `59`) in `ChunkConverter`, and skipped unsupported `Banner` / `EnderChest` / `ShulkerBox` tile entities for `< PROTOCOL_90` clients.

## AV1.3.1

End Exit Portal & Gateway symmetry + classic gateway beam particles, End City stitching, Minecart rail physics/seat offset, vanilla Horse riding/taming/variety, irregular Lighthouse footpaths, and Borneo-adapted subterranean/ocean worldgen release.

### Fixed & Improved

- **The End Exit Portal, End Gateway Symmetry, Block Fallbacks & Classic Beam (`EnderStructurePopulator`, `EndPortal`, `DragonEgg`, `BlockFactory`, `StoneSlab2`, `DoubleStoneSlab2`, `ChunkConverter`, `Player`):**
  - Switched `tryExitPortal()` and `tryGatewayShrine()` from live mutated chunk-column height scans to deterministic `Ender::forSeed($seed)->sampleSurfaceTop($wx, $wz)` so chunk-border generation order never introduces 1–3 block asymmetry or stray side blocks.
  - Replaced Exit Portal with an 8-way symmetrical 7x7 octagonal Bedrock rim, `END_PORTAL` basin, central Bedrock pillar with `DRAGON_EGG` (`122`), and 4 cardinal torches; cleaned `tryGatewayShrine()` to a symmetrical walk-in 4-cardinal Bedrock cage with corner `END_ROD`s and removed asymmetric ears on obsidian pillars.
  - Registered `Block::END_PORTAL` (`119`) and `Block::DRAGON_EGG` (`122`) in `BlockFactory`, added `< 90` fallback translations (`119`/`209 -> AIR`, `122 -> COAL_BLOCK`, `StoneSlab2` Purpur -> `STONE_SLAB`), and updated `Player::emitLegacyEndGatewayParticles()` to render a 1x1x1 purple/violet particle cube with a vertical beacon beam on MCPE `< 90` clients.
- **End City Anti-Split Stacking (`EnderStructurePopulator`):**
  - Aligned `second_floor`, `third_floor`, `third_roof`, `tower_base`, `bridge`, and East-docked `end_city/ship` (`cx + 17`) with `$placeAir = false` floor stacking and East bridge doorway cutouts to eliminate split upper floors/floating ship gaps, and prevented Chorus trees from spawning inside End Cities.
- **Minecart Seat Height & Rail Movement Physics (`entity\vehicle\Minecart`, `Entity`, `Player`, `InboundTranslator`):**
  - Set `getRiderSeatPosition()` to `(0, 0.25, 0)` and applied the `+0.35` Y visual offset selectively to classic `< PROTOCOL_90` viewers while keeping modern Bedrock and Java aligned.
  - Preserved server-side velocity against modern client position/rotation resyncs and added rail-following physics across flat, curved, sloped, and `PoweredRail` tracks alongside entity bumping and rider forward steering across Bedrock, `0.14/0.15`, and Java.
- **Vanilla Horse Taming, Riding, Saddles, Armor & Attribute Variance (`AbstractHorse`, `Horse`, `MountPathingBehavior`, `HorseInventory`, `Saddle`, `Player`, `InboundTranslator`):**
  - Implemented per-horse `mt_rand` vanilla bell-curve health (`15..30`), speed, and jump variance persisted to NBT (`HorseMovementSpeed`, `HorseJumpStrength`, `Temper`).
  - Enabled taming via food (`Sugar`, `Wheat`, `Apple`, `Golden Carrot`, `Golden Apple`, `Enchanted Golden Apple`, `Hay Bale`) and wild ride bucking/temper even when `mobs.enable-mob-ai` is `false` or entities are immobile, direct right-click Saddle and Horse Armor equipping, Sneak/inventory `HorseInventory` GUI guards (`UpdateEquipPacket` `>= 90` only), viewer armor broadcast, and riding steering/jumping across MCPE `0.14/0.15`, modern Bedrock, and Java.
- **Asymmetric Coastal Lighthouse Footpath & Axiom-Mode Subterranean/Reef Worldgen (`OverworldStructuresExtension`, `RavineCarver`, `CaveTypeCarver`, `OceanReef`, `Normal`):**
  - Changed Lighthouse footpaths to use deterministic organic width modulation and sparse irregular sand/gravel/cobblestone mixing instead of uniform symmetrical bands.
  - Integrated `RavineCarver`, `CaveTypeCarver`, and `OceanReef` (built with cross-edition native underwater blocks) into `Normal` when `worldgen.mode` is `"axiom"`.
- **Sky-Exposed Safe Initial Spawn & Synchronous Nether Portal Linking (`Level`, `PortalLinker`, `Server`, `Player`):**
  - Added `Level::populateChunkSync()` and `findOverworldSurfaceSpawn()` so Overworld/Nether world generation settles spawn terrain synchronously, stopping initial joins from spawning inside dirt, stone, or underground caves (`Player::doFirstSpawn()`).
  - Updated `PortalLinker` to populate arrival chunks synchronously before building Obsidian + Portal frames (preventing async `PopulationTask` overwrites from erasing portals on arrival), sealed overhead gravel/lava above new gates, and enforced exact vanilla `1:8` scaling (`16` block Nether / `128` block Overworld search radius across full chunk height).
- **Server-Side Anti-Cheat & Cross-Edition Anti-XRay (`AntiCheatManager`, `ChunkRequestTask`, `JavaChunkEncoder`, `Player`, `axiom.yml`):**
  - Added `Axiom\Security\AntiCheatManager` (`anti-cheat.*` in `axiom.yml`) protecting against client `.so` modifications including Fly/AirJump/Hover, HighJump, Speed/Timer, Phase/NoClip, FastBreak/InstaMine/Nuke, FastEat/InstantConsume, and Reach/CPS with TPS/ping/grace protection.
  - Enabled `anti-xray` (`mode: 2` by default on `world` & `nether`) across both Bedrock (`ChunkRequestTask`) and Java (`JavaChunkEncoder`), hiding buried ores behind cover stone/netherrack while seeding deterministic decoy veins and revealing real neighbors when mined.

## AV1.3.0-7

Gameplay parity, fishing/crop mechanics, Overworld `.nbt`-only structures cleanup, and container anti-dupe security release.

### Fixed & Improved

- **Minecart Rail Placement & Riding (`item\Minecart`, `entity\vehicle\Minecart`):**
  - Implemented `Minecart::onActivate()` (`maxStackSize = 1`) so clicking straight, curved, or ascending rails (`BaseRail`) places `Minecart` entities properly centered on the track and consumes 1 item in Survival.
  - Added clean rider sync, hurt animation/drop handling (`[Item::MINECART]` only in non-Creative), and lowered gravity (`0.04`) with rail-seat settling in `entity\vehicle\Minecart`.
- **Fishing Mechanics, Approach Particles & Fishing Line (`FishingHook`, `OutboundTranslator`):**
  - Fixed `FishingHook` sinking straight to the seafloor by setting `$gravity = 0.03`, neutralizing downward gravity during water buoyancy so bobbers float cleanly on the surface, and ensuring submerged hooks never lock into `$inGround = true`.
  - Fixed approach wake/bubble particles spawning 1 block in mid-air (`+1` offset) by computing actual water surface coordinates, added bite splash particles, and widened catch timing (`ticksCaughtDelay = 100..420`, `ticksCatchableDelay = 20..60`, `ticksCatchable = 25..50`).
  - Fixed `OutboundTranslator::sendAddActor()` to send `$ownerEid` (`DATA_OWNER_EID`) in `add_entity` `$data` for `EntityIds::FISHING_HOOK` so Java clients render the fishing line visibly.
- **Vanilla-Like Crop Growth, Farmland Preservation & Cocoa Pods (`Crops`, `Farmland`, `MelonStem`, `PumpkinStem`, `Sugarcane`, `CocoaBlock`, `Dye`, `JavaMappings`):**
  - Added light-level (`>= 9`), farmland hydration, adjacent farmland, and row-crowding growth scaling in `Crops::canGrowOnRandomTick()` (used across Wheat, Carrots, Potatoes, Beetroot, and Melon/Pumpkin Stems).
  - Updated `Farmland::onRandomTick()` so dry farmland (`moisture === 0`) does not revert to `Dirt` while a crop (`Crops`) grows on top.
  - Mapped `244:4..7` Beetroot stages cleanly to Java `beetroots[age=0..3]` in `JavaMappings::blockToJavaState()`.
  - Fired `BlockGrowEvent` during natural `Sugarcane::onRandomTick()` growth and implemented full `CocoaBlock` + Cocoa Beans (`Dye` meta `3`) placement on Jungle Logs, random-tick/bonemeal growth, neighbor detach, and `1`/`3` bean drops.
- **Overworld `.nbt`-Only Structure Generation (`StructurePopulator`, `OverworldStructuresExtension`):**
  - Disabled procedural Overworld structures lacking `.nbt` templates (`DesertTemple`, `DesertFeature`, `JungleTemple`, `WitchHut`, `OceanMonument`) and cleaned `LANDMARK_SETS` so only `.nbt`-backed Overworld structures (`Village`, `PillagerOutpost`, `WoodlandMansion`, `SnowyIgloo`, `Shipwreck`, `OceanRuins`, `RuinedPortal`, `Fossil`, `Lighthouse`) spawn.
- **Anti-Dupe Container Security Across Packet-Lag & Break-While-Open (`ContainerInventory`, `DoubleChestInventory`, `EnderChestInventory`, `SlotChangeAction`, `PETransaction`, `Player`, `ShulkerBox`, `Chest`, `InboundTranslator`):**
  - Fixed inverted `if($this->isClosed())` bug in `tile\ShulkerBox::close()`, kicked viewers before clearing `block\ShulkerBox::onBreak()`, and closed `DoubleChestInventory` viewers cleanly inside `tile\Chest::unpair()`.
  - Added unified `ContainerInventory::isAccessibleBy(Player)` validation (verifying open window ID, non-closed valid `Tile` holder(s) / `EnderChest`, matching world, and `distanceSquared <= 64`) enforced in `SlotChangeAction::isValid()`, `PETransaction\Transaction::execute()`, `TransactionQueue`, and `InboundTranslator::resolveAnyWindowSlot()`.
  - Hardened `Player::removeBlock()` to flush `doCloseInventory(true)` and close open external containers (`removeAllWindows(false)`) before `useBreakOn()`, moved window/cursor closing in `Player::close()` before `$this->save()`, purged closed container transactions in `Player::removeWindow()`, and eliminated retries on inaccessible containers in `TransactionQueue`.

## AV1.3.0-6

Comprehensive worldgen integrity, cross-edition block translation, and Redstone Repeater fix release.

### Fixed & Improved

- **The End & End City Reconstruction (`Ender`, `EnderStructurePopulator`):**
  - Restored smooth `Ender` terrain with true `Biome::END` (`9`), deterministic `Ender::forSeed($seed)->sampleSurfaceTop($wx, $wz)` height queries, and a wider outer hub plateau around `(1048, 8)`.
  - Eliminated fake `13x13` floating void discs and cross-chunk vertical tearing (`kebelah2`) by validating full End City island ground before placement and aligning `base_floor`, `bridge_piece`, `bridge_end`, rotated `ship` (`rot = 1`, stern docked facing bridge), and `fat_tower` cleanly.
  - Increased outer End City spacing (`region = 384`, `margin = 96`) so End Cities never crowd each other.
- **Anti-Slicing (`kebelah2`) & Separation Across Overworld & Nether Structures (`OverworldStructuresExtension`, `StructurePopulator`, `NetherStructurePopulator`):**
  - Expanded validation/clipping bounding boxes and `$chunkRadius` for `PillagerOutpost` (including auxiliary tent/cage/log/target perimeter), `WoodlandMansion`, `Shipwreck`, `RuinedPortal` (`giant_portal`), `OceanRuins`, `SnowyIgloo` (basement), `JungleTemple`, and `Fossil`, and fixed `NetherStructurePopulator::tryNetherFossil()` to sample `$level` across the `3x3` chunk window instead of failing at chunk borders.
  - Increased region margins (`min(10, max(5, region/4))`), widened `LANDMARK_SETS` separation, and added multi-probe deterministic fallback across worker threads so structures never cluster right next to each other.
- **Modern Cross-Edition Block Translations & Complete NBT Palette (`BlockPalette`, `JavaMappings`, `VanillaNbtStructure`):**
  - Fixed `BlockPalette::getPalette()` returning `BlockPalette389` for modern Bedrock protocols (`407..2220`) while async palette initialization raced or ran on lower versions.
  - Fixed Java `1.21.4` & `26.1–26.3` mappings (`JavaMappings::blockToJavaState()`) for `Purpur Slab` (`181:1`, `182:1/9` -> `purpur_block` instead of `red_sandstone_slab`), `Purpur Pillar` X/Z (`201:6/10`), `Quartz Pillar` X/Z (`155:6/10`), `Bone Block` X/Z (`216:4/8`), `Lit Redstone Lamp` (`124`), `Inverted Daylight Detector` (`178`), `Fire` (`51`), and `Redstone Repeaters` (`93`/`94`).
  - Mapped all 14 previously unmapped `.nbt` palette blocks (`jungle_*`, `spruce_door`, `wooden_door`, `log`, `planks`, `fence`, `stone_stairs`, `double_stone_slab`, `wooden_pressure_plate`, `wool`) in `VanillaNbtStructure::mapPaletteBlock()`.
- **Redstone Repeater & Redstone Block Mechanics (`PoweredRepeater`, `UnpoweredRepeater`, `RedstoneSource`, `Redstone`, `RedstoneWire`):**
  - Enabled `PoweredRepeater::canCalc()` and `Redstone::canCalc()` on `redstone.essential: true`, fixed `RedstoneSource::checkPower($block)` passing `$block` cleanly to directional neighbors, strongly powered solid blocks directly in front of repeaters (powering Pistons/Wire/Lamps through opaque blocks), and fixed break/deactivation ordering.

## AV1.3.0-5

Worldgen usability & visual quality fix improving coastal Lighthouse discoverability and restoring solid Nether cavern generation without artificial pillars.

### Fixed & Improved

- **Coastal Lighthouse Discoverability & Spacing (`OverworldStructuresExtension`, `Server`, `axiom.yml`):**
  - Replaced blind 32-probe random sampling and overly aggressive unvalidated landmark collision boxes (which previously suppressed coastal spawns to `<1` per ~4,500 blocks) with systematic 3-chunk coastline scanning (`region: 34`, `chance: 60`, `$margin = 7`, physical clearance check only against confirmed landmarks/villages).
  - Reliably places ~`7–11` coastal lighthouses per `~3,264x3,264` exploration map along true ocean beaches (`minDist >= 338` blocks apart across tested seeds) with inland-facing entrances and **Sand + Gravel** coastal footpaths.
- **Restored Clean Solid Nether Worldgen (`Nether`, `NetherStructurePopulator`):**
  - Restored PMMP's continuous `getFastNoise3D` cavern/lava-sea terrain generation (`density = 0.54`, lava sea at `Y <= 31`, thick walkable caverns & overhangs) while removing artificial `isPillar` obsidian columns and Gothic spires.
  - Replaced blocky Bastion air-carves on fast3D terrain with clean **Nether Fortresses**, Mojang **Nether Fossils**, and **Ruined Portals**.

## AV1.3.0-4

Custom Axiom Overworld structure update adding the Coastal Lighthouse (`axiom/lighthouse.nbt`) exclusive to `worldgen.mode: "axiom"`.

### Added & Improved

- **Coastal Lighthouse Structure (`OverworldStructuresExtension`, `StructurePopulator`, `VanillaNbtStructure`, `axiom.yml`):**
  - Bundled `lighthouse.nbt` (`19x35x19`) at `resources/axiom/structures/lighthouse.nbt` (Axiom-exclusive structure pool, skipped when `worldgen.mode` is `"vanilla"`).
  - Placed with low coastal frequency (`structures.lighthouse`: `region: 40`, `chance: 65`, `minSep = 12` chunks) by locating true ocean-edge shorelines (`63 <= y <= 70`) facing open sea on one side and dry land opposite.
  - Rotates automatically so the front entrance faces inland toward a newly generated curving **Sand + Gravel** coastal footpath (`~22` blocks long, 3–5 blocks wide), levels sloping beach dunes, grounds its cobblestone plinth firmly into the shore, upgrades upper chamber beacon lanterns to glowing `Glowstone`, and safely maps `white_concrete` / `red_concrete` / `polished_deepslate` / `lightning_rod` across Java, `26.66`, and `0.15.10` (zero `248 INFO_UPDATE` blocks).

## AV1.3.0-3

Vanilla Nether/End worldgen overhaul using Mojang Java `1.21.4` NBT structures, Nether portal return linking fix, direct Redstone wire-to-Piston activation on lightweight mode, and explicit `[EXPERIMENTAL]` Mob AI labeling.

### Fixed & Improved

- **Nether Return Portal Linking (`PortalLinker`, `Player`):**
  - Replaced the `+= 2` skip-step loop inside `PortalLinker::resolveNetherPortalDestination()` with a palette-accelerated chunk/subchunk `Block::PORTAL` scan (`±128` blocks Overworld / `±32` blocks Nether, `step = 1`, picking nearest active portal) and honored `Player::$fromPos` when returning through the origin Nether portal so returning players link reliably back to the same Overworld portal without spawning duplicates.
- **Vanilla Nether & The End Worldgen + Mojang `1.21.4` NBT Structures (`Nether`, `NetherStructurePopulator`, `Ender`, `EnderStructurePopulator`, `VanillaNbtStructure`, `ChunkConverter`):**
  - Extracted official Mojang `end_city/*.nbt`, `nether_fossils/fossil_1..14.nbt`, and `bastion/*.nbt` templates into `resources/vanilla/structures/` alongside extended `VanillaNbtStructure` palette mappings (`purpur_*`, `end_stone_bricks`, `end_rod`, `ender_chest`, `nether_bricks`, `blackstone` / `basalt` equivalents, etc.).
  - Replaced synthetic BetterNether/BetterEnd pillars and spires with vanilla cavern noise (`Nether`), Mojang `.nbt` **End Cities + End Ships**, **Bastion Remnants**, **Nether Fossils**, **Ruined Portals**, vanilla **Main End Island + Void Gap + Outer End Islands** (`Ender`), and **Nether Fortresses**.
  - Updated `ChunkConverter::downgradeLegacyBlock()` for pre-1.0 clients (`0.14`–`0.15.10`) so Purpur, End Stone Bricks, End Rods, Chorus Plants/Flowers, Bone Blocks, Magma, Chains, and Crying Obsidian render coherently without `248 INFO_UPDATE` blocks or crashes.
- **Direct Redstone Wire -> Piston Activation (`RedstoneWire`, `RedstoneSource`, `Piston`, `axiom.yml`):**
  - Fixed `RedstoneWire::activate()`, `RedstoneWire::deactivate()`, `RedstoneSource::checkPower()`, and `Piston::isExtendedState()` (`PistonHead::getState()`) so both 1-block and multi-block Redstone dust lines directly extend and retract `Piston` / `StickyPiston` blocks on the lightweight `redstone.essential: true` default mode, guarded by an anti-lag `48`-wire step cap.
- **Mob AI `[EXPERIMENTAL]` Labeling (`axiom_eng.yml`, `axiom_rus.yml`, `misoft_*.yml`, `Server`, `AxiomCommand`):**
  - Marked `mobs.enable-mob-ai` and `mobs.generic-auto-mob-spawning` as `[EXPERIMENTAL]` in configuration templates, startup notice, and `/axiom status`.

## AV1.3.0-2

Critical gameplay & stability hotfix resolving log-reported issues from live `AV1.3.0-1` cross-edition testing.

### Fixed & Improved

- **NPC Garbage-Entity Crash & Floating Text Visibility (`Entity`, `Living`, `Player`, `InboundTranslator`, `OutboundTranslator`):**
  - Guarded `Entity::scheduleUpdate()`, `Living::attack()`, `Player::attackEntity()`, `Player::handleInteract()`, and Java `InboundTranslator` entity handlers against closed/despawned entities so clicking or interacting with `NPC_v1` (`NPCText`, `NPCHuman`) or `Slapper` never throws `Cannot schedule update on garbage entity` or kicks Java clients.
  - Enforced `DATA_FLAG_CAN_SHOW_NAMETAG`, `DATA_FLAG_ALWAYS_SHOW_NAMETAG`, and `DATA_ALWAYS_SHOW_NAMETAG = 1` on `NPCText`/`NPCLines` packets so floating text stays visible from all angles/distances on `0.15.10`, `26.66`, and Java Marker ArmorStands.
- **Overworld Return Nether Portal Underground Spawn (`PortalLinker::findSafePortalFloor()`):**
  - Scanned sky-exposed surface terrain (`Y = 192` down to `62`, skipping foliage/liquids) when returning from Nether to Overworld so newly created return portals spawn safely on open ground instead of inside underground caves.
- **MCPE `0.15.10` Force-Close in `ender` Dimension (`ChunkConverter`):**
  - Added protocol `< 90` legacy block downgrades in `ChunkConverter::downgradeLegacyBlock()` for post-0.15 blocks up to ID `255` (including `Block::DRAGON_EGG` `122 -> Obsidian`, `Block::END_PORTAL` `119 -> Portal`, `Block::STAINED_GLASS_PANE` `160 -> Glass Pane`, `GlazedTerracotta`, etc.) so `0.15.10` no longer segfaults when rendering End Island chunks.
- **Java Edition Drag-Crafting (`InboundTranslator`, `JavaSession`):**
  - Implemented `container_click` drag-craft (`mode === 5` left/right/middle drag start/add/end) BEFORE `-999` drop handling and added double-click stack gather (`mode === 6`) so dragging planks across the `2x2` or `3x3` grid to craft Crafting Tables works natively on Java `1.21.4` & `26.x`.
- **Cross-Edition Hit Cadence (`Server`, `Entity`):**
  - Tuned default `balanced-crossplay` hit invulnerability cooldown from `10` to `8` ticks (`400ms`) for snappier responsiveness between `0.15.10` and `26.66`/`Java`.

## AV1.3.0-1

Quality-of-life & configuration cleanup update simplifying Java resource pack installation and removing duplicate Java keys from `pocketmine.yml`.

### Improved & Fixed

- **Plug-and-Play Java Resource Pack Directory (`JavaResourcePackManager`, `Server`):**
  - Automatically creates `resource_packs/java_packs/` on startup alongside `resource_packs/`.
  - Drop any Java `.zip` resource pack into `resource_packs/java_packs/` to have Axiom auto-detect, hash, log, and serve it over `/axiom-java-pack.zip` without editing `axiom.yml` (still keeping backward compatibility with `resource_packs/java/` and `java_packs/`).
- **Removed Duplicate Java Config from `pocketmine.yml` (`pocketmine.yml`, `Server`, `TelemetryManager`):**
  - Removed duplicate `enable-java`, `java-port`, `java-online-mode`, `java-compression-threshold`, and `java-username-prefix` entries from `pocketmine.yml` so these settings live cleanly in `server.properties` (existing `pocketmine.yml` files automatically prune those duplicate keys on boot).

## AV1.3.0

Major cross-edition release completing the 15-feature Axiom optimization roadmap (`#12–#15`), consolidating all Axiom administration under `/axiom`, adding Java Edition custom resource pack delivery, and resolving critical `0.15.10`, `26.66`, mob AI, and Java sound/potion bugs.

### Added & Changed

- **Unified `/axiom` Command Suite (`AxiomCommand`, `SimpleCommandMap`):**
  - Consolidated `/pregen`, `/anti`, and `/axiomupdate` into subcommands under `/axiom` (`help`, `info`, `status`, `lag`, `anti`, `pregen`, `backup`, `transfer`, `update`, `reload`, `credits`) while preserving standard server commands (`/status`, `/version`, `/credits`, `/transferserver`).
- **Adaptive TPS Guard (`TpsGuardManager`, `tps-guard.*`):**
  - Automatically throttles chunk ticking ratio, mob AI intervals, and effective view-distance cap during sustained TPS drops (`< 17.5` TPS) and restores normal rates when TPS recovers (`>= 19.5`).
- **Scheduled Auto-Backup & Rotation (`BackupManager`, `BackupTask`, `backups.*`):**
  - Added background `ZipArchive` world backups into `backups/` with configurable schedule intervals, world filters, and oldest-archive pruning, plus `/axiom backup now|list`.
- **Enhanced `/axiom lag` Profiler:** Displays live TPS, tick ms, TPS Guard status, memory breakdown, per-world chunk/entity/tile/tick metrics, and RakNet / NetherNet / Java interface counts.
- **Cross-Edition Transfer (`Player::transferCrossEdition()`, `/axiom transfer`, `/transferserver`):** Routes Bedrock (`TransferPacket`) and Java Edition (`1.21.4` & `26.1–26.3` `transfer` packet) players between backend Axiom servers with edition-aware ports.
- **Java Edition Custom Resource Pack Delivery (`JavaResourcePackManager`, `resource-packs.java.*`, `JoinHandler`, `JavaSession`):**
  - Supports external HTTPS pack URLs (`url` + optional `sha1`) or auto-served local `.zip` archives (`java_packs/` or `resource_packs/java/`) served directly over `/axiom-java-pack.zip` via `add_resource_pack` during Java Configuration state.

### Fixed

- **Floating Text & Legacy NPC Visibility (`Player::sendDataPacket()`):** Enforced `DATA_FLAG_INVISIBLE` across `AddPlayerPacket` and subsequent `SetActorDataPacket` updates for `NPCText` / `NPCLines` entities so `0.15.10` no longer renders player skins under floating text.
- **MCPE `0.15.10` Ender Dimension Teleport & Rejoin Crash (`Player::switchLevel()`, `Player::setSpawn()`, `sendNextChunk()`):**
  - Mapped `SetSpawnPositionPacket::$dimension` through `getClientFriendlyDimension()`, skipped redundant `ChangeDimensionPacket(0)` when switching between `0`-mapped dimensions (`Overworld <-> Ender`), and boosted post-switch chunk bursts to eliminate infinite "Building terrain" stalls and rejoin force-closes.
- **Cross-Edition No-Damage Hit & Critical Particle Suppression (`Player::isSlapperEntity()`, `attackEntity()`, `handleAnimate()`):** Extended protection to `NPC_v1` (`npc\entitys\*`) entities and suppressed `0.15.10` client-predicted `ACTION_CRITICAL_HIT` / `ACTION_MAGICAL_CRITICAL_HIT` broadcasts whenever an attack on Slapper, NPC, or Creative `26.66`/`Java` players is cancelled.
- **Mob Head Rotation & Creeper AI (`Mob`, `EntityLookHelper`, `EntityBodyHelper`, `CreeperSwellBehavior`, `MeleeAttackBehavior`, `EntityNavigator`):**
  - Initialized `headYaw` and `yawOffset` from spawn `yaw`, aligned body `yaw` with `yawOffset`, fixed `EntityLookHelper` pitch reset/clamping and float `wrapAngleTo180()`, stopped `CreeperSwellBehavior::onEnd()` from clearing `targetEntity`, and added direct line-of-sight movement fallback when pathfinding briefly returns empty.
- **Java Potion Effects, Block Sounds & Modern Item Filtering (`mappings_*.json`, `JavaMappings`, `Mappings1214`, `JavaBinaryStream`, `Potion`, `OutboundTranslator`, `InboundTranslator`):**
  - Corrected Mojang numeric IDs for all 26 status effects (`mappings_*.json`) and 36 vanilla potions (`LEGACY_TO_JAVA_POTION*`), added custom `Potion::WITHER` (`Potion of Decay`) encoding, aligned `LONG_POISON` / `LONG_REGENERATION` / `STRONG_*` durations, resolved material-specific Java break/place/hit + piston + portal + enderman sounds with inline `SoundEvent` fallback, and strictly cleared/resynced disallowed post-0.15 items across Java held/creative/cursor slots.

## AV1.2.9-2

Hotfix resolving server crashes when spawning or updating legacy PHP 7 / PMMP2 NPC entities (`NPC_v1` `NPCHuman`, `NPCText`, `NPCLines`).

### Fixed

- **Legacy Entity & Packet Metadata Compatibility (`Entity`, `ItemEntity`, `LegacyPacketHelper`):**
  - Added `motionX`, `motionY`, and `motionZ` magic property accessors/mutators (`__get`, `__set`, `__isset`) on `Entity` mapping directly to `$entity->motion->x/y/z`, preventing `Undefined property` crashes when legacy plugins spawn NPCs (`NPCHuman::spawnTo()`, `NPCText::spawnTo()`, `NPCLines::spawnTo()`).
  - Made `ItemEntity::$age` `public` so legacy floating-item plugins updating `$itemEntity->age` do not trigger protected-property errors.
  - Extended `LegacyPacketHelper::normalizeMetadata()` and `LegacyPacketHelper::applyPositionAndMotion()` to normalize Axiom legacy sentinel metadata IDs (`DATA_NO_AI`, `DATA_SHOW_NAMETAG`, `DATA_SILENT`, `DATA_LEAD`) cleanly across Bedrock and Java sessions and avoid `AddItemEntityPacket::$yaw`/`$pitch` access errors.

## AV1.2.9-1

Stability and world-generation update fixing Java Edition protocol disconnects, `NPC_v1` command handling, End/Nether world spawns, Nether Portal ignition & teleportation, Java particle translation, and Village street layout density.

### Fixed & Improved

- **Java Edition Disconnect & Particle Translation (`ActorEventPacket`, `OutboundTranslator`, `JavaProtocol`):**
  - Defined missing `ActorEventPacket::TOTEM_SPEW` alias for `CONSUME_TOTEM` (`65`) so Java `1.21.4` and `26.x` sessions never disconnect on death/respawn or totem events.
  - Implemented `level_particles` (`0x2a` on `1.21.4`, `0x2f` on `26.1`/`26.2`, `0x30` on `26.3`) and translated `EVENT_ADD_PARTICLE_MASK` (`LevelEventPacket`) plus `SpawnParticleEffectPacket` across Overworld, Nether, and End.
- **Ender & Nether World Spawns (`Server`, `Level`, `PortalLinker`, `EnderStructurePopulator`):**
  - Updated `Server::generateLevel()` and `Level::getSafeSpawn()` so End worlds (`ender`) spawn directly on the Main End Island (with Obsidian Pillars & Exit Portal) instead of dropping into the Outer End void at `(256, 0, 256)`, and Nether worlds (`nether`) spawn safely inside the cavern below the Y=128 bedrock ceiling.
  - Pushed natural Outer End Cities past radius `420` while keeping the End Gateway `(72, y, 0) <-> (1024, y, 0)` showcase island intact.
- **Nether Portal Ignition, Orientation & Detection (`FlintSteel`, `Portal`, `JavaMappings`, `Entity`, `Player`):**
  - Updated `FlintSteel::onActivate()` to detect obsidian portal frames whether lit from the base, side pillars, or top bar, assigning proper X/Z axis states across Bedrock and Java (`nether_portal[axis=z]`).
  - Checked `Entity::isInsideOfPortal()` directly each tick in `Player::onUpdate()` (even when standing still) with anti-ping-pong portal exit cooldowns.
- **Village Layout & Density (`VillagePopulator`):**
  - Fixed inverted NBT door facing orientations (`blacksmith`, `butcher shop`, `church`, `library`, and houses) and replaced sparse random radial dots with 4 cardinal avenues, central plaza streetlights, and up to 12 road-facing lots with terrain-adaptive foundations.
- **`NPC_v1` & PHP 7 Null Lookup Compatibility (`Server`):**
  - Accepted nullable world/player names cleanly in `Server::getLevelByName()`, `Server::isLevelLoaded()`, `Server::loadLevel()`, `Server::isLevelGenerated()`, `Server::getPlayer()`, and `Server::getPlayerExact()` so missing command arguments return `null` cleanly instead of throwing PHP 8 `TypeError`.

## AV1.2.9

Per-world boundaries, external resource-pack CDN delivery, async chunk pre-generation (`/pregen`), expanded PHP 7 & legacy `NPC` plugin compatibility, native `libdeflate` network compression, and website `#servers` & cross-play showcase updates.

### Added & Improved

- **Per-World Border (`world-border.*`):** Added configurable per-world square boundaries in `axiom.yml` (`center-x`, `center-z`, `radius`, `damage-outside`) enforced smoothly across Bedrock and Java clients with ActionBar warnings.
- **External Resource Pack CDN (`resource-packs.cdn-urls`):** Added `cdn-urls` mapping in `axiom.yml` (keyed by pack UUID or archive filename) to deliver direct HTTPS download URLs inside `ResourcePacksInfoPacket` (`PROTOCOL_618+`) and reduce VPS upload bandwidth.
- **Async Chunk Pre-Generator (`/pregen`):** Added `/pregen <world> <radiusChunks> [batchSize]`, `/pregen status`, and `/pregen stop` (`PregenManager`, `PregenCommand`) to pre-generate spawn regions in throttled background batches with periodic chunk saving/unloading.
- **Legacy PHP 7 & Cross-Edition Plugin Compatibility (`LegacyPhpCompat`, `pocketmine\network\protocol\*`):**
  - Added automatic PHP 7 -> PHP 8 safe wrappers in `ThreadSafeClassLoader` for common null/empty-tolerant plugin calls (`arsort`, `asort`, `sort`, `max`, `min`, `strlen`, `explode`, `implode`, `each`, `create_function`) plus expanded `pocketmine\network\protocol\*` packet adapters (`MovePlayerPacket`, `MoveEntityPacket`, `SetEntityMotionPacket`, `EntityEventPacket`, `UpdateBlockPacket`, and 1:1 protocol aliases).
  - Normalized legacy `prepareLegacyCompat()` packets early in `Player::sendDataPacket()`, auto-registered visible legacy `Human` NPC skins via `PlayerListPacket::TYPE_ADD` on modern Bedrock, fixed `Sit`/`SetActorLinkPacket` `to=0` rider links, and mapped invisible legacy floating-text NPCs (`NPCText`, `NPCLines`) cleanly to Marker ArmorStand holograms on Java Edition.
- **Network Compression & Broadcast Optimization:** Enabled native C `libdeflate` (`libdeflate_deflate_compress` / `libdeflate_zlib_compress`) in `BatchPacket`, `OldBatchPacket`, and `JavaFrameCodec` (with automatic `zlib_encode` fallback), and pre-encoded multi-player broadcast batches once in `Server::broadcastPacketsCallback()`.
- **Website Updates:** Added cross-play POV showcase (`assets/multiversion.png`) on the overview hero and replaced `#servers` filter chips with clean arrow pagination.

## AV1.2.8-1

Critical hotfix resolving Bedrock `26.66+` resource-pack handshake disconnects and hostile mob AI server crashes.

### Fixed

- **Bedrock `26.66+` (`proto=2225`) `"Block"` Disconnect on Login:** Updated `ResourcePacksInfoPacket` to serialize and decode resource pack entry counts using `UnsignedVarInt` on `PROTOCOL_2225+`, fixing client validation disconnects with or without custom resource packs.
- **Mob AI Despawn Crash (`mobs.enable-mob-ai: true`):** Fixed `Monster::canDespawn()` calling non-existent `hasCustomName()` (`Error: Call to undefined method ...::hasCustomName()`) by checking `$this->getNameTag() === ""`, preventing server crashes when hostile mobs tick around MCPE `0.15.10`, Bedrock `26.66+`, and Java Edition `1.21.4` players.

## AV1.2.8

Official vanilla `.nbt` Overworld structures with proper spacing, selectable world generation mode (`axiom` / `vanilla`), Adaptive Combat profiles, cross-edition sound & particle parity, lightweight redstone & Hopper transfer, and critical stability fixes across Java `1.21.4`, Bedrock `26.66+`, and MCPE `0.15.10`.

### Added & Improved

- **Vanilla `.nbt` Overworld Structures & Global Spacing (`VanillaNbtStructure`, `OverworldStructuresExtension`):**
  - Replaced legacy hand-built templates with 184 official Mojang `.nbt` templates across **Woodland Mansions** (`woodland_mansion/*.nbt` modular assembly with grand entrance, staircase, library, cellar, exterior walls, and pitched roof), **Pillager Outposts** (`watchtower`, tents, cages, logs, targets), **Igloos** (with `top`/`middle`/`bottom` trapdoor lab basement), **Shipwrecks**, **Ocean Ruins**, **Ruined Portals**, and **Underground Fossils**.
  - Added priority-ordered cross-structure mutual separation and updated default `structures.*` grid spacing so rare landmarks (`Woodland Mansion`, `Ocean Monument`, `Pillager Outpost`, `Desert/Jungle Temple`, `Village`) generate naturally well apart.
  - Extended `StructureLootHelper` to hydrate `EnchantTable`, `Furnace`, `BrewingStand`, `Cauldron`, `FlowerPot`, `Bed`, `Banner`, `TrappedChest`, and `Chest`/`Spawner`/`Dispenser` tiles on chunk load.
- **Selectable Overworld Terrain Mode (`worldgen.mode`):**
  - Added `worldgen.mode` (`"axiom"` | `"vanilla"`) in `axiom.yml` so server owners can switch between Axiom's TerraForged highland terrain and classic Vanilla rolling terrain.
  - Updated `Normal::getSpawn()`, `Server::generateLevel()`, and `Level::getSafeSpawn()` to anchor world spawns reliably on wide dry continental land instead of oceans or the legacy `(256, 70, 256)` fallback.
- **Adaptive Combat Profiles, Cross-Edition Sound/Particle Sync & Essential Redstone:**
  - Added configurable combat presets under `entity.combat.*` (`"classic-015"`, `"balanced-crossplay"`, `"modern"`) with cooldown, ping-compensated reach checks, and sliding CPS protection.
  - Expanded Java sound/particle & entity event translation in `OutboundTranslator` (doors, trapdoors, fence gates, pistons, portals, explosions, love/tame/totem/critical hit animations).
  - Added `redstone.essential: true` & configurable `hopper-transfer-ticks` (`Hopper`) supporting levers, buttons, pressure plates, doors, trapdoors, gates, TNT, and directional hopper transfers with redstone lock.

### Fixed

- **Java Edition `1.21.4` Login Crash:** Implemented `JavaInterface::getSessionForPlayer()` so Java clients join cleanly without throwing an undefined method error.
- **Bedrock `26.66` (`proto=2225`) Resource Pack Protocol:** Added the missing `forceDisableVibrantVisuals` flag (`PROTOCOL_818+`) in `ResourcePacksInfoPacket` to eliminate `0x06` packet violations when custom title/resource packs are enabled.
- **MCPE `0.15.10` Enchanting Table Crash:** Ensured `EnchantTable` block entities exist and sync (`BlockActorDataPacket`) before `ContainerOpenPacket` (`WindowTypes::ENCHANTMENT`) opens on `0.15.10`.
- **Mob AI, Targeting & Spawning Fixes:** Fixed `Mob` default `Immobile`/`NoAI` state, `BehaviorPool` re-starting active behaviors, `NearestAttackableTargetBehavior` distance comparison precedence, `Mob::faceEntity()` vertical look angle calculation, `Villager` movement speeds, `Monster::canDespawn()`, `Enderman` stare/rain/teleport checks, and `AnimalSpawner` surface sampling.

## AV1.2.7-1

Expanded Overworld world generation with classic vanilla structures, configurable per-structure rarity settings in `axiom.yml`, full cross-edition block translation, and Java Edition fence/wall/pane connection parity.

### Added & Improved

- **Overworld Vanilla Structures & Configurable Rarity (`axiom.yml` `structures.*`):**
  - Added auto-generating **Woodland Mansions**, **Pillager Outposts**, **Ocean Monuments**, **Jungle Temples**, **Igloo Basements**, **Shipwrecks**, **Ocean Ruins**, **Ruined Nether Portals**, and **Underground Bone Fossils**, alongside existing **Villages**, **Desert Temples**, **Desert Wells/Oases**, **Swamp Witch Huts**, **Taiga Cabins**, **Forest Shrines**, **Mountain Outposts**, and **Dungeons**.
  - Added full configuration under `structures.*` in `axiom.yml` (global toggle, per-structure `enabled`, `region` spacing, `chance` percentage, and `avoid-biome-borders`), automatically appended to existing server configs on startup.
  - Added structure loot & trap hydration (`StructureLootHelper`) for Chests and Jungle Temple Dispensers using cross-edition-safe loot pools.
- **Cross-Edition Block Parity & Java Connectivity:**
  - Added automatic legacy protocol conversions for `Prismarine`, `Sea Lantern`, `Wet Sponge`, `Bone Block`, `Magma`, `Nether Wart Block`, `Red Nether Brick`, `Concrete`, `Concrete Powder`, and `Piston` variants (`0.14.0 – 0.15.10`), alongside complete Java `1.21.4 / 26.1 – 26.3` blockstate mappings for fences, fence gates, dispensers, levers, buttons, tripwires, prismarine, and banners.
  - Added directional neighbor connection resolution (`JavaChunkEncoder`, `OutboundTranslator`) so wooden fences, nether brick fences, iron bars, glass panes, and cobblestone walls render connected across chunks and live edits on Java Edition.
  - Improved Village biome alignment so towns anchor consistently inside matching biomes instead of straddling mismatched Desert/Plains seams.

## AV1.2.7

End dimension overhaul, Slapper cross-edition parity, Java 2nd skin layer & chunk batching optimizations, `#servers` banner layout, and `/axiom` command.

### Added & Fixed

- **End Dimension & Legacy Block Converter:**
  - Redesigned Main End Island (`r < 94`) with a symmetrical 10-pillar Obsidian ring (`Y <= 98`), Exit Portal shrine, Outer End floating islands, End Gateway teleportation shrines (`(72, y, 0)` <-> `(1024, y, 0)`), End City & End Ship, and fractal Chorus trees.
  - Added automatic protocol translation for End blocks and Chorus Fruit on MCPE `0.14.0 – 0.15.10`, plus swirling portal particles inside End Gateways.
- **Portal Linking Across Dimensions:**
  - Added deterministic `8:1` Overworld <-> Nether linking & obsidian gate generation, End Portal travel, walk-in End Gateway warp, and Java Edition dimension transitions with instant 3x3 chunk pre-warming.
- **Java Edition Skin Layers, Slapper NPCs & Chunk Batching:**
  - Enabled full Java `Displayed Skin Parts` (`0x7f`) so custom 2nd skin layers (hat, jacket, sleeves, pants, cape) display properly on Java `1.21.4` and `26.1 – 26.3`.
  - Added Slapper NPC skin/hologram rendering on Java and interaction parity on MCPE `0.15.10`.
  - Added bounded `JavaChunkCache` (`1536` chunks), multi-chunk batching in `JavaSession`, `set_chunk_cache_center` sync, and pre-warmed 3x3 spawn batches.
- **`/axiom` Command & `#servers` Directory:**
  - Added `/axiom <help|info|status|update|anti|reload|credits>` and `/axiomupdate [check|download|apply]`.
  - Updated `#servers` on `axiommc.bond` with horizontal server-list banners and configurable `server-list.ip-mode` (`"single"` or `"both"`).
- **Mob AI & Survival Station Parity:**
  - Added opt-in staggered Mob AI throttling, player-proximity sleep, per-player spawn caps, Furnace XP storage awards, Brewing Stand timer persistence, Enchanting Table bookshelf parity, and Anvil enchantment level preservation.

## AV1.2.6

Major Nether dimension overhaul inspired by BetterNether, opt-in public `#servers` directory on `axiommc.bond`, automatic non-destructive config migrator across updates, and chunk rendering & network latency optimizations.

### Added & Optimized

- **Nether Dimension Overhaul (`Nether`, `NetherStructurePopulator`, `StructureLootHelper`):**
  - Added 4 BetterNether-inspired Nether sub-biomes (`Nether Wastes`, `Soul Sand Valley`, `Fungal Mushroom Grove`, `Quartz Spire Rift`) with giant Nether mushrooms, fossil quartz rib arches, obsidian basalt pillars, soul-sand shelves, gravel shores, multi-branch ceiling glowstone clusters, Nether quartz ore veins, fire patches, and lava cascades.
  - Added deterministic chunk-clipped Nether structures (`NetherStructurePopulator`): connected Nether Fortresses (lava-anchored bridges, cross-junctions, Nether Wart halls, Blaze spawner balconies, and treasure keeps), BetterNether-inspired Obsidian/Quartz Ancient Spires, and Ruined Nether Portal shrines, all using universal `0.14.0 – 1.26.66+` & Java-compatible blocks.
  - Updated `Nether::getSpawn()` to locate safe cavern ground instead of spawning players on the `Y=128` bedrock roof, and updated `StructureLootHelper` with Blaze/Pigman Nether spawners and Nether Fortress chest loot.
- **Opt-In Live `#servers` Directory (`docs/servers.js`, `TelemetryManager`, `TelemetryTask`, `axiom.yml`):**
  - Added `#servers` page on the Axiom website displaying live opt-in servers with `64x64` icons, Bedrock/Java `IP:port` copy buttons, live player counts, and search/filter controls (backed by `docs/data/supabase_servers.sql`).
  - Opt-in only via `server-list.enabled: true` in `axiom.yml` (disabled by default; respects privacy).
- **Non-Destructive Config Auto-Migrator (`ConfigUpdater`, `Server`):**
  - Automatically appends newly added config keys to existing `axiom.yml`, `pocketmine.yml`, and `server.properties` files on boot after updating Axiom, without overwriting or resetting server owners' custom settings.
- **Chunk Rendering & Network Optimizations (`ChunkRequestTask`, `Level`, `Player`, `pocketmine.yml`):**
  - Cached `BlockFactory::init()` and `BlockPalette2225::init()` once per async worker thread in `ChunkRequestTask` instead of re-initializing and re-parsing block states on every single chunk.
  - Added instant cached chunk delivery in `Level::requestChunk()`, initial spawn chunk burst (`12/tick`) in `Player::sendNextChunk()`, increased default `chunk-sending.per-tick` (`8`) and `population-queue-size` (`16`), and tuned default zlib compression level (`6`).

## AV1.2.5

Added modern server Resource Pack loading with automatic skip for legacy MCPE clients (`0.14.0 – 0.15.10`), Java Edition `server-icon.png` server list favicon support, and flexible `axiom.yml` / `/anti` control modes for Anti-DDoS & Anti-McBot.

### Added & Fixed

- **Modern Bedrock Resource Packs & Legacy Skip (`ResourcePackManager`, `ZippedResourcePack`, `Player`, `Server`):**
  - Supports custom server `.mcpack` / `.zip` resource packs (including custom Title / Loading Screen UI packs) placed in `resource_packs/` or `bedrock_packs/` with automatic discovery when `resource_stack` is empty (`resource-packs.auto-discover: true`).
  - Legacy MCPE clients (`0.14.0 – 0.15.10` / `< PROTOCOL_90`) and clients below `resource-packs.min-protocol` (default `370`) automatically skip server resource packs and join normally without errors.
  - Fixed `Player::handleResourcePackChunkRequest()` failing with `disconnectionScreen.resourcePack` on modern Bedrock (`1.16+ – 1.26.66+`) due to `<uuid>_<version>` suffix handling, fixed `STATUS_REFUSED` kicking when `force_resources: false`, allowed optional `manifest.json` `description` + UTF-8 BOM stripping, and exposed `resource-packs.*` settings in `axiom.yml`.
- **Java Edition Server List Favicon (`JavaServerIcon`, `JavaSession`):**
  - Loads `server-icon.png` (or custom path via `java.server-icon` in `axiom.yml`), automatically validates or resizes non-64x64 images cleanly to `64x64` PNG via GD, caches the Base64 data URI by file mtime/size, and attaches `"favicon"` to Java server list ping responses (`1.21.4 – 26.3`).
- **Flexible Anti-DDoS & Anti-McBot Config Modes (`ShieldManager`, `ShieldCommand`, `axiom.yml`):**
  - Exposed full Anti-DDoS (`anti-ddos.*`) and Anti-McBot (`anti-mcbot.*`) settings directly in `axiom.yml`, including `anti-ddos.control-mode`: `"both"` (`axiom.yml` + `/anti`), `"config"` (`axiom.yml` only), or `"command"` (`/anti` only).
  - Added independent `anti-ddos.ddos-enabled` and `anti-mcbot.enabled` toggles plus `/anti ddos <on|off>`, `/anti mcbot <on|off>`, and `/anti reload`.

## AV1.2.4-1

Fixed Java `1.21.4` / `26.x` login crash in `MojangSkinFetchTask`, fixed `#credits` avatar image loading on the documentation site, and eliminated async batching latency on movement and player actions.

### Fixed & Optimized

- **Java Edition Join & Async Skin Callback (`MojangSkinFetchTask`, `BedrockSkinUploadTask`):** Fixed `Cannot assign non-thread-safe value of type array to thread-safe class property MojangSkinFetchTask::$existingProperties` under PHP 8.3 ZTS `pmmpthread` (JSON-serialized across threads) and fixed single-argument `AsyncTask::storeLocal([KEY_CALLBACK => ...])` usage in both `MojangSkinFetchTask` and `BedrockSkinUploadTask` so Java `1.21.4` / `26.x` login completion and Bedrock-to-Java skin uploads always execute cleanly.
- **Website `#credits` Profile Avatars (`docs/credits-avatars.js`, `docs/index.html`):** Removed detached `loading="lazy"` attribute that prevented off-DOM `Image` preloaders from firing `onload`, switched to eager DOM `<img>` attachment with cache-busted asset/JSON fetches and fallback handling so Axiom (`axiom.png`) and tester (`kijang.jpg`) avatars render immediately.
- **Movement & Action Smoothness (`Server`, `Player`, `JavaSocketThread`):** Added synchronous compression for standard gameplay batches (`< 16 KB`) instead of queuing them through 1–2 ticks of `AsyncPool` workers, added `Server::broadcastImmediatePacket()` for real-time player movement and arm-swing animations (`PRIORITY_IMMEDIATE`), tightened yaw/pitch broadcast delta threshold (`0.25°`), and lowered dedicated Java `stream_select` idle sleep from `5ms` to `1.5ms`.

## AV1.2.4

Added **Minecraft: Pocket Edition `0.14.0 – 0.14.3`** client support (`PROTOCOL_41..PROTOCOL_70`, RakNet protocol `6`), expanding Axiom's cross-edition compatibility to **`Bedrock 0.14.0 – 1.26.66.1+ | Java 1.21.4, 26.1 – 26.3`** in one shared world.

### Added

- **MCPE `0.14.0 – 0.14.3` Protocol Support (`41, 45, 46, 60, 70`):**
  - **RakNet Protocol `6` & `0x8e` Framing (`RakLibInterface`, `OldBatchPacket`):** Accepts RakNet `6` alongside `7..11`, handles unbatched (`0x8e<pid>`) and batched (`0x8e\x92`) incoming frames, and emits `0x8e` framing for `0.14` sessions while keeping `0.15+` (`0xfe`) unchanged.
  - **Dedicated `0.14` Packet IDs & High-Bit Header Decoding (`PacketsIds70`, `PacketPool`):** Mapped `0x8f..0xc3` (`PacketsIds70`) and fixed `< PROTOCOL_280` 1-byte packet ID decoding so `>= 0x80` packet IDs decode cleanly.
  - **Binary `0.14` Login, Skin & Creative/Block Filtering (`LoginPacket`, `Player`, `Skin`, `Chunk`, `ChunkConverter`, `CreativePacketCache`):** Decodes legacy binary login packets (bypassing `0.15+` JWT/Xbox encryption checks cleanly), preserves `64x32`/`64x64` skins (resizing HD skins when needed), omits post-`0.14` chunk `extraData` header ints, and filters `0.15`-only blocks/items (pistons, observers, leads, etc.) for `0.14` clients.
  - **Exact `0.14` Wire Payload Translators (`NetworkBinaryStream`, `StartGamePacket`, `AddActorPacket`, `MoveActorAbsolutePacket`, `SetActorMotionPacket`, `SetHealthPacket`, `AdventureSettingsPacket`, `ChangeDimensionPacket`, `SetSpawnPositionPacket`, `BlockEventPacket`, `UseItemPacket`, `ContainerSetSlotPacket`):** Added big-endian slot NBT length (`< PROTOCOL_81`) and `0.14`-specific field layouts for seamless cross-play with `0.15.10`, modern Bedrock `1.26+`, and Java Edition.

## AV1.2.3

Axiom Anti-DDoS & Anti-McBot defense engine (`/anti`), zero-false-positive verified player bypass, configurable protection presets (`off`, `low`, `medium`, `high`, `strict`), throttled `logs/security/` attack logs, dual `modern/` + `legacy/` plugin developer guide, and website `#credits` profile avatars.

### Added

- **Multi-Vector Anti-DDoS & Anti-McBot Engine (`Axiom\Security\ShieldManager`):**
  - **RakNet UDP (`SessionManager`, `OfflineMessageHandler`):** Rate-limits `UnconnectedPing` amplification floods, `OpenConnectionRequest1/2` storms, concurrent sessions per IP, and per-IP UDP packet bursts synced live from main config/command.
  - **Java Edition TCP & Shared Port (`JavaSocketThread`, `JavaInterface`, `JavaSession`):** Blocks pre-auth Slowloris/stalled handshakes, per-IP connection/rate floods, oversized malformed VarInt frames, per-second packet floods, and global block propagation across dedicated & shared ports.
  - **NetherNet HTTP Signaling & UDP Query (`HttpSignaling`, `Server`):** Enforces per-IP HTTP signaling connection caps, request rate windows, and UDP Query (`\xfe\xfd`) flood throttling.
  - **Zero-False-Positive Anti-McBot & Surge Mode:** Grants verified spawned players a 24h trust pass and active-session headroom (`allow-same-ip-joins: true`), activates global McBot wave heuristics strictly under actual join surges, and decays transient strikes over time.
- **`/anti` Command & `axiom.yml` Presets (`anti-ddos:`):** Toggle ON/OFF live, switch levels (`off`, `low`, `medium`, `high`, `strict`), toggle aggregated attack logs under `logs/security/shield_YYYY-MM-DD.log`, and manage IP block/unblock/whitelist rules.
- **Website & Developer Docs:** Added dual-folder `modern/` + `legacy/` `.phar` plugin documentation (`docs/PLUGIN_DEV_GUIDE.md` & `#plugins`) and profile avatars in `#credits` (`docs/credits-avatars.js`).

## AV1.2.2-5

Bedrock `26.66+` (`PROTOCOL_2225`) `PlayerListPacket` skin JSON validation fix, Java `1.21.4–26.3` legacy packet translation support (`Slapper`, `NPC`, `Sit`, `seat`), and automatic missing bundled-resource recovery (`BlockSniper`) on fresh servers.

### Fixed

- **Bedrock `26.66+` (`PROTOCOL_2225`) `Slapper` / `PlayerListPacket (0x3f)` Client Crash:** Fixed `SerializedSkin::fromSkin()` and `NetworkBinaryStream::putSkin()` emitting empty `""` `geometryData` for custom/persona `skinId`s copied by `SlapperHuman` & NPCs, falling back cleanly to valid humanoid/slim geometry JSON and non-empty `resourcePatch` + `geometryDataEngineVersion` so Bedrock `26.66` never disconnects with `Packet field must contain valid JSON within the maximum nesting depth`.
- **Java Edition (`1.21.4` & `26.1–26.3`) Legacy Packet Support:** Added `prepareLegacyCompat()` across all `pocketmine\network\protocol\*` adapters invoked by `OutboundTranslator::translate()` (and safe null-UUID guards), plus synthetic `PlayerActionPacket` sneak-dismount forwarding in `InboundTranslator` so `Slapper`, `NPC`, `Sit`, and `seat` render and function cleanly on Java clients too.
- **Automatic Missing Resource Recovery (`BlockSniper v1.3.0`):** Added generic recovery in `PluginManager::enablePlugin()` so legacy plugins whose `onEnable()` reads a bundled resource (`settings.yml`) from `getDataFolder()` prior to `saveResource()` auto-extract the missing bundled resource and enable cleanly even on a brand-new server.

## AV1.2.2-4

Full runtime command, entity spawning, NBT, `AsyncTask`, and worldgen loot verification fix across all classic `0.15.10` / PMMP2–PMMP3 plugins on PHP 8.3.

### Fixed

- **WorldGen Undefined Constants (`StructureLootHelper`, `StructurePopulator`):** Fixed fatal `Undefined constant pocketmine\item\Item::OAK_SAPLING` (`Item::SAPLING`) in `StructureLootHelper.php` and `Block::SPRUCE_WOOD_STAIRS` (`Block::SPRUCE_STAIRS`) in `StructurePopulator.php`.
- **Static `Server::broadcastPacket()` Compatibility (`Sit`, `seat`):** Converted `Server::broadcastPacket()` to `public static` delegating through `self::getInstance()->batchPackets(...)`, allowing both classic static `Server::broadcastPacket(...)` calls and modern instance `$server->broadcastPacket(...)` calls cleanly on PHP 8.3.
- **Classic NBT Dynamic Fields, `ListTag`, & `NBT::putItemHelper` (`Slapper`, `NPC`):**
  - Removed `NoDynamicFieldsTrait` blocking on `CompoundTag` and implemented `__get` / `__set` / `__isset` / `__unset` + safe missing-offset `null` returns on `CompoundTag`.
  - Relaxed `ListTag::__construct()` `$value` iterable handling so legacy `new ListTag("Inventory", $playerInventory)` calls work cleanly.
  - Added `NBT::putItemHelper()` and `NBT::getItemHelper()` shims wrapping `Item::nbtSerialize()` / `nbtDeserialize()`.
- **Entity / Inventory / Skin Runtime Compatibility (`Slapper`, `NPC`):**
  - Allowed `Entity::createEntity()` and `Entity::__construct()` to accept either a `Level` or a `Chunk` (`$level->getChunk($x >> 4, $z >> 4)`), and guarded default `$width` / `$height` before `recalculateBoundingBox()` so all 35+ `SlapperEntity` types spawn without `TypeError`.
  - Added `getArmorContents`, `setArmorContents`, `getHelmet`, `setHelmet`, `getChestplate`, `setChestplate`, `getLeggings`, `setLeggings`, `getBoots`, `setBoots` forwarding methods to `PlayerInventory`.
  - Hardened `Human::deserializeSkinNBT()` to handle legacy swapped `Name`/`Data` skin tags (`NPC_v1`).
- **PHP 8 `AsyncTask` & `E_NOTICE`-Warning Compatibility (`EconomyAPI`, `MagicWE`):**
  - Added `AsyncTask::compatThreadSafe()` + automatic property-assignment wrapping in `ThreadSafeClassLoader` for legacy plugin `AsyncTask` subclasses assigning raw PHP arrays (`SortTask`).
  - Ignored PHP 8 `E_WARNING`s promoted from PHP 7 `E_NOTICE`s (`Undefined array key`, `Undefined variable`, `Undefined property`) inside third-party plugins in `Utils::errorExceptionHandler()`.

## AV1.2.2-3

Full `0.15.10` / PMMP2–PMMP3 legacy plugin runtime compatibility update tested live against real multi-plugin packs (`BasicHUD`, `BlockSniper`, `ChatCensor`, `ClearChat`, `EconomyAPI`, `MagicWE`, `ManyWorlds`, `NPC`, `SimpleGamemode`, `Sit`, `Slapper`, `seat`) on PHP 8.3.

### Fixed

- **Relaxed `Entity::despawnFrom()` & `Plugin::__construct()` Inheritance:** Removed the trailing optional `$send` parameter requirement from `Entity::despawnFrom(Player $player)` (reading optional `$send` dynamically) so `SlapperEntity::despawnFrom(Player $player)` compiles without error while preserving `NPC::despawnFrom(Player $player, bool $send = true): void`, and removed `__construct(...)` from `interface Plugin` so helper subclasses extending `PluginBase` with custom constructors (`ChatCensor\Commands\Commands`) do not hit LSP fatal errors.
- **Transparent PHP 5/7 Legacy Offset & Switch Syntax Support:** Added an AST/token-safe compatibility pass in `ThreadSafeClassLoader` rewriting deprecated/removed curly-brace array/string offsets (`$var{0}`, `$this->prop{0}`, `$arr[0]{$i}`) to square brackets (`[...]`) while preserving `__FILE__`, `__DIR__`, and exact line numbers (fixing `ChatCensor` & `MagicWE`), and ignored the PHP 7.3+ `"continue" targeting switch` compile warning in `Utils::errorExceptionHandler()` (fixing `ManyWorlds`).
- **Legacy `pocketmine\network\protocol\*`, Entity Metadata, Constants & Namespace Aliases:**
  - Defined `pocketmine\API_VERSION` (`"2.0.0"`) and `pocketmine\CODENAME` (`"Axiom"`) in `PocketMine.php` for legacy API checks (`ManyWorlds`, `BasicHUD`).
  - Added legacy class aliases & case-insensitive `pocketmine\*` fallback loading in `ThreadSafeClassLoader` (`pocketmine\Permission`, `pocketmine\Item\Item`, `pocketmine\level\generator\biome\Biome`, `pocketmine\network\protocol\Info`).
  - Added `EntityMetadataProperties::DATA_LEAD_HOLDER` & `DATA_LEAD`, safe legacy `Entity::getDataProperty()` / `setDataProperty()` mappings, `$skinId` / `getSkinId()` / `getSkinData()` on `Human`, and `PlayerInventory::sendArmorContents()`.
  - Added `pocketmine\network\protocol\{Info, AddEntityPacket, AddPlayerPacket, AddItemEntityPacket, RemoveEntityPacket, SetEntityDataPacket, SetEntityLinkPacket, PlayerListPacket, PlayerActionPacket}` adapters translating `0.15.10` fields (`eid`, `x/y/z`, `speedX/Y/Z`, `from/to/type`, array `PlayerListPacket::$entries`, legacy metadata IDs `2/3/15/23/24`) for both Bedrock (`0.15.10`–`26.66+`) and Java (`1.21.4`–`26.3`).

## AV1.2.2-2

Classic `0.15.10` / PMMP2–PMMP3 plugin compatibility hotfix resolving dynamic property deprecations, missing `Server::getScheduler()`, and strict `Entity` / `Living` / `Human` override signatures exposed when loading legacy plugin packs (`seat`, `BasicHUD`, `Slapper`, `NPC`, etc.) on PHP 8.3.

### Fixed

- **Dynamic Properties & PHP 8 Deprecations:** Ignored `E_DEPRECATED` / `E_USER_DEPRECATED` in `Utils::errorExceptionHandler()` so legacy plugins aren't aborted on PHP 8.2+ deprecation notices, and added `#[\AllowDynamicProperties]` to `PluginBase`, `Task`, `AsyncTask`, `Command`, `Block`, `Item`, and `Entity`.
- **Legacy `Server::getScheduler()` Support:** Added `Server::getScheduler()` returning a `TaskScheduler` ticked via `PluginManager::tickSchedulers()`, plus `scheduleAsyncTask()`, `scheduleAsyncTaskToWorker()`, `getAsyncTaskPoolSize()`, and `cancelTasks(Plugin $plugin)` in `TaskScheduler` so classic plugins using `$this->getServer()->getScheduler()` (`BasicHUD`, etc.) load and schedule tasks seamlessly.
- **Classic Custom Entity Plugin Signatures (`Slapper`, `NPC`):** Relaxed strict `: void` / `: string` / `: array` / `: bool` return types on overrideable methods (`initEntity`, `saveNBT`, `spawnTo`, `despawnFrom`, `sendSpawnPacket`, `close`, `kill`, `attack`, `setHealth`, `getName`, `getDrops`, `onUpdate`, `setNameTag`, `getNameTag`) across `Entity`, `Living`, and `Human` (while preserving modern PHP 8 child covariance), plus dual `Skin|string` support on `Human::setSkin()` / `Player::setSkin()`.

## AV1.2.2-1

Classic `0.15.10` POV swimming parity patch disabling modern prone swimming and crawling animations across Bedrock (`1.4+`–`1.26.66.1+`) and Java (`1.13+` / `1.21.4`–`26.3`).

### Changed

- Disabled Bedrock `1.4+` / `1.26.x` & Java `1.13+` prone swimming/crawling animations & `0.6x0.6` swim bounding box (`Player::setSwimming`, `toggleSwim`, `PlayerAuthInputFlags::START_SWIMMING`/`START_CRAWLING`, underwater sprint suppression) so all players maintain classic `0.15.10` upright movement POV across editions.

## AV1.2.2

Cross-edition crafting & skin parity, deep raw/HEX diagnostic logging, hardcoded Axiom telemetry, and Overworld biome/structure polish across Bedrock (`0.15.10 - 1.26.66.1+`) and Java (`1.21.4`, `26.1 - 26.3`).

### Added

- **Bedrock `26.66+` (`PROTOCOL_2225`) Crafting Wire Support:** Implemented `CraftingDataPacket::encodePayload2225()`, `NetworkBinaryStream::putRecipeIngredient2225()`, and `CraftingManager` caching for `>= 2225` (`shaped`, `shapeless`, `furnace`, `potionType`, `potionContainer`, `cleanRecipes = true`, palette-safe filtering).
- **Java Edition (`1.21.4` & `26.1 - 26.3`) Full Crafting:** Added `CraftingManager::matchGridRecipe()`, dynamic crafting result slot (`0`) evaluation in `OutboundTranslator` (`sendFullPlayerWindow`, `sendWorkbenchWindow`), and click/shift-click/hotbar/drop execution + `consumeRecipeOnce()` in `InboundTranslator` for both 2x2 inventory and 3x3 Crafting Table windows.
- **Cross-Edition Skin Sync (`JavaSkinHelper`, `MojangSkinFetchTask`, `BedrockSkinUploadTask`):** Async Mojang signed `textures` fetch + PNG->RGBA Bedrock skin conversion for offline/online Java joins, plus async MineSkin upload (cached by SHA-256 with Mojang username fallback) & live `player_info_update` broadcasts so Java and Bedrock players (`0.15.10`–`26.66+`) see each other's skins instead of default Steve.
- **Deep / Raw / HEX Server Diagnostics:** Added `network.log-level` (`normal`, `deep`, `hex`), `network.hex-dump`, `network.hex-max-bytes`, and `network.raw-log` settings in `axiom.yml` / `pocketmine.yml`, formatted 16-byte HEX+ASCII dumps across RakLib, NetherNet, MCPE, and Java transports (`MainLogger::writeRawOnly()` into `*_raw.log` + `logs/debug/`), and upgraded `/netdebug [off|normal|deep|hex|hexbytes <n>|raw <on|off>]`.
- **3 New `0.15.10`-Safe WorldGen Structures:** Added **Taiga Hunter Cabin**, **Forest Mossy Shrine**, and **Mountain Miner Outpost** in `StructurePopulator` with deeper `12`-block foundation grounding and stricter slope validation.

### Changed

- **Telemetry Hardcoded to Axiom Only:** Removed user-facing `telemetry:` / `supabase-url` / `supabase-anon-key` overrides from `pocketmine.yml`; `TelemetryManager` and `TelemetryTask` now resolve Axiom telemetry configuration strictly internally.
- **Balanced Overworld Biome Rarity:** Rebalanced climate thresholds in `Normal` so `Plains`, `Forest`, `Birch Forest`, `Taiga`, `Ice Plains`, `Desert`, `Swamp`, `Mountains`, `Small Mountains`, `River`, and `Ocean` appear in natural proportions (`0` illegal blocks, `0` blocks `>= Y 126`).

### Fixed

- Fixed fatal `UUID::isValid()` error and `pieceTintColors` 4-color wire mismatch in `NetworkBinaryStream::getSkin()` / `putSkin()` (`>= PROTOCOL_2225`), slim arm size preservation in `SerializedSkin::fromSkin()`, and `alpha = 255` rounding in `Skin::skinResize()`.
- Fixed Java `OutboundTranslator::sendAddPlayer()` and `sendPlayerList()` stripping player `properties` (`writeVarInt(0)`).
- Relaxed strict return type constraints on `CommandExecutor::onCommand()`, `PluginBase::onCommand()`, and `AsyncTask::onRun()` so both classic untyped PMMP/Genisys plugins and modern strict PHP 8.3 plugins run side by side without declaration errors (documented in `docs/PLUGIN_DEV_GUIDE.md` and `README.md`).

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4, 26.1 - 26.3 | Crafting & packet/mapping sweep (`missingS2C=NONE` across `769/775/776/777`), `LOGIN_S2C_SUCCESS` + `player_info_update` properties verified |
| Bedrock | 0.15.10 | Full `CraftingDataPacket` + `PlayerListPacket`/`PlayerSkinPacket` encoding & worldgen compliance verified |
| Bedrock | 0.16.x - 1.21.x+ | Verified across all `151/151` Bedrock protocols (`81..2225+`) |
| Bedrock | 1.26.60 - 1.26.66.1+ | `2225` `CraftingDataPacket` (`shaped=760`, `shapeless=782`, `potionType=182`, `unread=0`), `Persona` skin roundtrip (`unread=0`), and live `PocketMine-MP.phar` boot verified |

## AV1.2.1-1

Bedrock Edition `26.66.1` (`1.26.66.1`) & forward/derivative protocol compatibility update ensuring hotfixes, minor revisions, and future Bedrock protocol versions connect cleanly without protocol downgrade or rejection.

### Added

- Added `ProtocolInfo::isAcceptedProtocol()` accepting Bedrock `26.60–26.66.1+` (`2220..2235+` and all future `>= 2220` revisions) as well as intermediate `1.21.120+` (`824..999`) derivative protocols.
- Updated advertised Bedrock network version (`ProtocolInfo::MINECRAFT_VERSION_NETWORK = "1.26.66.1"`, `MINECRAFT_VERSION = "0.15.0 - 1.26.66.1+"`), `NetherNetInterface::getServerInfo()`, and `/version` protocol display (`Bedrock v81 - v2225+`).

### Fixed

- Fixed `ProtocolConvertor::convertProtocol()`, `convertChunkProtocol()`, and `convertCraftingProtocol()` falling back to legacy `PROTOCOL_81` (`0.15.0`) for `2220..2224`, `2226+`, and `825+` derivative/future clients; they now map cleanly to `PROTOCOL_2225` and `PROTOCOL_824` respectively.
- Updated `Player::handleRequestNetworkSettings()` and `LoginPacket::decodePayload()` to validate via `ProtocolInfo::isAcceptedProtocol()` and normalize `$this->protocol` early while preserving `$this->originalProtocol`, plus safe `MINECRAFT_VERSION_NETWORK` fallbacks when `vanillaVersion` is empty.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4, 26.1 - 26.3 | Protocol & PHAR boot checks verified (`AV1.2.1-1`) |
| Bedrock | 0.15.10 | Supported (`Y < 128` worldgen & classic parity) |
| Bedrock | 0.16.x - 1.21.x+ | Supported (including `824..999` derivatives) |
| Bedrock | 1.26.60 - 1.26.66.1+ | Supported (NetherNet WebRTC via `Axiom.zip` `bin/`, including `2220..2224` & `2226+` future/derivative protocols) |

## AV1.2.1

Major Overworld worldgen, cross-chunk consistency, and `0.15.10`-compatible structures release eliminating chunk-border cutoffs, expanding connected continental landmasses, refining close-up mountain geometry across all quadrants, adding snowy Ice Plains foliage/features, and introducing classic overworld & underground structures with loot hydration.

### Added

- `StructurePopulator` & `StructureLootHelper` placing deterministic, chunk-clipped `0.15.10`-safe structures with hydrated loot chests and mob spawners: Desert Temples (with TNT-trapped treasure vault), Desert Wells & Palm Oases, Swamp Witch Huts, Snowy Igloo Cabins, Overgrown Stone Watchtower Ruins & Traveler Camps, and Underground Monster Dungeons.
- `ClippedChunkManager` ensuring trees, ore veins, surface details, structures, and villages only commit blocks within their target chunk (`0..15, 0..15`), preventing cross-chunk canopy/wall clipping and chunk-load-order mismatches.
- Snowy spruce trees (`IcePlainsBiome` + `trySnowySpruce()`), frost shrubs, packed-ice spire clusters, snowy boulders, Snowy Village variants, swamp giant mushrooms, and desert sandstone outcrops.

### Changed

- Broadened continental landmass generation in `Normal` (`1 / 1900` scale + coastal shaping) so continents connect organically (~73–79% land) instead of breaking into scattered island archipelagos.
- Rebalanced mountain shaping across all quadrants with `noiseCrag` rocky spurs, geological terrace benches, layered `STONE`/`ANDESITE` cliff strata, and an uncompressed ridge range up to `Y = 104` (`MOUNTAIN_SOFT_CEILING = 115.5`, keeping `0` blocks `>= 126`).
- Upgraded `Normal::populateChunk()`, `Tree`, `Flower`, `TallGrass`, and `VanillaDetailPopulator` to evaluate per-column biome IDs and support all dominant biomes per chunk so flora never bleeds across biome borders.

### Fixed

- Fixed negative-coordinate `(int)` truncation discontinuities in `Simplex` and `Perlin` noise (`Noise::floor()`).
- Fixed `Cave` populator using per-chunk RNG seeds and aborting `overLap = 8` branches on unloaded neighbor chunks.
- Fixed `VillagePopulator` cutting buildings/paths at `dx=±2` chunk borders by resolving terrain height & biome deterministically via `Normal::sampleSurfaceInfo()`.
- Removed random plains dandelions/poppies from `IcePlainsBiome` and oak trees from high cold `MountainsBiome` slopes.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4, 26.1 - 26.3 | Multi-seed worldgen & chunk-order independence audit (`0` illegal `0.15.10` blocks, `0` blocks `>= 126`), `JavaChunkEncoder` (`769`/`777`), and live `PocketMine-MP.phar` boot verified (`AV1.2.1`) |
| Bedrock | 0.15.10 | Supported (100% `0.15.10` block/loot compliance and `Y < 128` buildable summits) |
| Bedrock | 0.16.x - 1.21.x | Partial |
| Bedrock | 1.26.60 - 1.26.62 | Supported with included `bin/` (`ext-webrtc`) inside `Axiom.zip` |

## AV1.2.0-1

Full bundle packaging & hosting ergonomics release shipping **`Axiom.zip`** (official PHP 8.3 `bin/` with built-in `ext-webrtc` + `PocketMine-MP.phar`) alongside standalone `PocketMine-MP.phar`, plus `server.properties` log visibility control and NetherNet/RakLib/Entity hardening.

### Added

- Official `Axiom.zip` distribution bundle containing Axiom's prebuilt PHP 8.3.37 `bin/` runtime (`ext-webrtc` + `libdatachannel`) and `PocketMine-MP.phar` so Bedrock `1.26.x` works out of the box on external hosts without relying on stock PocketMine-MP egg binaries.
- `save-logs` setting in `server.properties` (`off` by default) hiding automatic `logs/` directory creation in host file managers until enabled (`save-logs=true` / `on`).

### Fixed

- Fixed `FallbackNetherNetNegotiator::beginNegotiation()` throwing undefined constant `ErrorCode::SESSION_NOT_FOUND` with reversed `NegotiationException` arguments when `ext-webrtc` is unavailable.
- Disabled verbose default `SessionManager::$networkDebug` UDP logging in RakLib and made `MainLoggerThread` `*_raw.log` creation lazy so logs stay clean and compact when `save-logs=on`.
- Added closed/null-level guards in `Entity::getBlocksAround()` and `Entity::checkBlockCollision()` preventing mid-tick disconnect crashes.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4, 26.1 - 26.3 | Full live `Axiom.zip` (`bin/php7/bin/php PocketMine-MP.phar`) boot, `save-logs` toggle, and Java join verified (`AV1.2.0-1`) |
| Bedrock | 0.15.10 | Supported (100% classic block IDs, biomes, and `Y < 128` buildable summits) |
| Bedrock | 0.16.x - 1.21.x | Partial |
| Bedrock | 1.26.60 - 1.26.62 | Supported with included `bin/` (`ext-webrtc`) inside `Axiom.zip` |

## AV1.2.0

Major Overworld terrain generation overhaul replacing legacy blobby hills with a TerraForged/Geophilic-inspired Vanilla+ world generator engineered specifically for MCPE `0.15.10` (`Y < 128` buildable headroom) and cross-edition Java/Bedrock play: domain-warped macro continents & cohesive biomes, smoothly interpolated elevations capped naturally below `Y = 116`, organic surface materials, grounded vegetation, and rotated terrain-hugging villages.

### Added

- Multi-stage Overworld terrain shaping in `Normal` (`warpX/Z`, `continent`, `erosion`, `uplift`, `ridge`, `river`, `temperature`, `rainfall`, `detail`, and `floor` layers) using smooth regime interpolation and an asymptotic soft ceiling (`softCap` plateauing cleanly at `Y <= 114.5`) so mountain summits remain sculpted and buildable well beneath the `Y = 128` `0.15.10` sky limit.
- Domain-warped macro climate and ridge selection producing cohesive, non-fragmented `Ocean`, `Plains`, `Forest`, `Birch Forest`, `Taiga`, `Ice Plains`, `Swamp`, `Desert`, `River`, `Small Mountains` foothill aprons, and `Mountains` chains without noisy micro-biome confetti.
- Diagonal curving desert dunes, seamless chunk-border finite-difference slope stone cliffs, coherent beach/underwater clay & gravel beds, natural alpine snowline transitions, and sweeping taiga podzol/coarse-dirt carpets.
- `VanillaDetailPopulator` & clustered `Flower` populator creating natural blooming meadow clusters, level grounded fallen logs with mushrooms, sunken fieldstone outcrops, hanging vine swamp oaks, lily pads, woodland undergrowth shrubs, shoreline sugar cane, desert cacti, and height-safe trees (`<= Y 125`).
- Upgraded `VillagePopulator` featuring sparse `28×28`-chunk village spacing, strict footprint flatness checks (avoiding blocky hillside notches), center-facing `0°/90°/180°/270°` structure/metadata rotations, flush foundations, desert sandstone variants, planted farm crops (`wheat`, `carrots`, `potatoes`), and meandering organic dirt/gravel paths.

### Fixed

- Fixed unreachable `Mountains` and `Small Mountains` biome branches in the legacy biome selector, eliminated high-frequency biome/cliff speckling, and guarded tree/detail height caps so populated terrain never clips flat at `Y = 127`.
- Fixed `FallbackNetherNetNegotiator::beginNegotiation()` in `NetherNetInterface.php` throwing undefined constant `ErrorCode::SESSION_NOT_FOUND` with reversed `NegotiationException` constructor arguments when `ext-webrtc` is missing on stock host PHP binaries.
- Disabled verbose default `SessionManager::$networkDebug` UDP packet logging in RakLib, switched `MainLoggerThread` `_raw.log` creation to lazy-on-demand, and added `save-logs` (`off` by default) in `server.properties` so the `logs/` folder stays hidden unless `save-logs=true`/`on` is enabled.
- Added closed/null-level guards in `Entity::getBlocksAround()` and `Entity::checkBlockCollision()` preventing a server crash when a player disconnects mid-tick.
- Added deterministic dry-land scan in `Normal::getSpawn()` so newly generated worlds reliably spawn players on safe gentle ground above sea level.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4, 26.1 - 26.3 | Multi-seed worldgen & cohesion benchmarks, peak ceiling check (`<= 117`), rotated village spawning, Java chunk encoding, and live `Axiom.phar` boot + Java join passed (`AV1.2.0`) |
| Bedrock | 0.15.10 | Supported (100% classic block IDs, biomes, and `Y < 128` buildable summits) |
| Bedrock | 0.16.x - 1.21.x | Partial |
| Bedrock | 26.62 | Supported |

## AV1.1.9-3

Critical Java Edition login hotfix restoring `JavaSession::getProtocolVersion()` across all supported Java versions (`1.21.4` and `26.1 – 26.3`).

### Fixed

- Added the missing `JavaSession::getProtocolVersion()` getter in `src/Axiom/Java/Session/JavaSession.php` so `JavaInterface`, `InboundTranslator`, and `OutboundTranslator` no longer throw `Call to undefined method Axiom\Java\Session\JavaSession::getProtocolVersion()` when Java Edition clients enter the Play state.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4, 26.1 - 26.3 | End-to-end TCP Handshake, Login, Configuration, Play spawn, and chunk delivery verified (`AV1.1.9-3`) |
| Bedrock | 0.15.10 | Supported |
| Bedrock | 0.16.x - 1.21.x | Partial |
| Bedrock | 26.62 | Supported |

## AV1.1.9-2

Hotfix resolving an undefined `pocketmine\VERSION` constant inside `AsyncWorker` threads whenever `Internet::simpleCurl()` / `Internet::getURL()` or `Internet::postURL()` is called asynchronously by core background tasks or plugins.

### Fixed

- Guarded `pocketmine\NAME` and `pocketmine\VERSION` lookups in `Internet::simpleCurl()` with `defined()` / `BASE_VERSION` fallbacks so async HTTP tasks run cleanly in `AsyncPool` worker threads without throwing `Undefined constant "pocketmine\VERSION"`.
- Reduced initial background startup sync delay to 5 seconds after server boot.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4, 26.1 - 26.3 | Automated async HTTP, plugin API, and PHAR boot checks passed (`AV1.1.9-2`) |
| Bedrock | 0.15.10 | Supported |
| Bedrock | 0.16.x - 1.21.x | Partial |
| Bedrock | 26.62 | Supported |

## AV1.1.9-1

Maintenance and compatibility update fixing boot update notifications, restoring legacy PocketMine `1.0.0 – 3.x` plugin API compatibility, and adding cross-edition capability APIs so a single plugin can cleanly separate `0.15.10` and modern (`Bedrock 1.2 – 26.62` / `Java 1.21.4, 26.1 – 26.3`) player features.

### Added

- Cross-edition `Player` capability and client-info APIs for splitting modern vs legacy plugin logic per player:
  - `isLegacyBedrockClient()`, `isModernClient()`, `supportsForm()`, `supportsBossBar()`, `supportsTitle()`, `supportsActionBar()`, `supportsScoreboard()`, `getClientProtocolVersion()`, and `getClientVersionName()`.
- Native cross-edition BossBar API (`sendBossBar()`, `updateBossBar()`, `removeBossBar()`) with automatic Java Edition `boss_event` packet translation (`1.21.4` and `26.1 – 26.3`).

### Fixed

- Fixed boot auto-updater checks being skipped when servers start with `--no-wizard`, ensuring update notifications appear reliably in console logs without blocking headless startup scripts.
- Updated `PluginManager::isCompatibleApi()` so plugins declaring PocketMine API `1.0.0 – 3.x` load cleanly while still rejecting incompatible `4.0.0+` APIs.
- Guarded modern-only UI calls (`addActionBarMessage()`, `addTitle()`, `removeTitles()`, `resetTitles()`, `setTitleDuration()`, `sendBossBar()`, and `sendForm()`) so legacy `0.15.10` clients keep their authentic behavior without emulating modern UIs or sending unsupported packets.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4, 26.1 - 26.3 | Automated protocol, BossBar translation, plugin API, and PHAR boot checks passed (`AV1.1.9-1`) |
| Bedrock | 0.15.10 | Supported (authentic legacy mode with modern-packet guards) |
| Bedrock | 0.16.x - 1.21.x | Partial |
| Bedrock | 26.62 | Supported (BossBar, Forms, Title, ActionBar, Scoreboard) |

## AV1.1.9

Multi-version Java Edition expansion adding native `26.1 – 26.3` client support alongside `1.21.4`, configurable Java username prefixing, plugin edition-detection APIs, and documentation portal refinements.

### Added

- Native multi-version Java Edition protocol support for `26.1 – 26.1.2` (`775`), `26.2` (`776`), and `26.3` (`777`) simultaneously alongside `1.21.4` (`769`) via `JavaProtocol`, `JavaMappings`, `JavaRegistry`, and per-version mappings/registries/tags data.
- Support for 26.x wire codecs including `LpVec3`, `LengthPrefixedSlot`, `HashedSlot`, `VarLong`, `OptionalVarInt`, 26.x chunk sections (`fluidCount`, `MOTION_BLOCKING` heightmap array, 16-bit global palette on `26.3`), `world_clock` time sync, `26.3` `swing_animation`, `attack`/`interact`/`punch`, and `player_input` shift sync.
- Configurable `java-username-prefix` option in `pocketmine.yml` (default `.`, customizable such as `*` or `off`) to distinguish Java Edition players from Bedrock players.
- Public `Player` plugin API methods: `isJavaClient()`, `isBedrockClient()`, `getClientEdition()`, and `getRawUsername()`.

### Changed

- Updated `/version` and Java listener startup logs to report supported Java versions (`1.21.4, 26.1 - 26.3`) and protocol range (`v769-v777`).
- Updated the Axiom documentation site with `Copyright © 2026 Axiom`, fixed mobile drawer bottom scroll lock, and updated supported edition listings.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4, 26.1 - 26.3 | Automated protocol, chunk, registry, and PHAR boot checks passed (`AV1.1.9`) |
| Bedrock | 0.15.10 | Supported |
| Bedrock | 0.16.x - 1.21.x | Partial |
| Bedrock | 26.62 | Supported |

## AV1.1.8-1

Maintenance and presentation update refining console formatting, built-in commands, and repository documentation.

### Changed

- Redesigned server console log formatting for cleaner readability without repetitive thread brackets or excessive branding.
- Updated `/help`, `/status`, and `/version` layouts with structured server-neutral headers and detailed multi-edition engine metadata.
- Added the GitHub Pages documentation site under `docs/` with SVG branding, setup guides, configuration reference, and live release/credit views.
- Moved `credits.json` out of the repository root into `docs/data/credits.json` to keep the root directory tidy.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4 | Automated unit and end-to-end checks passed (`AV1.1.8-1`) |
| Bedrock | 0.15.10 | Supported |
| Bedrock | 0.16.x - 1.21.x | Partial |
| Bedrock | 26.62 | Supported |

## AV1.1.8

Cross-edition stability, sound, container, and visual synchronization update based on multi-version live testing across Bedrock `0.15.10`, `0.16.x`, `1.1.x`, `1.2.10`, and Java `1.21.4`.

### Fixed

- Restored in-game sound effects, zero-push entity collision behavior, and proper menus for single chests, large chests, crafting tables, and furnaces on Java `1.21.4` clients.
- Fixed throwing potions from Bedrock `1.1` and `1.2` clients incorrectly playing an eating animation for `0.16` viewers.
- Fixed sneaking, sprinting, and bow-draw states getting stuck on players when viewed across Bedrock `0.15.10` and `0.16`.
- Stabilized player movement synchronization between Bedrock `0.15.10` and `0.16+` so players no longer sink into blocks or flicker vertically.
- Fixed chest opening crashes and disappearing container screens on Bedrock `1.2.10` clients.
- Prevented Survival players from hitting Creative players across editions, and restored hurt animations on boats.
- Restored missing potions and spawn eggs in the Bedrock `0.15.10` creative inventory, fixed mob skull icons, and aligned `0.15.10` snowball and fishing bobber particles.
- Fixed Bedrock `0.16` players appearing invisible when another player joins with a higher-resolution skin, and prevented offhand sync updates from clearing held items on Bedrock `0.15.10`.
- Restored in-flight arrow visibility and rotation for Bedrock `0.15.10` viewers when bows are fired across editions.

### Changed

- Suppressed outgoing remote world sound packets for Bedrock `0.15.10` clients cleanly, as the `0.15.10` protocol does not support remote world sound events.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4 | Automated unit and end-to-end checks passed (RakNet status ping, dual login, collision teams, chests, crafting tables, furnaces, sounds, offhand lock, grass breaking, bows, and boats); final live cross-edition re-test pending |
| Bedrock | 0.15.10 | Live cross-play tested in prior session (`AV1.1.7`); pending live re-check for arrow visibility, offhand sync, and inventory fixes |
| Bedrock | 0.16.x - 1.21.x | Live cross-play tested on `0.16.x`, `1.1.x`, `1.2.10`, and `1.17`; pending `AV1.1.8` live re-check |
| Bedrock | 26.62 | Cross-play tested in prior sessions (`AV1.1.4`) |

## AV1.1.7

Follow-up release addressing the bugs found during live cross-play testing of Java `1.21.4` alongside Bedrock `0.15.10`.

### Fixed

- Potion effects on Java `1.21.4` now match what you actually drank or threw instead of applying swapped effects (for example Strength, Jump Boost, and Night Vision).
- Breaking blocks on Java `1.21.4` no longer plays a double break sound/particle echo back to the player who broke the block.
- Instant-break blocks like tall grass now break cleanly on the first hit in Survival instead of snapping back into place.
- Holding right-click to eat food (like Steak) or draw a bow on Java `1.21.4` no longer gets interrupted when your crosshair is aimed at the ground or nearby blocks.
- Boat mounting, steering, movement, and Shift-dismounting now work for Java `1.21.4` players.
- Normalized Java player yaw wrapping before firing arrows so projectile spawn orientation stays consistent.

### Changed

- Disabled the Java `1.21.4` offhand slot (main-hand only) so classic `0.15.10` gameplay balance and controls stay consistent across editions.

### Compatibility

| Client | Version | Tested |
| --- | --- | --- |
| Java | 1.21.4 | Automated checks passed for potion IDs, offhand lock, block-break echo fix, Survival grass breaking, eating Steak while aiming at blocks, bow draw/fire, and boat riding/dismounting; final live cross-edition test pending |
| Bedrock | 0.15.10 | Cross-play tested in prior session (`AV1.1.6-1`); waiting on `AV1.1.7` live re-check for arrow visibility and hit timing |
| Bedrock | 26.62 | Cross-play tested alongside `AV1.1.4` |
| Bedrock | 0.16.x - 1.21.x | Partial |

## AV1.1.6-1

Fixes a Java Edition `1.21.4` client disconnect (`Invalid entity data item type for field 8`) caused by sending living-entity pose and item-use flags to non-living entities such as boats.

### Fixed

- Non-living entities (such as Oak Boats, minecarts, arrows, snowballs, and dropped items) no longer receive living-entity pose or hand-active metadata flags when spawning or updating near Java Edition `1.21.4` players.
- Thrown splash potion item metadata now only applies to splash potion projectile entities.

## AV1.1.6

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

## AV1.1.5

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

## AV1.1.4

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

## AV1.1.3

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

## AV1.1.2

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

## AV1.1.1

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

## AV1.1.0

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

## AV1.0.0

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
