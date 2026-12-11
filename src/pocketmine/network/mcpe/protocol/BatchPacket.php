<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use ErrorException;
use Generator;
use InvalidArgumentException;
use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\utils\Binary;
use UnexpectedValueException;
use function assert;
use function chr;
use function function_exists;
use function get_class;
use function libdeflate_deflate_compress;
use function libdeflate_zlib_compress;
use function max;
use function min;
use function ord;
use function strlen;
use function zlib_decode;
use function zlib_encode;
use const ZLIB_ENCODING_RAW;

class BatchPacket extends DataPacket{
	public const NETWORK_ID = 0xfe;

	public $payload = "";
	public $compressionEnabled = true;
	protected $compressionLevel = 7;

	public function canBeBatched() : bool{
		return false;
	}

	public function canBeSentBeforeLogin() : bool{
		return true;
	}

	protected function decodeHeader(){
		$pid = $this->getByte();
		assert($pid === static::NETWORK_ID);
	}

	protected function decodePayload(){
		$this->payload = $this->getRemaining();
	}

	protected function encodeHeader(){
        $this->putByte(static::NETWORK_ID);
	}

	protected function encodePayload(){
	    if($this->compressionEnabled){
			$useRaw = $this->getProtocol() >= ProtocolInfo::PROTOCOL_401;
			$lvl = max(0, min(9, (int) $this->compressionLevel));
			if($useRaw && function_exists("libdeflate_deflate_compress")){
				$compressed = libdeflate_deflate_compress($this->payload, $lvl);
			}elseif(!$useRaw && function_exists("libdeflate_zlib_compress")){
				$compressed = libdeflate_zlib_compress($this->payload, $lvl);
			}else{
				$compressed = zlib_encode($this->payload, $useRaw ? ZLIB_ENCODING_RAW : ZLIB_ENCODING_DEFLATE, $lvl);
			}
			$payload = ($this->getProtocol() >= ProtocolInfo::PROTOCOL_649) ? (chr(0x00) . $compressed) : $compressed;
	    }else{
	        $payload = $this->payload;
	    }
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
            $this->put($payload);
		}else{
		    if($this->getProtocol() < ProtocolInfo::PROTOCOL_90){
		        $this->putInt(strlen($payload));
		        $this->put($payload);
		    }else{
		        $this->putString($payload);
		    }
		}
	}

	public function addPacket(DataPacket $packet){
		if(!$packet->canBeBatched()){
			throw new InvalidArgumentException(get_class($packet) . " cannot be put inside a BatchPacket");
		}
		if($this->protocol !== null && !($packet instanceof OldBatchPacket) && $packet->getPacketIdToSend() === null && $packet->pid() !== ProtocolInfo::LOGIN_PACKET && PacketPool::getPacketIdByMagic($packet->pid(), $this->protocol) === 0){
			return;
		}
		if(!$packet->isEncoded){
			$packet->encode();
		}

		if($this->getProtocol() < ProtocolInfo::PROTOCOL_90){
		    $this->payload .= Binary::writeInt(strlen($packet->buffer)) . $packet->buffer;
		}else{
	    	$this->payload .= Binary::writeUnsignedVarInt(strlen($packet->buffer)) . $packet->buffer;
		}
	}

	public function getPackets(){
		$stream = new NetworkBinaryStream($this->payload);
		$count = 0;
		while(!$stream->feof()){
			if($count++ > 1024){
				throw new UnexpectedValueException("Too many packets in a single batch");
			}
			yield ($this->protocol !== null && $this->protocol < ProtocolInfo::PROTOCOL_90)
				? $stream->get($stream->getInt())
				: $stream->getString();
		}
	}

	public function getCompressionLevel() : int{
		return $this->compressionLevel;
	}

	public function setCompressionLevel(int $level){
		$this->compressionLevel = $level;
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		
		$isSettings = false;
		if(strlen($this->payload) >= 6){
			if(substr($this->payload, 0, 3) === "\x06\xc1\x01" || substr($this->payload, 0, 3) === "\x05\xc1\x01"){
				$proto = unpack("N", substr($this->payload, 3, 4))[1];
				$isSettings = true;
			}elseif(substr($this->payload, 0, 2) === "\xc1\x01"){
				$proto = unpack("N", substr($this->payload, 2, 4))[1];
				$isSettings = true;
			}
			if($isSettings && isset($proto) && $proto > 0){
				$this->setProtocol($proto);
				if(method_exists($session, "getPlayer") && $session->getPlayer() !== null){
					$session->getPlayer()->setProtocol($proto);
				}
				if(\pocketmine\network\NetworkDebugger::isEnabled()){
					\pocketmine\network\NetworkDebugger::log("MCPE-SETTINGS-DETECT", "Detected RequestNetworkSettingsPacket with protocol $proto");
				}
			}
		}

	    if(!$isSettings && $session->isCompressionEnabled()){
	        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	            try{
			    	if($this->getProtocol() < ProtocolInfo::PROTOCOL_649){
				    	$this->payload = zlib_decode($this->payload, 1024 * 1024 * 2); 
			    	}else{
			        	if((ord($this->payload[0])) === 0x0){
	                        $this->payload = zlib_decode((substr($this->payload, 1)), 1024 * 1024 * 2); 
			        	}elseif($this->payload[0] === "\xff"){
					        $this->payload = substr($this->payload, 1);
				    	}else{
					        $decomp = @zlib_decode($this->payload, 1024 * 1024 * 2);
					        if($decomp !== false){
						        $this->payload = $decomp;
					        }
				    	}
			    	}
	            }catch(ErrorException $e){ 
	                $this->payload = Binary::writeUnsignedVarInt(strlen($this->payload)) . $this->payload; 
	            }
	        }else{
	            $this->payload = Binary::writeUnsignedVarInt(strlen($this->payload)) . $this->payload; 
	        }
	    }

		$proto = $this->getProtocol();
		foreach($this->getPackets() as $buf){
			$pk = PacketPool::getPacket($buf, $proto);
            $pk->setProtocol($proto);

			if(!$pk->canBeBatched()){
				throw new UnexpectedValueException("Received invalid " . get_class($pk) . " inside BatchPacket");
			}

			if(\pocketmine\network\NetworkDebugger::isEnabled()){
				$pidHex = sprintf("0x%02x", $pk->pid());
				\pocketmine\network\NetworkDebugger::log("BATCH-UNPACK", "Decoded " . $pk->getName() . " (PID: $pidHex, Len: " . strlen($buf) . ") for protocol $proto");
			}

			if($pk instanceof PacketViolationWarningPacket){
				$pk->decode();
				$warningMsg = "[PACKET-VIOLATION] type=" . $pk->getType() . ", severity=" . $pk->getSeverity() . ", packetId=" . sprintf("0x%02x (%d)", $pk->getPacketId(), $pk->getPacketId()) . ", message=" . $pk->getMessage();
				\pocketmine\Server::getInstance()->getLogger()->critical($warningMsg);
				if(\pocketmine\network\NetworkDebugger::isEnabled()){
					\pocketmine\network\NetworkDebugger::log("PACKET-VIOLATION", $warningMsg);
				}
			}

			$session->handleDataPacket($pk);
		}

		return true;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
