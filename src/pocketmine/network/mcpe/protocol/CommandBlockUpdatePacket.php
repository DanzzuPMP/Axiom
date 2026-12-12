<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use function pack;
use function unpack;

class CommandBlockUpdatePacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::COMMAND_BLOCK_UPDATE_PACKET;

	public $isBlock;

	public $x;
	public $y;
	public $z;
	public $commandBlockMode;
	public $isRedstoneMode;
	public $isConditional;

	public $minecartEid;

	public $command;
	public $lastOutput;
	public $name;
	public $filteredName;
	public $shouldTrackOutput;
	public $tickDelay;
	public $executeOnFirstTick;

	protected function decodePayload(){
		$this->isBlock = $this->getBool();

		if($this->isBlock){
			$this->getBlockPosition($this->x, $this->y, $this->z);
			$this->commandBlockMode = $this->getUnsignedVarInt();
			$this->isRedstoneMode = $this->getBool();
			$this->isConditional = $this->getBool();
		}else{
			
			$this->minecartEid = $this->getEntityRuntimeId();
		}

		$this->command = $this->getString();
		$this->lastOutput = $this->getString();
		$this->name = $this->getString();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_776){
			$this->filteredName = $this->getString();
		}

		$this->shouldTrackOutput = $this->getBool();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_360){
	    	$this->tickDelay = $this->getLInt();
	    	$this->executeOnFirstTick = $this->getBool();
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
			$this->getBool(); // lastOutputIsRawMessage
		}
	}

	protected function encodePayload(){
        $this->putBool($this->isBlock);

		if($this->isBlock){
			$this->putBlockPosition($this->x, $this->y, $this->z);
			$this->putUnsignedVarInt($this->commandBlockMode);
            $this->putBool($this->isRedstoneMode);
            $this->putBool($this->isConditional);
		}else{
			$this->putEntityRuntimeId($this->minecartEid);
		}

		$this->putString($this->command);
		$this->putString($this->lastOutput);
		$this->putString($this->name);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_776){
			$this->putString($this->filteredName);
		}

        $this->putBool($this->shouldTrackOutput);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_360){
            $this->putLInt($this->tickDelay);
            $this->putBool($this->executeOnFirstTick);
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
			$this->putBool(false); // lastOutputIsRawMessage
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleCommandBlockUpdate($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
