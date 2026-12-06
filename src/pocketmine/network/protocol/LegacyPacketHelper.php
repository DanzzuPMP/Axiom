<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\protocol;

use pocketmine\entity\Entity;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\AdventureSettingsPacket;
use pocketmine\network\mcpe\protocol\types\AbilitiesData;
use pocketmine\network\mcpe\protocol\types\AbilitiesLayer;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataFlags;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\network\mcpe\protocol\types\PlayerPermissions;
use function array_fill;
use function count;
use function is_array;

use function property_exists;

/**
 * Shared adapter helpers translating legacy 0.15.10 / PMMP2 packet fields and metadata
 * keys into modern Axiom MCPE protocol payloads.
 */
final class LegacyPacketHelper{

	public static function applyPositionAndMotion(object $packet) : void{
		if($packet->position === null && $packet->x !== null && $packet->y !== null && $packet->z !== null){
			$packet->position = new Vector3((float) $packet->x, (float) $packet->y, (float) $packet->z);
		}
		if($packet->motion === null){
			$packet->motion = new Vector3((float) $packet->speedX, (float) $packet->speedY, (float) $packet->speedZ);
		}
		if(property_exists($packet, "yaw")){
			$packet->yaw = (float) ($packet->yaw ?? 0.0);
		}
		if(property_exists($packet, "pitch")){
			$packet->pitch = (float) ($packet->pitch ?? 0.0);
		}
	}

	/**
	 * Remaps 0.15.10 (Protocol 81) metadata keys to modern EntityMetadataProperties keys
	 * while preserving keys already encoded in modern format.
	 */
	public static function normalizeMetadata($metadata) : array{
		if(!is_array($metadata)){
			return [];
		}
		$out = [];
		$flags = isset($metadata[0][1]) ? (int) $metadata[0][1] : 0;
		$hasFlags = isset($metadata[0]);

		foreach($metadata as $key => $entry){
			if(!is_array($entry) || count($entry) < 2){
				continue;
			}
			[$type, $value] = $entry;
			if($key === 0){
				// Protocol 81 invisible flag was bit 5 (32) and matched DATA_FLAG_INVISIBLE in 0.15; keep as flags int
				continue;
			}
			if($key === 2 && $type === Entity::DATA_TYPE_STRING){
				$out[EntityMetadataProperties::DATA_NAMETAG] = [Entity::DATA_TYPE_STRING, (string) $value];
				continue;
			}
			if($key === 3 || $key === EntityMetadataProperties::DATA_SHOW_NAMETAG){
				$show = ((int) $value) !== 0;
				$out[EntityMetadataProperties::DATA_ALWAYS_SHOW_NAMETAG] = [Entity::DATA_TYPE_BYTE, $show ? 1 : 0];
				if($show){
					$flags |= (1 << EntityMetadataFlags::DATA_FLAG_ALWAYS_SHOW_NAMETAG) | (1 << EntityMetadataFlags::DATA_FLAG_CAN_SHOW_NAMETAG);
					$hasFlags = true;
				}
				continue;
			}
			if($key === 15 || $key === EntityMetadataProperties::DATA_NO_AI){
				if(((int) $value) !== 0){
					$flags |= (1 << EntityMetadataFlags::DATA_FLAG_IMMOBILE);
					$hasFlags = true;
				}
				continue;
			}
			if($key === EntityMetadataProperties::DATA_SILENT){
				if(((int) $value) !== 0){
					$flags |= (1 << EntityMetadataFlags::DATA_FLAG_SILENT);
					$hasFlags = true;
				}
				continue;
			}
			if($key === 23 && $type === Entity::DATA_TYPE_LONG){
				$out[EntityMetadataProperties::DATA_LEAD_HOLDER_EID] = [Entity::DATA_TYPE_LONG, (int) $value];
				continue;
			}
			if($key === 24 || $key === EntityMetadataProperties::DATA_LEAD){
				continue;
			}
			$out[$key] = [$type, $value];
		}

		if($hasFlags){
			// 0.15.10 used bit 5 (32) for INVISIBLE which aligns with DATA_FLAG_INVISIBLE = 5
			$out[EntityMetadataProperties::DATA_FLAGS] = [Entity::DATA_TYPE_LONG, $flags];
		}
		return $out;
	}

	public static function defaultAbilitiesData(int $entityId) : AbilitiesData{
		return new AbilitiesData(
			AdventureSettingsPacket::PERMISSION_NORMAL,
			PlayerPermissions::VISITOR,
			$entityId,
			[
				new AbilitiesLayer(
					AbilitiesLayer::LAYER_BASE,
					array_fill(0, AbilitiesLayer::NUMBER_OF_ABILITIES, false),
					0.0,
					1.0,
					0.0
				)
			]
		);
	}
}
