<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Translator;

use Axiom\Java\Network\JavaBinaryStream;
use Axiom\Java\Protocol\JavaProtocol;
use Axiom\Java\Protocol\Protocol1214;
use Axiom\Java\Registry\JavaMappings;
use Axiom\Java\Session\JavaSession;
use Axiom\Java\Skin\JavaSkinHelper;
use Axiom\Java\World\JavaChunkEncoder;
use pocketmine\block\BlockIds;
use pocketmine\entity\Attribute;
use pocketmine\entity\Entity;
use pocketmine\entity\EntityIds;
use pocketmine\entity\Human;
use pocketmine\entity\Living;
use pocketmine\entity\passive\AbstractHorse;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\LongTag;
use pocketmine\level\particle\Particle;
use pocketmine\entity\projectile\Arrow;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Durable;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\multiversion\MetadataConvertor;
use pocketmine\network\NetworkDebugger;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\AddActorPacket;
use pocketmine\network\mcpe\protocol\AddItemActorPacket;
use pocketmine\network\mcpe\protocol\AddPlayerPacket;
use pocketmine\network\mcpe\protocol\AdventureSettingsPacket;
use pocketmine\network\mcpe\protocol\AnimatePacket;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\BossEventPacket;
use pocketmine\network\mcpe\protocol\ChunkRadiusUpdatedPacket;
use pocketmine\network\mcpe\protocol\ContainerClosePacket;
use pocketmine\network\mcpe\protocol\ContainerOpenPacket;
use pocketmine\network\mcpe\protocol\ContainerSetContentPacket;
use pocketmine\network\mcpe\protocol\ContainerSetDataPacket;
use pocketmine\network\mcpe\protocol\ContainerSetSlotPacket;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\mcpe\protocol\DisconnectPacket;
use pocketmine\network\mcpe\protocol\InventoryContentPacket;
use pocketmine\network\mcpe\protocol\InventorySlotPacket;
use pocketmine\network\mcpe\protocol\LevelEventPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\MobArmorEquipmentPacket;
use pocketmine\network\mcpe\protocol\MobEffectPacket;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\MoveActorAbsolutePacket;
use pocketmine\network\mcpe\protocol\MoveActorDeltaPacket;
use pocketmine\network\mcpe\protocol\MovePlayerPacket;
use pocketmine\network\mcpe\protocol\NetworkChunkPublisherUpdatePacket;
use pocketmine\network\mcpe\protocol\PlayerListPacket;
use pocketmine\network\mcpe\protocol\PlaySoundPacket;
use pocketmine\network\mcpe\protocol\RemoveActorPacket;
use pocketmine\network\mcpe\protocol\RemoveObjectivePacket;
use pocketmine\network\mcpe\protocol\RespawnPacket;
use pocketmine\network\mcpe\protocol\SetActorDataPacket;
use pocketmine\network\mcpe\protocol\SetActorLinkPacket;
use pocketmine\network\mcpe\protocol\SetActorMotionPacket;
use pocketmine\network\mcpe\protocol\SetDifficultyPacket;
use pocketmine\network\mcpe\protocol\SetDisplayObjectivePacket;
use pocketmine\network\mcpe\protocol\SetHealthPacket;
use pocketmine\network\mcpe\protocol\SetPlayerGameTypePacket;
use pocketmine\network\mcpe\protocol\SetScorePacket;
use pocketmine\network\mcpe\protocol\SetSpawnPositionPacket;
use pocketmine\network\mcpe\protocol\SetTimePacket;
use pocketmine\network\mcpe\protocol\SetTitlePacket;
use pocketmine\network\mcpe\protocol\SpawnParticleEffectPacket;
use pocketmine\network\mcpe\protocol\TakeItemActorPacket;
use pocketmine\network\mcpe\protocol\TextPacket;
use pocketmine\network\mcpe\protocol\TransferPacket;
use pocketmine\network\mcpe\protocol\types\ContainerIds;
use pocketmine\network\mcpe\protocol\types\EntityLink;
use pocketmine\network\mcpe\protocol\types\ScorePacketEntry;
use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\network\mcpe\protocol\UpdateAttributesPacket;
use pocketmine\network\mcpe\protocol\UpdateBlockPacket;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\utils\TextFormat;
use function abs;
use function array_keys;
use function array_reverse;
use function array_values;
use function atan2;
use function bin2hex;
use function chr;
use function count;
use function explode;
use function implode;
use function is_int;
use function is_string;
use function max;
use function method_exists;
use function min;
use function ord;
use function round;
use function strlen;
use function substr;
use function strpos;
use function trim;
use const M_PI;

final class OutboundTranslator{

