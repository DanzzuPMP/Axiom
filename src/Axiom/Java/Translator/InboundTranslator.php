<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Translator;

use Axiom\Java\Network\JavaBinaryStream;
use Axiom\Java\Protocol\JavaProtocol;
use Axiom\Java\Registry\JavaMappings;
use Axiom\Java\Session\JavaSession;
use pocketmine\entity\Vehicle;
use pocketmine\entity\vehicle\Boat;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\server\DataPacketReceiveEvent;
use pocketmine\inventory\CraftingGrid;
use pocketmine\inventory\CraftingRecipe;
use pocketmine\inventory\Inventory;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\AnimatePacket;
use pocketmine\network\mcpe\protocol\PlayerActionPacket;
use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\Player;
use function count;
use function fmod;
use function intdiv;
use function max;
use function min;
use function substr;

final class InboundTranslator{

	public static function handle(JavaSession $session, Player $player, int $packetId, JavaBinaryStream $stream) : void{
		$protocol = $session->getProtocolVersion();
		$name = JavaProtocol::playC2sName($protocol, $packetId);
		if($name === null){
			return;
		}
		switch($name){
			case "move_player_pos":
				$x = $stream->readDouble();
				$y = $stream->readDouble();
				$z = $stream->readDouble();
				$flags = $stream->readByte();
				$session->traceClientMove("c2s_pos", $x, $y, $z, (float) $player->yaw, (float) $player->pitch, ($flags & 0x01) !== 0);
				self::handleMove($player, $x, $y, $z, (float) $player->yaw, (float) $player->pitch, ($flags & 0x01) !== 0);
				break;

			case "move_player_pos_rot":
				$x = $stream->readDouble();
				$y = $stream->readDouble();
				$z = $stream->readDouble();
				$yaw = $stream->readFloat();
				$pitch = $stream->readFloat();
				$flags = $stream->readByte();
				$session->traceClientMove("c2s_pos_look", $x, $y, $z, $yaw, $pitch, ($flags & 0x01) !== 0);
				self::handleMove($player, $x, $y, $z, $yaw, $pitch, ($flags & 0x01) !== 0);
				break;

			case "move_player_rot":
				$yaw = $stream->readFloat();
				$pitch = $stream->readFloat();
				$flags = $stream->readByte();
				if(!$player->spawned){
					$player->setRotation($yaw, $pitch);
				}else{
					self::handleMove($player, (float) $player->x, (float) $player->y, (float) $player->z, $yaw, $pitch, ($flags & 0x01) !== 0);
				}
				break;

			case "move_player_status_only":
				$flags = $stream->readByte();
				if(!$player->isSpectator()){
					$player->onGround = ($flags & 0x01) !== 0;
				}
				break;

			case "player_abilities":
				$flags = $stream->readByte();
				$flying = ($flags & 0x02) !== 0;
				$player->setFlying($player->getAllowFlight() && $flying);
				break;

			case "player_command":
				$stream->readVarInt();
				$action = $stream->readVarInt();
				$data = $stream->readVarInt();
				if($protocol >= JavaProtocol::PROTOCOL_26_1){
					// 26.x removed PRESS_SHIFT_KEY (0) / RELEASE_SHIFT_KEY (1), shifting remaining actions by -2.
					if($action === 0){
						$player->stopSleep();
					}elseif($action === 1){
						if(!$player->isUnderwater()){
							$player->setSprinting(true);
						}else{
							$player->setSprinting(false);
							$player->sendData([$player]);
						}
					}elseif($action === 2){
						$player->setSprinting(false);
					}elseif($action === 3 && $player->isRiding()){
						$riding = $player->getRidingEntity();
						if($riding instanceof \pocketmine\entity\passive\AbstractHorse && $riding->isSaddled()){
							$riding->triggerRiderJump($data);
						}
					}elseif($action === 5 && $player->isRiding()){
						$riding = $player->getRidingEntity();
						if($riding instanceof \pocketmine\entity\passive\AbstractHorse && $riding->isTamed() && $riding instanceof \pocketmine\inventory\InventoryHolder){
							$player->setCurrentWindowType(WindowTypes::HORSE);
							$player->addWindow($riding->getInventory());
						}
					}
				}else{
					if($action === 0){
						$player->setSneaking(true);
						if($player->isRiding()){
							$player->dismountEntity();
						}
						self::dispatchLegacyDismountAction($player);
					}elseif($action === 1){
						$player->setSneaking(false);
					}elseif($action === 2){
						$player->stopSleep();
					}elseif($action === 3){
						if(!$player->isUnderwater()){
							$player->setSprinting(true);
						}else{
							$player->setSprinting(false);
							$player->sendData([$player]);
						}
					}elseif($action === 4){
						$player->setSprinting(false);
					}elseif($action === 5 && $player->isRiding()){
						$riding = $player->getRidingEntity();
						if($riding instanceof \pocketmine\entity\passive\AbstractHorse && $riding->isSaddled()){
							$riding->triggerRiderJump($data);
						}
					}elseif($action === 7 && $player->isRiding()){
						$riding = $player->getRidingEntity();
						if($riding instanceof \pocketmine\entity\passive\AbstractHorse && $riding->isTamed() && $riding instanceof \pocketmine\inventory\InventoryHolder){
							$player->setCurrentWindowType(WindowTypes::HORSE);
							$player->addWindow($riding->getInventory());
						}
					}
				}
				break;

			case "player_input":
				$inputs = $stream->readByte();
				$fwd = (($inputs & 0x01) !== 0 ? 1.0 : 0.0) - (($inputs & 0x02) !== 0 ? 1.0 : 0.0);
				$str = (($inputs & 0x04) !== 0 ? 1.0 : 0.0) - (($inputs & 0x08) !== 0 ? 1.0 : 0.0);
				$jumping = ($inputs & 0x10) !== 0;
				$sneaking = ($inputs & 0x20) !== 0;
				$wasSneaking = $player->isSneaking();
				$player->setMoveForward($fwd);
				$player->setMoveStrafing($str);
				if($protocol >= JavaProtocol::PROTOCOL_26_1){
					$player->setSneaking($sneaking);
				}
				if($player->isAlive()){
					if($sneaking && $player->isRiding()){
						$player->dismountEntity();
					}
					if($sneaking && !$wasSneaking){
						self::dispatchLegacyDismountAction($player);
					}
					if(($inputs & 0x40) !== 0){
						if(!$player->isUnderwater()){
							$player->setSprinting(true);
						}else{
							$player->setSprinting(false);
							$player->sendData([$player]);
						}
					}
				}
				break;

			case "move_vehicle":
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
				if(($riding instanceof Vehicle || $riding instanceof \pocketmine\entity\passive\AbstractHorse) && $player->isAlive() && $player->spawned){
					$riding->setClientPositionAndRotation(new Vector3($x, $y, $z), $yaw, $pitch, 3, false);
				}
				break;

			case "paddle_boat":
				$leftPaddle = $stream->readBool();
				$rightPaddle = $stream->readBool();
				$riding = $player->getRidingEntity();
				if($riding instanceof Boat && $player->isAlive()){
					$riding->setPaddleTimeLeft($leftPaddle ? 1.0 : 0.0);
					$riding->setPaddleTimeRight($rightPaddle ? 1.0 : 0.0);
				}
				break;

			case "swing":
				$hand = $stream->readVarInt();
				if($hand === 0){
					$pk = new AnimatePacket();
					$pk->action = AnimatePacket::ACTION_SWING_ARM;
					$pk->entityRuntimeId = $player->getId();
					$player->getServer()->broadcastPacket($player->getViewers(), $pk);
				}
				break;

			case "punch":
				$pk = new AnimatePacket();
				$pk->action = AnimatePacket::ACTION_SWING_ARM;
				$pk->entityRuntimeId = $player->getId();
				$player->getServer()->broadcastPacket($player->getViewers(), $pk);
				break;

			case "player_action":
				self::handleBlockDig($session, $player, $stream);
				break;

			case "use_item_on":
				self::handleBlockPlace($session, $player, $stream);
				break;

			case "use_item":
				self::handleUseItem($session, $player, $stream);
				break;

			case "use_entity":
				self::handleUseEntity($player, $stream);
				break;

			case "attack":
				self::handleAttackEntity($player, $stream);
				break;

			case "interact":
				self::handleInteractEntity($player, $stream);
				break;

			case "set_carried_item":
				$slot = $stream->readShort();
				if($slot >= 0 && $slot <= 8){
					$player->setUsingItem(false);
					$inv = $player->getInventory();
					$held = $inv->getItem($slot);
					if(!$held->isNull() && !ItemFactory::isAllowedItemIn015($held)){
						$inv->setItem($slot, ItemFactory::get(Item::AIR, 0, 0), false);
						$inv->sendSlot($slot, $player);
						self::sendDisallowedCreativeNotice($session);
					}
					$inv->setHeldItemIndex($slot, false);
				}
				break;

			case "set_creative_mode_slot":
				self::handleCreativeSlot($session, $player, $stream);
				break;

			case "container_click":
				self::handleWindowClick($session, $player, $stream);
				break;

			case "container_close":
				$windowId = $stream->readVarInt();
				$session->forgetOpenWindow($windowId);
				$player->doCloseInventory(true);
				if($windowId !== 0){
					$openWin = $player->getWindow($windowId);
					if($openWin !== null){
						$player->removeWindow($openWin);
					}
				}
				break;

			case "pick_item_from_block":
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

			case "pick_item_from_entity":
				$stream->readVarInt();
				$stream->readBool();
				break;

			case "client_command":
				$action = $stream->readVarInt();
				if($action === 0 && !$player->isAlive()){
					$player->triggerJavaRespawn();
				}
				break;

			case "chat":
				$msg = $stream->readString(256);
				$player->chat($msg);
				break;

			case "chat_command":
			case "chat_command_signed":
				$cmd = $stream->readString(32767);
				$player->chat("/" . $cmd);
				break;

			case "chunk_batch_received":
				$chunksPerTick = $stream->readFloat();
				$session->onChunkBatchAck($chunksPerTick);
				break;

			case "player_loaded":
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
		$protocol = $session->getProtocolVersion();
		$status = $stream->readVarInt();
		[$bx, $by, $bz] = $stream->readPosition();
		$face = $stream->readByte();
		$sequence = $stream->readVarInt();

		if($protocol >= JavaProtocol::PROTOCOL_26_3){
			// 26.3 inserted CHANGE_DESTROY_DIRECTION (1) and appended STAB (8).
			if($status === 1){
				self::sendAckBlockChange($session, $sequence);
				return;
			}
			if($status === 8){
				return;
			}
			if($status >= 2){
				$status--;
			}
		}

		$pos = new Vector3($bx, $by, $bz);

		if($status === 0){
			\Axiom\Security\AntiCheatManager::recordStartBreak($player, $pos);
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
		if($target === null || $target->isClosed() || !$target->isAlive() || !$player->isAlive() || !$player->spawned){
			return;
		}
		if($type === 1){
			$player->attackEntity($target);
		}elseif(($type === 0 || $type === 2) && $hand === 0){
			$player->handleJavaInteractEntity($target, $clickPos);
		}
	}

	private static function handleAttackEntity(Player $player, JavaBinaryStream $stream) : void{
		$targetId = $stream->readVarInt();
		$target = $player->getLevelNonNull()->getEntity($targetId);
		if($target !== null && !$target->isClosed() && $target->isAlive() && $player->isAlive() && $player->spawned){
			$player->attackEntity($target);
		}
	}

	private static function handleInteractEntity(Player $player, JavaBinaryStream $stream) : void{
		$targetId = $stream->readVarInt();
		$hand = $stream->readVarInt();
		$stream->skipLpVec3();
		$stream->readBool();

		$target = $player->getLevelNonNull()->getEntity($targetId);
		if($target !== null && !$target->isClosed() && $target->isAlive() && $hand === 0 && $player->isAlive() && $player->spawned){
			$player->handleJavaInteractEntity($target, new Vector3(0.0, 0.0, 0.0));
		}
	}

	private static function handleCreativeSlot(JavaSession $session, Player $player, JavaBinaryStream $stream) : void{
		$protocol = $session->getProtocolVersion();
		$slot = $stream->readShort();
		$decoded = $stream->readJavaSlotForProtocol($protocol);
		if(!$player->isCreative()){
			return;
		}

		$item = $decoded["count"] > 0
			? JavaMappings::javaIdToItem($protocol, $decoded["itemId"], min(64, $decoded["count"]), $decoded["damage"], $decoded["potionId"] ?? -1)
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
			$out->writeJavaSlotForProtocol($protocol, 0, 0);
			$session->sendPlayPacket("container_set_slot", $out->getBuffer());
			self::clearJavaCursor($session);
			$player->getInventory()->sendContents($player);
			self::sendDisallowedCreativeNotice($session);
		}
	}

	private static function handleWindowClick(JavaSession $session, Player $player, JavaBinaryStream $stream) : void{
		$protocol = $session->getProtocolVersion();
		$useHashed = $protocol >= JavaProtocol::PROTOCOL_26_1;
		$windowId = $stream->readVarInt();
		$stream->readVarInt();
		$slot = $stream->readShort();
		$button = $stream->readByte();
		$mode = $stream->readVarInt();
		$changedCount = $stream->readVarInt();
		for($i = 0; $i < $changedCount; $i++){
			$stream->readShort();
			if($useHashed){
				$stream->readHashedSlot();
			}else{
				$stream->readJavaSlot();
			}
		}
		$carried = $useHashed ? $stream->readHashedSlot() : $stream->readJavaSlot();

		if(!$player->isAlive() || !$player->spawned){
			return;
		}

		if($carried["count"] > 0){
			$carriedItem = JavaMappings::javaIdToItem($protocol, $carried["itemId"], 1, $carried["damage"], $carried["potionId"] ?? -1);
			if($carriedItem->isNull()){
				self::clearJavaCursor($session);
				self::resyncWindow($session, $player, $windowId);
				self::sendDisallowedCreativeNotice($session);
				return;
			}
		}

		$cursorInv = $player->getCursorInventory();
		$cursor = clone $cursorInv->getItem(0);

		if($mode === 5){
			$stage = $button & 0x03;
			$dragType = ($button >> 2) & 0x03;
			if($stage === 0){
				$session->startWindowDrag($windowId, $dragType);
				return;
			}
			if($stage === 1){
				if($slot > 0 || ($windowId > 0 && ($session->getOpenWindowInfo($windowId)["type"] ?? -1) !== WindowTypes::WORKBENCH && $slot === 0)){
					$session->addWindowDragSlot($windowId, $slot);
				}
				return;
			}
			if($stage === 2){
				$drag = $session->finishWindowDrag($windowId);
				if($drag !== null && !$cursor->isNull() && count($drag["slots"]) > 0){
					$targets = [];
					foreach($drag["slots"] as $dragSlot){
						$resolved = self::resolveAnyWindowSlot($session, $player, $windowId, $dragSlot);
						if($resolved === null){
							continue;
						}
						[$dInv, $dSlot] = $resolved;
						$existing = $dInv->getItem($dSlot);
						if($existing->isNull() || $existing->equals($cursor, true, true)){
							$targets[] = [$dInv, $dSlot, clone $existing];
						}
					}
					$n = count($targets);
					if($n > 0){
						if($drag["type"] === 0 && $cursor->getCount() >= $n){
							$perSlot = intdiv($cursor->getCount(), $n);
							foreach($targets as [$dInv, $dSlot, $existing]){
								$current = $existing->isNull() ? 0 : $existing->getCount();
								$maxStack = $cursor->getMaxStackSize();
								$add = min($perSlot, max(0, $maxStack - $current));
								if($add > 0){
									$placed = clone $cursor;
									$placed->setCount($current + $add);
									$dInv->setItem($dSlot, $placed, false);
									$cursor->setCount($cursor->getCount() - $add);
								}
							}
						}elseif($drag["type"] === 1){
							foreach($targets as [$dInv, $dSlot, $existing]){
								if($cursor->getCount() <= 0){
									break;
								}
								$current = $existing->isNull() ? 0 : $existing->getCount();
								if($current < $cursor->getMaxStackSize()){
									$placed = clone $cursor;
									$placed->setCount($current + 1);
									$dInv->setItem($dSlot, $placed, false);
									$cursor->pop();
								}
							}
						}elseif($drag["type"] === 2 && $player->isCreative()){
							foreach($targets as [$dInv, $dSlot, $existing]){
								if($existing->isNull()){
									$placed = clone $cursor;
									$placed->setCount($cursor->getMaxStackSize());
									$dInv->setItem($dSlot, $placed, false);
								}
							}
						}
						$cursorInv->setItem(0, $cursor->getCount() > 0 ? $cursor : ItemFactory::get(Item::AIR, 0, 0), false);
					}
				}
				self::resyncWindow($session, $player, $windowId);
				return;
			}
			self::resyncWindow($session, $player, $windowId);
			return;
		}

		if($mode === 6 && !$cursor->isNull()){
			$space = max(0, $cursor->getMaxStackSize() - $cursor->getCount());
			if($space > 0){
				$startSlot = ($windowId === 0 || ($session->getOpenWindowInfo($windowId)["type"] ?? -1) === WindowTypes::WORKBENCH) ? 1 : 0;
				for($s = $startSlot; $s <= 45 && $space > 0; $s++){
					$resolved = self::resolveAnyWindowSlot($session, $player, $windowId, $s);
					if($resolved === null){
						continue;
					}
					[$sInv, $sIdx] = $resolved;
					$sItem = $sInv->getItem($sIdx);
					if(!$sItem->isNull() && $sItem->equals($cursor, true, true)){
						$take = min($space, $sItem->getCount());
						if($take > 0){
							$cursor->setCount($cursor->getCount() + $take);
							$space -= $take;
							$left = clone $sItem;
							$left->setCount($sItem->getCount() - $take);
							$sInv->setItem($sIdx, $left->getCount() > 0 ? $left : ItemFactory::get(Item::AIR, 0, 0), false);
						}
					}
				}
				$cursorInv->setItem(0, $cursor, false);
			}
			self::resyncWindow($session, $player, $windowId);
			return;
		}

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

		$winInfo = $windowId === 0 ? null : $session->getOpenWindowInfo($windowId);
		if($slot === 0 && ($windowId === 0 || ($winInfo !== null && $winInfo["type"] === WindowTypes::WORKBENCH))){
			self::handleCraftOutputClick($session, $player, $windowId, $mode, $button);
			return;
		}

		$resolved = self::resolveAnyWindowSlot($session, $player, $windowId, $slot);
		if($resolved === null){
			self::resyncWindow($session, $player, $windowId);
			return;
		}
		[$inv, $invSlot] = $resolved;
		$slotItem = clone $inv->getItem($invSlot);

		if($mode === 1){
			if(!$slotItem->isNull()){
				self::handleShiftClickTransfer($session, $player, $windowId, $slot, $inv, $invSlot, $slotItem);
			}
			self::resyncWindow($session, $player, $windowId);
			return;
		}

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

	private static function handleCraftOutputClick(JavaSession $session, Player $player, int $windowId, int $mode, int $button) : void{
		$grid = $player->getCraftingGrid();
		if($grid === null){
			self::resyncWindow($session, $player, $windowId);
			return;
		}
		$craftingManager = $player->getServer()->getCraftingManager();
		$proto = $player->getCraftingProtocol();
		$recipe = $craftingManager->matchGridRecipe($grid, $proto);
		if($recipe === null){
			self::resyncWindow($session, $player, $windowId);
			return;
		}

		$results = $recipe->getResultsFor($grid);
		$primary = isset($results[0]) ? clone $results[0] : null;
		if($primary === null || $primary->isNull() || !ItemFactory::isAllowedItemIn015($primary)){
			self::resyncWindow($session, $player, $windowId);
			return;
		}

		$cursorInv = $player->getCursorInventory();
		$cursor = clone $cursorInv->getItem(0);

		if($mode === 0){
			if($cursor->isNull()){
				if(self::consumeRecipeOnce($grid, $recipe)){
					$cursorInv->setItem(0, $primary, false);
				}
			}elseif($cursor->equals($primary, true, true) && ($cursor->getCount() + $primary->getCount()) <= $cursor->getMaxStackSize()){
				if(self::consumeRecipeOnce($grid, $recipe)){
					$cursor->setCount($cursor->getCount() + $primary->getCount());
					$cursorInv->setItem(0, $cursor, false);
				}
			}
		}elseif($mode === 1){
			$inv = $player->getInventory();
			for($iter = 0; $iter < 64; $iter++){
				$currentRecipe = $craftingManager->matchGridRecipe($grid, $proto);
				if($currentRecipe === null){
					break;
				}
				$curResults = $currentRecipe->getResultsFor($grid);
				$curPrimary = isset($curResults[0]) ? clone $curResults[0] : null;
				if($curPrimary === null || $curPrimary->isNull() || !ItemFactory::isAllowedItemIn015($curPrimary)){
					break;
				}
				if(!$curPrimary->equals($primary, true, true)){
					break;
				}
				if(!$inv->canAddItem($curPrimary)){
					break;
				}
				if(!self::consumeRecipeOnce($grid, $currentRecipe)){
					break;
				}
				$inv->addItem($curPrimary);
			}
		}elseif($mode === 2 && $button >= 0 && $button <= 8){
			$inv = $player->getInventory();
			$hotbarItem = clone $inv->getItem($button);
			if($hotbarItem->isNull()){
				if(self::consumeRecipeOnce($grid, $recipe)){
					$inv->setItem($button, $primary, false);
				}
			}elseif($hotbarItem->equals($primary, true, true) && ($hotbarItem->getCount() + $primary->getCount()) <= $hotbarItem->getMaxStackSize()){
				if(self::consumeRecipeOnce($grid, $recipe)){
					$hotbarItem->setCount($hotbarItem->getCount() + $primary->getCount());
					$inv->setItem($button, $hotbarItem, false);
				}
			}
		}elseif($mode === 4){
			if(self::consumeRecipeOnce($grid, $recipe)){
				$player->dropItem($primary);
			}
		}

		self::resyncWindow($session, $player, $windowId);
	}

	private static function consumeRecipeOnce(CraftingGrid $grid, CraftingRecipe $recipe) : bool{
		$needed = $recipe->getIngredientList();
		$toConsume = [];
		$remainingSlots = [];
		for($i = 0; $i < $grid->getSize(); $i++){
			$item = $grid->getItem($i);
			if(!$item->isNull()){
				$remainingSlots[$i] = clone $item;
			}
		}

		foreach($needed as $req){
			if($req->isNull()){
				continue;
			}
			$matched = false;
			foreach($remainingSlots as $slotIdx => $have){
				if($have->equals($req, !$req->hasAnyDamageValue(), $req->hasCompoundTag()) && $have->getCount() >= $req->getCount()){
					$toConsume[$slotIdx] = ($toConsume[$slotIdx] ?? 0) + $req->getCount();
					$have->setCount($have->getCount() - $req->getCount());
					if($have->getCount() <= 0){
						unset($remainingSlots[$slotIdx]);
					}else{
						$remainingSlots[$slotIdx] = $have;
					}
					$matched = true;
					break;
				}
			}
			if(!$matched){
				return false;
			}
		}

		foreach($toConsume as $slotIdx => $amount){
			$item = clone $grid->getItem($slotIdx);
			$newCount = $item->getCount() - $amount;
			if($newCount <= 0){
				$grid->setItem($slotIdx, ItemFactory::get(Item::AIR, 0, 0), false);
			}else{
				$item->setCount($newCount);
				$grid->setItem($slotIdx, $item, false);
			}
		}
		return true;
	}

	private static function handleShiftClickTransfer(JavaSession $session, Player $player, int $windowId, int $javaSlot, Inventory $sourceInv, int $sourceSlot, Item $item) : void{
		$playerInv = $player->getInventory();
		$moving = clone $item;
		$leftover = clone $item;

		if($windowId === 0){
			if($javaSlot >= 1 && $javaSlot <= 8){
				$targetRanges = [[9, 35], [0, 8]];
				$leftover = self::moveItemIntoRanges($moving, $playerInv, $targetRanges);
			}elseif($javaSlot >= 9 && $javaSlot <= 35){
				$leftover = self::moveItemIntoRanges($moving, $playerInv, [[0, 8]]);
			}elseif($javaSlot >= 36 && $javaSlot <= 44){
				$leftover = self::moveItemIntoRanges($moving, $playerInv, [[9, 35]]);
			}
		}else{
			$info = $session->getOpenWindowInfo($windowId);
			if($info === null){
				return;
			}
			if($info["type"] === WindowTypes::WORKBENCH){
				if($javaSlot >= 1 && $javaSlot <= 9){
					$leftover = self::moveItemIntoRanges($moving, $playerInv, [[9, 35], [0, 8]]);
				}elseif($javaSlot >= 10 && $javaSlot <= 36){
					$leftover = self::moveItemIntoRanges($moving, $playerInv, [[0, 8]]);
				}elseif($javaSlot >= 37 && $javaSlot <= 45){
					$leftover = self::moveItemIntoRanges($moving, $playerInv, [[9, 35]]);
				}
			}else{
				$container = $player->getWindow($windowId);
				if($container === null){
					return;
				}
				$size = max(1, $info["size"]);
				if($javaSlot < $size){
					$leftover = self::moveItemIntoRanges($moving, $playerInv, [[0, 8], [9, 35]]);
				}else{
					$leftover = self::moveItemIntoRanges($moving, $container, [[0, $size - 1]]);
				}
			}
		}

		if($leftover->getCount() !== $item->getCount()){
			$sourceInv->setItem($sourceSlot, $leftover->getCount() > 0 ? $leftover : ItemFactory::get(Item::AIR, 0, 0), false);
		}
	}

	/**
	 * @param array<int, array{0: int, 1: int}> $ranges
	 */
	private static function moveItemIntoRanges(Item $item, Inventory $destInv, array $ranges) : Item{
		$remaining = clone $item;
		// First pass: merge into existing matching stacks
		foreach($ranges as [$start, $end]){
			for($s = $start; $s <= $end; $s++){
				$existing = $destInv->getItem($s);
				if(!$existing->isNull() && $existing->equals($remaining, true, true)){
					$space = max(0, $existing->getMaxStackSize() - $existing->getCount());
					if($space > 0){
						$add = min($space, $remaining->getCount());
						$updated = clone $existing;
						$updated->setCount($existing->getCount() + $add);
						$destInv->setItem($s, $updated, false);
						$remaining->setCount($remaining->getCount() - $add);
						if($remaining->getCount() <= 0){
							return ItemFactory::get(Item::AIR, 0, 0);
						}
					}
				}
			}
		}
		// Second pass: fill empty slots
		foreach($ranges as [$start, $end]){
			for($s = $start; $s <= $end; $s++){
				if($destInv->getItem($s)->isNull()){
					$destInv->setItem($s, clone $remaining, false);
					return ItemFactory::get(Item::AIR, 0, 0);
				}
			}
		}
		return $remaining;
	}

	/**
	 * @return array{0: Inventory, 1: int}|null
	 */
	private static function resolveAnyWindowSlot(JavaSession $session, Player $player, int $windowId, int $slot) : ?array{
		if($windowId === 0){
			return self::resolveJavaPlayerSlot($player, $slot);
		}
		$info = $session->getOpenWindowInfo($windowId);
		if($info === null){
			return null;
		}
		if($info["type"] === WindowTypes::WORKBENCH){
			if($slot >= 1 && $slot <= 9){
				$grid = $player->getCraftingGrid();
				if($grid !== null && ($slot - 1) < $grid->getSize()){
					return [$grid, $slot - 1];
				}
				return null;
			}
			if($slot >= 10 && $slot <= 36){
				return [$player->getInventory(), $slot - 1];
			}
			if($slot >= 37 && $slot <= 45){
				return [$player->getInventory(), $slot - 37];
			}
			return null;
		}
		$container = $player->getWindow($windowId);
		if($container === null){
			return null;
		}
		if($container instanceof \pocketmine\inventory\ContainerInventory && !$container->isAccessibleBy($player)){
			$player->removeWindow($container, true);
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
			$info = $session->getOpenWindowInfo($windowId);
			if($info !== null && $info["type"] === WindowTypes::WORKBENCH){
				OutboundTranslator::sendWorkbenchWindow($session, $player, $windowId);
				$player->getInventory()->sendContents($player);
			}else{
				$win = $player->getWindow($windowId);
				if($win !== null){
					$win->sendContents($player);
				}
			}
		}
		$cursorOut = new JavaBinaryStream();
		OutboundTranslator::writeItemSlot($cursorOut, $player->getCursorInventory()->getItem(0), $session->getProtocolVersion());
		$session->sendPlayPacket("set_cursor_item", $cursorOut->getBuffer());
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
		$out->writeJavaSlotForProtocol($session->getProtocolVersion(), 0, 0);
		$session->sendPlayPacket("container_set_slot", $out->getBuffer());
	}

	private static function clearJavaCursor(JavaSession $session) : void{
		$out = new JavaBinaryStream();
		$out->writeJavaSlotForProtocol($session->getProtocolVersion(), 0, 0);
		$session->sendPlayPacket("set_cursor_item", $out->getBuffer());
	}

	private static function sendDisallowedCreativeNotice(JavaSession $session) : void{
		$out = new JavaBinaryStream();
		$out->writeTextComponentNbt("Item is not available in 0.15.10");
		$session->sendPlayPacket("set_action_bar_text", $out->getBuffer());
	}

	private static function sendAckBlockChange(JavaSession $session, int $sequence) : void{
		$out = new JavaBinaryStream();
		$out->writeVarInt($sequence);
		$session->sendPlayPacket("block_changed_ack", $out->getBuffer());
	}

	private static function resendBlockToPlayer(Player $player, Vector3 $pos) : void{
		$level = $player->getLevel();
		if($level !== null){
			$block = $level->getBlock($pos);
			$level->sendBlocks([$player], [$block, $block]);
		}
	}

	private static function dispatchLegacyDismountAction(Player $player) : void{
		$pk = new PlayerActionPacket();
		$pk->entityRuntimeId = $player->getId();
		$pk->action = PlayerActionPacket::ACTION_JUMP;
		(new DataPacketReceiveEvent($player, $pk))->call();
	}
}
