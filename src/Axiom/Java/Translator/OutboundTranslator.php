<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Translator;

use Axiom\Java\Network\JavaBinaryStream;
use Axiom\Java\Protocol\Protocol1214;
use Axiom\Java\Registry\Mappings1214;
use Axiom\Java\Session\JavaSession;
use pocketmine\entity\Attribute;
use pocketmine\entity\Entity;
use pocketmine\entity\Living;
use pocketmine\entity\projectile\Arrow;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Durable;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\math\Vector3;
use pocketmine\network\NetworkDebugger;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\AddActorPacket;
use pocketmine\network\mcpe\protocol\AddItemActorPacket;
use pocketmine\network\mcpe\protocol\AddPlayerPacket;
use pocketmine\network\mcpe\protocol\AdventureSettingsPacket;
use pocketmine\network\mcpe\protocol\AnimatePacket;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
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
use pocketmine\network\mcpe\protocol\TakeItemActorPacket;
use pocketmine\network\mcpe\protocol\TextPacket;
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
use function atan2;
use function bin2hex;
use function chr;
use function count;
use function implode;
use function is_int;
use function max;
use function min;
use function ord;
use function round;
use function strlen;
use function substr;
use function strpos;
use const M_PI;

final class OutboundTranslator{

	public static function translate(JavaSession $session, Player $player, DataPacket $packet) : void{
		if($packet instanceof DisconnectPacket){
			$session->disconnect($packet->message !== "" ? $packet->message : "Disconnected");
			return;
		}
		if($session->getState() !== Protocol1214::STATE_PLAY){
			return;
		}

		if($packet instanceof TextPacket){
			self::sendText($session, $packet);
		}elseif($packet instanceof SetTitlePacket){
			self::sendTitle($session, $packet);
		}elseif($packet instanceof SetTimePacket){
			$out = new JavaBinaryStream();
			$out->writeLong($player->getLevelNonNull()->getTime());
			$out->writeLong($packet->time);
			$out->writeBool(true);
			$session->sendPacket(Protocol1214::PLAY_S2C_UPDATE_TIME, $out->getBuffer());
		}elseif($packet instanceof SetDifficultyPacket){
			$out = new JavaBinaryStream();
			$out->writeByte($packet->difficulty & 0x03);
			$out->writeBool(false);
			$session->sendPacket(Protocol1214::PLAY_S2C_DIFFICULTY, $out->getBuffer());
		}elseif($packet instanceof SetSpawnPositionPacket){
			$out = new JavaBinaryStream();
			$out->writePosition($packet->x, $packet->y, $packet->z);
			$out->writeFloat(0.0);
			$session->sendPacket(Protocol1214::PLAY_S2C_SPAWN_POSITION, $out->getBuffer());
		}elseif($packet instanceof UpdateBlockPacket){
			$out = new JavaBinaryStream();
			$out->writePosition($packet->x, $packet->y, $packet->z);
			$out->writeVarInt(Mappings1214::blockToJavaState($packet->blockId, $packet->blockMeta));
			$session->sendPacket(Protocol1214::PLAY_S2C_BLOCK_CHANGE, $out->getBuffer());
		}elseif($packet instanceof LevelEventPacket){
			self::sendLevelEvent($session, $packet);
		}elseif($packet instanceof LevelSoundEventPacket){
			self::sendLevelSound($session, $packet);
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
			$out->writeVec3i16((float) $packet->motion->x, (float) $packet->motion->y, (float) $packet->motion->z);
			$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_VELOCITY, $out->getBuffer());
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
			$session->sendPacket(Protocol1214::PLAY_S2C_COLLECT, $out->getBuffer());
		}elseif($packet instanceof MobEquipmentPacket){
			self::sendMobEquipment($session, $player, $packet);
		}elseif($packet instanceof MobArmorEquipmentPacket){
			self::sendMobArmor($session, $packet);
		}elseif($packet instanceof ContainerOpenPacket){
			self::sendOpenWindow($session, $packet);
		}elseif($packet instanceof ContainerClosePacket){
			$session->forgetOpenWindow($packet->windowId);
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->windowId);
			$session->sendPacket(Protocol1214::PLAY_S2C_CLOSE_WINDOW, $out->getBuffer());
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
			$session->sendPacket(Protocol1214::PLAY_S2C_CRAFT_PROGRESS_BAR, $out->getBuffer());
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
			$session->sendPacket(Protocol1214::PLAY_S2C_GAME_STATE_CHANGE, $out->getBuffer());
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
			$session->sendPacket(Protocol1214::PLAY_S2C_SCOREBOARD_OBJECTIVE, $out->getBuffer());
		}elseif($packet instanceof NetworkChunkPublisherUpdatePacket){
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->x >> 4);
			$out->writeVarInt($packet->z >> 4);
			$session->sendPacket(Protocol1214::PLAY_S2C_UPDATE_VIEW_POSITION, $out->getBuffer());
		}elseif($packet instanceof ChunkRadiusUpdatedPacket){
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->radius);
			$session->sendPacket(Protocol1214::PLAY_S2C_UPDATE_VIEW_DISTANCE, $out->getBuffer());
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
			$session->sendPacket(Protocol1214::PLAY_S2C_ACTION_BAR, $out->getBuffer());
		}else{
			$out->writeBool(false);
			$session->sendPacket(Protocol1214::PLAY_S2C_SYSTEM_CHAT, $out->getBuffer());
		}
	}

	private static function sendTitle(JavaSession $session, SetTitlePacket $packet) : void{
		$out = new JavaBinaryStream();
		switch($packet->type){
			case SetTitlePacket::TYPE_CLEAR_TITLE:
				$out->writeBool(false);
				$session->sendPacket(Protocol1214::PLAY_S2C_CLEAR_TITLES, $out->getBuffer());
				break;
			case SetTitlePacket::TYPE_RESET_TITLE:
				$out->writeBool(true);
				$session->sendPacket(Protocol1214::PLAY_S2C_CLEAR_TITLES, $out->getBuffer());
				break;
			case SetTitlePacket::TYPE_SET_TITLE:
				$out->writeTextComponentNbt($packet->text);
				$session->sendPacket(Protocol1214::PLAY_S2C_SET_TITLE_TEXT, $out->getBuffer());
				break;
			case SetTitlePacket::TYPE_SET_SUBTITLE:
				$out->writeTextComponentNbt($packet->text);
				$session->sendPacket(Protocol1214::PLAY_S2C_SET_TITLE_SUBTITLE, $out->getBuffer());
				break;
			case SetTitlePacket::TYPE_SET_ACTIONBAR_MESSAGE:
				$out->writeTextComponentNbt($packet->text);
				$session->sendPacket(Protocol1214::PLAY_S2C_ACTION_BAR, $out->getBuffer());
				break;
			case SetTitlePacket::TYPE_SET_ANIMATION_TIMES:
				$out->writeInt($packet->fadeInTime);
				$out->writeInt($packet->stayTime);
				$out->writeInt($packet->fadeOutTime);
				$session->sendPacket(Protocol1214::PLAY_S2C_SET_TITLE_TIME, $out->getBuffer());
				break;
		}
	}

	private static function sendLevelEvent(JavaSession $session, LevelEventPacket $packet) : void{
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
			$out->writeInt(Mappings1214::blockToJavaState($blockId, $meta));
			$out->writeBool(false);
			$session->sendPacket(Protocol1214::PLAY_S2C_WORLD_EVENT, $out->getBuffer());
			return;
		}
		if($packet->evid === LevelEventPacket::EVENT_PARTICLE_SPLASH && $packet->position !== null){
			$out = new JavaBinaryStream();
			$out->writeInt(2002);
			$out->writePosition($packet->position->getFloorX(), $packet->position->getFloorY(), $packet->position->getFloorZ());
			$out->writeInt($packet->data & 0x00ffffff);
			$out->writeBool(false);
			$session->sendPacket(Protocol1214::PLAY_S2C_WORLD_EVENT, $out->getBuffer());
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
				LevelEventPacket::EVENT_SOUND_FIZZ => "entity.generic.extinguish_fire",
				LevelEventPacket::EVENT_SOUND_IGNITE => "entity.tnt.primed",
				LevelEventPacket::EVENT_SOUND_ANVIL_BREAK => "block.anvil.destroy",
				LevelEventPacket::EVENT_SOUND_ANVIL_USE => "block.anvil.use",
				LevelEventPacket::EVENT_SOUND_ANVIL_FALL => "block.anvil.land",
				LevelEventPacket::EVENT_SOUND_POP => "entity.item.pickup",
				LevelEventPacket::EVENT_SOUND_ORB => "entity.experience_orb.pickup",
				LevelEventPacket::EVENT_SOUND_CLICK => "ui.button.click",
				default => null
			};
			if($eventSound !== null){
				self::emitSoundAt($session, $eventSound, (float) $packet->position->x, (float) $packet->position->y, (float) $packet->position->z);
			}
		}
	}

	private static function sendLevelSound(JavaSession $session, LevelSoundEventPacket $packet) : void{
		if($packet->position === null){
			return;
		}
		$soundName = match($packet->sound){
			LevelSoundEventPacket::SOUND_BREAK, LevelSoundEventPacket::SOUND_BREAK_BLOCK => "block.stone.break",
			LevelSoundEventPacket::SOUND_PLACE, LevelSoundEventPacket::SOUND_ITEM_USE_ON => "block.stone.place",
			LevelSoundEventPacket::SOUND_HIT => "block.stone.hit",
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
			default => null
		};
		if($soundName === null){
			return;
		}
		self::emitSoundAt($session, $soundName, (float) $packet->position->x, (float) $packet->position->y, (float) $packet->position->z);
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
			"random.chestopen" => "block.chest.open",
			"random.chestclosed" => "block.chest.close",
			"random.door_open" => "block.wooden_door.open",
			"random.door_close" => "block.wooden_door.close",
			"random.click" => "ui.button.click",
			default => $packet->soundName
		};
		self::emitSoundAt($session, $soundName, (float) $packet->x, (float) $packet->y, (float) $packet->z, max(0.01, (float) $packet->volume), max(0.5, min(2.0, (float) $packet->pitch)));
	}

	private static function emitSoundAt(JavaSession $session, string $soundName, float $x, float $y, float $z, float $volume = 1.0, float $pitch = 1.0) : void{
		$soundId = Mappings1214::soundToJavaId($soundName);
		if($soundId === null || $soundId <= 0){
			return;
		}
		$out = new JavaBinaryStream();
		$out->writeVarInt($soundId);
		$out->writeVarInt(0);
		$out->writeInt((int) round($x * 8));
		$out->writeInt((int) round($y * 8));
		$out->writeInt((int) round($z * 8));
		$out->writeFloat($volume);
		$out->writeFloat($pitch);
		$out->writeLong(0);
		$session->sendPacket(Protocol1214::PLAY_S2C_SOUND_EFFECT, $out->getBuffer());
	}

	private static function sendAddPlayer(JavaSession $session, Player $viewer, AddPlayerPacket $packet) : void{
		if($packet->entityRuntimeId === $viewer->getId()){
			return;
		}
		$uuidBin = $packet->uuid->toBinary();
		$info = new JavaBinaryStream();
		$info->writeByte(0x0d);
		$info->writeVarInt(1);
		$info->writeUuidBinary($uuidBin);
		$info->writeString($packet->username);
		$info->writeVarInt(0);
		$info->writeVarInt($packet->gameMode & 0x03);
		$info->writeVarInt(1);
		$session->sendPacket(Protocol1214::PLAY_S2C_PLAYER_INFO, $info->getBuffer());

		$feetY = (float) $packet->position->y;
		$spawn = new JavaBinaryStream();
		$spawn->writeVarInt($packet->entityRuntimeId);
		$spawn->writeUuidBinary($uuidBin);
		$spawn->writeVarInt(147);
		$spawn->writeDouble((float) $packet->position->x);
		$spawn->writeDouble($feetY);
		$spawn->writeDouble((float) $packet->position->z);
		$spawn->writeByte(self::toJavaAngle((float) $packet->pitch));
		$spawn->writeByte(self::toJavaAngle((float) $packet->yaw));
		$spawn->writeByte(self::toJavaAngle((float) $packet->headYaw));
		$spawn->writeVarInt(0);
		$mx = $packet->motion !== null ? (float) $packet->motion->x : 0.0;
		$my = $packet->motion !== null ? (float) $packet->motion->y : 0.0;
		$mz = $packet->motion !== null ? (float) $packet->motion->z : 0.0;
		$spawn->writeVec3i16($mx, $my, $mz);
		$session->sendPacket(Protocol1214::PLAY_S2C_SPAWN_ENTITY, $spawn->getBuffer());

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

		self::sendEntityMetadata($session, $viewer, $packet->entityRuntimeId, $packet->metadata);
		if($packet->username !== ""){
			self::sendTeamAddEntries($session, [$packet->username]);
		}
	}

	private static function sendAddActor(JavaSession $session, Player $viewer, AddActorPacket $packet) : void{
		$legacyId = is_int($packet->type) ? $packet->type : self::stringTypeToLegacyId((string) $packet->type);
		$javaType = Mappings1214::entityToJavaType($legacyId);
		if($javaType === null){
			return;
		}
		$uuid = JavaSession::entityUuidBinary($packet->entityRuntimeId);
		$spawn = new JavaBinaryStream();
		$spawn->writeVarInt($packet->entityRuntimeId);
		$spawn->writeUuidBinary($uuid);
		$spawn->writeVarInt($javaType);
		$spawn->writeDouble((float) $packet->position->x);
		$spawn->writeDouble((float) $packet->position->y);
		$spawn->writeDouble((float) $packet->position->z);
		$spawn->writeByte(self::toJavaAngle((float) $packet->pitch));
		$spawn->writeByte(self::toJavaAngle((float) $packet->yaw));
		$spawn->writeByte(self::toJavaAngle((float) $packet->headYaw));
		$spawn->writeVarInt(0);
		$mx = $packet->motion !== null ? (float) $packet->motion->x : 0.0;
		$my = $packet->motion !== null ? (float) $packet->motion->y : 0.0;
		$mz = $packet->motion !== null ? (float) $packet->motion->z : 0.0;
		$spawn->writeVec3i16($mx, $my, $mz);
		$session->sendPacket(Protocol1214::PLAY_S2C_SPAWN_ENTITY, $spawn->getBuffer());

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
		self::sendTeamAddEntries($session, [self::formatUuidBinary($uuid)]);
		foreach($packet->links as $link){
			self::emitVehicleLink($session, $link);
		}
	}

	private static function sendAddItem(JavaSession $session, AddItemActorPacket $packet) : void{
		$uuid = JavaSession::entityUuidBinary($packet->entityRuntimeId);
		$spawn = new JavaBinaryStream();
		$spawn->writeVarInt($packet->entityRuntimeId);
		$spawn->writeUuidBinary($uuid);
		$spawn->writeVarInt(68);
		$spawn->writeDouble((float) $packet->position->x);
		$spawn->writeDouble((float) $packet->position->y);
		$spawn->writeDouble((float) $packet->position->z);
		$spawn->writeByte(0);
		$spawn->writeByte(0);
		$spawn->writeByte(0);
		$spawn->writeVarInt(0);
		$mx = $packet->motion !== null ? (float) $packet->motion->x : 0.0;
		$my = $packet->motion !== null ? (float) $packet->motion->y : 0.0;
		$mz = $packet->motion !== null ? (float) $packet->motion->z : 0.0;
		$spawn->writeVec3i16($mx, $my, $mz);
		$session->sendPacket(Protocol1214::PLAY_S2C_SPAWN_ENTITY, $spawn->getBuffer());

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
		self::writeItemSlot($meta, $packet->item);
		$meta->writeByte(0xff);
		$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_METADATA, $meta->getBuffer());
	}

	private static function sendRemoveActor(JavaSession $session, int $eid) : void{
		$tracked = $session->untrackEntity($eid);
		$destroy = new JavaBinaryStream();
		$destroy->writeVarInt(1);
		$destroy->writeVarInt($eid);
		$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_DESTROY, $destroy->getBuffer());

		if($tracked !== null && $tracked["isPlayer"]){
			$rm = new JavaBinaryStream();
			$rm->writeVarInt(1);
			$rm->writeUuidBinary($tracked["uuid"]);
			$session->sendPacket(Protocol1214::PLAY_S2C_PLAYER_REMOVE, $rm->getBuffer());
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
				$session->sendPacket(Protocol1214::PLAY_S2C_POSITION, $pos->getBuffer());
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
		$prev = $session->getTrackedEntity($eid);
		if($prev !== null && !$forceTeleport){
			$dx = (int) round(($x - $prev["x"]) * 4096.0);
			$dy = (int) round(($y - $prev["y"]) * 4096.0);
			$dz = (int) round(($z - $prev["z"]) * 4096.0);
			if(abs($dx) <= 32767 && abs($dy) <= 32767 && abs($dz) <= 32767){
				$move = new JavaBinaryStream();
				$move->writeVarInt($eid);
				$move->writeShort($dx);
				$move->writeShort($dy);
				$move->writeShort($dz);
				$move->writeByte(self::toJavaAngle($yaw));
				$move->writeByte(self::toJavaAngle($pitch));
				$move->writeBool($onGround);
				$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_MOVE_LOOK, $move->getBuffer());

				$head = new JavaBinaryStream();
				$head->writeVarInt($eid);
				$head->writeByte(self::toJavaAngle($headYaw));
				$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_HEAD_ROTATION, $head->getBuffer());

				$session->updateTrackedEntityPos($eid, $x, $y, $z, $yaw, $pitch);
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
		$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_TELEPORT, $tp->getBuffer());

		$head = new JavaBinaryStream();
		$head->writeVarInt($eid);
		$head->writeByte(self::toJavaAngle($headYaw));
		$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_HEAD_ROTATION, $head->getBuffer());

		if($prev !== null){
			$session->updateTrackedEntityPos($eid, $x, $y, $z, $yaw, $pitch);
		}
	}

	/**
	 * @param array<int, array{0: int, 1: mixed}> $metadata
	 */
	private static function sendEntityMetadata(JavaSession $session, Player $viewer, int $eid, array $metadata) : void{
		if($metadata === []){
			return;
		}
		$entity = $viewer->getLevelNonNull()->getEntity($eid);
		$isLiving = $entity instanceof Living;
		$isSplashPotion = $entity instanceof \pocketmine\entity\projectile\SplashPotion;

		$out = new JavaBinaryStream();
		$out->writeVarInt($eid);
		$wrote = false;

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
				$out->writeVarInt(21);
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
			self::writeItemSlot($out, $potionItem);
			$wrote = true;
		}

		if(isset($metadata[Entity::DATA_NAMETAG])){
			$name = TextFormat::clean((string) $metadata[Entity::DATA_NAMETAG][1], false);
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

		if(isset($metadata[Entity::DATA_ALWAYS_SHOW_NAMETAG])){
			$show = ((int) $metadata[Entity::DATA_ALWAYS_SHOW_NAMETAG][1]) !== 0;
			$out->writeByte(3);
			$out->writeVarInt(8);
			$out->writeBool($show);
			$wrote = true;
		}

		if(!$wrote){
			return;
		}
		$out->writeByte(0xff);
		$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_METADATA, $out->getBuffer());
	}

	private static function sendActorEvent(JavaSession $session, Player $viewer, ActorEventPacket $packet) : void{
		if($packet->event === ActorEventPacket::HURT_ANIMATION){
			$hurtYaw = 0.0;
			$damageTypeId = 18;
			$sourceCauseId = 0;
			$sourceDirectId = 0;

			$entity = $viewer->getLevelNonNull()->getEntity($packet->entityRuntimeId);
			if($entity !== null){
				$cause = $entity->getLastDamageCause();
				if($cause instanceof EntityDamageEvent){
					$damageTypeId = self::damageEventToJavaType($cause);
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
			$session->sendPacket(Protocol1214::PLAY_S2C_HURT_ANIMATION, $hurt->getBuffer());

			$dmg = new JavaBinaryStream();
			$dmg->writeVarInt($packet->entityRuntimeId);
			$dmg->writeVarInt($damageTypeId);
			$dmg->writeVarInt($sourceCauseId);
			$dmg->writeVarInt($sourceDirectId);
			$dmg->writeBool(false);
			$session->sendPacket(Protocol1214::PLAY_S2C_DAMAGE_EVENT, $dmg->getBuffer());
		}elseif($packet->event === ActorEventPacket::DEATH_ANIMATION){
			$status = new JavaBinaryStream();
			$status->writeInt($packet->entityRuntimeId);
			$status->writeByte(3);
			$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_STATUS, $status->getBuffer());
		}elseif($packet->event === ActorEventPacket::USE_ITEM){
			$status = new JavaBinaryStream();
			$status->writeInt($packet->entityRuntimeId);
			$status->writeByte(9);
			$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_STATUS, $status->getBuffer());
		}
	}

	private static function sendAnimate(JavaSession $session, AnimatePacket $packet) : void{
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
		$session->sendPacket(Protocol1214::PLAY_S2C_ANIMATION, $out->getBuffer());
	}

	private static function sendMobEquipment(JavaSession $session, Player $viewer, MobEquipmentPacket $packet) : void{
		if($packet->entityRuntimeId === $viewer->getId()){
			if($packet->windowId === ContainerIds::INVENTORY){
				$held = new JavaBinaryStream();
				$held->writeVarInt(max(0, min(8, $packet->hotbarSlot)));
				$session->sendPacket(Protocol1214::PLAY_S2C_HELD_ITEM_SLOT, $held->getBuffer());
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
			self::writeItemSlot($out, $packet->item);
			$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_EQUIPMENT, $out->getBuffer());
		}
	}

	private static function sendMobArmor(JavaSession $session, MobArmorEquipmentPacket $packet) : void{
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
			self::writeItemSlot($out, $item instanceof Item ? $item : null);
		}
		$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_EQUIPMENT, $out->getBuffer());
	}

	private static function sendOpenWindow(JavaSession $session, ContainerOpenPacket $packet) : void{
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
		$session->sendPacket(Protocol1214::PLAY_S2C_OPEN_WINDOW, $out->getBuffer());
	}

	/**
	 * @param Item[] $slots
	 */
	private static function sendLegacyWindowContent(JavaSession $session, Player $player, int $windowId, array $slots) : void{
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
				self::writeItemSlot($out, $item);
				$session->sendPacket(Protocol1214::PLAY_S2C_SET_SLOT, $out->getBuffer());
			}
			return;
		}
		if($windowId === ContainerIds::OFFHAND){
			$out = new JavaBinaryStream();
			$out->writeVarInt(0);
			$out->writeVarInt($session->nextWindowStateId());
			$out->writeShort(45);
			self::writeItemSlot($out, null);
			$session->sendPacket(Protocol1214::PLAY_S2C_SET_SLOT, $out->getBuffer());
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

	/**
	 * @param Item[] $slots
	 */
	private static function sendFullPlayerWindow(JavaSession $session, Player $player, array $slots) : void{
		$javaSlots = [];
		$grid = $player->getCraftingGrid();
		$javaSlots[0] = null;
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
			self::writeItemSlot($out, $item);
		}
		self::writeItemSlot($out, $player->getCursorInventory()->getItem(0));
		$session->sendPacket(Protocol1214::PLAY_S2C_WINDOW_ITEMS, $out->getBuffer());
	}

	/**
	 * @param Item[] $slots
	 */
	private static function sendContainerWindowItems(JavaSession $session, Player $player, int $windowId, array $slots) : void{
		$info = $session->getOpenWindowInfo($windowId);
		if($info === null){
			return;
		}
		$containerSize = max(1, $info["size"]);
		$inv = $player->getInventory();
		$out = new JavaBinaryStream();
		$out->writeVarInt($windowId);
		$out->writeVarInt($session->nextWindowStateId());
		$out->writeVarInt($containerSize + 36);
		for($i = 0; $i < $containerSize; $i++){
			self::writeItemSlot($out, $slots[$i] ?? null);
		}
		for($i = 9; $i <= 35; $i++){
			self::writeItemSlot($out, $inv->getItem($i));
		}
		for($i = 0; $i < 9; $i++){
			self::writeItemSlot($out, $inv->getItem($i));
		}
		self::writeItemSlot($out, $player->getCursorInventory()->getItem(0));
		$session->sendPacket(Protocol1214::PLAY_S2C_WINDOW_ITEMS, $out->getBuffer());
	}

	private static function sendSlotUpdate(JavaSession $session, Player $player, int $windowId, int $slot, ?Item $item) : void{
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
			self::writeItemSlot($cursorOut, $item);
			$session->sendPacket(Protocol1214::PLAY_S2C_SET_CURSOR_ITEM, $cursorOut->getBuffer());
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
		self::writeItemSlot($out, $item);
		$session->sendPacket(Protocol1214::PLAY_S2C_SET_SLOT, $out->getBuffer());
	}

	private static function sendAttributes(JavaSession $session, Player $player, UpdateAttributesPacket $packet) : void{
		if($packet->entityRuntimeId !== $player->getId()){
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
			$session->sendPacket(Protocol1214::PLAY_S2C_EXPERIENCE, $xp->getBuffer());
		}
	}

	private static function sendMobEffect(JavaSession $session, MobEffectPacket $packet) : void{
		$javaEffectId = Mappings1214::effectToJavaId($packet->effectId);
		if($javaEffectId === null){
			return;
		}
		if($packet->eventId === MobEffectPacket::EVENT_REMOVE){
			$out = new JavaBinaryStream();
			$out->writeVarInt($packet->entityRuntimeId);
			$out->writeVarInt($javaEffectId);
			$session->sendPacket(Protocol1214::PLAY_S2C_REMOVE_ENTITY_EFFECT, $out->getBuffer());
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
			$session->sendPacket(Protocol1214::PLAY_S2C_ENTITY_EFFECT, $out->getBuffer());
		}
	}

	private static function sendPlayerList(JavaSession $session, Player $viewer, PlayerListPacket $packet) : void{
		if(count($packet->entries) === 0){
			return;
		}
		if($packet->type === PlayerListPacket::TYPE_REMOVE){
			$out = new JavaBinaryStream();
			$out->writeVarInt(count($packet->entries));
			foreach($packet->entries as $entry){
				$out->writeUuidBinary($entry->uuid->toBinary());
			}
			$session->sendPacket(Protocol1214::PLAY_S2C_PLAYER_REMOVE, $out->getBuffer());
			return;
		}

		$out = new JavaBinaryStream();
		$out->writeByte(0x1d);
		$out->writeVarInt(count($packet->entries));
		foreach($packet->entries as $entry){
			$out->writeUuidBinary($entry->uuid->toBinary());
			$out->writeString($entry->username !== "" ? $entry->username : "Player");
			$out->writeVarInt(0);
			$targetPlayer = Server::getInstance()->getPlayerByUUID($entry->uuid);
			$gm = $targetPlayer !== null ? ($targetPlayer->getGamemode() & 0x03) : 0;
			$out->writeVarInt($gm);
			$out->writeVarInt(1);
			$out->writeVarInt($targetPlayer !== null ? max(0, $targetPlayer->getPing()) : 0);
		}
		$session->sendPacket(Protocol1214::PLAY_S2C_PLAYER_INFO, $out->getBuffer());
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
		$session->sendPacket(Protocol1214::PLAY_S2C_ABILITIES, $out->getBuffer());
	}

	private static function sendHealthUpdate(JavaSession $session, float $health, int $food, float $saturation) : void{
		$out = new JavaBinaryStream();
		$out->writeFloat($health);
		$out->writeVarInt($food);
		$out->writeFloat($saturation);
		$session->sendPacket(Protocol1214::PLAY_S2C_UPDATE_HEALTH, $out->getBuffer());
	}

	private static function sendRespawn(JavaSession $session, Player $player, RespawnPacket $packet) : void{
		if($packet->respawnState === RespawnPacket::CLIENT_READY_TO_SPAWN || $packet->entityRuntimeId !== $player->getId()){
			return;
		}
		if(!$player->isAlive()){
			// Show the Java death screen instead of sending PLAY_S2C_RESPAWN while dead.
			self::sendHealthUpdate($session, 0.0, (int) $player->getFood(), (float) $player->getSaturation());
			$combat = new JavaBinaryStream();
			$combat->writeVarInt($player->getId());
			$combat->writeTextComponentNbt($player->getLastJavaDeathMessage());
			$session->sendPacket(Protocol1214::PLAY_S2C_DEATH_COMBAT_EVENT, $combat->getBuffer());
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
		$session->sendPacket(Protocol1214::PLAY_S2C_DECLARE_COMMANDS, $out->getBuffer());
	}

	private static function sendScoreboardObjective(JavaSession $session, SetDisplayObjectivePacket $packet) : void{
		$obj = new JavaBinaryStream();
		$obj->writeString($packet->objectiveName);
		$obj->writeByte(0);
		$obj->writeTextComponentNbt($packet->displayName !== "" ? $packet->displayName : $packet->objectiveName);
		$obj->writeVarInt(0);
		$obj->writeBool(false);
		$session->sendPacket(Protocol1214::PLAY_S2C_SCOREBOARD_OBJECTIVE, $obj->getBuffer());

		$pos = match($packet->displaySlot){
			"list" => 0,
			"sidebar" => 1,
			"belowname" => 2,
			default => 1
		};
		$disp = new JavaBinaryStream();
		$disp->writeVarInt($pos);
		$disp->writeString($packet->objectiveName);
		$session->sendPacket(Protocol1214::PLAY_S2C_SCOREBOARD_DISPLAY, $disp->getBuffer());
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
				$session->sendPacket(Protocol1214::PLAY_S2C_RESET_SCORE, $rm->getBuffer());
				continue;
			}
			$sc = new JavaBinaryStream();
			$sc->writeString($name);
			$sc->writeString($entry->objectiveName);
			$sc->writeVarInt($entry->score);
			$sc->writeBool(false);
			$sc->writeBool(false);
			$session->sendPacket(Protocol1214::PLAY_S2C_SCOREBOARD_SCORE, $sc->getBuffer());
		}
	}

	public static function writeItemSlot(JavaBinaryStream $stream, ?Item $item) : void{
		if($item === null || $item->isNull() || $item->getCount() <= 0){
			$stream->writeJavaSlot(0, 0);
			return;
		}
		$javaItemId = Mappings1214::itemToJavaId($item);
		if($javaItemId <= 0){
			$stream->writeJavaSlot(0, 0);
			return;
		}
		$potionId = null;
		if($item->getId() === Item::POTION || $item->getId() === Item::SPLASH_POTION){
			$potionId = Mappings1214::legacyMetaToJavaPotion($item->getDamage());
		}elseif($item->getId() === Item::ARROW && $item->getDamage() >= 6){
			$potionId = Mappings1214::legacyMetaToJavaPotion($item->getDamage() - 1);
		}
		$customName = $item->hasCustomName() ? $item->getCustomName() : null;
		$damage = ($item instanceof Durable && $item->getMaxDurability() > 0) ? $item->getDamage() : 0;
		$stream->writeJavaSlot($javaItemId, $item->getCount(), $damage, $customName, $potionId);
	}

	private static function damageEventToJavaType(EntityDamageEvent $cause) : int{
		return match($cause->getCause()){
			EntityDamageEvent::CAUSE_ENTITY_ATTACK => ($cause instanceof EntityDamageByEntityEvent && $cause->getDamager() instanceof Player) ? 34 : 28,
			EntityDamageEvent::CAUSE_PROJECTILE => ($cause instanceof EntityDamageByChildEntityEvent && $cause->getChild() instanceof Arrow) ? 0 : 43,
			EntityDamageEvent::CAUSE_FALL => 10,
			EntityDamageEvent::CAUSE_FIRE => 21,
			EntityDamageEvent::CAUSE_FIRE_TICK => 31,
			EntityDamageEvent::CAUSE_LAVA => 24,
			EntityDamageEvent::CAUSE_DROWNING => 6,
			EntityDamageEvent::CAUSE_STARVATION => 39,
			EntityDamageEvent::CAUSE_SUFFOCATION => 22,
			EntityDamageEvent::CAUSE_MAGIC => 27,
			EntityDamageEvent::CAUSE_CONTACT => 2,
			EntityDamageEvent::CAUSE_VOID => 32,
			EntityDamageEvent::CAUSE_SUICIDE => 19,
			EntityDamageEvent::CAUSE_BLOCK_EXPLOSION => 9,
			EntityDamageEvent::CAUSE_ENTITY_EXPLOSION => 35,
			default => 18
		};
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
		$session->sendPacket(Protocol1214::PLAY_S2C_SET_PASSENGERS, $out->getBuffer());
	}

	/**
	 * @param string[] $entries
	 */
	private static function sendTeamAddEntries(JavaSession $session, array $entries) : void{
		if(count($entries) === 0){
			return;
		}
		$out = new JavaBinaryStream();
		$out->writeString("axiom_nocollide");
		$out->writeByte(3);
		$out->writeVarInt(count($entries));
		foreach($entries as $entry){
			$out->writeString($entry);
		}
		$session->sendPacket(Protocol1214::PLAY_S2C_TEAMS, $out->getBuffer());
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

	private static function sendGameStateChange(JavaSession $session, int $reason, float $value) : void{
		$out = new JavaBinaryStream();
		$out->writeByte($reason);
		$out->writeFloat($value);
		$session->sendPacket(Protocol1214::PLAY_S2C_GAME_STATE_CHANGE, $out->getBuffer());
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
