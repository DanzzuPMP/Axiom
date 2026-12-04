<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\protocol;

use pocketmine\entity\Skin;
use pocketmine\network\mcpe\protocol\PlayerListPacket as ModernPlayerListPacket;
use pocketmine\network\mcpe\protocol\types\PlayerListEntry;
use pocketmine\utils\UUID;
use function is_array;

class PlayerListPacket extends ModernPlayerListPacket{

	public function prepareLegacyCompat() : void{
		$normalized = [];
		foreach($this->entries as $entry){
			if($entry instanceof PlayerListEntry){
				$normalized[] = $entry;
				continue;
			}
			if(is_array($entry)){
				$uuid = $entry[0] instanceof UUID ? $entry[0] : UUID::fromString((string) ($entry[0] ?? ""));
				if($this->type === self::TYPE_REMOVE){
					$normalized[] = PlayerListEntry::createRemovalEntry($uuid);
					continue;
				}
				$entityId = (int) ($entry[1] ?? 0);
				$username = (string) ($entry[2] ?? "");
				$skinOrData = $entry[4] ?? "";
				if($skinOrData instanceof Skin){
					$skin = $skinOrData;
				}else{
					$skinId = (string) ($entry[3] ?? "Standard_Custom");
					if($skinId === ""){
						$skinId = "Standard_Custom";
					}
					$skin = new Skin($skinId, (string) $skinOrData);
				}
				$normalized[] = PlayerListEntry::createAdditionEntry($uuid, $entityId, $username, $skin);
			}
		}
		$this->entries = $normalized;
	}

	protected function encodePayload(){
		$this->prepareLegacyCompat();
		parent::encodePayload();
	}
}
