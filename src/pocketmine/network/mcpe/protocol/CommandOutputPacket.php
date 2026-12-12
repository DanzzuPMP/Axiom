<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\CommandOriginData;
use pocketmine\network\mcpe\protocol\types\CommandOutputMessage;
use function chr;
use function count;
use function ord;

class CommandOutputPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::COMMAND_OUTPUT_PACKET;

	public const TYPE_LAST = "lastoutput";
	public const TYPE_SILENT = "silent";
	public const TYPE_ALL = "alloutput";
	public const TYPE_DATA_SET = "dataset";

	private const INT_TO_TYPE = [
		1 => self::TYPE_LAST,
		2 => self::TYPE_SILENT,
		3 => self::TYPE_ALL,
		4 => self::TYPE_DATA_SET,
	];

	private const TYPE_TO_INT = [
		self::TYPE_LAST => 1,
		self::TYPE_SILENT => 2,
		self::TYPE_ALL => 3,
		self::TYPE_DATA_SET => 4,
	];

	public $originData;
	public $outputType;
	public $successCount;
	public $messages = [];
	public $unknownString;

	protected function decodePayload(){
		$this->originData = $this->getCommandOriginData();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_898){
			$typeStr = $this->getString();
			$this->outputType = self::TYPE_TO_INT[$typeStr] ?? $typeStr;
			$this->successCount = $this->getLInt();

			for($i = 0, $size = $this->getUnsignedVarInt(); $i < $size; ++$i){
				$this->messages[] = $this->getCommandMessage();
			}

			$this->unknownString = $this->getBool() ? $this->getString() : null;
			return;
		}
		$this->outputType = $this->getByte();
		$this->successCount = $this->getUnsignedVarInt();

		for($i = 0, $size = $this->getUnsignedVarInt(); $i < $size; ++$i){
			$this->messages[] = $this->getCommandMessage();
		}

		if($this->outputType === 4){
			$this->unknownString = $this->getString();
		}
	}

	protected function getCommandMessage() : CommandOutputMessage{
		$message = new CommandOutputMessage();

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_898){
			$message->messageId = $this->getString();
			$message->isInternal = $this->getBool();
		}else{
			$message->isInternal = $this->getBool();
			$message->messageId = $this->getString();
		}

		for($i = 0, $size = $this->getUnsignedVarInt(); $i < $size; ++$i){
			$message->parameters[] = $this->getString();
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
			if($this->getBool()){
				$this->getString(); // rawMessage
			}
		}

		return $message;
	}

	protected function encodePayload(){
		$this->putCommandOriginData($this->originData);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_898){
			$typeStr = is_string($this->outputType) ? $this->outputType : (self::INT_TO_TYPE[$this->outputType] ?? self::TYPE_ALL);
			$this->putString($typeStr);
			$this->putLInt((int) $this->successCount);

			$this->putUnsignedVarInt(count($this->messages));
			foreach($this->messages as $message){
				$this->putCommandMessage($message);
			}

			if($this->unknownString !== null){
				$this->putBool(true);
				$this->putString((string) $this->unknownString);
			}else{
				$this->putBool(false);
			}
			return;
		}
        $this->putByte(is_int($this->outputType) ? $this->outputType : (self::TYPE_TO_INT[$this->outputType] ?? 3));
		$this->putUnsignedVarInt($this->successCount);

		$this->putUnsignedVarInt(count($this->messages));
		foreach($this->messages as $message){
			$this->putCommandMessage($message);
		}

		if($this->outputType === 4 || $this->outputType === self::TYPE_DATA_SET){
			$this->putString((string) ($this->unknownString ?? ""));
		}
	}

	protected function putCommandMessage(CommandOutputMessage $message){
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_898){
			$this->putString($message->messageId);
			$this->putBool($message->isInternal);
		}else{
			$this->putBool($message->isInternal);
			$this->putString($message->messageId);
		}

		$this->putUnsignedVarInt(count($message->parameters));
		foreach($message->parameters as $parameter){
			$this->putString($parameter);
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2259){
			$this->putBool(false); // rawMessage
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleCommandOutput($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
