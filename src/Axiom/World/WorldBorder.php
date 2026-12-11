<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\World;

use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\level\Level;
use pocketmine\level\Location;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\MovePlayerPacket;
use pocketmine\Player;
use pocketmine\Server;
use function abs;
use function is_array;
use function max;
use function min;
use function strtolower;

/**
 * Enforces configurable per-world square borders from axiom.yml across Bedrock & Java clients.
 */
final class WorldBorder{

	/** @var array<string, array{enabled: bool, centerX: float, centerZ: float, radius: float, damageOutside: float}> */
	private static array $cache = [];
	/** @var array<int, int> */
	private static array $lastNoticeTick = [];
	/** @var array<int, int> */
	private static array $lastDamageTick = [];

	public static function resetCache() : void{
		self::$cache = [];
	}

	/**
	 * @return array{enabled: bool, centerX: float, centerZ: float, radius: float, damageOutside: float}|null
	 */
	public static function getConfigForLevel(Server $server, Level $level) : ?array{
		$key = strtolower($level->getFolderName());
		if(isset(self::$cache[$key])){
			return self::$cache[$key]["enabled"] ? self::$cache[$key] : null;
		}

		$globalEnabled = (bool) $server->getAdvancedProperty("world-border.enabled", false);
		$defaultCfg = $server->getAdvancedProperty("world-border.default", []);
		$worldsCfg = $server->getAdvancedProperty("world-border.worlds", []);

		$worldOverride = (is_array($worldsCfg) && isset($worldsCfg[$level->getFolderName()]) && is_array($worldsCfg[$level->getFolderName()]))
			? $worldsCfg[$level->getFolderName()]
			: ((is_array($worldsCfg) && isset($worldsCfg[$key]) && is_array($worldsCfg[$key])) ? $worldsCfg[$key] : null);

		$hasDefault = is_array($defaultCfg) && (bool) ($defaultCfg["enabled"] ?? false);
		$enabled = $globalEnabled && (
			$worldOverride !== null ? (bool) ($worldOverride["enabled"] ?? true) : $hasDefault
		);

		$src = $worldOverride ?? (is_array($defaultCfg) ? $defaultCfg : []);
		$radius = max(16.0, (float) ($src["radius"] ?? 5000));
		$cfg = [
			"enabled" => $enabled,
			"centerX" => (float) ($src["center-x"] ?? 0.0),
			"centerZ" => (float) ($src["center-z"] ?? 0.0),
			"radius" => $radius,
			"damageOutside" => max(0.0, (float) ($src["damage-outside"] ?? 0.0)),
		];
		self::$cache[$key] = $cfg;
		return $enabled ? $cfg : null;
	}

	/**
	 * Clamps a player back inside the configured border if exceeded. Returns true if movement was clamped.
	 */
	public static function enforce(Player $player, Location $to) : bool{
		$level = $player->getLevel();
		if($level === null){
			return false;
		}
		$cfg = self::getConfigForLevel($player->getServer(), $level);
		if($cfg === null){
			return false;
		}

		$cx = $cfg["centerX"];
		$cz = $cfg["centerZ"];
		$r = $cfg["radius"];
		$dx = $to->x - $cx;
		$dz = $to->z - $cz;

		if(abs($dx) <= $r && abs($dz) <= $r){
			return false;
		}

		$safeMargin = max(1.0, $r - 0.5);
		$clampedX = max($cx - $safeMargin, min($cx + $safeMargin, $to->x));
		$clampedZ = max($cz - $safeMargin, min($cz + $safeMargin, $to->z));
		$clamped = new Location($clampedX, $to->y, $clampedZ, $to->yaw, $to->pitch, $level);

		$player->setPosition($clamped);
		$player->sendPosition($clamped, $clamped->yaw, $clamped->pitch, MovePlayerPacket::MODE_RESET);
		$player->setMotion(new Vector3(
			abs($dx) > $r ? ($dx > 0 ? -0.35 : 0.35) : 0.0,
			0.05,
			abs($dz) > $r ? ($dz > 0 ? -0.35 : 0.35) : 0.0
		));

		$tick = $player->getServer()->getTick();
		$pid = $player->getId();
		if(($tick - (self::$lastNoticeTick[$pid] ?? -100)) >= 20){
			self::$lastNoticeTick[$pid] = $tick;
			$player->sendPopup("§cWorld border reached (§f" . (int) $r . " blocks§c)");
		}

		if($cfg["damageOutside"] > 0 && $player->isSurvival() && ($tick - (self::$lastDamageTick[$pid] ?? -100)) >= 20){
			self::$lastDamageTick[$pid] = $tick;
			$player->attack(new EntityDamageEvent($player, EntityDamageEvent::CAUSE_CUSTOM, $cfg["damageOutside"]));
		}
		return true;
	}

	public static function forgetPlayer(?int $playerId) : void{
		if($playerId !== null){
			unset(self::$lastNoticeTick[$playerId], self::$lastDamageTick[$playerId]);
		}
	}
}
