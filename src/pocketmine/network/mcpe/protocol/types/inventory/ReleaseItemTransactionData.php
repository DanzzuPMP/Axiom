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

class ReleaseItemTransactionData extends TransactionData{
	use GetTypeIdFromConstTrait;

	public const ID = InventoryTransactionPacket::TYPE_RELEASE_ITEM;

	public const ACTION_RELEASE = 0; 
	public const ACTION_CONSUME = 1; 

	private $actionType;
	private $hotbarSlot;
	private $itemInHand;
	private $headPos;
	private $hand = null;

	public function getActionType() : int{
		return $this->actionType;
	}

	public function getHotbarSlot() : int{
		return $this->hotbarSlot;
	}

	public function getItemInHand() : Item{
		return $this->itemInHand;
	}

	public function getHeadPos() : Vector3{
		return $this->headPos;
	}

	public function getHand() : ?HandSlot{
		return $this->hand;
	}

	protected function decodeData(NetworkBinaryStream $stream) : void{
		// Bedrock 2225 encodes actionType as ZigZag signed VarInt instead of unsigned VarInt.
		$this->actionType = $stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225 ? $stream->getVarInt() : $stream->getUnsignedVarInt();
		$this->hotbarSlot = $stream->getVarInt();
		$this->itemInHand = $stream->getSlot();
		$this->headPos = $stream->getVector3();
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$this->hand = HandSlot::fromPacket($stream->getByte());
		}
	}

	protected function encodeData(NetworkBinaryStream $stream) : void{
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$stream->putVarInt($this->actionType);
		}else{
			$stream->putUnsignedVarInt($this->actionType);
		}
		$stream->putVarInt($this->hotbarSlot);
		$stream->putSlot($this->itemInHand);
		$stream->putVector3($this->headPos);
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$stream->putByte($this->hand?->value ?? 0);
		}
	}

	public static function new(array $actions, int $actionType, int $hotbarSlot, Item $itemInHand, Vector3 $headPos) : self{
		$result = new self;
		$result->actions = $actions;
		$result->actionType = $actionType;
		$result->hotbarSlot = $hotbarSlot;
		$result->itemInHand = $itemInHand;
		$result->headPos = $headPos;

		return $result;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
