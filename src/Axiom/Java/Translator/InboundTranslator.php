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
use pocketmine\entity\Vehicle;
use pocketmine\entity\vehicle\Boat;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\inventory\Inventory;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\AnimatePacket;
use pocketmine\Player;
use function fmod;
use function max;
use function min;
use function substr;

final class InboundTranslator{

	public static function handle(JavaSession $session, Player $player, int $packetId, JavaBinaryStream $stream) : void{
		switch($packetId){
			case Protocol1214::PLAY_C2S_POSITION:
				$x = $stream->readDouble();
				$y = $stream->readDouble();
				$z = $stream->readDouble();
				$flags = $stream->readByte();
				$session->traceClientMove("c2s_pos", $x, $y, $z, (float) $player->yaw, (float) $player->pitch, ($flags & 0x01) !== 0);
				self::handleMove($player, $x, $y, $z, (float) $player->yaw, (float) $player->pitch, ($flags & 0x01) !== 0);
				break;

			case Protocol1214::PLAY_C2S_POSITION_LOOK:
				$x = $stream->readDouble();
				$y = $stream->readDouble();
				$z = $stream->readDouble();
				$yaw = $stream->readFloat();
				$pitch = $stream->readFloat();
				$flags = $stream->readByte();
				$session->traceClientMove("c2s_pos_look", $x, $y, $z, $yaw, $pitch, ($flags & 0x01) !== 0);
				self::handleMove($player, $x, $y, $z, $yaw, $pitch, ($flags & 0x01) !== 0);
				break;

			case Protocol1214::PLAY_C2S_LOOK:
				$yaw = $stream->readFloat();
				$pitch = $stream->readFloat();
				$flags = $stream->readByte();
				if(!$player->spawned){
					$player->setRotation($yaw, $pitch);
				}else{
					self::handleMove($player, (float) $player->x, (float) $player->y, (float) $player->z, $yaw, $pitch, ($flags & 0x01) !== 0);
				}
				break;

			case Protocol1214::PLAY_C2S_FLYING:
				$flags = $stream->readByte();
				if(!$player->isSpectator()){
					$player->onGround = ($flags & 0x01) !== 0;
				}
				break;

			case Protocol1214::PLAY_C2S_ABILITIES:
				$flags = $stream->readByte();
				$flying = ($flags & 0x02) !== 0;
				$player->setFlying($player->getAllowFlight() && $flying);
				break;

			case Protocol1214::PLAY_C2S_ENTITY_ACTION:
				$stream->readVarInt();
				$action = $stream->readVarInt();
				$stream->readVarInt();
				if($action === 0){
					$player->setSneaking(true);
					if($player->isRiding()){
						$player->dismountEntity();
					}
				}elseif($action === 1){
					$player->setSneaking(false);
				}elseif($action === 2){
					$player->stopSleep();
				}elseif($action === 3){
					$player->setSprinting(true);
				}elseif($action === 4){
					$player->setSprinting(false);
				}
				break;

			case Protocol1214::PLAY_C2S_PLAYER_INPUT:
				$inputs = $stream->readByte();
				if($player->isAlive()){
					if(($inputs & 0x20) !== 0 && $player->isRiding()){
						$player->dismountEntity();
					}
					if(($inputs & 0x40) !== 0){
						$player->setSprinting(true);
					}
				}
				break;

			case Protocol1214::PLAY_C2S_VEHICLE_MOVE:
				$x = $stream->readDouble();
				$y = $stream->readDouble();
				$z = $stream->readDouble();
				$yaw = fmod($stream->readFloat(), 360.0);
				if($yaw < 0.0){
					$yaw += 360.0;
				}
				$pitch = $stream->readFloat();
				$stream->readBool();
				$riding = $player->getRidingEntity();
				if($riding instanceof Vehicle && $player->isAlive() && $player->spawned){
					$riding->setClientPositionAndRotation(new Vector3($x, $y, $z), $yaw, $pitch, 3, false);
				}
				break;

			case Protocol1214::PLAY_C2S_STEER_BOAT:
				$leftPaddle = $stream->readBool();
				$rightPaddle = $stream->readBool();
				$riding = $player->getRidingEntity();
				if($riding instanceof Boat && $player->isAlive()){
					$riding->setPaddleTimeLeft($leftPaddle ? 1.0 : 0.0);
					$riding->setPaddleTimeRight($rightPaddle ? 1.0 : 0.0);
				}
				break;

			case Protocol1214::PLAY_C2S_ARM_ANIMATION:
				$hand = $stream->readVarInt();
				if($hand === 0){
					$pk = new AnimatePacket();
					$pk->action = AnimatePacket::ACTION_SWING_ARM;
					$pk->entityRuntimeId = $player->getId();
					$player->getServer()->broadcastPacket($player->getViewers(), $pk);
				}
				break;

			case Protocol1214::PLAY_C2S_BLOCK_DIG:
				self::handleBlockDig($session, $player, $stream);
				break;

			case Protocol1214::PLAY_C2S_BLOCK_PLACE:
				self::handleBlockPlace($session, $player, $stream);
				break;

			case Protocol1214::PLAY_C2S_USE_ITEM:
				self::handleUseItem($session, $player, $stream);
				break;

			case Protocol1214::PLAY_C2S_USE_ENTITY:
				self::handleUseEntity($player, $stream);
				break;

			case Protocol1214::PLAY_C2S_HELD_ITEM_SLOT:
				$slot = $stream->readShort();
				if($slot >= 0 && $slot <= 8){
					$player->setUsingItem(false);
					$player->getInventory()->setHeldItemIndex($slot, false);
				}
				break;

			case Protocol1214::PLAY_C2S_SET_CREATIVE_SLOT:
				self::handleCreativeSlot($session, $player, $stream);
				break;

			case Protocol1214::PLAY_C2S_WINDOW_CLICK:
				self::handleWindowClick($session, $player, $stream);
				break;

			case Protocol1214::PLAY_C2S_CLOSE_WINDOW:
				$windowId = $stream->readVarInt();
				$session->forgetOpenWindow($windowId);
				$player->doCloseInventory(true);
				break;

			case Protocol1214::PLAY_C2S_PICK_ITEM_FROM_BLOCK:
				[$bx, $by, $bz] = $stream->readPosition();
				$stream->readBool();
				if($player->isCreative() && $player->isAlive()){
					$pos = new Vector3($bx, $by, $bz);
					if($player->distanceSquared($pos) <= 1024){
						$picked = $player->getLevelNonNull()->getBlock($pos)->getPickedItem();
						$sanitized = ItemFactory::sanitizeItemFor015($picked);
						if(!$sanitized->isNull()){
							$player->getInventory()->setItemInHand($sanitized);
						}elseif(!$picked->isNull()){
							self::sendDisallowedCreativeNotice($session);
						}
					}
				}
				break;

			case Protocol1214::PLAY_C2S_PICK_ITEM_FROM_ENTITY:
				$stream->readVarInt();
				$stream->readBool();
				break;

			case Protocol1214::PLAY_C2S_CLIENT_COMMAND:
				$action = $stream->readVarInt();
				if($action === 0 && !$player->isAlive()){
					$player->triggerJavaRespawn();
				}
				break;

			case Protocol1214::PLAY_C2S_CHAT_MESSAGE:
				$msg = $stream->readString(256);
				$player->chat($msg);
				break;

			case Protocol1214::PLAY_C2S_CHAT_COMMAND:
			case Protocol1214::PLAY_C2S_CHAT_COMMAND_SIGNED:
				$cmd = $stream->readString(32767);
				$player->chat("/" . $cmd);
				break;

			case Protocol1214::PLAY_C2S_CHUNK_BATCH_RECEIVED:
				$chunksPerTick = $stream->readFloat();
				$session->onChunkBatchAck($chunksPerTick);
				break;

			case Protocol1214::PLAY_C2S_PLAYER_LOADED:
				break;
		}
	}

