<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Backup;

use pocketmine\command\CommandSender;
use pocketmine\Server;
use function basename;
use function count;
use function filesize;
use function glob;
use function is_array;
use function json_encode;
use function max;
use function min;
use function rsort;
use function round;

/**
 * Scheduled Auto-Backup & retention manager (#13).
 */
final class BackupManager{

	private static bool $enabled = false;
	private static int $intervalTicks = 72000;
	private static int $maxKeep = 5;
	/** @var list<string> */
	private static array $worlds = [];
	private static bool $excludeLogs = true;

	private static bool $running = false;
	private static int $nextBackupTick = 0;

	public static function loadConfig(Server $server) : void{
		self::$enabled = (bool) $server->getAdvancedProperty("backups.enabled", false);
		$minutes = max(5, min(1440, (int) $server->getAdvancedProperty("backups.interval-minutes", 60)));
		self::$intervalTicks = $minutes * 1200;
		self::$maxKeep = max(1, min(50, (int) $server->getAdvancedProperty("backups.max-keep", 5)));
		$rawWorlds = $server->getAdvancedProperty("backups.worlds", []);
		self::$worlds = is_array($rawWorlds) ? array_values(array_filter(array_map("strval", $rawWorlds), static fn(string $s) : bool => $s !== "")) : [];
		self::$excludeLogs = (bool) $server->getAdvancedProperty("backups.exclude-logs", true);
		self::$nextBackupTick = $server->getTick() + self::$intervalTicks;
	}

	public static function tick(Server $server, int $tickCounter) : void{
		if(!self::$enabled || self::$running){
			return;
		}
		if($tickCounter >= self::$nextBackupTick){
			self::$nextBackupTick = $tickCounter + self::$intervalTicks;
			self::runNow($server);
		}
	}

	public static function runNow(Server $server, ?CommandSender $initiator = null) : bool{
		if(self::$running){
			return false;
		}

		// Flush all player & level chunks synchronously before background archiving
		$server->doAutoSave();

		$targets = [];
		foreach($server->getLevels() as $level){
			$folder = $level->getFolderName();
			if(count(self::$worlds) > 0 && !in_array($folder, self::$worlds, true)){
				continue;
			}
			$targets[] = [
				"name" => $folder,
				"path" => $server->getDataPath() . "worlds/" . $folder,
			];
		}

		if(count($targets) === 0){
			return false;
		}

		self::$running = true;
		$backupDir = $server->getDataPath() . "backups";
		$initiatorName = $initiator !== null ? $initiator->getName() : null;
		$server->getAsyncPool()->submitTask(new BackupTask(
			$backupDir,
			(string) json_encode($targets),
			self::$maxKeep,
			self::$excludeLogs,
			$initiatorName
		));
		return true;
	}

	public static function markFinished() : void{
		self::$running = false;
	}

	public static function isRunning() : bool{
		return self::$running;
	}

	public static function isEnabled() : bool{
		return self::$enabled;
	}

	/**
	 * @return list<array{name: string, sizeMb: float}>
	 */
	public static function listBackups(Server $server) : array{
		$dir = $server->getDataPath() . "backups";
		$files = glob($dir . "/axiom_backup_*.zip");
		if(!is_array($files) || count($files) === 0){
			return [];
		}
		rsort($files);
		$out = [];
		foreach($files as $file){
			$out[] = [
				"name" => basename($file),
				"sizeMb" => round(((int) filesize($file)) / 1048576, 2),
			];
		}
		return $out;
	}

	/**
	 * @return array{enabled: bool, running: bool, intervalMinutes: int, maxKeep: int, count: int}
	 */
	public static function getStatusSnapshot(Server $server) : array{
		return [
			"enabled" => self::$enabled,
			"running" => self::$running,
			"intervalMinutes" => (int) (self::$intervalTicks / 1200),
			"maxKeep" => self::$maxKeep,
			"count" => count(self::listBackups($server)),
		];
	}
}
