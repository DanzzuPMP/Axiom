<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use function file_get_contents;
use function file_exists;
use const pocketmine\RESOURCE_PATH;

class JigsawStructureDataPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::JIGSAW_STRUCTURE_DATA_PACKET;

	private static ?string $cache = null;

	public $nbt = "";

	public function canBeSentBeforeLogin() : bool{
		return true;
	}

	public static function getCachedPayload() : string{
		if(self::$cache === null){
			$path = RESOURCE_PATH . "vanilla/palette/2225/jigsaw_structures_data.nbt";
			self::$cache = file_exists($path) ? file_get_contents($path) : "";
		}
		return self::$cache;
	}

	protected function decodePayload(){
		$this->nbt = $this->getRemaining();
	}

	protected function encodePayload(){
		$this->put($this->nbt !== "" ? $this->nbt : self::getCachedPayload());
	}

	public function handle(NetworkSession $session) : bool{
		return false;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
