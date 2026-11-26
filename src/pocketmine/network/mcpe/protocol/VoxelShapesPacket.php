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

class VoxelShapesPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::VOXEL_SHAPES_PACKET;

	private static ?string $cache = null;

	public $payload = "";

	public function canBeSentBeforeLogin() : bool{
		return true;
	}

	public static function getCachedPayload() : string{
		if(self::$cache === null){
			$path = RESOURCE_PATH . "vanilla/palette/2225/voxel_shapes.bin";
			self::$cache = file_exists($path) ? file_get_contents($path) : "";
		}
		return self::$cache;
	}

	protected function decodePayload(){
		$this->payload = $this->getRemaining();
	}

	protected function encodePayload(){
		$this->put($this->payload !== "" ? $this->payload : self::getCachedPayload());
	}

	public function handle(NetworkSession $session) : bool{
		return false;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