	public static function translate(JavaSession $session, Player $player, DataPacket $packet) : void{
		if(method_exists($packet, "prepareLegacyCompat")){
			$packet->prepareLegacyCompat();
		}
		if($packet instanceof TransferPacket){
			$session->transferClient((string) $packet->address, (int) $packet->port);
			return;
		}
		if($packet instanceof DisconnectPacket){
			$session->disconnect($packet->message !== "" ? $packet->message : "Disconnected");
			return;
		}
		if($session->getState() !== Protocol1214::STATE_PLAY){
			return;
		}
		$protocol = $session->getProtocolVersion();

		if($packet instanceof TextPacket){
			self::sendText($session, $packet);
		}elseif($packet instanceof SetTitlePacket){
			self::sendTitle($session, $packet);
		}elseif($packet instanceof SetTimePacket){
			$out = new JavaBinaryStream();
			if($protocol >= JavaProtocol::PROTOCOL_26_1){
				$out->writeLong($player->getLevelNonNull()->getTime());
				$out->writeVarInt(1);
				$out->writeVarInt(JavaMappings::worldClockId($protocol, "minecraft:overworld"));
				$out->writeVarLong($packet->time);
				$out->writeFloat(0.0);
				$out->writeFloat(1.0);
			}else{
				$out->writeLong($player->getLevelNonNull()->getTime());
				$out->writeLong($packet->time);
				$out->writeBool(true);
			}
			$session->sendPlayPacket("set_time", $out->getBuffer());
		}elseif($packet instanceof SetDifficultyPacket){
			$out = new JavaBinaryStream();
			$out->writeByte($packet->difficulty & 0x03);
			$out->writeBool(false);
			$session->sendPlayPacket("change_difficulty", $out->getBuffer());
		}elseif($packet instanceof SetSpawnPositionPacket){
			$out = new JavaBinaryStream();
			if($protocol >= JavaProtocol::PROTOCOL_26_1){
				$out->writeString($session->dimensionNameForLevel($player->getLevelNonNull()));
				$out->writePosition($packet->x, $packet->y, $packet->z);
				$out->writeFloat(0.0);
				$out->writeFloat(0.0);
			}else{
				$out->writePosition($packet->x, $packet->y, $packet->z);
				$out->writeFloat(0.0);
			}
			$session->sendPlayPacket("set_default_spawn_position", $out->getBuffer());
		}elseif($packet instanceof UpdateBlockPacket){
			$level = $player->getLevel();
			$out = new JavaBinaryStream();
			$out->writePosition($packet->x, $packet->y, $packet->z);
			$out->writeVarInt(JavaChunkEncoder::resolveBlockUpdateJavaState($protocol, $level, $packet->x, $packet->y, $packet->z, $packet->blockId, $packet->blockMeta));
			$session->sendPlayPacket("block_update", $out->getBuffer());
			$beType = JavaChunkEncoder::legacyBlockIdToJavaBlockEntityType($packet->blockId);
			if($beType !== null){
				$beOut = new JavaBinaryStream();
				$beOut->writePosition($packet->x, $packet->y, $packet->z);
				$beOut->writeVarInt($beType);
				$beTag = $packet->blockId === BlockIds::END_GATEWAY
					? new CompoundTag("", [new LongTag("Age", 0), new ByteTag("ExactTeleport", 1)])
					: new CompoundTag("");
				$beOut->writeAnonymousNbt($beTag);
				$session->sendPlayPacket("block_entity_data", $beOut->getBuffer());
			}
			if($level !== null){
				foreach([[-1, 0], [1, 0], [0, -1], [0, 1]] as [$dx, $dz]){
					$nx = $packet->x + $dx;
					$nz = $packet->z + $dz;
					$nid = $level->getBlockIdAt($nx, $packet->y, $nz);
					if($nid === 85 || $nid === 101 || $nid === 102 || $nid === 113 || $nid === 139 || $nid === 160){
						$nmeta = $level->getBlockDataAt($nx, $packet->y, $nz);
						$nbuf = new JavaBinaryStream();
						$nbuf->writePosition($nx, $packet->y, $nz);
						$nbuf->writeVarInt(JavaChunkEncoder::resolveBlockUpdateJavaState($protocol, $level, $nx, $packet->y, $nz, $nid, $nmeta));
						$session->sendPlayPacket("block_update", $nbuf->getBuffer());
					}
				}
			}
		}elseif($packet instanceof LevelEventPacket){
			self::sendLevelEvent($session, $packet);
		}elseif($packet instanceof SpawnParticleEffectPacket){
			self::sendSpawnParticleEffect($session, $packet);
		}elseif($packet instanceof LevelSoundEventPacket){
			self::sendLevelSound($session, $player, $packet);
		}elseif($packet instanceof PlaySoundPacket){
			self::sendPlaySound($session, $packet);
		}elseif($packet instanceof AddPlayerPacket){
			self::sendAddPlayer($session, $player, $packet);
		}elseif($packet instanceof AddActorPacket){
			self::sendAddActor($session, $player, $packet);
		}elseif($packet instanceof AddItemActorPacket){
			self::sendAddItem($session, $packet);
		}elseif($packet instanceof RemoveActorPacket){
			self::sendRemoveActor($session, $packet->entityUniqueId);
		}elseif($packet instanceof MovePlayerPacket){
			self::sendMovePlayer($session, $player, $packet);
		}elseif($packet instanceof MoveActorAbsolutePacket){
			self::sendMoveActorAbsolute($session, $player, $packet);
		}elseif($packet instanceof MoveActorDeltaPacket){
			self::sendMoveActorDelta($session, $player, $packet);
		}elseif($packet instanceof SetActorMotionPacket){
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->entityRuntimeId);
			if($protocol >= JavaProtocol::PROTOCOL_26_1){
				$out->writeLpVec3((float) $packet->motion->x, (float) $packet->motion->y, (float) $packet->motion->z);
			}else{
				$out->writeVec3i16((float) $packet->motion->x, (float) $packet->motion->y, (float) $packet->motion->z);
			}
			$session->sendPlayPacket("set_entity_motion", $out->getBuffer());
		}elseif($packet instanceof SetActorDataPacket){
			self::sendEntityMetadata($session, $player, $packet->entityRuntimeId, $packet->metadata);
		}elseif($packet instanceof SetActorLinkPacket){
			self::emitVehicleLink($session, $packet->link);
		}elseif($packet instanceof ActorEventPacket){
			self::sendActorEvent($session, $player, $packet);
		}elseif($packet instanceof AnimatePacket){
			self::sendAnimate($session, $packet);
		}elseif($packet instanceof TakeItemActorPacket){
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->target);
			$out->writeVarInt($packet->eid);
			$out->writeVarInt(1);
			$session->sendPlayPacket("take_item_entity", $out->getBuffer());
		}elseif($packet instanceof MobEquipmentPacket){
			self::sendMobEquipment($session, $player, $packet);
		}elseif($packet instanceof MobArmorEquipmentPacket){
			self::sendMobArmor($session, $player, $packet);
		}elseif($packet instanceof ContainerOpenPacket){
			self::sendOpenWindow($session, $player, $packet);
		}elseif($packet instanceof ContainerClosePacket){
			$session->forgetOpenWindow($packet->windowId);
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->windowId);
			$session->sendPlayPacket("container_close", $out->getBuffer());
		}elseif($packet instanceof ContainerSetContentPacket){
			self::sendLegacyWindowContent($session, $player, $packet->windowid, $packet->slots);
		}elseif($packet instanceof InventoryContentPacket){
			self::sendModernWindowContent($session, $player, $packet->windowId, $packet->items);
		}elseif($packet instanceof ContainerSetSlotPacket){
			self::sendSlotUpdate($session, $player, $packet->windowid, $packet->slot, $packet->item);
		}elseif($packet instanceof InventorySlotPacket){
			self::sendSlotUpdate($session, $player, $packet->windowId, $packet->inventorySlot, $packet->item);
		}elseif($packet instanceof ContainerSetDataPacket){
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->windowId);
			$out->writeShort($packet->property);
			$out->writeShort($packet->value);
			$session->sendPlayPacket("container_set_data", $out->getBuffer());
		}elseif($packet instanceof SetHealthPacket){
			self::sendHealthUpdate($session, (float) $packet->health, (int) $player->getFood(), (float) $player->getSaturation());
		}elseif($packet instanceof UpdateAttributesPacket){
			self::sendAttributes($session, $player, $packet);
		}elseif($packet instanceof MobEffectPacket){
			self::sendMobEffect($session, $packet);
		}elseif($packet instanceof PlayerListPacket){
			self::sendPlayerList($session, $player, $packet);
		}elseif($packet instanceof AdventureSettingsPacket){
			self::sendAbilities($session, $player, $packet);
		}elseif($packet instanceof SetPlayerGameTypePacket){
			$out = new JavaBinaryStream();
			$out->writeByte(3);
			$out->writeFloat((float) ($packet->gamemode & 0x03));
			$session->sendPlayPacket("game_event", $out->getBuffer());
		}elseif($packet instanceof RespawnPacket){
			self::sendRespawn($session, $player, $packet);
		}elseif($packet instanceof AvailableCommandsPacket){
			self::sendDeclareCommands($session, $player);
		}elseif($packet instanceof SetDisplayObjectivePacket){
			self::sendScoreboardObjective($session, $packet);
		}elseif($packet instanceof SetScorePacket){
			self::sendScoreboardScore($session, $packet);
		}elseif($packet instanceof RemoveObjectivePacket){
			$out = new JavaBinaryStream();
			$out->writeString($packet->objectiveName);
			$out->writeByte(1);
			$session->sendPlayPacket("set_objective", $out->getBuffer());
		}elseif($packet instanceof NetworkChunkPublisherUpdatePacket){
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->x >> 4);
			$out->writeVarInt($packet->z >> 4);
			$session->sendPlayPacket("set_chunk_cache_center", $out->getBuffer());
		}elseif($packet instanceof ChunkRadiusUpdatedPacket){
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->radius);
			$session->sendPlayPacket("set_chunk_cache_radius", $out->getBuffer());
		}elseif($packet instanceof BossEventPacket){
			self::sendBossBarPacket($session, $packet);
		}
	}

	private static function sendText(JavaSession $session, TextPacket $packet) : void{
		$msg = $packet->message;
		if($packet->type === TextPacket::TYPE_TRANSLATION){
			$cleanKey = strpos($msg, "%") === 0 ? substr($msg, 1) : $msg;
			$msg = Server::getInstance()->getLanguage()->translateString($cleanKey, $packet->parameters);
		}elseif($packet->type === TextPacket::TYPE_CHAT && $packet->sourceName !== ""){
			$msg = "<" . $packet->sourceName . "> " . $msg;
		}
		$msg = TextFormat::clean($msg, false);

		$isActionBar = $packet->type === TextPacket::TYPE_POPUP
			|| $packet->type === TextPacket::TYPE_JUKEBOX_POPUP
			|| $packet->type === TextPacket::TYPE_TIP;

		$out = new JavaBinaryStream();
		$out->writeTextComponentNbt($msg);
		if($isActionBar){
			$session->sendPlayPacket("set_action_bar_text", $out->getBuffer());
		}else{
			$out->writeBool(false);
			$session->sendPlayPacket("system_chat", $out->getBuffer());
		}
	}

	private static function sendTitle(JavaSession $session, SetTitlePacket $packet) : void{
		$out = new JavaBinaryStream();
		switch($packet->type){
			case SetTitlePacket::TYPE_CLEAR_TITLE:
				$out->writeBool(false);
				$session->sendPlayPacket("clear_titles", $out->getBuffer());
				break;
			case SetTitlePacket::TYPE_RESET_TITLE:
				$out->writeBool(true);
				$session->sendPlayPacket("clear_titles", $out->getBuffer());
				break;
			case SetTitlePacket::TYPE_SET_TITLE:
				$out->writeTextComponentNbt($packet->text);
				$session->sendPlayPacket("set_title_text", $out->getBuffer());
				break;
			case SetTitlePacket::TYPE_SET_SUBTITLE:
				$out->writeTextComponentNbt($packet->text);
				$session->sendPlayPacket("set_subtitle_text", $out->getBuffer());
				break;
			case SetTitlePacket::TYPE_SET_ACTIONBAR_MESSAGE:
				$out->writeTextComponentNbt($packet->text);
				$session->sendPlayPacket("set_action_bar_text", $out->getBuffer());
				break;
			case SetTitlePacket::TYPE_SET_ANIMATION_TIMES:
				$out->writeInt($packet->fadeInTime);
				$out->writeInt($packet->stayTime);
				$out->writeInt($packet->fadeOutTime);
				$session->sendPlayPacket("set_titles_animation", $out->getBuffer());
				break;
		}
	}

	private static function sendLevelEvent(JavaSession $session, LevelEventPacket $packet) : void{
		if(($packet->evid & LevelEventPacket::EVENT_ADD_PARTICLE_MASK) !== 0 && $packet->position !== null){
			self::sendBedrockParticleId($session, $packet->evid & 0x3fff, $packet->position, (int) $packet->data);
			return;
		}
		if($packet->evid === LevelEventPacket::EVENT_PARTICLE_DESTROY && $packet->position !== null){
			$bx = $packet->position->getFloorX();
			$by = $packet->position->getFloorY();
			$bz = $packet->position->getFloorZ();
			if($session->consumeBrokenBlock($bx, $by, $bz)){
				return;
			}
			$blockId = $packet->data & 0xff;
			$meta = ($packet->data >> 8) & 0x0f;
			$out = new JavaBinaryStream();
			$out->writeInt(2001);
			$out->writePosition($bx, $by, $bz);
			$out->writeInt(JavaMappings::blockToJavaState($session->getProtocolVersion(), $blockId, $meta));
			$out->writeBool(false);
			$session->sendPlayPacket("level_event", $out->getBuffer());
			return;
		}
		if($packet->evid === LevelEventPacket::EVENT_PARTICLE_SPLASH && $packet->position !== null){
			$out = new JavaBinaryStream();
			$out->writeInt(2002);
			$out->writePosition($packet->position->getFloorX(), $packet->position->getFloorY(), $packet->position->getFloorZ());
			$out->writeInt($packet->data & 0x00ffffff);
			$out->writeBool(false);
			$session->sendPlayPacket("level_event", $out->getBuffer());
			return;
		}

		if($packet->evid === LevelEventPacket::EVENT_START_RAIN){
			self::sendGameStateChange($session, 1, 0.0);
			self::sendGameStateChange($session, 7, 1.0);
		}elseif($packet->evid === LevelEventPacket::EVENT_STOP_RAIN){
			self::sendGameStateChange($session, 2, 0.0);
			self::sendGameStateChange($session, 7, 0.0);
		}elseif($packet->evid === LevelEventPacket::EVENT_START_THUNDER){
			self::sendGameStateChange($session, 8, 1.0);
		}elseif($packet->evid === LevelEventPacket::EVENT_STOP_THUNDER){
			self::sendGameStateChange($session, 8, 0.0);
		}elseif($packet->position !== null){
			$eventSound = match($packet->evid){
				LevelEventPacket::EVENT_SOUND_SHOOT => "entity.arrow.shoot",
				LevelEventPacket::EVENT_SOUND_DOOR => "block.wooden_door.open",
				LevelEventPacket::EVENT_SOUND_DOOR_BUMP, LevelEventPacket::EVENT_SOUND_DOOR_CRASH => "block.iron_door.close",
				LevelEventPacket::EVENT_SOUND_FIZZ => "entity.generic.extinguish_fire",
				LevelEventPacket::EVENT_SOUND_IGNITE => "entity.tnt.primed",
				LevelEventPacket::EVENT_SOUND_ANVIL_BREAK => "block.anvil.destroy",
				LevelEventPacket::EVENT_SOUND_ANVIL_USE => "block.anvil.use",
				LevelEventPacket::EVENT_SOUND_ANVIL_FALL => "block.anvil.land",
				LevelEventPacket::EVENT_SOUND_POP => "entity.item.pickup",
				LevelEventPacket::EVENT_SOUND_ORB => "entity.experience_orb.pickup",
				LevelEventPacket::EVENT_SOUND_CLICK, LevelEventPacket::EVENT_SOUND_CLICK_FAIL => "ui.button.click",
				LevelEventPacket::EVENT_SOUND_ENDERMAN_TELEPORT => "entity.enderman.teleport",
				LevelEventPacket::EVENT_SOUND_PORTAL => "block.portal.travel",
				LevelEventPacket::EVENT_SOUND_ZOMBIE_INFECTED, LevelEventPacket::EVENT_SOUND_ZOMBIE_CONVERT => "entity.zombie_villager.converted",
				default => null
			};
			if($eventSound !== null){
				self::emitSoundAt($session, $eventSound, (float) $packet->position->x, (float) $packet->position->y, (float) $packet->position->z);
			}elseif($packet->evid === LevelEventPacket::EVENT_PARTICLE_EXPLODE || $packet->evid === LevelEventPacket::EVENT_PARTICLE_BLOCK_EXPLODE){
				self::emitSoundAt($session, "entity.generic.explode", (float) $packet->position->x, (float) $packet->position->y, (float) $packet->position->z);
				$lvl = new JavaBinaryStream();
				$lvl->writeInt(2004); // Spawner/explode smoke puff on Java
				$lvl->writePosition($packet->position->getFloorX(), $packet->position->getFloorY(), $packet->position->getFloorZ());
				$lvl->writeInt(0);
				$lvl->writeBool(false);
				$session->sendPlayPacket("level_event", $lvl->getBuffer());
			}elseif($packet->evid === LevelEventPacket::EVENT_PARTICLE_SPAWN || $packet->evid === LevelEventPacket::EVENT_PARTICLE_SHOOT){
				$lvl = new JavaBinaryStream();
				$lvl->writeInt($packet->evid === LevelEventPacket::EVENT_PARTICLE_SPAWN ? 2004 : 2000);
				$lvl->writePosition($packet->position->getFloorX(), $packet->position->getFloorY(), $packet->position->getFloorZ());
				$lvl->writeInt($packet->evid === LevelEventPacket::EVENT_PARTICLE_SPAWN ? 0 : 4);
				$lvl->writeBool(false);
				$session->sendPlayPacket("level_event", $lvl->getBuffer());
			}
		}
	}

	private static function emitJavaParticle(JavaSession $session, string $name, Vector3 $pos, float $ox = 0.0, float $oy = 0.0, float $oz = 0.0, float $speed = 0.0, int $count = 1, ?int $dustArgb = null) : void{
		$protocol = $session->getProtocolVersion();
		$is26 = $protocol >= JavaProtocol::PROTOCOL_26_1;
		$typeId = match($name){
			"angry_villager" => 0,
			"bubble" => 3,
			"crit" => $is26 ? 6 : 5,
			"dripping_lava" => $is26 ? 9 : 8,
			"dripping_water" => $is26 ? 12 : 11,
			"dust" => $is26 ? 14 : 13,
			"effect" => $is26 ? 16 : 15,
			"enchant" => $is26 ? 19 : 18,
			"end_rod" => $is26 ? 20 : 19,
			"explosion" => $is26 ? 23 : 22,
			"flame" => $is26 ? 32 : 31,
			"happy_villager" => $is26 ? 43 : 41,
			"heart" => $is26 ? 45 : 43,
			"large_smoke" => $is26 ? 55 : 51,
			"lava" => $is26 ? 56 : 52,
			"mycelium" => $is26 ? 57 : 53,
			"note" => $is26 ? 58 : 54,
			"poof" => $is26 ? 59 : 55,
			"portal" => $is26 ? 60 : 56,
			"rain" => $is26 ? 61 : 57,
			"smoke" => $is26 ? 62 : 58,
			"squid_ink" => $is26 ? 66 : 62,
			"totem_of_undying" => $is26 ? 68 : 64,
			"underwater" => $is26 ? 69 : 65,
			"splash" => $is26 ? 70 : 66,
			"witch" => $is26 ? 71 : 67,
			default => null
		};
		if($typeId === null){
			return;
		}
		$out = new JavaBinaryStream();
		$out->writeBool(false); // longDistance
		$out->writeBool(false); // alwaysShow
		$out->writeDouble((float) $pos->x);
		$out->writeDouble((float) $pos->y);
		$out->writeDouble((float) $pos->z);
		$out->writeFloat($ox);
		$out->writeFloat($oy);
		$out->writeFloat($oz);
		$out->writeFloat($speed);
		$out->writeInt($count);
		$out->writeVarInt($typeId);
		if($name === "dust"){
			$out->writeInt($dustArgb ?? (int) 0xFFFF0000);
			$out->writeFloat(1.0);
		}
		$session->sendPlayPacket("level_particles", $out->getBuffer());
	}

	private static function sendBedrockParticleId(JavaSession $session, int $particleId, Vector3 $pos, int $data) : void{
		// Dust/Colored spell particles encode ARGB color in data
		$dustParticles = [Particle::TYPE_REDSTONE, Particle::TYPE_RISING_RED_DUST, Particle::TYPE_FALLING_DUST, Particle::TYPE_FALLING_RED_DUST];
		foreach($dustParticles as $dp){
			if($particleId === $dp){
				$argb = $data !== 0 ? $data : (int) 0xFFFF0000;
				self::emitJavaParticle($session, "dust", $pos, 0.0, 0.0, 0.0, 0.0, 1, $argb);
				return;
			}
		}
		$name = match($particleId){
			Particle::TYPE_BUBBLE, Particle::TYPE_BUBBLE_MANUAL, Particle::TYPE_BUBBLE_COLUMN_UP, Particle::TYPE_BUBBLE_COLUMN_DOWN => "bubble",
			Particle::TYPE_CRITICAL => "crit",
			Particle::TYPE_SMOKE => "smoke",
			Particle::TYPE_EXPLODE, Particle::TYPE_SNOWBALL_POOF => "poof",
			Particle::TYPE_EVAPORATION, Particle::TYPE_WHITE_SMOKE, Particle::TYPE_CAMPFIRE_SMOKE, Particle::TYPE_TALL_CAMPFIRE_SMOKE => "poof",
			Particle::TYPE_FLAME, Particle::TYPE_CANDLE_FLAME, Particle::TYPE_MOB_FLAME => "flame",
			Particle::TYPE_LAVA => "lava",
			Particle::TYPE_LARGE_SMOKE => "large_smoke",
			Particle::TYPE_HUGE_EXPLODE, Particle::TYPE_HUGE_EXPLODE_SEED, Particle::TYPE_WIND_EXPLOSION => "explosion",
			Particle::TYPE_HEART => "heart",
			Particle::TYPE_SUSPENDED_TOWN => "mycelium",
			Particle::TYPE_PORTAL, Particle::TYPE_PORTAL_REVERSE => "portal",
			Particle::TYPE_SPLASH, Particle::TYPE_WATER_SPLASH, Particle::TYPE_WATER_SPLASH_MANUAL, Particle::TYPE_WATER_WAKE => "splash",
			Particle::TYPE_DRIP_WATER, Particle::TYPE_STALACTITE_DRIP_WATER => "dripping_water",
			Particle::TYPE_DRIP_LAVA, Particle::TYPE_STALACTITE_DRIP_LAVA => "dripping_lava",
			Particle::TYPE_MOB_SPELL, Particle::TYPE_MOB_SPELL_AMBIENT, Particle::TYPE_MOB_SPELL_INSTANTANEOUS => "effect",
			Particle::TYPE_INK => "squid_ink",
			Particle::TYPE_RAIN_SPLASH => "rain",
			Particle::TYPE_VILLAGER_ANGRY => "angry_villager",
			Particle::TYPE_VILLAGER_HAPPY => "happy_villager",
			Particle::TYPE_ENCHANTMENT_TABLE => "enchant",
			Particle::TYPE_NOTE => "note",
			Particle::TYPE_WITCH_SPELL => "witch",
			Particle::TYPE_END_ROD => "end_rod",
			Particle::TYPE_TOTEM => "totem_of_undying",
			default => null
		};
		if($name !== null){
			self::emitJavaParticle($session, $name, $pos, 0.02, 0.02, 0.02, 0.01, 2);
		}
	}

	private static function sendSpawnParticleEffect(JavaSession $session, SpawnParticleEffectPacket $packet) : void{
		if($packet->position === null){
			return;
		}
		$pName = strtolower((string) $packet->particleName);
		$mapped = match(true){
			str_contains($pName, "portal") => "portal",
			str_contains($pName, "flame") => "flame",
			str_contains($pName, "large_smoke") => "large_smoke",
			str_contains($pName, "smoke") => "smoke",
			str_contains($pName, "heart") => "heart",
			str_contains($pName, "crit") => "crit",
			str_contains($pName, "happy_villager") || str_contains($pName, "villager_happy") => "happy_villager",
			str_contains($pName, "angry_villager") || str_contains($pName, "villager_angry") => "angry_villager",
			str_contains($pName, "enchant") => "enchant",
			str_contains($pName, "end_rod") || str_contains($pName, "endrod") => "end_rod",
			str_contains($pName, "explod") || str_contains($pName, "explosion") => "explosion",
			str_contains($pName, "lava_drip") => "dripping_lava",
			str_contains($pName, "water_drip") => "dripping_water",
			str_contains($pName, "lava") => "lava",
			str_contains($pName, "bubble") => "bubble",
			str_contains($pName, "splash") => "splash",
			str_contains($pName, "totem") => "totem_of_undying",
			str_contains($pName, "witch") => "witch",
			str_contains($pName, "dust") || str_contains($pName, "redstone") => "dust",
			default => null
		};
		if($mapped !== null){
			self::emitJavaParticle($session, $mapped, $packet->position, 0.05, 0.05, 0.05, 0.01, 3);
		}
	}

	private static function sendLevelSound(JavaSession $session, Player $viewer, LevelSoundEventPacket $packet) : void{
		if($packet->position === null){
			return;
		}
		$soundName = match($packet->sound){
			LevelSoundEventPacket::SOUND_BREAK, LevelSoundEventPacket::SOUND_BREAK_BLOCK => self::resolveBlockMaterialSound($viewer, $packet->position, (int) $packet->extraData, "break"),
			LevelSoundEventPacket::SOUND_PLACE, LevelSoundEventPacket::SOUND_ITEM_USE_ON => self::resolveBlockMaterialSound($viewer, $packet->position, (int) $packet->extraData, "place"),
			LevelSoundEventPacket::SOUND_HIT => self::resolveBlockMaterialSound($viewer, $packet->position, (int) $packet->extraData, "hit"),
			LevelSoundEventPacket::SOUND_ATTACK => "entity.player.attack.knockback",
			LevelSoundEventPacket::SOUND_ATTACK_NODAMAGE => "entity.player.attack.nodamage",
			LevelSoundEventPacket::SOUND_ATTACK_STRONG => "entity.player.attack.strong",
			LevelSoundEventPacket::SOUND_HURT, LevelSoundEventPacket::SOUND_HURT_IN_WATER => "entity.player.hurt",
			LevelSoundEventPacket::SOUND_BOW => "entity.arrow.shoot",
			LevelSoundEventPacket::SOUND_BOW_HIT => "entity.arrow.hit",
			LevelSoundEventPacket::SOUND_DRINK => "entity.generic.drink",
			LevelSoundEventPacket::SOUND_EAT => "entity.generic.eat",
			LevelSoundEventPacket::SOUND_BURP => "entity.player.burp",
			LevelSoundEventPacket::SOUND_EXPLODE, LevelSoundEventPacket::SOUND_LARGE_BLAST, LevelSoundEventPacket::SOUND_BLAST => "entity.generic.explode",
			LevelSoundEventPacket::SOUND_THROW => "entity.snowball.throw",
			LevelSoundEventPacket::SOUND_GLASS => "entity.splash_potion.break",
			LevelSoundEventPacket::SOUND_POP => "entity.item.pickup",
			LevelSoundEventPacket::SOUND_LEVELUP => "entity.player.levelup",
			LevelSoundEventPacket::SOUND_CHEST_OPEN, LevelSoundEventPacket::SOUND_ENDERCHEST_OPEN, LevelSoundEventPacket::SOUND_SHULKERBOX_OPEN, LevelSoundEventPacket::SOUND_SHULKER_OPEN => "block.chest.open",
			LevelSoundEventPacket::SOUND_CHEST_CLOSED, LevelSoundEventPacket::SOUND_ENDERCHEST_CLOSED, LevelSoundEventPacket::SOUND_SHULKERBOX_CLOSED, LevelSoundEventPacket::SOUND_SHULKER_CLOSE => "block.chest.close",
			LevelSoundEventPacket::SOUND_IGNITE => "item.flintandsteel.use",
			LevelSoundEventPacket::SOUND_FUSE => "entity.tnt.primed",
			LevelSoundEventPacket::SOUND_EXTINGUISH_FIRE, LevelSoundEventPacket::SOUND_FIZZ, LevelSoundEventPacket::SOUND_ITEM_FIZZ => "entity.generic.extinguish_fire",
			LevelSoundEventPacket::SOUND_NOTE => "block.note_block.harp",
			LevelSoundEventPacket::SOUND_SPLASH, LevelSoundEventPacket::SOUND_SWIM => "entity.fishing_bobber.splash",
			LevelSoundEventPacket::SOUND_FLOP => "entity.fishing_bobber.throw",
			LevelSoundEventPacket::SOUND_DOOR_OPEN, LevelSoundEventPacket::SOUND_TRAPDOOR_OPEN, LevelSoundEventPacket::SOUND_FENCE_GATE_OPEN => "block.wooden_door.open",
			LevelSoundEventPacket::SOUND_DOOR_CLOSE, LevelSoundEventPacket::SOUND_TRAPDOOR_CLOSE, LevelSoundEventPacket::SOUND_FENCE_GATE_CLOSE => "block.wooden_door.close",
			LevelSoundEventPacket::SOUND_PISTON_OUT => "block.piston.extend",
			LevelSoundEventPacket::SOUND_PISTON_IN => "block.piston.contract",
			LevelSoundEventPacket::SOUND_TELEPORT => "entity.enderman.teleport",
			LevelSoundEventPacket::SOUND_PORTAL => "block.portal.travel",
			LevelSoundEventPacket::SOUND_BOTTLE_FILL => "item.bottle.fill",
			LevelSoundEventPacket::SOUND_BUCKET_FILL_WATER => "item.bucket.fill",
			LevelSoundEventPacket::SOUND_BUCKET_EMPTY_WATER => "item.bucket.empty",
			LevelSoundEventPacket::SOUND_DEATH => "entity.player.death",
			default => null
		};
		if($soundName === null){
			return;
		}
		self::emitSoundAt($session, $soundName, (float) $packet->position->x, (float) $packet->position->y, (float) $packet->position->z);
	}

	private static function resolveBlockMaterialSound(Player $viewer, Vector3 $pos, int $extraData, string $action) : string{
		$blockId = 0;
		if($extraData > 0 && $extraData <= 255){
			$blockId = $extraData;
		}else{
			$level = $viewer->getLevel();
			if($level !== null){
				$blockId = $level->getBlockIdAt((int) floor($pos->x), (int) floor($pos->y), (int) floor($pos->z));
			}
		}
		$group = match($blockId){
			5, 17, 25, 47, 53, 54, 58, 63, 64, 68, 84, 85, 96, 99, 100, 107, 134, 135, 136, 146, 151, 157, 158, 162, 163, 164, 176, 177, 178, 183, 184, 185, 186, 187, 193, 194, 195, 196, 197 => "wood",
			2, 6, 18, 19, 31, 32, 37, 38, 39, 40, 59, 81, 83, 86, 103, 106, 111, 115, 127, 141, 142, 161, 170, 175, 244 => "grass",
			3, 13, 60, 82, 110, 198, 243 => "gravel",
			12, 88 => "sand",
			20, 79, 89, 102, 138, 160, 169, 174, 207, 241 => "glass",
			27, 28, 41, 42, 57, 66, 71, 101, 117, 118, 133, 145, 147, 148, 154, 167 => "metal",
			26, 35, 171 => "wool",
			78, 80 => "snow",
			87 => "netherrack",
			65 => "ladder",
			165 => "slime_block",
			default => "stone"
		};
		return "block." . $group . "." . $action;
	}

	private static function sendPlaySound(JavaSession $session, PlaySoundPacket $packet) : void{
		$soundName = match($packet->soundName){
			"random.orb" => "entity.experience_orb.pickup",
			"random.levelup" => "entity.player.levelup",
			"random.explode" => "entity.generic.explode",
			"random.bow" => "entity.arrow.shoot",
			"random.pop" => "entity.item.pickup",
			"random.burp" => "entity.player.burp",
			"random.eat" => "entity.generic.eat",
			"random.drink" => "entity.generic.drink",
			"random.fizz" => "entity.generic.extinguish_fire",
			"random.fuse", "creeper.primed" => "entity.creeper.primed",
			"random.chestopen" => "block.chest.open",
			"random.chestclosed" => "block.chest.close",
			"random.door_open" => "block.wooden_door.open",
			"random.door_close" => "block.wooden_door.close",
			"random.click" => "ui.button.click",
			"portal.portal" => "block.portal.ambient",
			"portal.travel" => "block.portal.travel",
			"mob.endermen.portal" => "entity.enderman.teleport",
			default => $packet->soundName
		};
		self::emitSoundAt($session, $soundName, (float) $packet->x, (float) $packet->y, (float) $packet->z, max(0.01, (float) $packet->volume), max(0.5, min(2.0, (float) $packet->pitch)));
	}

	private static function emitSoundAt(JavaSession $session, string $soundName, float $x, float $y, float $z, float $volume = 1.0, float $pitch = 1.0) : void{
		$soundId = JavaMappings::soundToJavaId($session->getProtocolVersion(), $soundName);
		$out = new JavaBinaryStream();
		if($soundId !== null && $soundId > 0){
			$out->writeVarInt($soundId);
		}else{
			$cleanName = str_starts_with($soundName, "minecraft:") ? $soundName : ("minecraft:" . $soundName);
			$out->writeVarInt(0);
			$out->writeString($cleanName);
			$out->writeBool(false);
		}
		$out->writeVarInt(0);
		$out->writeInt((int) round($x * 8));
		$out->writeInt((int) round($y * 8));
		$out->writeInt((int) round($z * 8));
		$out->writeFloat($volume);
		$out->writeFloat($pitch);
		$out->writeLong(0);
		$session->sendPlayPacket("sound", $out->getBuffer());
	}

	private static function emitSpawnEntityPacket(
		JavaSession $session,
		int $eid,
		string $uuidBin,
		int $javaType,
		float $x,
		float $y,
		float $z,
		float $pitch,
		float $yaw,
		float $headYaw,
		int $data,
		float $mx,
		float $my,
		float $mz
	) : void{
		$protocol = $session->getProtocolVersion();
		$spawn = new JavaBinaryStream();
		$spawn->writeVarInt($eid);
		$spawn->writeUuidBinary($uuidBin);
		$spawn->writeVarInt($javaType);
		$spawn->writeDouble($x);
		$spawn->writeDouble($y);
		$spawn->writeDouble($z);
		if($protocol >= JavaProtocol::PROTOCOL_26_1){
			$spawn->writeLpVec3($mx, $my, $mz);
			$spawn->writeByte(self::toJavaAngle($pitch));
			$spawn->writeByte(self::toJavaAngle($yaw));
			$spawn->writeByte(self::toJavaAngle($headYaw));
			$spawn->writeVarInt($data);
		}else{
			$spawn->writeByte(self::toJavaAngle($pitch));
			$spawn->writeByte(self::toJavaAngle($yaw));
			$spawn->writeByte(self::toJavaAngle($headYaw));
			$spawn->writeVarInt($data);
			$spawn->writeVec3i16($mx, $my, $mz);
		}
		$session->sendPlayPacket("add_entity", $spawn->getBuffer());
	}

	private static function sendAddPlayer(JavaSession $session, Player $viewer, AddPlayerPacket $packet) : void{
		if($packet->entityRuntimeId === $viewer->getId()){
			return;
		}
		$protocol = $session->getProtocolVersion();
		$meta = self::normalizeIncomingEntityMetadata($packet->metadata);
		$entity = $viewer->getLevelNonNull()->getEntity($packet->entityRuntimeId);
		$uuidBin = $packet->uuid !== null ? $packet->uuid->toBinary() : JavaSession::entityUuidBinary((int) $packet->entityRuntimeId);
		$targetPlayer = $packet->uuid !== null ? Server::getInstance()->getPlayerByUUID($packet->uuid) : null;
		$flags = isset($meta[Entity::DATA_FLAGS]) ? (int) $meta[Entity::DATA_FLAGS][1] : 0;
		$isInvisible = ($flags & (1 << Entity::DATA_FLAG_INVISIBLE)) !== 0;
		$nametag = isset($meta[Entity::DATA_NAMETAG]) ? (string) $meta[Entity::DATA_NAMETAG][1] : "";
		$alwaysShowTag = isset($meta[Entity::DATA_ALWAYS_SHOW_NAMETAG]) ? ((int) $meta[Entity::DATA_ALWAYS_SHOW_NAMETAG][1] !== 0) : true;

		$isFloatingTextEntity = $entity !== null && (stripos(get_class($entity), "npc\\entitys\\NPCText") === 0 || stripos(get_class($entity), "npc\\entitys\\NPCLines") === 0);

		// Invisible AddPlayer nametag holders (e.g., SlapperEntity, NPCText, NPCLines) map cleanly to Marker ArmorStands on Java.
		if(($packet->username === "" || $isFloatingTextEntity) && $isInvisible && !($targetPlayer instanceof Player)){
			$session->trackEntity(
				$packet->entityRuntimeId,
				(float) $packet->position->x,
				(float) $packet->position->y,
				(float) $packet->position->z,
				0.0,
				0.0,
				false,
				$uuidBin
			);
			if($nametag !== ""){
				self::syncNpcHolograms($session, $packet->entityRuntimeId, (float) $packet->position->x, (float) $packet->position->y + 1.55, (float) $packet->position->z, $nametag);
			}
			return;
		}

		$isNpcHuman = !($targetPlayer instanceof Player);
		$profileName = $isNpcHuman
			? ("_axnpc_" . $packet->entityRuntimeId)
			: $packet->username;

		$info = new JavaBinaryStream();
		$info->writeByte(0x0d);
		$info->writeVarInt(1);
		$info->writeUuidBinary($uuidBin);
		$info->writeString($profileName);
		$writtenProps = self::writeProfileProperties($info, $uuidBin, $targetPlayer, $entity instanceof Human ? $entity : null);
		$info->writeVarInt($packet->gameMode & 0x03);
		$info->writeVarInt($isNpcHuman ? 0 : 1);
		$session->sendPlayPacket("player_info_update", $info->getBuffer());

		if($isNpcHuman && $writtenProps === 0 && $entity instanceof Human){
			JavaSkinHelper::requestHumanNpcJavaSkin($entity);
		}

		$feetY = (float) $packet->position->y;
		$mx = $packet->motion !== null ? (float) $packet->motion->x : 0.0;
		$my = $packet->motion !== null ? (float) $packet->motion->y : 0.0;
		$mz = $packet->motion !== null ? (float) $packet->motion->z : 0.0;
		self::emitSpawnEntityPacket(
			$session,
			$packet->entityRuntimeId,
			$uuidBin,
			JavaMappings::playerEntityJavaType($protocol),
			(float) $packet->position->x,
			$feetY,
			(float) $packet->position->z,
			(float) $packet->pitch,
			(float) $packet->yaw,
			(float) $packet->headYaw,
			0,
			$mx,
			$my,
			$mz
		);

		$session->trackEntity(
			$packet->entityRuntimeId,
			(float) $packet->position->x,
			$feetY,
			(float) $packet->position->z,
			(float) $packet->yaw,
			(float) $packet->pitch,
			true,
			$uuidBin
		);

		self::sendEntityMetadata($session, $viewer, $packet->entityRuntimeId, $meta, true);

		$heldItem = null;
		if($entity instanceof Human && $entity->getInventory() !== null){
			$invItem = $entity->getInventory()->getItemInHand();
			if(!$invItem->isNull()){
				$heldItem = $invItem;
			}
		}
		if($heldItem === null && $packet->item instanceof Item && !$packet->item->isNull()){
			$heldItem = $packet->item;
		}
		if($heldItem !== null){
			$eqOut = new JavaBinaryStream();
			$eqOut->writeVarInt($packet->entityRuntimeId);
			$eqOut->writeByte(0);
			self::writeItemSlot($eqOut, $heldItem, $protocol);
			$session->sendPlayPacket("set_equipment", $eqOut->getBuffer());
		}
		if($entity instanceof Human && $entity->getArmorInventory() !== null){
			$armor = $entity->getArmorInventory();
			$armorSlots = [[5, $armor->getHelmet()], [4, $armor->getChestplate()], [3, $armor->getLeggings()], [2, $armor->getBoots()]];
			$hasArmor = false;
			foreach($armorSlots as [, $aItem]){
				if(!$aItem->isNull()){
					$hasArmor = true;
					break;
				}
			}
			if($hasArmor){
				$aOut = new JavaBinaryStream();
				$aOut->writeVarInt($packet->entityRuntimeId);
				$lastIdx = count($armorSlots) - 1;
				foreach($armorSlots as $i => [$javaSlot, $aItem]){
					$aOut->writeByte($i < $lastIdx ? ($javaSlot | 0x80) : $javaSlot);
					self::writeItemSlot($aOut, $aItem, $protocol);
				}
				$session->sendPlayPacket("set_equipment", $aOut->getBuffer());
			}
		}

		if($isNpcHuman){
			$session->ensureHiddenNametagTeam();
			self::sendTeamAddEntries($session, [$profileName], "axiom_npc_hid");
			$holoText = $nametag !== "" ? $nametag : $packet->username;
			if($holoText !== "" && $alwaysShowTag && !$isInvisible){
				self::syncNpcHolograms($session, $packet->entityRuntimeId, (float) $packet->position->x, $feetY + 1.80, (float) $packet->position->z, $holoText);
			}
		}elseif($packet->username !== ""){
			self::sendTeamAddEntries($session, [$packet->username]);
		}
	}

	private static function sendAddActor(JavaSession $session, Player $viewer, AddActorPacket $packet) : void{
		$protocol = $session->getProtocolVersion();
		$legacyId = is_int($packet->type) ? $packet->type : self::stringTypeToLegacyId((string) $packet->type);
		$javaType = JavaMappings::entityToJavaType($protocol, $legacyId);
		if($javaType === null){
			return;
		}
		$uuid = JavaSession::entityUuidBinary($packet->entityRuntimeId);
		$mx = $packet->motion !== null ? (float) $packet->motion->x : 0.0;
		$my = $packet->motion !== null ? (float) $packet->motion->y : 0.0;
		$mz = $packet->motion !== null ? (float) $packet->motion->z : 0.0;
		$data = $legacyId === EntityIds::FISHING_HOOK
			? (int) ($packet->metadata[Entity::DATA_OWNER_EID][1] ?? 0)
			: 0;
		self::emitSpawnEntityPacket(
			$session,
			$packet->entityRuntimeId,
			$uuid,
			$javaType,
			(float) $packet->position->x,
			(float) $packet->position->y,
			(float) $packet->position->z,
			(float) $packet->pitch,
			(float) $packet->yaw,
			(float) $packet->headYaw,
			$data,
			$mx,
			$my,
			$mz
		);

		$session->trackEntity(
			$packet->entityRuntimeId,
			(float) $packet->position->x,
			(float) $packet->position->y,
			(float) $packet->position->z,
			(float) $packet->yaw,
			(float) $packet->pitch,
			false,
			$uuid
		);

		self::sendEntityMetadata($session, $viewer, $packet->entityRuntimeId, $packet->metadata);
		if(!empty($packet->attributes)){
			self::sendEntityAttributeList($session, $packet->entityRuntimeId, $packet->attributes);
		}
		self::sendTeamAddEntries($session, [self::formatUuidBinary($uuid)]);
		foreach($packet->links as $link){
			self::emitVehicleLink($session, $link);
		}
	}

	private static function sendAddItem(JavaSession $session, AddItemActorPacket $packet) : void{
		$protocol = $session->getProtocolVersion();
		$uuid = JavaSession::entityUuidBinary($packet->entityRuntimeId);
		$mx = $packet->motion !== null ? (float) $packet->motion->x : 0.0;
		$my = $packet->motion !== null ? (float) $packet->motion->y : 0.0;
		$mz = $packet->motion !== null ? (float) $packet->motion->z : 0.0;
		self::emitSpawnEntityPacket(
			$session,
			$packet->entityRuntimeId,
			$uuid,
			JavaMappings::itemEntityJavaType($protocol),
			(float) $packet->position->x,
			(float) $packet->position->y,
			(float) $packet->position->z,
			0.0,
			0.0,
			0.0,
			0,
			$mx,
			$my,
			$mz
		);

		$session->trackEntity(
			$packet->entityRuntimeId,
			(float) $packet->position->x,
			(float) $packet->position->y,
			(float) $packet->position->z,
			0.0,
			0.0,
			false,
			$uuid
		);

		$meta = new JavaBinaryStream();
		$meta->writeVarInt($packet->entityRuntimeId);
		$meta->writeByte(8);
		$meta->writeVarInt(7);
		self::writeItemSlot($meta, $packet->item, $protocol);
		$meta->writeByte(0xff);
		$session->sendPlayPacket("set_entity_data", $meta->getBuffer());
	}

	private static function sendRemoveActor(JavaSession $session, int $eid) : void{
		self::destroyNpcHolograms($session, $eid);
		$tracked = $session->untrackEntity($eid);
		$destroy = new JavaBinaryStream();
		$destroy->writeVarInt(1);
		$destroy->writeVarInt($eid);
		$session->sendPlayPacket("remove_entities", $destroy->getBuffer());

		if($tracked !== null && $tracked["isPlayer"]){
			$rm = new JavaBinaryStream();
			$rm->writeVarInt(1);
			$rm->writeUuidBinary($tracked["uuid"]);
			$session->sendPlayPacket("player_info_remove", $rm->getBuffer());
		}
	}

	private static function sendMovePlayer(JavaSession $session, Player $viewer, MovePlayerPacket $packet) : void{
		$viewerOffset = $viewer->getOffsetPosition(new Vector3(0.0, 0.0, 0.0))->y;
		$feetY = (float) $packet->position->y - $viewerOffset;
		if($packet->entityRuntimeId === $viewer->getId()){
			if($packet->mode === MovePlayerPacket::MODE_TELEPORT || $packet->mode === MovePlayerPacket::MODE_RESET){
				$tid = $session->nextTeleportId();
				$session->setPendingTeleport($tid);
				$isReset = $packet->mode === MovePlayerPacket::MODE_RESET;
				$pos = new JavaBinaryStream();
				$pos->writeVarInt($tid);
				$pos->writeDouble((float) $packet->position->x);
				$pos->writeDouble($feetY);
				$pos->writeDouble((float) $packet->position->z);
				$pos->writeDouble(0.0);
				$pos->writeDouble(0.0);
				$pos->writeDouble(0.0);
				if($isReset){
					// Preserve client look direction with relative yaw/pitch flags (0x08 | 0x10) on position corrections.
					$pos->writeFloat(0.0);
					$pos->writeFloat(0.0);
					$pos->writeInt(0x18);
					$session->traceServerPosition($tid, "RESET", (float) $packet->position->x, $feetY, (float) $packet->position->z, 0.0, 0.0, 0x18);
				}else{
					$pos->writeFloat((float) $packet->yaw);
					$pos->writeFloat((float) $packet->pitch);
					$pos->writeInt(0);
					$session->traceServerPosition($tid, "TELEPORT", (float) $packet->position->x, $feetY, (float) $packet->position->z, (float) $packet->yaw, (float) $packet->pitch, 0);
				}
				$session->sendPlayPacket("player_position", $pos->getBuffer());
			}
			return;
		}
		self::emitEntityPosition(
			$session,
			$packet->entityRuntimeId,
			(float) $packet->position->x,
			$feetY,
			(float) $packet->position->z,
			(float) $packet->yaw,
			(float) $packet->pitch,
			(float) $packet->headYaw,
			$packet->onGround,
			$packet->mode === MovePlayerPacket::MODE_TELEPORT
		);
	}

	private static function sendMoveActorAbsolute(JavaSession $session, Player $viewer, MoveActorAbsolutePacket $packet) : void{
		if($packet->entityRuntimeId === $viewer->getId()){
			return;
		}
		$prev = $session->getTrackedEntity($packet->entityRuntimeId);
		$y = (float) $packet->position->y;
		if($prev !== null && $prev["isPlayer"]){
			$y -= 1.621;
		}
		self::emitEntityPosition(
			$session,
			$packet->entityRuntimeId,
			(float) $packet->position->x,
			$y,
			(float) $packet->position->z,
			(float) $packet->yaw,
			(float) $packet->pitch,
			(float) $packet->headYaw,
			($packet->flags & MoveActorAbsolutePacket::FLAG_GROUND) !== 0,
			($packet->flags & MoveActorAbsolutePacket::FLAG_TELEPORT) !== 0
		);
	}

	private static function sendMoveActorDelta(JavaSession $session, Player $viewer, MoveActorDeltaPacket $packet) : void{
		if($packet->entityRuntimeId === $viewer->getId()){
			return;
		}
		$prev = $session->getTrackedEntity($packet->entityRuntimeId);
		if($prev === null){
			return;
		}
		$x = ($packet->flags & MoveActorDeltaPacket::FLAG_HAS_X) !== 0 ? (float) $packet->xPos : $prev["x"];
		$y = ($packet->flags & MoveActorDeltaPacket::FLAG_HAS_Y) !== 0 ? (float) $packet->yPos : $prev["y"];
		$z = ($packet->flags & MoveActorDeltaPacket::FLAG_HAS_Z) !== 0 ? (float) $packet->zPos : $prev["z"];
		$yaw = ($packet->flags & MoveActorDeltaPacket::FLAG_HAS_ROT_Y) !== 0 ? (float) $packet->yRot : $prev["yaw"];
		$pitch = ($packet->flags & MoveActorDeltaPacket::FLAG_HAS_ROT_X) !== 0 ? (float) $packet->xRot : $prev["pitch"];
		$headYaw = ($packet->flags & MoveActorDeltaPacket::FLAG_HAS_ROT_Z) !== 0 ? (float) $packet->zRot : $yaw;
		self::emitEntityPosition($session, $packet->entityRuntimeId, $x, $y, $z, $yaw, $pitch, $headYaw, true, false);
	}

	private static function emitEntityPosition(JavaSession $session, int $eid, float $x, float $y, float $z, float $yaw, float $pitch, float $headYaw, bool $onGround, bool $forceTeleport) : void{
		$protocol = $session->getProtocolVersion();
		$prev = $session->getTrackedEntity($eid);
		if($prev !== null && !$forceTeleport){
			$dx = (int) round(($x - $prev["x"]) * 4096.0);
			$dy = (int) round(($y - $prev["y"]) * 4096.0);
			$dz = (int) round(($z - $prev["z"]) * 4096.0);
			if(abs($dx) <= 32767 && abs($dy) <= 32767 && abs($dz) <= 32767){
				$move = new JavaBinaryStream();
				$move->writeVarInt($eid);
				if($protocol >= JavaProtocol::PROTOCOL_26_3){
					// 26.3 VecDelta$Linear (stepCount = 0) packs (onGround | 0) as leading VarInt before short deltas.
					$move->writeVarInt($onGround ? 1 : 0);
					$move->writeShort($dx);
					$move->writeShort($dy);
					$move->writeShort($dz);
					$move->writeByte(self::toJavaAngle($yaw));
					$move->writeByte(self::toJavaAngle($pitch));
				}else{
					$move->writeShort($dx);
					$move->writeShort($dy);
					$move->writeShort($dz);
					$move->writeByte(self::toJavaAngle($yaw));
					$move->writeByte(self::toJavaAngle($pitch));
					$move->writeBool($onGround);
				}
				$session->sendPlayPacket("move_entity_pos_rot", $move->getBuffer());

				$head = new JavaBinaryStream();
				$head->writeVarInt($eid);
				$head->writeByte(self::toJavaAngle($headYaw));
				$session->sendPlayPacket("rotate_head", $head->getBuffer());

				$session->updateTrackedEntityPos($eid, $x, $y, $z, $yaw, $pitch);
				self::moveNpcHolograms($session, $eid, $x, $y, $z);
				return;
			}
		}

		$tp = new JavaBinaryStream();
		$tp->writeVarInt($eid);
		$tp->writeDouble($x);
		$tp->writeDouble($y);
		$tp->writeDouble($z);
		$tp->writeDouble(0.0);
		$tp->writeDouble(0.0);
		$tp->writeDouble(0.0);
		$tp->writeFloat($yaw);
		$tp->writeFloat($pitch);
		$tp->writeInt(0);
		$tp->writeBool($onGround);
		$session->sendPlayPacket("teleport_entity", $tp->getBuffer());

		$head = new JavaBinaryStream();
		$head->writeVarInt($eid);
		$head->writeByte(self::toJavaAngle($headYaw));
		$session->sendPlayPacket("rotate_head", $head->getBuffer());

		if($prev !== null){
			$session->updateTrackedEntityPos($eid, $x, $y, $z, $yaw, $pitch);
			self::moveNpcHolograms($session, $eid, $x, $y, $z);
		}
	}

	private static function normalizeIncomingEntityMetadata(array $metadata) : array{
		return MetadataConvertor::normalizeLegacyKeys($metadata);
	}

	/**
	 * @param array<int, array{0: int, 1: mixed}> $metadata
	 */
	private static function sendEntityMetadata(JavaSession $session, Player $viewer, int $eid, array $metadata, bool $forcePlayerSkinParts = false) : void{
		$metadata = self::normalizeIncomingEntityMetadata($metadata);
		$protocol = $session->getProtocolVersion();
		$entity = $viewer->getLevelNonNull()->getEntity($eid);
		$tracked = $session->getTrackedEntity($eid);
		$isHumanModel = ($eid === $viewer->getId()) || ($entity instanceof Human) || ($tracked !== null && $tracked["isPlayer"]);
		if($metadata === [] && !$forcePlayerSkinParts && !$isHumanModel){
			return;
		}
		$isLiving = $entity instanceof Living;
		$isSplashPotion = $entity instanceof \pocketmine\entity\projectile\SplashPotion;

		$out = new JavaBinaryStream();
		$out->writeVarInt($eid);
		$wrote = false;

		if($isHumanModel || $forcePlayerSkinParts){
			$out->writeByte(JavaProtocol::playerSkinPartsMetaIndex($protocol));
			$out->writeVarInt(0);
			$out->writeByte(0x7f);
			$wrote = true;
		}

		if(isset($metadata[Entity::DATA_FLAGS])){
			$flags = (int) $metadata[Entity::DATA_FLAGS][1];
			$javaFlags = 0;
			if(($flags & (1 << Entity::DATA_FLAG_ONFIRE)) !== 0){
				$javaFlags |= 0x01;
			}
			$sneaking = ($flags & (1 << Entity::DATA_FLAG_SNEAKING)) !== 0;
			if($sneaking){
				$javaFlags |= 0x02;
			}
			if(($flags & (1 << Entity::DATA_FLAG_SPRINTING)) !== 0){
				$javaFlags |= 0x08;
			}
			if(($flags & (1 << Entity::DATA_FLAG_INVISIBLE)) !== 0){
				$javaFlags |= 0x20;
			}
			if(($flags & (1 << Entity::DATA_FLAG_GLIDING)) !== 0){
				$javaFlags |= 0x80;
			}
			$out->writeByte(0);
			$out->writeVarInt(0);
			$out->writeByte($javaFlags);

			if($isLiving){
				$out->writeByte(6);
				$out->writeVarInt(JavaProtocol::entityPoseDataType($protocol));
				$out->writeVarInt($sneaking ? 5 : 0);

				$usingItem = ($flags & (1 << Entity::DATA_FLAG_ACTION)) !== 0;
				$out->writeByte(8);
				$out->writeVarInt(0);
				$out->writeByte($usingItem ? 0x01 : 0x00);
			}
			$wrote = true;
		}

		if($isSplashPotion && isset($metadata[Entity::DATA_POTION_AUX_VALUE])){
			$potionAux = max(0, (int) $metadata[Entity::DATA_POTION_AUX_VALUE][1]);
			$potionItem = ItemFactory::get(Item::SPLASH_POTION, $potionAux, 1);
			$out->writeByte(8);
			$out->writeVarInt(7);
			self::writeItemSlot($out, $potionItem, $protocol);
			$wrote = true;
		}

		if(isset($metadata[Entity::DATA_NAMETAG])){
			$rawName = (string) $metadata[Entity::DATA_NAMETAG][1];
			$name = TextFormat::clean($rawName, false);
			if($entity instanceof Human && !($entity instanceof Player)){
				$always = isset($metadata[Entity::DATA_ALWAYS_SHOW_NAMETAG])
					? (((int) $metadata[Entity::DATA_ALWAYS_SHOW_NAMETAG][1]) !== 0)
					: $entity->isNameTagAlwaysVisible();
				if($name !== "" && $always){
					$yOff = $entity->isInvisible() ? 1.55 : 1.80;
					self::syncNpcHolograms($session, $eid, (float) $entity->x, (float) $entity->y + $yOff, (float) $entity->z, $name);
				}else{
					self::destroyNpcHolograms($session, $eid);
				}
			}elseif($tracked !== null && !$tracked["isPlayer"] && $session->getNpcHologramEids($eid) !== []){
				if($name !== ""){
					self::syncNpcHolograms($session, $eid, (float) $tracked["x"], (float) $tracked["y"] + 1.55, (float) $tracked["z"], $name);
				}else{
					self::destroyNpcHolograms($session, $eid);
				}
			}else{
				$out->writeByte(2);
				$out->writeVarInt(6);
				if($name !== ""){
					$out->writeBool(true);
					$out->writeTextComponentNbt($name);
				}else{
					$out->writeBool(false);
				}
				$wrote = true;
			}
		}

		if(isset($metadata[Entity::DATA_ALWAYS_SHOW_NAMETAG])){
			$show = ((int) $metadata[Entity::DATA_ALWAYS_SHOW_NAMETAG][1]) !== 0;
			$out->writeByte(3);
			$out->writeVarInt(8);
			$out->writeBool($show);
			$wrote = true;
		}

		if($entity instanceof AbstractHorse){
			if(isset($metadata[Entity::DATA_FLAGS])){
				$out->writeByte(16);
				$out->writeVarInt(8);
				$out->writeBool($entity->isBaby());
			}
			$hFlagsIdx = JavaProtocol::horseMetaBaseIndex($protocol);
			$hFlags = 0;
			if($entity->isTamed()){
				$hFlags |= 0x02;
			}
			if($entity->isSaddled()){
				$hFlags |= 0x04;
			}
			if($entity->isChested()){
				$hFlags |= 0x08;
			}
			if($entity->getGenericFlag(Entity::DATA_FLAG_EATING)){
				$hFlags |= 0x10;
			}
			if($entity->isRearing()){
				$hFlags |= 0x20;
			}
			$out->writeByte($hFlagsIdx);
			$out->writeVarInt(0);
			$out->writeByte($hFlags);

			$variantVal = ($entity->getVariant() & 0xff) | (($entity->getMarkVariant() & 0xff) << 8);
			$out->writeByte($hFlagsIdx + 1);
			$out->writeVarInt(1);
			$out->writeVarInt($variantVal);
			$wrote = true;
		}

		if(!$wrote){
			return;
		}
		$out->writeByte(0xff);
		$session->sendPlayPacket("set_entity_data", $out->getBuffer());
	}

	private static function sendActorEvent(JavaSession $session, Player $viewer, ActorEventPacket $packet) : void{
		$protocol = $session->getProtocolVersion();
		if($packet->event === ActorEventPacket::HURT_ANIMATION){
			$hurtYaw = 0.0;
			$damageTypeId = JavaMappings::damageTypeToJavaId($protocol, "minecraft:generic");
			$sourceCauseId = 0;
			$sourceDirectId = 0;

			$entity = $viewer->getLevelNonNull()->getEntity($packet->entityRuntimeId);
			if($entity !== null){
				$cause = $entity->getLastDamageCause();
				if($cause instanceof EntityDamageEvent){
					$damageTypeId = self::damageEventToJavaType($protocol, $cause);
					if($cause instanceof EntityDamageByEntityEvent){
						$damager = $cause->getDamager();
						if($damager !== null){
							$sourceCauseId = $damager->getId() + 1;
							$sourceDirectId = ($cause instanceof EntityDamageByChildEntityEvent && $cause->getChild() !== null)
								? ($cause->getChild()->getId() + 1)
								: $sourceCauseId;
							$hurtYaw = (float) ((atan2($damager->z - $entity->z, $damager->x - $entity->x) * 180.0 / M_PI) - $entity->yaw);
						}
					}
				}
			}

			$hurt = new JavaBinaryStream();
			$hurt->writeVarInt($packet->entityRuntimeId);
			$hurt->writeFloat($hurtYaw);
			$session->sendPlayPacket("hurt_animation", $hurt->getBuffer());

			$dmg = new JavaBinaryStream();
			$dmg->writeVarInt($packet->entityRuntimeId);
			$dmg->writeVarInt($damageTypeId);
			$dmg->writeVarInt($sourceCauseId);
			$dmg->writeVarInt($sourceDirectId);
			$dmg->writeBool(false);
			$session->sendPlayPacket("damage_event", $dmg->getBuffer());
		}elseif($packet->event === ActorEventPacket::DEATH_ANIMATION){
			$status = new JavaBinaryStream();
			$status->writeInt($packet->entityRuntimeId);
			$status->writeByte(3);
			$session->sendPlayPacket("entity_event", $status->getBuffer());
		}elseif($packet->event === ActorEventPacket::USE_ITEM){
			$status = new JavaBinaryStream();
			$status->writeInt($packet->entityRuntimeId);
			$status->writeByte(9);
			$session->sendPlayPacket("entity_event", $status->getBuffer());
		}elseif($packet->event === ActorEventPacket::LOVE_PARTICLES){
			$status = new JavaBinaryStream();
			$status->writeInt($packet->entityRuntimeId);
			$status->writeByte(18);
			$session->sendPlayPacket("entity_event", $status->getBuffer());
		}elseif($packet->event === ActorEventPacket::TAME_FAIL){
			$status = new JavaBinaryStream();
			$status->writeInt($packet->entityRuntimeId);
			$status->writeByte(6);
			$session->sendPlayPacket("entity_event", $status->getBuffer());
		}elseif($packet->event === ActorEventPacket::TAME_SUCCESS){
			$status = new JavaBinaryStream();
			$status->writeInt($packet->entityRuntimeId);
			$status->writeByte(7);
			$session->sendPlayPacket("entity_event", $status->getBuffer());
		}elseif($packet->event === ActorEventPacket::EAT_GRASS_ANIMATION){
			$status = new JavaBinaryStream();
			$status->writeInt($packet->entityRuntimeId);
			$status->writeByte(10);
			$session->sendPlayPacket("entity_event", $status->getBuffer());
		}elseif($packet->event === ActorEventPacket::CONSUME_TOTEM){
			$status = new JavaBinaryStream();
			$status->writeInt($packet->entityRuntimeId);
			$status->writeByte(35);
			$session->sendPlayPacket("entity_event", $status->getBuffer());
		}elseif($packet->event === ActorEventPacket::ARM_SWING){
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->entityRuntimeId);
			$out->writeByte(0);
			$session->sendPlayPacket("animate", $out->getBuffer());
		}
	}

	private static function sendAnimate(JavaSession $session, AnimatePacket $packet) : void{
		$protocol = $session->getProtocolVersion();
		if($protocol >= JavaProtocol::PROTOCOL_26_3){
			if($packet->action === AnimatePacket::ACTION_SWING_ARM){
				$out = new JavaBinaryStream();
				$out->writeVarInt($packet->entityRuntimeId);
				$out->writeVarInt(0);
				$out->writeVarInt(1); // SwingAnimationType::WHACK
				$out->writeVarInt(6);
				$session->sendPlayPacket("swing_animation", $out->getBuffer());
				return;
			}
			$anim = match($packet->action){
				AnimatePacket::ACTION_CRITICAL_HIT => 1,
				AnimatePacket::ACTION_MAGICAL_CRITICAL_HIT => 2,
				default => null
			};
			if($anim === null){
				return;
			}
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->entityRuntimeId);
			$out->writeByte($anim);
			$session->sendPlayPacket("animate", $out->getBuffer());
			return;
		}
		$anim = match($packet->action){
			AnimatePacket::ACTION_SWING_ARM => 0,
			AnimatePacket::ACTION_CRITICAL_HIT => 4,
			AnimatePacket::ACTION_MAGICAL_CRITICAL_HIT => 5,
			default => null
		};
		if($anim === null){
			return;
		}
		$out = new JavaBinaryStream();
		$out->writeVarInt($packet->entityRuntimeId);
		$out->writeByte($anim);
		$session->sendPlayPacket("animate", $out->getBuffer());
	}

	private static function sendMobEquipment(JavaSession $session, Player $viewer, MobEquipmentPacket $packet) : void{
		$protocol = $session->getProtocolVersion();
		if($packet->entityRuntimeId === $viewer->getId()){
			if($packet->windowId === ContainerIds::INVENTORY){
				$held = new JavaBinaryStream();
				$held->writeVarInt(max(0, min(8, $packet->hotbarSlot)));
				$session->sendPlayPacket("set_held_slot", $held->getBuffer());
			}
			return;
		}
		if($packet->item instanceof Item){
			if($packet->windowId === ContainerIds::OFFHAND){
				return;
			}
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->entityRuntimeId);
			$out->writeByte(0);
			self::writeItemSlot($out, $packet->item, $protocol);
			$session->sendPlayPacket("set_equipment", $out->getBuffer());
		}
	}

	private static function sendMobArmor(JavaSession $session, Player $viewer, MobArmorEquipmentPacket $packet) : void{
		$protocol = $session->getProtocolVersion();
		$entity = $viewer->getLevelNonNull()->getEntity($packet->entityRuntimeId);
		if($entity instanceof AbstractHorse){
			$bodyItem = ($packet->body instanceof Item && !$packet->body->isNull())
				? $packet->body
				: ($packet->chest instanceof Item ? $packet->chest : null);
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->entityRuntimeId);
			$out->writeByte(6);
			self::writeItemSlot($out, $bodyItem, $protocol);
			$session->sendPlayPacket("set_equipment", $out->getBuffer());
			return;
		}
		$slots = [
			[5, $packet->head],
			[4, $packet->chest],
			[3, $packet->legs],
			[2, $packet->feet]
		];
		$out = new JavaBinaryStream();
		$out->writeVarInt($packet->entityRuntimeId);
		$lastIdx = count($slots) - 1;
		foreach($slots as $i => [$javaSlot, $item]){
			$flagByte = $i < $lastIdx ? ($javaSlot | 0x80) : $javaSlot;
			$out->writeByte($flagByte);
			self::writeItemSlot($out, $item instanceof Item ? $item : null, $protocol);
		}
		$session->sendPlayPacket("set_equipment", $out->getBuffer());
	}

	private static function sendOpenWindow(JavaSession $session, Player $player, ContainerOpenPacket $packet) : void{
		if($packet->type === WindowTypes::HORSE){
			$session->registerOpenWindow($packet->windowId, WindowTypes::HORSE, 2);
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->windowId);
			$out->writeVarInt(0);
			$out->writeInt((int) $packet->entityUniqueId);
			$session->sendPlayPacket("open_horse_window", $out->getBuffer());
			return;
		}
		$slots = $packet->slots ?? match($packet->type){
			WindowTypes::WORKBENCH => 10,
			WindowTypes::FURNACE => 3,
			WindowTypes::ENCHANTMENT => 2,
			WindowTypes::BREWING_STAND => 5,
			WindowTypes::ANVIL => 3,
			WindowTypes::DISPENSER, WindowTypes::DROPPER => 9,
			WindowTypes::HOPPER => 5,
			default => 27
		};
		$menuType = match($packet->type){
			WindowTypes::CONTAINER => $slots > 27 ? 5 : 2,
			WindowTypes::WORKBENCH => 12,
			WindowTypes::FURNACE => 14,
			WindowTypes::ENCHANTMENT => 13,
			WindowTypes::BREWING_STAND => 11,
			WindowTypes::ANVIL => 8,
			WindowTypes::DISPENSER, WindowTypes::DROPPER => 6,
			WindowTypes::HOPPER => 16,
			default => 2
		};
		$title = match($packet->type){
			WindowTypes::WORKBENCH => "Crafting",
			WindowTypes::FURNACE => "Furnace",
			WindowTypes::ENCHANTMENT => "Enchanting",
			WindowTypes::BREWING_STAND => "Brewing Stand",
			WindowTypes::ANVIL => "Repair & Name",
			WindowTypes::HOPPER => "Hopper",
			default => $slots > 27 ? "Large Chest" : "Chest"
		};

		$session->registerOpenWindow($packet->windowId, $packet->type, $slots);

		$out = new JavaBinaryStream();
		$out->writeVarInt($packet->windowId);
		$out->writeVarInt($menuType);
		$out->writeTextComponentNbt($title);
		$session->sendPlayPacket("open_screen", $out->getBuffer());

		if($packet->type === WindowTypes::WORKBENCH){
			self::sendWorkbenchWindow($session, $player, $packet->windowId);
		}
	}

	/**
	 * @param Item[] $slots
	 */
	private static function sendLegacyWindowContent(JavaSession $session, Player $player, int $windowId, array $slots) : void{
		$protocol = $session->getProtocolVersion();
		if($windowId === ContainerIds::INVENTORY){
			self::sendFullPlayerWindow($session, $player, $slots);
			return;
		}
		if($windowId === ContainerIds::ARMOR){
			$stateId = $session->nextWindowStateId();
			for($i = 0; $i < 4; $i++){
				$item = $slots[$i] ?? null;
				$out = new JavaBinaryStream();
				$out->writeVarInt(0);
				$out->writeVarInt($stateId);
				$out->writeShort(5 + $i);
				self::writeItemSlot($out, $item, $protocol);
				$session->sendPlayPacket("container_set_slot", $out->getBuffer());
			}
			return;
		}
		if($windowId === ContainerIds::OFFHAND){
			$out = new JavaBinaryStream();
			$out->writeVarInt(0);
			$out->writeVarInt($session->nextWindowStateId());
			$out->writeShort(45);
			self::writeItemSlot($out, null, $protocol);
			$session->sendPlayPacket("container_set_slot", $out->getBuffer());
			return;
		}
		self::sendContainerWindowItems($session, $player, $windowId, $slots);
	}

	/**
	 * @param Item[] $items
	 */
	private static function sendModernWindowContent(JavaSession $session, Player $player, int $windowId, array $items) : void{
		self::sendLegacyWindowContent($session, $player, $windowId, $items);
	}

	public static function computeCraftingOutput(Player $player) : ?Item{
		$grid = $player->getCraftingGrid();
		if($grid === null){
			return null;
		}
		$recipe = $player->getServer()->getCraftingManager()->matchGridRecipe($grid, $player->getCraftingProtocol());
		if($recipe === null){
			return null;
		}
		$results = $recipe->getResultsFor($grid);
		if(!isset($results[0])){
			return null;
		}
		$output = clone $results[0];
		if($output->isNull() || !ItemFactory::isAllowedItemIn015($output)){
			return null;
		}
		return $output;
	}

	public static function sendWorkbenchWindow(JavaSession $session, Player $player, int $windowId) : void{
		$protocol = $session->getProtocolVersion();
		$grid = $player->getCraftingGrid();
		$inv = $player->getInventory();
		$out = new JavaBinaryStream();
		$out->writeVarInt($windowId);
		$out->writeVarInt($session->nextWindowStateId());
		$out->writeVarInt(46);
		self::writeItemSlot($out, self::computeCraftingOutput($player), $protocol);
		for($i = 0; $i < 9; $i++){
			$item = ($grid !== null && $i < $grid->getSize()) ? $grid->getItem($i) : null;
			self::writeItemSlot($out, $item, $protocol);
		}
		for($i = 9; $i <= 35; $i++){
			self::writeItemSlot($out, $inv->getItem($i), $protocol);
		}
		for($i = 0; $i < 9; $i++){
			self::writeItemSlot($out, $inv->getItem($i), $protocol);
		}
		self::writeItemSlot($out, $player->getCursorInventory()->getItem(0), $protocol);
		$session->sendPlayPacket("container_set_content", $out->getBuffer());
	}

	/**
	 * @param Item[] $slots
	 */
	private static function sendFullPlayerWindow(JavaSession $session, Player $player, array $slots) : void{
		$protocol = $session->getProtocolVersion();
		$javaSlots = [];
		$grid = $player->getCraftingGrid();
		$javaSlots[0] = self::computeCraftingOutput($player);
		for($i = 0; $i < 4; $i++){
			$javaSlots[1 + $i] = $grid !== null ? $grid->getItem($i) : null;
		}
		$armor = $player->getArmorInventory();
		for($i = 0; $i < 4; $i++){
			$javaSlots[5 + $i] = $armor->getItem($i);
		}
		for($i = 9; $i <= 35; $i++){
			$javaSlots[$i] = $slots[$i] ?? $player->getInventory()->getItem($i);
		}
		for($i = 0; $i < 9; $i++){
			$javaSlots[36 + $i] = $slots[$i] ?? $player->getInventory()->getItem($i);
		}
		$javaSlots[45] = null;

		$out = new JavaBinaryStream();
		$out->writeVarInt(0);
		$out->writeVarInt($session->nextWindowStateId());
		$out->writeVarInt(46);
		foreach($javaSlots as $item){
			self::writeItemSlot($out, $item, $protocol);
		}
		self::writeItemSlot($out, $player->getCursorInventory()->getItem(0), $protocol);
		$session->sendPlayPacket("container_set_content", $out->getBuffer());
	}

	/**
	 * @param Item[] $slots
	 */
	private static function sendContainerWindowItems(JavaSession $session, Player $player, int $windowId, array $slots) : void{
		$info = $session->getOpenWindowInfo($windowId);
		if($info === null){
			return;
		}
		$protocol = $session->getProtocolVersion();
		$containerSize = max(1, $info["size"]);
		$inv = $player->getInventory();
		$out = new JavaBinaryStream();
		$out->writeVarInt($windowId);
		$out->writeVarInt($session->nextWindowStateId());
		$out->writeVarInt($containerSize + 36);
		for($i = 0; $i < $containerSize; $i++){
			self::writeItemSlot($out, $slots[$i] ?? null, $protocol);
		}
		for($i = 9; $i <= 35; $i++){
			self::writeItemSlot($out, $inv->getItem($i), $protocol);
		}
		for($i = 0; $i < 9; $i++){
			self::writeItemSlot($out, $inv->getItem($i), $protocol);
		}
		self::writeItemSlot($out, $player->getCursorInventory()->getItem(0), $protocol);
		$session->sendPlayPacket("container_set_content", $out->getBuffer());
	}

	private static function sendSlotUpdate(JavaSession $session, Player $player, int $windowId, int $slot, ?Item $item) : void{
		$protocol = $session->getProtocolVersion();
		if($windowId === ContainerIds::INVENTORY){
			$javaSlot = $slot < 9 ? 36 + $slot : ($slot <= 35 ? $slot : -1);
			if($javaSlot < 0){
				return;
			}
			$targetWindow = 0;
		}elseif($windowId === ContainerIds::ARMOR){
			if($slot < 0 || $slot > 3){
				return;
			}
			$targetWindow = 0;
			$javaSlot = 5 + $slot;
		}elseif($windowId === ContainerIds::OFFHAND){
			$targetWindow = 0;
			$javaSlot = 45;
			$item = null;
		}elseif($windowId === ContainerIds::UI){
			$cursorOut = new JavaBinaryStream();
			self::writeItemSlot($cursorOut, $item, $protocol);
			$session->sendPlayPacket("set_cursor_item", $cursorOut->getBuffer());
			return;
		}else{
			if($session->getOpenWindowInfo($windowId) === null){
				return;
			}
			$targetWindow = $windowId;
			$javaSlot = $slot;
		}

		$out = new JavaBinaryStream();
		$out->writeVarInt($targetWindow);
		$out->writeVarInt($session->nextWindowStateId());
		$out->writeShort($javaSlot);
		self::writeItemSlot($out, $item, $protocol);
		$session->sendPlayPacket("container_set_slot", $out->getBuffer());
	}

	private static function sendAttributes(JavaSession $session, Player $player, UpdateAttributesPacket $packet) : void{
		if($packet->entityRuntimeId !== $player->getId()){
			$entity = $player->getLevelNonNull()->getEntity($packet->entityRuntimeId);
			if($entity instanceof AbstractHorse){
				self::sendEntityAttributeList($session, $packet->entityRuntimeId, $packet->entries);
			}
			return;
		}
		$sendHealth = false;
		$sendXp = false;
		foreach($packet->entries as $entry){
			$id = $entry->getId();
			if($id === Attribute::HEALTH || $id === Attribute::FOOD || $id === Attribute::SATURATION){
				$sendHealth = true;
			}elseif($id === Attribute::EXPERIENCE || $id === Attribute::EXPERIENCE_LEVEL){
				$sendXp = true;
			}
		}
		if($sendHealth){
			self::sendHealthUpdate($session, (float) $player->getHealth(), (int) $player->getFood(), (float) $player->getSaturation());
		}
		if($sendXp){
			$xp = new JavaBinaryStream();
			$xp->writeFloat((float) $player->getXpProgress());
			$xp->writeVarInt((int) $player->getXpLevel());
			$xp->writeVarInt((int) $player->getCurrentTotalXp());
			$session->sendPlayPacket("set_experience", $xp->getBuffer());
		}
	}

	/**
	 * @param Attribute[] $entries
	 */
	private static function sendEntityAttributeList(JavaSession $session, int $eid, array $entries) : void{
		$protocol = $session->getProtocolVersion();
		$props = [];
		foreach($entries as $entry){
			$aid = $entry->getId();
			if($aid === Attribute::HORSE_JUMP_STRENGTH){
				$props[] = [JavaProtocol::attributeJumpStrengthId($protocol), (float) $entry->getValue()];
			}elseif($aid === Attribute::MOVEMENT_SPEED){
				$props[] = [JavaProtocol::attributeMovementSpeedId($protocol), (float) $entry->getValue()];
			}
		}
		if($props === []){
			return;
		}
		$out = new JavaBinaryStream();
		$out->writeVarInt($eid);
		$out->writeVarInt(count($props));
		foreach($props as [$javaAttrId, $val]){
			$out->writeVarInt($javaAttrId);
			$out->writeDouble($val);
			$out->writeVarInt(0);
		}
		$session->sendPlayPacket("update_attributes", $out->getBuffer());
	}

	private static function sendMobEffect(JavaSession $session, MobEffectPacket $packet) : void{
		$javaEffectId = JavaMappings::effectToJavaId($session->getProtocolVersion(), $packet->effectId);
		if($javaEffectId === null){
			return;
		}
		if($packet->eventId === MobEffectPacket::EVENT_REMOVE){
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->entityRuntimeId);
			$out->writeVarInt($javaEffectId);
			$session->sendPlayPacket("remove_mob_effect", $out->getBuffer());
			return;
		}
		if($packet->eventId === MobEffectPacket::EVENT_ADD || $packet->eventId === MobEffectPacket::EVENT_MODIFY){
			$flags = 0x04;
			if($packet->particles){
				$flags |= 0x02;
			}
			if($packet->ambient){
				$flags |= 0x01;
			}
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->entityRuntimeId);
			$out->writeVarInt($javaEffectId);
			$out->writeVarInt(max(0, $packet->amplifier));
			$out->writeVarInt($packet->duration);
			$out->writeByte($flags);
			$session->sendPlayPacket("update_mob_effect", $out->getBuffer());
		}
	}

	private static function sendPlayerList(JavaSession $session, Player $viewer, PlayerListPacket $packet) : void{
		if(count($packet->entries) === 0){
			return;
		}
		if($packet->type === PlayerListPacket::TYPE_REMOVE){
			$toRemove = [];
			foreach($packet->entries as $entry){
				$uuidBin = $entry->uuid->toBinary();
				if(self::isActiveHumanNpcUuid($uuidBin)){
					continue;
				}
				$toRemove[] = $uuidBin;
			}
			if($toRemove === []){
				return;
			}
			$out = new JavaBinaryStream();
			$out->writeVarInt(count($toRemove));
			foreach($toRemove as $uuidBin){
				$out->writeUuidBinary($uuidBin);
			}
			$session->sendPlayPacket("player_info_remove", $out->getBuffer());
			return;
		}

		$out = new JavaBinaryStream();
		$out->writeByte(0x1d);
		$out->writeVarInt(count($packet->entries));
		foreach($packet->entries as $entry){
			$uuidBin = $entry->uuid->toBinary();
			$targetPlayer = Server::getInstance()->getPlayerByUUID($entry->uuid);
			$npcHuman = $targetPlayer === null ? self::findHumanNpcByUuid($uuidBin) : null;
			$isNpc = $targetPlayer === null;
			$profileName = $targetPlayer !== null
				? ($entry->username !== "" ? $entry->username : $targetPlayer->getName())
				: ($npcHuman !== null ? ("_axnpc_" . $npcHuman->getId()) : ($entry->username !== "" ? $entry->username : "_axnpc_" . substr(bin2hex($uuidBin), 0, 8)));

			$out->writeUuidBinary($uuidBin);
			$out->writeString($profileName);
			self::writeProfileProperties($out, $uuidBin, $targetPlayer, $npcHuman);
			$gm = $targetPlayer !== null ? ($targetPlayer->getGamemode() & 0x03) : 0;
			$out->writeVarInt($gm);
			$out->writeVarInt($isNpc ? 0 : 1);
			$out->writeVarInt($targetPlayer !== null ? max(0, $targetPlayer->getPing()) : 0);
		}
		$session->sendPlayPacket("player_info_update", $out->getBuffer());
	}

	private static function writeProfileProperties(JavaBinaryStream $out, string $uuidBin, ?Player $player, ?Human $humanNpc = null) : int{
		$props = $humanNpc !== null && $player === null
			? JavaSkinHelper::resolveHumanPropertiesSync($humanNpc, $uuidBin)
			: JavaSkinHelper::getPropertiesForUuid($uuidBin, $player);
		$out->writeVarInt(count($props));
		foreach($props as $prop){
			$out->writeString((string) ($prop["name"] ?? ""));
			$out->writeString((string) ($prop["value"] ?? ""));
			$sig = $prop["signature"] ?? null;
			if(is_string($sig) && $sig !== ""){
				$out->writeBool(true);
				$out->writeString($sig);
			}else{
				$out->writeBool(false);
			}
		}
		return count($props);
	}

	public static function broadcastJavaPlayerSkin(Player $target) : void{
		$uuidBin = $target->getUniqueId()->toBinary();
		$props = JavaSkinHelper::getPropertiesForUuid($uuidBin, $target);
		if(count($props) === 0){
			return;
		}
		$username = $target->getDisplayName() !== "" ? $target->getDisplayName() : $target->getName();
		$gm = $target->getGamemode() & 0x03;
		$ping = max(0, $target->getPing());

		$info = new JavaBinaryStream();
		$info->writeByte(0x1d);
		$info->writeVarInt(1);
		$info->writeUuidBinary($uuidBin);
		$info->writeString($username);
		self::writeProfileProperties($info, $uuidBin, $target);
		$info->writeVarInt($gm);
		$info->writeVarInt(1);
		$info->writeVarInt($ping);
		$infoPayload = $info->getBuffer();

		foreach(Server::getInstance()->getOnlinePlayers() as $viewer){
			if(!$viewer->isJavaClient() || $viewer === $target){
				continue;
			}
			$session = \Axiom\Java\JavaInterface::getSessionForPlayer($viewer);
			if($session === null || $session->isClosed()){
				continue;
			}
			$session->sendPlayPacket("player_info_update", $infoPayload);
			$tracked = $session->getTrackedEntity($target->getId());
			if($tracked !== null){
				// Re-spawn tracked player entity so Java client reloads the updated player texture immediately
				$remove = new JavaBinaryStream();
				$remove->writeVarInt(1);
				$remove->writeVarInt($target->getId());
				$session->sendPlayPacket("remove_entities", $remove->getBuffer());
				$session->untrackEntity($target->getId());
				self::emitSpawnEntityPacket(
					$session,
					$target->getId(),
					$uuidBin,
					JavaMappings::playerEntityJavaType($session->getProtocolVersion()),
					(float) $target->x,
					(float) $target->y,
					(float) $target->z,
					(float) $target->pitch,
					(float) $target->yaw,
					(float) ($target->headYaw ?? $target->yaw),
					0,
					0.0,
					0.0,
					0.0
				);
				$session->trackEntity($target->getId(), (float) $target->x, (float) $target->y, (float) $target->z, (float) $target->yaw, (float) $target->pitch, true, $uuidBin);
				self::sendEntityMetadata($session, $viewer, $target->getId(), [], true);
				$target->sendData([$viewer]);
				$target->getInventory()->sendHeldItem($viewer);
				$target->getArmorInventory()->sendContents($viewer);
			}
		}
	}

	public static function broadcastJavaHumanSkin(Human $npc) : void{
		if($npc instanceof Player || $npc->isClosed()){
			return;
		}
		$uuid = $npc->getUniqueId();
		if($uuid === null){
			return;
		}
		$uuidBin = $uuid->toBinary();
		$props = JavaSkinHelper::resolveHumanPropertiesSync($npc, $uuidBin);
		if(count($props) === 0){
			return;
		}
		$profileName = "_axnpc_" . $npc->getId();

		$info = new JavaBinaryStream();
		$info->writeByte(0x1d);
		$info->writeVarInt(1);
		$info->writeUuidBinary($uuidBin);
		$info->writeString($profileName);
		self::writeProfileProperties($info, $uuidBin, null, $npc);
		$info->writeVarInt(0);
		$info->writeVarInt(0);
		$info->writeVarInt(0);
		$infoPayload = $info->getBuffer();

		foreach(Server::getInstance()->getOnlinePlayers() as $viewer){
			if(!$viewer->isJavaClient() || $viewer->getLevel() !== $npc->getLevel()){
				continue;
			}
			$session = \Axiom\Java\JavaInterface::getSessionForPlayer($viewer);
			if($session === null || $session->isClosed()){
				continue;
			}
			$session->sendPlayPacket("player_info_update", $infoPayload);
			$tracked = $session->getTrackedEntity($npc->getId());
			if($tracked !== null){
				$remove = new JavaBinaryStream();
				$remove->writeVarInt(1);
				$remove->writeVarInt($npc->getId());
				$session->sendPlayPacket("remove_entities", $remove->getBuffer());
				$session->untrackEntity($npc->getId());
				self::emitSpawnEntityPacket(
					$session,
					$npc->getId(),
					$uuidBin,
					JavaMappings::playerEntityJavaType($session->getProtocolVersion()),
					(float) $npc->x,
					(float) $npc->y,
					(float) $npc->z,
					(float) $npc->pitch,
					(float) $npc->yaw,
					(float) ($npc->headYaw ?? $npc->yaw),
					0,
					0.0,
					0.0,
					0.0
				);
				$session->trackEntity($npc->getId(), (float) $npc->x, (float) $npc->y, (float) $npc->z, (float) $npc->yaw, (float) $npc->pitch, true, $uuidBin);
				$session->ensureHiddenNametagTeam();
				self::sendTeamAddEntries($session, [$profileName], "axiom_npc_hid");
				self::sendEntityMetadata($session, $viewer, $npc->getId(), [], true);
				$npc->sendData([$viewer]);
				if($npc->getInventory() !== null){
					$npc->getInventory()->sendHeldItem($viewer);
				}
				if($npc->getArmorInventory() !== null){
					$npc->getArmorInventory()->sendContents($viewer);
				}
			}
		}
	}

	private static function findHumanNpcByUuid(string $uuidBin) : ?Human{
		foreach(Server::getInstance()->getLevels() as $level){
			foreach($level->getEntities() as $entity){
				if($entity instanceof Human && !($entity instanceof Player) && !$entity->isClosed()){
					if($entity->getRawUniqueId() === $uuidBin){
						return $entity;
					}
				}
			}
		}
		return null;
	}

	private static function isActiveHumanNpcUuid(string $uuidBin) : bool{
		return self::findHumanNpcByUuid($uuidBin) !== null;
	}

	private static function syncNpcHolograms(JavaSession $session, int $parentEid, float $x, float $baseY, float $z, string $rawText) : void{
		$clean = TextFormat::clean($rawText, false);
		$rawLines = explode("\n", str_replace("\r\n", "\n", $clean));
		$lines = [];
		foreach($rawLines as $ln){
			$ln = trim($ln);
			if($ln !== ""){
				$lines[] = $ln;
			}
		}
		if($lines === []){
			self::destroyNpcHolograms($session, $parentEid);
			return;
		}
		// Render bottom-most line at $baseY and step upwards by 0.27 blocks per additional line.
		$ordered = array_reverse($lines);
		$existingEids = $session->getNpcHologramEids($parentEid);
		$prevState = $session->getNpcHologramState($parentEid);
		if(count($existingEids) === count($ordered) && $prevState !== null){
			$moved = abs($prevState["x"] - $x) > 0.001 || abs($prevState["baseY"] - $baseY) > 0.001 || abs($prevState["z"] - $z) > 0.001;
			foreach($ordered as $idx => $lineText){
				$holoEid = $existingEids[$idx];
				$ly = $baseY + ($idx * 0.27);
				if($moved){
					$tp = new JavaBinaryStream();
					$tp->writeVarInt($holoEid);
					$tp->writeDouble($x);
					$tp->writeDouble($ly);
					$tp->writeDouble($z);
					$tp->writeDouble(0.0);
					$tp->writeDouble(0.0);
					$tp->writeDouble(0.0);
					$tp->writeFloat(0.0);
					$tp->writeFloat(0.0);
					$tp->writeInt(0);
					$tp->writeBool(true);
					$session->sendPlayPacket("teleport_entity", $tp->getBuffer());
				}
				if(($prevState["lines"][$idx] ?? null) !== $lineText){
					$meta = new JavaBinaryStream();
					$meta->writeVarInt($holoEid);
					$meta->writeByte(2);
					$meta->writeVarInt(6);
					$meta->writeBool(true);
					$meta->writeTextComponentNbt($lineText);
					$meta->writeByte(0xff);
					$session->sendPlayPacket("set_entity_data", $meta->getBuffer());
				}
			}
			$session->setNpcHologramState($parentEid, ["x" => $x, "baseY" => $baseY, "z" => $z, "lines" => $ordered]);
			return;
		}

		self::destroyNpcHolograms($session, $parentEid);
		$holoEids = [];
		foreach($ordered as $idx => $lineText){
			$holoEid = $session->nextSyntheticEid();
			$holoEids[] = $holoEid;
			$ly = $baseY + ($idx * 0.27);
			self::emitSpawnEntityPacket(
				$session,
				$holoEid,
				JavaSession::entityUuidBinary($holoEid),
				5, // minecraft:armor_stand across 1.21.4 - 26.3
				$x,
				$ly,
				$z,
				0.0,
				0.0,
				0.0,
				0,
				0.0,
				0.0,
				0.0
			);
			$meta = new JavaBinaryStream();
			$meta->writeVarInt($holoEid);
			$meta->writeByte(0);
			$meta->writeVarInt(0);
			$meta->writeByte(0x20); // Invisible
			$meta->writeByte(2);
			$meta->writeVarInt(6);
			$meta->writeBool(true);
			$meta->writeTextComponentNbt($lineText);
			$meta->writeByte(3);
			$meta->writeVarInt(8);
			$meta->writeBool(true); // CustomNameVisible
			$meta->writeByte(5);
			$meta->writeVarInt(8);
			$meta->writeBool(true); // NoGravity
			$meta->writeByte(15);
			$meta->writeVarInt(0);
			$meta->writeByte(0x10); // Marker (no hitbox)
			$meta->writeByte(0xff);
			$session->sendPlayPacket("set_entity_data", $meta->getBuffer());
		}
		$session->setNpcHologramEids($parentEid, $holoEids);
		$session->setNpcHologramState($parentEid, ["x" => $x, "baseY" => $baseY, "z" => $z, "lines" => $ordered]);
	}

	private static function moveNpcHolograms(JavaSession $session, int $parentEid, float $x, float $y, float $z) : void{
		$holoEids = $session->getNpcHologramEids($parentEid);
		if($holoEids === []){
			return;
		}
		$tracked = $session->getTrackedEntity($parentEid);
		$baseOffset = ($tracked !== null && $tracked["isPlayer"]) ? 1.80 : 1.55;
		foreach($holoEids as $idx => $holoEid){
			$tp = new JavaBinaryStream();
			$tp->writeVarInt($holoEid);
			$tp->writeDouble($x);
			$tp->writeDouble($y + $baseOffset + ($idx * 0.27));
			$tp->writeDouble($z);
			$tp->writeDouble(0.0);
			$tp->writeDouble(0.0);
			$tp->writeDouble(0.0);
			$tp->writeFloat(0.0);
			$tp->writeFloat(0.0);
			$tp->writeInt(0);
			$tp->writeBool(true);
			$session->sendPlayPacket("teleport_entity", $tp->getBuffer());
		}
	}

	private static function destroyNpcHolograms(JavaSession $session, int $parentEid) : void{
		$eids = $session->popNpcHologramEids($parentEid);
		if($eids === []){
			return;
		}
		$destroy = new JavaBinaryStream();
		$destroy->writeVarInt(count($eids));
		foreach($eids as $hid){
			$destroy->writeVarInt($hid);
		}
		$session->sendPlayPacket("remove_entities", $destroy->getBuffer());
	}

	private static function sendAbilities(JavaSession $session, Player $player, AdventureSettingsPacket $packet) : void{
		$flags = 0;
		if($player->isCreative()){
			$flags |= 0x01 | 0x08;
		}
		if($player->isFlying()){
			$flags |= 0x02;
		}
		if($player->getAllowFlight()){
			$flags |= 0x04;
		}
		$out = new JavaBinaryStream();
		$out->writeByte($flags);
		$out->writeFloat(0.05);
		$out->writeFloat(0.1);
		$session->sendPlayPacket("player_abilities", $out->getBuffer());
	}

	private static function sendHealthUpdate(JavaSession $session, float $health, int $food, float $saturation) : void{
		$out = new JavaBinaryStream();
		$out->writeFloat($health);
		$out->writeVarInt($food);
		$out->writeFloat($saturation);
		$session->sendPlayPacket("set_health", $out->getBuffer());
	}

	private static function sendRespawn(JavaSession $session, Player $player, RespawnPacket $packet) : void{
		if($packet->respawnState === RespawnPacket::CLIENT_READY_TO_SPAWN || $packet->entityRuntimeId !== $player->getId()){
			return;
		}
		if(!$player->isAlive()){
			// Show the Java death screen instead of sending respawn while dead.
			self::sendHealthUpdate($session, 0.0, (int) $player->getFood(), (float) $player->getSaturation());
			$combat = new JavaBinaryStream();
			$combat->writeVarInt($player->getId());
			$combat->writeTextComponentNbt($player->getLastJavaDeathMessage());
			$session->sendPlayPacket("player_combat_kill", $combat->getBuffer());
			if(NetworkDebugger::isEnabled()){
				NetworkDebugger::log("JAVA-DEATH", $player->getName() . " death_screen msg=" . $player->getLastJavaDeathMessage());
			}
			return;
		}
		$session->sendRespawnPacket($player, $player->getLevelNonNull(), 0x03);
	}

	public static function sendDeclareCommands(JavaSession $session, Player $player) : void{
		$names = [];
		foreach($player->getServer()->getCommandMap()->getCommands() as $cmd){
			if($cmd->testPermissionSilent($player)){
				$name = $cmd->getName();
				$names[$name] = true;
			}
		}
		$cmdList = array_keys($names);
		$nodeCount = count($cmdList);

		$out = new JavaBinaryStream();
		$out->writeVarInt($nodeCount + 2);

		// Root node index 0.
		$out->writeByte(0x00);
		$out->writeVarInt($nodeCount);
		for($i = 1; $i <= $nodeCount; $i++){
			$out->writeVarInt($i);
		}

		// Command literal nodes pointing to the shared greedy arguments node.
		$argNodeIdx = $nodeCount + 1;
		foreach($cmdList as $name){
			$out->writeByte(0x05);
			$out->writeVarInt(1);
			$out->writeVarInt($argNodeIdx);
			$out->writeString($name);
		}

		// Shared greedy_string argument node for trailing command arguments.
		$out->writeByte(0x06);
		$out->writeVarInt(0);
		$out->writeString("args");
		$out->writeVarInt(5);
		$out->writeVarInt(2);

		$out->writeVarInt(0);
		$session->sendPlayPacket("commands", $out->getBuffer());
	}

	private static function sendScoreboardObjective(JavaSession $session, SetDisplayObjectivePacket $packet) : void{
		$obj = new JavaBinaryStream();
		$obj->writeString($packet->objectiveName);
		$obj->writeByte(0);
		$obj->writeTextComponentNbt($packet->displayName !== "" ? $packet->displayName : $packet->objectiveName);
		$obj->writeVarInt(0);
		$obj->writeBool(false);
		$session->sendPlayPacket("set_objective", $obj->getBuffer());

		$pos = match($packet->displaySlot){
			"list" => 0,
			"sidebar" => 1,
			"belowname" => 2,
			default => 1
		};
		$disp = new JavaBinaryStream();
		$disp->writeVarInt($pos);
		$disp->writeString($packet->objectiveName);
		$session->sendPlayPacket("set_display_objective", $disp->getBuffer());
	}

	private static function sendScoreboardScore(JavaSession $session, SetScorePacket $packet) : void{
		foreach($packet->entries as $entry){
			if(!($entry instanceof ScorePacketEntry)){
				continue;
			}
			$name = $entry->customName !== "" ? $entry->customName : ("#" . $entry->scoreboardId);
			if($packet->type === SetScorePacket::TYPE_REMOVE){
				$rm = new JavaBinaryStream();
				$rm->writeString($name);
				$rm->writeBool($entry->objectiveName !== "");
				if($entry->objectiveName !== ""){
					$rm->writeString($entry->objectiveName);
				}
				$session->sendPlayPacket("reset_score", $rm->getBuffer());
				continue;
			}
			$sc = new JavaBinaryStream();
			$sc->writeString($name);
			$sc->writeString($entry->objectiveName);
			$sc->writeVarInt($entry->score);
			$sc->writeBool(false);
			$sc->writeBool(false);
			$session->sendPlayPacket("set_score", $sc->getBuffer());
		}
	}

	public static function writeItemSlot(JavaBinaryStream $stream, ?Item $item, int $protocol = JavaProtocol::PROTOCOL_1_21_4) : void{
		if($item === null || $item->isNull() || $item->getCount() <= 0){
			$stream->writeJavaSlotForProtocol($protocol, 0, 0);
			return;
		}
		$javaItemId = JavaMappings::itemToJavaId($protocol, $item);
		if($javaItemId <= 0){
			$stream->writeJavaSlotForProtocol($protocol, 0, 0);
			return;
		}
		$potionId = null;
		if($item->getId() === Item::POTION || $item->getId() === Item::SPLASH_POTION){
			$potionId = $item->getDamage() === 36 ? -36 : JavaMappings::legacyMetaToJavaPotion($protocol, $item->getDamage());
		}elseif($item->getId() === Item::ARROW && $item->getDamage() >= 6){
			$potionId = JavaMappings::legacyMetaToJavaPotion($protocol, $item->getDamage() - 1);
		}
		$customName = $item->hasCustomName() ? $item->getCustomName() : null;
		$damage = ($item instanceof Durable && $item->getMaxDurability() > 0) ? $item->getDamage() : 0;
		$stream->writeJavaSlotForProtocol($protocol, $javaItemId, $item->getCount(), $damage, $customName, $potionId);
	}

	private static function damageEventToJavaType(int $protocol, EntityDamageEvent $cause) : int{
		$damageName = match($cause->getCause()){
			EntityDamageEvent::CAUSE_ENTITY_ATTACK => ($cause instanceof EntityDamageByEntityEvent && $cause->getDamager() instanceof Player)
				? "minecraft:player_attack"
				: "minecraft:mob_attack",
			EntityDamageEvent::CAUSE_PROJECTILE => ($cause instanceof EntityDamageByChildEntityEvent && $cause->getChild() instanceof Arrow)
				? "minecraft:arrow"
				: "minecraft:thrown",
			EntityDamageEvent::CAUSE_FALL => "minecraft:fall",
			EntityDamageEvent::CAUSE_FIRE => "minecraft:in_fire",
			EntityDamageEvent::CAUSE_FIRE_TICK => "minecraft:on_fire",
			EntityDamageEvent::CAUSE_LAVA => "minecraft:lava",
			EntityDamageEvent::CAUSE_DROWNING => "minecraft:drown",
			EntityDamageEvent::CAUSE_STARVATION => "minecraft:starve",
			EntityDamageEvent::CAUSE_SUFFOCATION => "minecraft:in_wall",
			EntityDamageEvent::CAUSE_MAGIC => "minecraft:magic",
			EntityDamageEvent::CAUSE_CONTACT => "minecraft:cactus",
			EntityDamageEvent::CAUSE_VOID => "minecraft:out_of_world",
			EntityDamageEvent::CAUSE_SUICIDE => "minecraft:generic_kill",
			EntityDamageEvent::CAUSE_BLOCK_EXPLOSION => "minecraft:explosion",
			EntityDamageEvent::CAUSE_ENTITY_EXPLOSION => "minecraft:player_explosion",
			default => "minecraft:generic"
		};
		return JavaMappings::damageTypeToJavaId($protocol, $damageName);
	}

	private static function emitVehicleLink(JavaSession $session, ?EntityLink $link) : void{
		if($link === null){
			return;
		}
		$vehicleEid = (int) $link->fromEntityUniqueId;
		$passengerEid = (int) $link->toEntityUniqueId;
		if($vehicleEid <= 0 || $passengerEid <= 0){
			return;
		}
		$mount = $link->type !== EntityLink::TYPE_REMOVE;
		$passengers = $session->updateVehiclePassenger($vehicleEid, $passengerEid, $mount);
		$out = new JavaBinaryStream();
		$out->writeVarInt($vehicleEid);
		$out->writeVarInt(count($passengers));
		foreach($passengers as $riderEid){
			$out->writeVarInt($riderEid);
		}
		$session->sendPlayPacket("set_passengers", $out->getBuffer());
	}

	/**
	 * @param string[] $entries
	 */
	private static function sendTeamAddEntries(JavaSession $session, array $entries, string $teamName = "axiom_nocollide") : void{
		if(count($entries) === 0){
			return;
		}
		$out = new JavaBinaryStream();
		$out->writeString($teamName);
		$out->writeByte(3);
		$out->writeVarInt(count($entries));
		foreach($entries as $entry){
			$out->writeString($entry);
		}
		$session->sendPlayPacket("set_player_team", $out->getBuffer());
	}

	private static function formatUuidBinary(string $raw16) : string{
		$hex = bin2hex($raw16);
		return implode("-", [
			substr($hex, 0, 8),
			substr($hex, 8, 4),
			substr($hex, 12, 4),
			substr($hex, 16, 4),
			substr($hex, 20, 12)
		]);
	}

	private static function sendBossBarPacket(JavaSession $session, BossEventPacket $packet) : void{
		$bossId = (int) ($packet->bossEid ?? 0);
		if($bossId === 0){
			return;
		}
		$uuid = JavaSession::entityUuidBinary($bossId);
		$title = (string) ($packet->title ?? "");
		$health = max(0.0, min(1.0, (float) ($packet->healthPercent ?? 1.0)));
		$color = max(0, min(6, (int) ($packet->color ?? 5)));
		$overlay = max(0, min(4, (int) ($packet->overlay ?? 0)));

		$out = new JavaBinaryStream();
		$out->writeUuidBinary($uuid);

		switch((int) $packet->eventType){
			case BossEventPacket::TYPE_SHOW:
				$out->writeVarInt(0);
				$out->writeTextComponentNbt($title);
				$out->writeFloat($health);
				$out->writeVarInt($color);
				$out->writeVarInt($overlay);
				$out->writeByte(0);
				$session->sendPlayPacket("boss_event", $out->getBuffer());
				break;
			case BossEventPacket::TYPE_HIDE:
				$out->writeVarInt(1);
				$session->sendPlayPacket("boss_event", $out->getBuffer());
				break;
			case BossEventPacket::TYPE_HEALTH_PERCENT:
				$out->writeVarInt(2);
				$out->writeFloat($health);
				$session->sendPlayPacket("boss_event", $out->getBuffer());
				break;
			case BossEventPacket::TYPE_TITLE:
				$out->writeVarInt(3);
				$out->writeTextComponentNbt($title);
				$session->sendPlayPacket("boss_event", $out->getBuffer());
				break;
			case BossEventPacket::TYPE_TEXTURE:
				$out->writeVarInt(4);
				$out->writeVarInt($color);
				$out->writeVarInt($overlay);
				$session->sendPlayPacket("boss_event", $out->getBuffer());
				break;
		}
	}

	private static function sendGameStateChange(JavaSession $session, int $reason, float $value) : void{
		$out = new JavaBinaryStream();
		$out->writeByte($reason);
		$out->writeFloat($value);
		$session->sendPlayPacket("game_event", $out->getBuffer());
	}

	private static function toJavaAngle(float $deg) : int{
		$v = (int) round(($deg * 256.0) / 360.0) & 0xff;
		return $v >= 128 ? $v - 256 : $v;
	}

	private static function stringTypeToLegacyId(string $typeStr) : int{
		return match($typeStr){
			"minecraft:player" => 63,
			"minecraft:item" => 64,
			"minecraft:xp_orb" => 69,
			"minecraft:arrow" => 80,
			"minecraft:snowball" => 81,
			"minecraft:egg" => 82,
			"minecraft:ender_pearl" => 87,
			"minecraft:tnt" => 65,
			"minecraft:falling_block" => 66,
			"minecraft:boat" => 90,
			"minecraft:minecart" => 84,
			default => 0
		};
	}
}
