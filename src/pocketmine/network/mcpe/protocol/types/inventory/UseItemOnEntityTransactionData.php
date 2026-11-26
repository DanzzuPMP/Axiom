<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory;

use pocketmine\math\Vector3;
use pocketmine\item\Item;
use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\InventoryTransactionPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\NetworkInventoryAction;
use pocketmine\network\mcpe\protocol\types\GetTypeIdFromConstTrait;
use pocketmine\network\mcpe\protocol\types\inventory\HandSlot;

class UseItemOnEntityTransactionData extends TransactionData{
	use GetTypeIdFromConstTrait;

	public const ID = InventoryTransactionPacket::TYPE_USE_ITEM_ON_ENTITY;

	public const ACTION_INTERACT = 0;
	public const ACTION_ATTACK = 1;
	public const ACTION_ITEM_INTERACT = 2;

	private $entityRuntimeId;
	private $actionType;
	private $hotbarSlot;
	private $hand = null;
	private $itemInHand;
	private $playerPos;
	private $clickPos;

	public function getEntityRuntimeId() : int{
		return $this->entityRuntimeId;
	}

	public function getActionType() : int{
		return $this->actionType;
	}

	public function getHotbarSlot() : int{
		return $this->hotbarSlot;
	}

	public function getHand() : ?HandSlot{
		return $this->hand;
	}

	public function getItemInHand() : Item{
		return $this->itemInHand;
	}

	public function getPlayerPos() : Vector3{
		return $this->playerPos;
	}

	public function getClickPos() : Vector3{
		return $this->clickPos;
	}

	protected function decodeData(NetworkBinaryStream $stream) : void{
		$this->entityRuntimeId = $stream->getEntityRuntimeId();
		// Bedrock 2225 encodes actionType as ZigZag signed VarInt instead of unsigned VarInt.
		$this->actionType = $stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225 ? $stream->getVarInt() : $stream->getUnsignedVarInt();
		$this->hotbarSlot = $stream->getVarInt();
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$this->hand = HandSlot::fromPacket($stream->getByte());
		}
		$this->itemInHand = $stream->getSlot();
		$this->playerPos = $stream->getVector3();
		$this->clickPos = $stream->getVector3();
	}

	protected function encodeData(NetworkBinaryStream $stream) : void{
		$stream->putEntityRuntimeId($this->entityRuntimeId);
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$stream->putVarInt($this->actionType);
		}else{
			$stream->putUnsignedVarInt($this->actionType);
		}
		$stream->putVarInt($this->hotbarSlot);
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$stream->putByte($this->hand?->value ?? 0);
		}
		$stream->putSlot($this->itemInHand);
		$stream->putVector3($this->playerPos);
		$stream->putVector3($this->clickPos);
	}

	public static function new(array $actions, int $entityRuntimeId, int $actionType, int $hotbarSlot, Item $itemInHand, Vector3 $playerPos, Vector3 $clickPos) : self{
		$result = new self;
		$result->actions = $actions;
		$result->entityRuntimeId = $entityRuntimeId;
		$result->actionType = $actionType;
		$result->hotbarSlot = $hotbarSlot;
		$result->itemInHand = $itemInHand;
		$result->playerPos = $playerPos;
		$result->clickPos = $clickPos;
		return $result;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