	private static function handleMove(Player $player, float $x, float $y, float $z, float $yaw, float $pitch, bool $onGround) : void{
		$yaw = fmod($yaw, 360.0);
		if($yaw < 0.0){
			$yaw += 360.0;
		}
		// Bedrock Player::updateNextPosition subtracts baseOffset, whereas getOffsetPosition adds baseOffset plus 0.001.
		$baseOffset = $player->getOffsetPosition(new Vector3(0.0, 0.0, 0.0))->y - 0.001;
		$eyePos = new Vector3($x, $y + $baseOffset, $z);
		if(!$player->isSpectator()){
			$player->onGround = $onGround;
		}
		$player->updateNextPosition($eyePos, $yaw, $yaw, $pitch);
	}

	private static function handleBlockDig(JavaSession $session, Player $player, JavaBinaryStream $stream) : void{
		$status = $stream->readVarInt();
		[$bx, $by, $bz] = $stream->readPosition();
		$face = $stream->readByte();
		$sequence = $stream->readVarInt();

		$pos = new Vector3($bx, $by, $bz);

		if($status === 0){
			$item = $player->getInventory()->getItemInHand();
			$block = $player->getLevelNonNull()->getBlock($pos);
			$ev = new PlayerInteractEvent($player, $item, $block, null, $face, PlayerInteractEvent::LEFT_CLICK_BLOCK);
			$ev->call();
			$instantBreak = $block->getBreakTime($item) <= 0.0;
			if(!$ev->isCancelled() && ($player->isCreative() || $instantBreak)){
				$session->markBrokenBlock($bx, $by, $bz);
				if(!$player->removeBlock($pos)){
					self::resendBlockToPlayer($player, $pos);
				}
			}elseif($ev->isCancelled()){
				self::resendBlockToPlayer($player, $pos);
			}
			self::sendAckBlockChange($session, $sequence);
			return;
		}

		if($status === 1){
			self::sendAckBlockChange($session, $sequence);
			return;
		}

		if($status === 2){
			if(!$player->isCreative()){
				$session->markBrokenBlock($bx, $by, $bz);
				if(!$player->removeBlock($pos)){
					self::resendBlockToPlayer($player, $pos);
				}
			}
			self::sendAckBlockChange($session, $sequence);
			return;
		}

		if($status === 3 || $status === 4){
			$inv = $player->getInventory();
			$held = $inv->getItemInHand();
			if(!$held->isNull() && $player->isAlive()){
				if($status === 3){
					$inv->setItemInHand(ItemFactory::get(Item::AIR, 0, 0));
					$player->dropItem($held);
				}else{
					$dropOne = clone $held;
					$dropOne->setCount(1);
					$held->pop();
					$inv->setItemInHand($held);
					$player->dropItem($dropOne);
				}
			}
			return;
		}

		if($status === 5){
			$player->handleJavaReleaseItem();
			return;
		}

		if($status === 6){
			self::clearOffhand($session, $player);
			$player->getInventory()->sendHeldItem($player);
		}
	}

