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
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\InventoryTransactionPacket;
use pocketmine\network\mcpe\protocol\types\NetworkInventoryAction;
use pocketmine\network\mcpe\protocol\types\GetTypeIdFromConstTrait;

class UseItemTransactionData extends TransactionData{
	use GetTypeIdFromConstTrait;

	public const ID = InventoryTransactionPacket::TYPE_USE_ITEM;

	public const ACTION_CLICK_BLOCK = 0;
	public const ACTION_CLICK_AIR = 1;
	public const ACTION_BREAK_BLOCK = 2;
	public const ACTION_USE_AS_ATTACK = 3;

	private $actionType;
	private $triggerType = null;
	private $blockPos;
	private $face;
	private $hotbarSlot;
	private $hand = null;
	private $itemInHand;
	private $playerPos;
	private $clickPos;
	private $blockRuntimeId = 0;
	private $clientInteractPrediction = null;
	private $clientCooldownState = 0;

	public function getActionType() : int{
		return $this->actionType;
	}

	public function getTriggerType() : ?TriggerType{
		return $this->triggerType;
	}

	public function getBlockPos() : Vector3{
		return $this->blockPos;
	}

	public function getFace() : int{
		return $this->face;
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

	public function getBlockRuntimeId() : int{
		return $this->blockRuntimeId;
	}

    public function getClientInteractPrediction() : ?PredictedResult{
		return $this->clientInteractPrediction;
    }

	public function getClientCooldownState() : int{
		return $this->clientCooldownState;
	}

	protected function decodeData(NetworkBinaryStream $stream) : void{
		// Bedrock 2225 encodes actionType as ZigZag signed VarInt instead of unsigned VarInt.
		$this->actionType = $stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225 ? $stream->getVarInt() : $stream->getUnsignedVarInt();
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_712){
			$this->triggerType = TriggerType::fromPacket($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225 ? $stream->getByte() : $stream->getUnsignedVarInt());
		}
		$x = $y = $z = 0;
		$stream->getBlockPosition($x, $y, $z);
		$this->blockPos = new Vector3($x, $y, $z);
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$this->face = $stream->getByte();
		}else{
			$this->face = $stream->getVarInt();
		}
		$this->hotbarSlot = $stream->getVarInt();
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$this->hand = HandSlot::fromPacket($stream->getByte());
		}
		$this->itemInHand = $stream->getSlot();
		$this->playerPos = $stream->getVector3();
		$this->clickPos = $stream->getVector3();
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_340){
			$this->blockRuntimeId = $stream->getUnsignedVarInt();
			if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_712){
				if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
					$this->clientInteractPrediction = PredictedResult::fromPacket($stream->getByte());
					$this->clientCooldownState = $stream->getByte();
				}else{
					$this->clientInteractPrediction = PredictedResult::fromPacket($stream->getUnsignedVarInt());
				}
			}
		}
	}

	protected function encodeData(NetworkBinaryStream $stream) : void{
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$stream->putVarInt($this->actionType);
		}else{
			$stream->putUnsignedVarInt($this->actionType);
		}
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_712){
			if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
				$stream->putByte($this->triggerType?->value ?? 0);
			}else{
				$stream->putUnsignedVarInt($this->triggerType?->value ?? 0);
			}
		}
		$stream->putBlockPosition($this->blockPos->x, $this->blockPos->y, $this->blockPos->z);
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$stream->putByte($this->face);
		}else{
			$stream->putVarInt($this->face);
		}
		$stream->putVarInt($this->hotbarSlot);
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			$stream->putByte($this->hand?->value ?? 0);
		}
		$stream->putSlot($this->itemInHand);
		$stream->putVector3($this->playerPos);
		$stream->putVector3($this->clickPos);
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_340){
			$stream->putUnsignedVarInt($this->blockRuntimeId);
			if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_712){
				if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
					$stream->putByte($this->clientInteractPrediction?->value ?? 0);
					$stream->putByte($this->clientCooldownState);
				}else{
					$stream->putUnsignedVarInt($this->clientInteractPrediction?->value ?? 0);
				}
			}
		}
	}

	public static function new(array $actions, int $actionType, TriggerType $triggerType, Vector3 $blockPos, int $face, int $hotbarSlot, Item $itemInHand, Vector3 $playerPos, Vector3 $clickPos, int $blockRuntimeId, PredictedResult $clientInteractPrediction) : self{
		$result = new self;
		$result->actions = $actions;
		$result->actionType = $actionType;
		$result->triggerType = $triggerType;
		$result->blockPos = $blockPos;
		$result->face = $face;
		$result->hotbarSlot = $hotbarSlot;
		$result->itemInHand = $itemInHand;
		$result->playerPos = $playerPos;
		$result->clickPos = $clickPos;
		$result->blockRuntimeId = $blockRuntimeId;
		$result->clientInteractPrediction = $clientInteractPrediction;
		return $result;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
