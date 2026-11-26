<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use Error;
use InvalidArgumentException;
use OutOfBoundsException;
use pocketmine\network\mcpe\CachedEncapsulatedPacket;
use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\utils\BinaryDataException;
use pocketmine\utils\Utils;
use ReflectionClass;
use UnexpectedValueException;
use function bin2hex;
use function get_class;
use function is_object;
use function is_string;
use function method_exists;

abstract class DataPacket extends NetworkBinaryStream{

	public const NETWORK_ID = 0x0;

    public const PID_MASK = 0x3ff;

    private const SUBCLIENT_ID_MASK = 0x3;
    private const SENDER_SUBCLIENT_ID_SHIFT = 0xa;
    private const RECIPIENT_SUBCLIENT_ID_SHIFT = 0xc;

	public $isEncoded = false;
	public $wasDecoded = false;
	public $__encapsulatedPacket = null;

	public $senderSubId = 0x0;
	public $recipientSubId = 0x0;
	private $packetIdToSend;

	public function pid(){
		return $this::NETWORK_ID;
	}

	public function getName() : string{
		return (new ReflectionClass($this))->getShortName();
	}

    public function checkProtocol() : void{
        if($this->protocol === null){
            throw new InvalidArgumentException('Protocol has not passed. Please use $packet->setProtocol(int $protocol)->... for fix it.');
        }
    }

	public function setPacketIdToSend(int $packetId) : void{
	    $this->packetIdToSend = $packetId;
	}
	
	public function getPacketIdToSend() : ?int{
	    return $this->packetIdToSend;
	}

	public function canBeBatched() : bool{
		return true;
	}

	public function canBeSentBeforeLogin() : bool{
		return false;
	}

	public function mayHaveUnreadBytes() : bool{
		return false;
	}

	public function decode(){
		$this->rewind();
		$this->checkProtocol();
		$this->decodeHeader();
		$this->decodePayload();
		$this->wasDecoded = true;
	}

	protected function decodeHeader(){
        if($this->protocol < ProtocolInfo::PROTOCOL_280){
            $this->getByte();
            if($this->protocol >= ProtocolInfo::PROTOCOL_130){
                $this->senderSubId = $this->getByte();
                $this->recipientSubId = $this->getByte();
                if($this->senderSubId > 0x4 || $this->recipientSubId > 0x4){
                    throw new BinaryDataException(($this->getName()) . ": Packet decode headers error");
                }
            }
        }else{
            $pid = $this->getUnsignedVarInt();
            $this->senderSubId = ($pid >> self::SENDER_SUBCLIENT_ID_SHIFT) & self::SUBCLIENT_ID_MASK;
            $this->recipientSubId = ($pid >> self::RECIPIENT_SUBCLIENT_ID_SHIFT) & self::SUBCLIENT_ID_MASK;
        }
	}

	public function mustBeDecoded() : bool{
		return false;
	}

	protected function decodePayload(){

	}

	public function encode(){
		$this->reset();
		$this->checkProtocol();
		$this->encodeHeader();
		$this->encodePayload();
		$this->isEncoded = true;
	}

	protected function encodeHeader(){
	    $pid = $this->packetIdToSend ?? PacketPool::getPacketIdByMagic($this->pid(), $this->protocol);
        if($this->protocol < ProtocolInfo::PROTOCOL_280){
            $this->putByte($pid);
            if($this->protocol >= ProtocolInfo::PROTOCOL_130){
                $this->putByte($this->senderSubId);
                $this->putByte($this->recipientSubId);
            }
        }else{
            $this->putUnsignedVarInt(
                $pid |
                ($this->senderSubId << self::SENDER_SUBCLIENT_ID_SHIFT) |
                ($this->recipientSubId << self::RECIPIENT_SUBCLIENT_ID_SHIFT)
            );
        }
	}

	protected function encodePayload(){

	}

	abstract public function handle(NetworkSession $session) : bool;

	public function clean(){
		$this->buffer = "";
		$this->isEncoded = false;
		$this->offset = 0;
		return $this;
	}

	public function __debugInfo(){
		$data = [];
		foreach((array) $this as $k => $v){
			if($k === "buffer" and is_string($v)){
				$data[$k] = bin2hex($v);
			}elseif(is_string($v) or (is_object($v) and method_exists($v, "__toString"))){
				$data[$k] = Utils::printable((string) $v);
			}else{
				$data[$k] = $v;
			}
		}

		return $data;
	}

	public function __get($name){
		throw new Error("Undefined property: " . get_class($this) . "::\$" . $name);
	}

	public function __set($name, $value){
		throw new Error("Undefined property: " . get_class($this) . "::\$" . $name);
	}

}

/* Based on PocketMine-MP (LGPL-3.0) */