	private static function handleBlockPlace(JavaSession $session, Player $player, JavaBinaryStream $stream) : void{
		$hand = $stream->readVarInt();
		[$bx, $by, $bz] = $stream->readPosition();
		$face = $stream->readVarInt();
		$cx = $stream->readFloat();
		$cy = $stream->readFloat();
		$cz = $stream->readFloat();
		$stream->readBool();
		$stream->readBool();
		$sequence = $stream->readVarInt();

		$pos = new Vector3($bx, $by, $bz);
		$clickPos = new Vector3($cx, $cy, $cz);
		if($hand === 0 && $player->isAlive() && $player->spawned){
			$player->handleJavaUseBlock($pos, $face, $clickPos);
		}else{
			self::resendBlockToPlayer($player, $pos);
		}
		self::sendAckBlockChange($session, $sequence);
	}

	private static function handleUseItem(JavaSession $session, Player $player, JavaBinaryStream $stream) : void{
		$hand = $stream->readVarInt();
		$sequence = $stream->readVarInt();
		$yaw = $stream->readFloat();
		$pitch = $stream->readFloat();

		if($hand === 0 && $player->isAlive() && $player->spawned){
			$player->handleJavaUseItemInAir($yaw, $pitch);
		}
		self::sendAckBlockChange($session, $sequence);
	}

