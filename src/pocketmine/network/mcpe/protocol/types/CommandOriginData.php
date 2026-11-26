<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\utils\UUID;

class CommandOriginData{
	public const ORIGIN_PLAYER = 0;
	public const ORIGIN_BLOCK = 1;
	public const ORIGIN_MINECART_BLOCK = 2;
	public const ORIGIN_DEV_CONSOLE = 3;
	public const ORIGIN_TEST = 4;
	public const ORIGIN_AUTOMATION_PLAYER = 5;
	public const ORIGIN_CLIENT_AUTOMATION = 6;
	public const ORIGIN_DEDICATED_SERVER = 7;
	public const ORIGIN_ENTITY = 8;
	public const ORIGIN_VIRTUAL = 9;
	public const ORIGIN_GAME_ARGUMENT = 10;
	public const ORIGIN_ENTITY_SERVER = 11; 

	public const STRING_TO_INT = [
		"player" => self::ORIGIN_PLAYER,
		"commandblock" => self::ORIGIN_BLOCK,
		"minecartcommandblock" => self::ORIGIN_MINECART_BLOCK,
		"devconsole" => self::ORIGIN_DEV_CONSOLE,
		"test" => self::ORIGIN_TEST,
		"automationplayer" => self::ORIGIN_AUTOMATION_PLAYER,
		"clientautomation" => self::ORIGIN_CLIENT_AUTOMATION,
		"dedicatedserver" => self::ORIGIN_DEDICATED_SERVER,
		"entity" => self::ORIGIN_ENTITY,
		"virtual" => self::ORIGIN_VIRTUAL,
		"gameargument" => self::ORIGIN_GAME_ARGUMENT,
		"entityserver" => self::ORIGIN_ENTITY_SERVER,
	];

	public const INT_TO_STRING = [
		self::ORIGIN_PLAYER => "player",
		self::ORIGIN_BLOCK => "commandblock",
		self::ORIGIN_MINECART_BLOCK => "minecartcommandblock",
		self::ORIGIN_DEV_CONSOLE => "devconsole",
		self::ORIGIN_TEST => "test",
		self::ORIGIN_AUTOMATION_PLAYER => "automationplayer",
		self::ORIGIN_CLIENT_AUTOMATION => "clientautomation",
		self::ORIGIN_DEDICATED_SERVER => "dedicatedserver",
		self::ORIGIN_ENTITY => "entity",
		self::ORIGIN_VIRTUAL => "virtual",
		self::ORIGIN_GAME_ARGUMENT => "gameargument",
		self::ORIGIN_ENTITY_SERVER => "entityserver",
	];

	public $type;
	public $typeName = null;
	public $uuid;

	public $requestId;

	public $varlong1;
}

/* Based on PocketMine-MP (LGPL-3.0) */
