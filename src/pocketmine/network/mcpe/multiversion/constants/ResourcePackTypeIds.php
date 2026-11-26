<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion\constants;

use pocketmine\network\mcpe\protocol\ProtocolInfo;

final class ResourcePackTypeIds{
	private function __construct(){
		
	}

	public const RESOURCE_PACK_TYPE_IDS = [
		ProtocolInfo::PROTOCOL_370 => [
			"INVALID" => 0,
			"ADDON" => 1,
			"CACHED" => 2,
			"COPY_PROTECTED" => 3,
			"BEHAVIORS" => 4,
			"PERSONA_PIECE" => 5,
			"RESOURCES" => 6,
			"SKINS" => 7,
			"WORLD_TEMPLATE" => 8,
			"COUNT" => 9
		],
		ProtocolInfo::PROTOCOL_360 => [
			"INVALID" => 0,
			"RESOURCES" => 1,
			"BEHAVIORS" => 2,
			"WORLD_TEMPLATE" => 3,
			"ADDON" => 4,
			"SKINS" => 5,
			"CACHED" => 6,
			"COPY_PROTECTED" => 7,
			"COUNT" => 8
		]
	];
}

/* Based on PocketMine-MP (LGPL-3.0) */