	private static function handleUseEntity(Player $player, JavaBinaryStream $stream) : void{
		$targetId = $stream->readVarInt();
		$type = $stream->readVarInt();
		$clickPos = new Vector3(0.0, 0.0, 0.0);
		if($type === 2){
			$clickPos = new Vector3($stream->readFloat(), $stream->readFloat(), $stream->readFloat());
		}
		$hand = 0;
		if($type === 0 || $type === 2){
			$hand = $stream->readVarInt();
		}
		$stream->readBool();

		$target = $player->getLevelNonNull()->getEntity($targetId);
		if($target === null || !$player->isAlive() || !$player->spawned){
			return;
		}
		if($type === 1){
			$player->attackEntity($target);
		}elseif(($type === 0 || $type === 2) && $hand === 0){
			$player->handleJavaInteractEntity($target, $clickPos);
		}
	}

	private static function handleCreativeSlot(JavaSession $session, Player $player, JavaBinaryStream $stream) : void{
		$slot = $stream->readShort();
		$decoded = $stream->readJavaSlot();
		if(!$player->isCreative()){
			return;
		}

		$item = $decoded["count"] > 0
			? Mappings1214::javaIdToItem($decoded["itemId"], min(64, $decoded["count"]), $decoded["damage"], $decoded["potionId"] ?? -1)
			: ItemFactory::get(Item::AIR, 0, 0);

		$rejected = $decoded["count"] > 0 && $item->isNull();

		if($slot === -1){
			if(!$item->isNull()){
				$player->dropItem($item);
			}elseif($rejected){
				self::clearJavaCursor($session);
				self::sendDisallowedCreativeNotice($session);
			}
			return;
		}

		if($slot === 45){
			self::clearOffhand($session, $player);
			self::clearJavaCursor($session);
			return;
		}

		$target = self::resolveJavaPlayerSlot($player, $slot);
		if($target !== null){
			[$inv, $invSlot] = $target;
			$inv->setItem($invSlot, $item, false);
		}

		// Echo back normalized slot and clear rejected cursor so disallowed post-0.15 items cannot persist on client.
		if($rejected){
			$out = new JavaBinaryStream();
			$out->writeVarInt(0);
			$out->writeVarInt($session->nextWindowStateId());
			$out->writeShort($slot);
			$out->writeJavaSlot(0, 0);
			$session->sendPacket(Protocol1214::PLAY_S2C_SET_SLOT, $out->getBuffer());
			self::clearJavaCursor($session);
			self::sendDisallowedCreativeNotice($session);
		}
	}

