<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\protocol;

use pocketmine\item\ItemFactory;
use pocketmine\network\mcpe\protocol\AddPlayerPacket as ModernAddPlayerPacket;
use pocketmine\network\mcpe\protocol\types\entity\PropertySyncData;

class AddPlayerPacket extends ModernAddPlayerPacket{
	public $eid = null;
	public $x = null;
	public $y = null;
	public $z = null;
	public $speedX = 0.0;
	public $speedY = 0.0;
	public $speedZ = 0.0;

	public function prepareLegacyCompat() : void{
		if($this->eid !== null){
			$this->entityRuntimeId = (int) $this->eid;
			$this->entityUniqueId = (int) $this->eid;
		}
		$this->username = (string) ($this->username ?? "");
		LegacyPacketHelper::applyPositionAndMotion($this);
		if($this->item === null){
			$this->item = ItemFactory::get(0);
		}
		$this->metadata = LegacyPacketHelper::normalizeMetadata($this->metadata);
		if($this->syncedProperties === null){
			$this->syncedProperties = new PropertySyncData([], []);
		}
		if($this->abilitiesData === null){
			$this->abilitiesData = LegacyPacketHelper::defaultAbilitiesData((int) ($this->entityRuntimeId ?? 0));
		}
	}

	protected function encodePayload(){
		$this->prepareLegacyCompat();
		parent::encodePayload();
	}
}
