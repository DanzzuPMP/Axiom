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

	private static array $caches = [];

	public $payload = "";

	public function canBeSentBeforeLogin() : bool{
		return true;
	}

	public static function getCachedPayload(int $protocol = ProtocolInfo::PROTOCOL_2225) : string{
		$key = $protocol >= ProtocolInfo::PROTOCOL_2259 ? 2259 : 2225;
		if(!isset(self::$caches[$key])){
			$path = RESOURCE_PATH . "vanilla/palette/{$key}/voxel_shapes.bin";
			self::$caches[$key] = file_exists($path) ? file_get_contents($path) : "";
		}
		return self::$caches[$key];
	}

	protected function decodePayload(){
		$this->payload = $this->getRemaining();
	}

	protected function encodePayload(){
		$this->put($this->payload !== "" ? $this->payload : self::getCachedPayload($this->getProtocol()));
	}

	public function handle(NetworkSession $session) : bool{
		return false;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