	private static function handleWindowClick(JavaSession $session, Player $player, JavaBinaryStream $stream) : void{
		$windowId = $stream->readVarInt();
		$stream->readVarInt();
		$slot = $stream->readShort();
		$button = $stream->readByte();
		$mode = $stream->readVarInt();
		$changedCount = $stream->readVarInt();
		for($i = 0; $i < $changedCount; $i++){
			$stream->readShort();
			$stream->readJavaSlot();
		}
		$carried = $stream->readJavaSlot();

		if(!$player->isAlive() || !$player->spawned){
			return;
		}

		if($carried["count"] > 0){
			$carriedItem = Mappings1214::javaIdToItem($carried["itemId"], 1, $carried["damage"], $carried["potionId"] ?? -1);
			if($carriedItem->isNull()){
				self::sendDisallowedCreativeNotice($session);
			}
		}

		$cursorInv = $player->getCursorInventory();
		$cursor = clone $cursorInv->getItem(0);

		if($slot === -999){
			if(!$cursor->isNull()){
				if($button === 0){
					$cursorInv->setItem(0, ItemFactory::get(Item::AIR, 0, 0), false);
					$player->dropItem($cursor);
				}elseif($button === 1){
					$one = clone $cursor;
					$one->setCount(1);
					$cursor->pop();
					$cursorInv->setItem(0, $cursor, false);
					$player->dropItem($one);
				}
			}
			self::resyncWindow($session, $player, $windowId);
			return;
		}

		if($windowId === 0 && $slot === 45){
			self::clearOffhand($session, $player);
			self::resyncWindow($session, $player, 0);
			return;
		}

		$resolved = self::resolveAnyWindowSlot($session, $player, $windowId, $slot);
		if($resolved === null){
			self::resyncWindow($session, $player, $windowId);
			return;
		}
		[$inv, $invSlot] = $resolved;
		$slotItem = clone $inv->getItem($invSlot);

		if($mode === 0){
			if($button === 0){
				if($cursor->isNull()){
					$inv->setItem($invSlot, ItemFactory::get(Item::AIR, 0, 0), false);
					$cursorInv->setItem(0, $slotItem, false);
				}elseif($slotItem->isNull()){
					$inv->setItem($invSlot, $cursor, false);
					$cursorInv->setItem(0, ItemFactory::get(Item::AIR, 0, 0), false);
				}elseif($cursor->equals($slotItem, true, true)){
					$space = max(0, $slotItem->getMaxStackSize() - $slotItem->getCount());
					$add = min($space, $cursor->getCount());
					if($add > 0){
						$slotItem->setCount($slotItem->getCount() + $add);
						$cursor->setCount($cursor->getCount() - $add);
						$inv->setItem($invSlot, $slotItem, false);
						$cursorInv->setItem(0, $cursor, false);
					}
				}else{
					$inv->setItem($invSlot, $cursor, false);
					$cursorInv->setItem(0, $slotItem, false);
				}
			}elseif($button === 1){
				if($cursor->isNull()){
					if(!$slotItem->isNull()){
						$take = (int) (($slotItem->getCount() + 1) / 2);
						$half = clone $slotItem;
						$half->setCount($take);
						$slotItem->setCount($slotItem->getCount() - $take);
						$inv->setItem($invSlot, $slotItem, false);
						$cursorInv->setItem(0, $half, false);
					}
				}elseif($slotItem->isNull() || $cursor->equals($slotItem, true, true)){
					$newCount = $slotItem->isNull() ? 1 : ($slotItem->getCount() + 1);
					if($newCount <= $cursor->getMaxStackSize()){
						$placed = clone $cursor;
						$placed->setCount($newCount);
						$cursor->pop();
						$inv->setItem($invSlot, $placed, false);
						$cursorInv->setItem(0, $cursor, false);
					}
				}else{
					$inv->setItem($invSlot, $cursor, false);
					$cursorInv->setItem(0, $slotItem, false);
				}
			}
		}elseif($mode === 2 && $button >= 0 && $button <= 8){
			$hotbarInv = $player->getInventory();
			$hotbarItem = clone $hotbarInv->getItem($button);
			$inv->setItem($invSlot, $hotbarItem, false);
			$hotbarInv->setItem($button, $slotItem, false);
		}elseif($mode === 4 && !$slotItem->isNull()){
			if($button === 1){
				$inv->setItem($invSlot, ItemFactory::get(Item::AIR, 0, 0), false);
				$player->dropItem($slotItem);
			}elseif($button === 0){
				$dropOne = clone $slotItem;
				$dropOne->setCount(1);
				$slotItem->pop();
				$inv->setItem($invSlot, $slotItem, false);
				$player->dropItem($dropOne);
			}
		}

		self::resyncWindow($session, $player, $windowId);
	}

