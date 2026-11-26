<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory\stackresponse;

use pocketmine\network\mcpe\NetworkBinaryStream;
use function count;
use InvalidArgumentException;

final class ItemStackResponse{

	public const RESULT_OK = 0;
	public const RESULT_ERROR = 1;
	
	

	private $result;
	private $requestId;
	private $containerInfos;

	public function __construct(int $result, int $requestId, array $containerInfos){
		$this->result = $result;
		$this->requestId = $requestId;
		$this->containerInfos = $containerInfos;

		if($this->result !== self::RESULT_OK && count($this->containerInfos) !== 0){
			throw new InvalidArgumentException("Container infos must be empty if rejecting the request");
		}
	}

	public function getResult() : int{ return $this->result; }

	public function getRequestId() : int{ return $this->requestId; }

	public function getContainerInfos() : array{ return $this->containerInfos; }

	public static function read(NetworkBinaryStream $in) : self{
		$result = $in->getByte();
		$requestId = $in->readItemStackRequestId();
		$containerInfos = [];
		if($this->result === self::RESULT_OK){
	    	for($i = 0, $len = $in->getUnsignedVarInt(); $i < $len; ++$i){
		    	$containerInfos[] = ItemStackResponseContainerInfo::read($in);
			}
		}
		return new self($result, $requestId, $containerInfos);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putByte($this->result);
		$out->writeItemStackRequestId($this->requestId);
		if($this->result === self::RESULT_OK){
	    	$out->putUnsignedVarInt(count($this->containerInfos));
	    	foreach($this->containerInfos as $containerInfo){
		    	$containerInfo->write($out);
			}
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
