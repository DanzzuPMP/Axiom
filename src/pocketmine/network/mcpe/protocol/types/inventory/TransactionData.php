<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory;

use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\NetworkInventoryAction;
use pocketmine\utils\BinaryDataException;
use UnexpectedValueException;
use function count;

abstract class TransactionData{
	protected $hasItemStackIds;

	protected $actions = [];

	public function hasItemStackIds() : bool{
		return $this->hasItemStackIds;
	}

	final public function getActions() : array{
		return $this->actions;
	}

	abstract public function getTypeId() : int;

	final public function decode(NetworkBinaryStream $stream) : void{
        if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_393 && $stream->getProtocol() < ProtocolInfo::PROTOCOL_429){
            $this->hasItemStackIds = $stream->getBool();
        }
		$actionCount = $stream->getUnsignedVarInt();
		for($i = 0; $i < $actionCount; ++$i){
			$this->actions[] = (new NetworkInventoryAction())->read($stream, $this->hasItemStackIds ?? true);
		}
		$this->decodeData($stream);
	}

	abstract protected function decodeData(NetworkBinaryStream $stream) : void;

	final public function encode(NetworkBinaryStream $stream) : void{
		if($stream->getProtocol() >= ProtocolInfo::PROTOCOL_393 && $stream->getProtocol() < ProtocolInfo::PROTOCOL_429){
            $stream->putBool($this->hasItemStackIds);
		}
		$stream->putUnsignedVarInt(count($this->actions));
		foreach($this->actions as $action){
			$action->write($stream, $this->hasItemStackIds);
		}
		$this->encodeData($stream);
	}

	abstract protected function encodeData(NetworkBinaryStream $stream) : void;
}

/* Based on PocketMine-MP (LGPL-3.0) */
