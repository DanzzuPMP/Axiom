<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\entity\Skin;
use pocketmine\utils\Color;
use pocketmine\utils\UUID;

class PlayerListEntry{

	public $uuid;
	public $entityUniqueId;
	public $username;
	public $thirdPartyName = "";
	public $platform = 0;
	public $skin;
	public $xboxUserId = "";
	public $playFabId = "";
	public $platformChatId = "";
	public $buildPlatform = DeviceOS::UNKNOWN;
	public $isTeacher = false;
	public $isHost = false;
	public $isSubClient = false;
	public $color = null;

	public static function createRemovalEntry(UUID $uuid) : PlayerListEntry{
		$entry = new PlayerListEntry();
		$entry->uuid = $uuid;

		return $entry;
	}

	public static function createAdditionEntry(UUID $uuid, int $entityUniqueId, string $username, Skin $skin, string $xboxUserId = "", string $platformChatId = "", string $thirdPartyName = "", int $platform = 0, int $buildPlatform = -1, bool $isTeacher = false, bool $isHost = false, bool $isSubClient = false, ?Color $color = null) : PlayerListEntry{
		$entry = new PlayerListEntry();
		$entry->uuid = $uuid;
		$entry->entityUniqueId = $entityUniqueId;
		$entry->username = $username;
		$entry->thirdPartyName = $thirdPartyName;
		$entry->platform = $platform;
		$entry->skin = $skin;
		$entry->xboxUserId = $xboxUserId;
		$entry->platformChatId = $platformChatId;
		$entry->buildPlatform = $buildPlatform;
		$entry->isTeacher = $isTeacher;
		$entry->isHost = $isHost;
		$entry->isSubClient = $isSubClient;
		$entry->color = $color;

		return $entry;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
