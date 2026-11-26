<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine;

use pocketmine\lang\TranslationContainer;
use pocketmine\utils\TextFormat;

abstract class Achievement{
	public static $list = [
		
		"mineWood" => [
			"name" => "Getting Wood",
			"requires" => [ 
			]
		],
		"buildWorkBench" => [
			"name" => "Benchmarking",
			"requires" => [
				"mineWood"
			]
		],
		"buildPickaxe" => [
			"name" => "Time to Mine!",
			"requires" => [
				"buildWorkBench"
			]
		],
		"buildFurnace" => [
			"name" => "Hot Topic",
			"requires" => [
				"buildPickaxe"
			]
		],
		"acquireIron" => [
			"name" => "Acquire hardware",
			"requires" => [
				"buildFurnace"
			]
		],
		"buildHoe" => [
			"name" => "Time to Farm!",
			"requires" => [
				"buildWorkBench"
			]
		],
		"makeBread" => [
			"name" => "Bake Bread",
			"requires" => [
				"buildHoe"
			]
		],
		"bakeCake" => [
			"name" => "The Lie",
			"requires" => [
				"buildHoe"
			]
		],
		"buildBetterPickaxe" => [
			"name" => "Getting an Upgrade",
			"requires" => [
				"buildPickaxe"
			]
		],
		"buildSword" => [
			"name" => "Time to Strike!",
			"requires" => [
				"buildWorkBench"
			]
		],
		"diamonds" => [
			"name" => "DIAMONDS!",
			"requires" => [
				"acquireIron"
			]
		]

	];

	public static function broadcast(Player $player, string $achievementId) : bool{
		if(isset(Achievement::$list[$achievementId])){
			$translation = new TranslationContainer("chat.type.achievement", [$player->getDisplayName(), TextFormat::GREEN . Achievement::$list[$achievementId]["name"] . TextFormat::RESET]);
			if(Server::getInstance()->getConfigBool("announce-player-achievements", true)){
				Server::getInstance()->broadcastMessage($translation);
			}else{
				$player->sendMessage($translation);
			}

			return true;
		}

		return false;
	}

	public static function add(string $achievementId, string $achievementName, array $requires = []) : bool{
		if(!isset(Achievement::$list[$achievementId])){
			Achievement::$list[$achievementId] = [
				"name" => $achievementName,
				"requires" => $requires
			];

			return true;
		}

		return false;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