	/**
	 * @return array{0: Inventory, 1: int}|null
	 */
	private static function resolveAnyWindowSlot(JavaSession $session, Player $player, int $windowId, int $slot) : ?array{
		if($windowId === 0){
			return self::resolveJavaPlayerSlot($player, $slot);
		}
		$info = $session->getOpenWindowInfo($windowId);
		$container = $player->getWindow($windowId);
		if($info === null || $container === null){
			return null;
		}
		$size = max(1, $info["size"]);
		if($slot >= 0 && $slot < $size){
			return [$container, $slot];
		}
		$playerOffset = $slot - $size;
		if($playerOffset >= 0 && $playerOffset < 27){
			return [$player->getInventory(), 9 + $playerOffset];
		}
		if($playerOffset >= 27 && $playerOffset < 36){
			return [$player->getInventory(), $playerOffset - 27];
		}
		return null;
	}

	/**
	 * @return array{0: Inventory, 1: int}|null
	 */
	private static function resolveJavaPlayerSlot(Player $player, int $slot) : ?array{
		if($slot >= 5 && $slot <= 8){
			return [$player->getArmorInventory(), $slot - 5];
		}
		if($slot >= 9 && $slot <= 35){
			return [$player->getInventory(), $slot];
		}
		if($slot >= 36 && $slot <= 44){
			return [$player->getInventory(), $slot - 36];
		}
		if($slot >= 1 && $slot <= 4){
			$grid = $player->getCraftingGrid();
			if($grid !== null){
				return [$grid, $slot - 1];
			}
		}
		return null;
	}

	private static function resyncWindow(JavaSession $session, Player $player, int $windowId) : void{
		if($windowId === 0){
			$player->getInventory()->sendContents($player);
			$player->getArmorInventory()->sendContents($player);
			self::clearOffhand($session, $player);
		}else{
			$win = $player->getWindow($windowId);
			if($win !== null){
				$win->sendContents($player);
			}
		}
		$cursorOut = new JavaBinaryStream();
		OutboundTranslator::writeItemSlot($cursorOut, $player->getCursorInventory()->getItem(0));
		$session->sendPacket(Protocol1214::PLAY_S2C_SET_CURSOR_ITEM, $cursorOut->getBuffer());
	}

	private static function clearOffhand(JavaSession $session, Player $player) : void{
		$offhand = $player->getOffHandInventory();
		if(!$offhand->getItem(0)->isNull()){
			$offhand->setItem(0, ItemFactory::get(Item::AIR, 0, 0), false);
		}
		$out = new JavaBinaryStream();
		$out->writeVarInt(0);
		$out->writeVarInt($session->nextWindowStateId());
		$out->writeShort(45);
		$out->writeJavaSlot(0, 0);
		$session->sendPacket(Protocol1214::PLAY_S2C_SET_SLOT, $out->getBuffer());
	}

	private static function clearJavaCursor(JavaSession $session) : void{
		$out = new JavaBinaryStream();
		$out->writeJavaSlot(0, 0);
		$session->sendPacket(Protocol1214::PLAY_S2C_SET_CURSOR_ITEM, $out->getBuffer());
	}

	private static function sendDisallowedCreativeNotice(JavaSession $session) : void{
		$out = new JavaBinaryStream();
		$out->writeTextComponentNbt("Item is not available in 0.15.10");
		$session->sendPacket(Protocol1214::PLAY_S2C_ACTION_BAR, $out->getBuffer());
	}

	private static function sendAckBlockChange(JavaSession $session, int $sequence) : void{
		$out = new JavaBinaryStream();
		$out->writeVarInt($sequence);
		$session->sendPacket(Protocol1214::PLAY_S2C_ACK_BLOCK_CHANGE, $out->getBuffer());
	}

	private static function resendBlockToPlayer(Player $player, Vector3 $pos) : void{
		$level = $player->getLevel();
		if($level !== null){
			$block = $level->getBlock($pos);
			$level->sendBlocks([$player], [$block, $block]);
		}
	}
}
