<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\DimensionIds;
use function chr;
use function ord;

class SpawnParticleEffectPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::SPAWN_PARTICLE_EFFECT_PACKET;

	public $dimensionId = DimensionIds::OVERWORLD; 
	public $entityUniqueId = -1; 
	public $position;
	public $particleName;
	public $molangVariablesJson = "";

	protected function decodePayload(){
		$this->dimensionId = $this->getByte();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_330){
	    	$this->entityUniqueId = $this->getEntityUniqueId();
		}
		$this->position = $this->getVector3();
		$this->particleName = $this->getString();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_503){
		    $this->molangVariablesJson = $this->getString();
		}
	}

	protected function encodePayload(){
        $this->putByte($this->dimensionId);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_330){
	    	$this->putEntityUniqueId($this->entityUniqueId);
		}
		$this->putVector3($this->position);
		$this->putString($this->particleName);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_503){
		    $this->putString($this->molangVariablesJson);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleSpawnParticleEffect($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
