<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network;

use pocketmine\Server;
use pocketmine\utils\TextFormat;
use function date;
use function fclose;
use function file_put_contents;
use function fopen;
use function fwrite;
use function is_dir;
use function microtime;
use function mkdir;
use function round;
use function sprintf;
use const FILE_APPEND;

class NetworkDebugger{
	private static bool $enabled = false;
	private static string $logPath = "";
	private static string $latestPath = "";
	private static $fileHandle = null;
	private static $latestHandle = null;

	private const NOISY_CONSOLE_CATEGORIES = [
		"UDP-RECV" => true,
		"UDP-SEND" => true,
		"RAKNET-ENCAPSULATED" => true,
		"NETHERNET-RECV" => true,
		"NETHERNET-SEND" => true,
		"BATCH-UNPACK" => true,
	];

	private const IMPORTANT_BATCH_PACKETS = [
		"UpdateBlockPacket" => true,
		"LevelEventPacket" => true,
		"LevelSoundEventPacket" => true,
		"AnimatePacket" => true,
		"ActorEventPacket" => true,
		"InventoryContentPacket" => true,
		"DisconnectPacket" => true,
		"PlayStatusPacket" => true,
		"UpdateAttributesPacket" => true,
		"SetActorMotionPacket" => true,
		"MobEffectPacket" => true,
		"SetHealthPacket" => true,
	];

	public static function init(string $dataFolder, bool $enabled = true) : void{
		self::$enabled = $enabled;
		if(!self::$enabled){
			return;
		}

		$dir = $dataFolder . "logs/debug/";
		if(!is_dir($dir)){
			@mkdir($dir, 0777, true);
		}

		$timestamp = date("Y-m-d_H-i-s");
		self::$logPath = $dir . "network_debug_" . $timestamp . ".log";
		self::$latestPath = $dir . "latest_network_debug.log";

		self::$fileHandle = @fopen(self::$logPath, "a");
		self::$latestHandle = @fopen(self::$latestPath, "w");
		self::log("SYSTEM", "Network Debugger initialized. Logging to " . self::$logPath);
	}

	public static function isEnabled() : bool{
		return self::$enabled;
	}

	public static function setEnabled(bool $val) : void{
		self::$enabled = $val;
	}

	public static function log(string $category, string $message) : void{
		if(!self::$enabled){
			return;
		}

		$micro = microtime(true);
		$time = date("Y-m-d H:i:s", (int) $micro) . "." . sprintf("%03d", (int) (round($micro - (int) $micro, 3) * 1000));
		$rawLine = "[$time] [NET-DEBUG][$category] $message\n";

		if(self::$fileHandle !== null){
			@fwrite(self::$fileHandle, $rawLine);
		}
		if(self::$latestHandle !== null){
			@fwrite(self::$latestHandle, $rawLine);
		}elseif(self::$latestPath !== ""){
			@file_put_contents(self::$latestPath, $rawLine, FILE_APPEND);
		}

		
		if(isset(self::NOISY_CONSOLE_CATEGORIES[$category])){
			return;
		}
		if(($category === "MCPE-RECV" || $category === "MCPE-SEND") && (
			strpos($message, "PlayerAuthInputPacket") !== false ||
			strpos($message, "MovePlayerPacket") !== false ||
			strpos($message, "InteractPacket") !== false ||
			strpos($message, "BatchPacket") !== false ||
			strpos($message, "OldBatchPacket") !== false
		)){
			return;
		}

		try{
			$server = Server::getInstance();
			if($server !== null && $server->getLogger() !== null){
				$server->getLogger()->info(TextFormat::YELLOW . "[NET-DEBUG][$category] " . TextFormat::WHITE . $message);
			}
		}catch(\Throwable $e){
			
		}
	}

	public static function logBatchSend(int $protocol, array $receivers, object $packet) : void{
		if(!self::$enabled){
			return;
		}
		$name = method_exists($packet, "getName") ? $packet->getName() : get_class($packet);
		if(!isset(self::IMPORTANT_BATCH_PACKETS[$name])){
			return;
		}
		$names = [];
		foreach($receivers as $r){
			$names[] = method_exists($r, "getName") ? $r->getName() : "?";
			if(count($names) >= 5){
				$names[] = "...";
				break;
			}
		}
		$pid = method_exists($packet, "pid") ? sprintf("0x%02x", $packet->pid()) : "?";
		self::log("BATCH-SEND", "To [" . implode(",", $names) . "] (Protocol: $protocol) | $name (PID: $pid)");
	}

	public static function writeLogDirect(string $message) : void{
		if(!self::$enabled){
			return;
		}
		$micro = microtime(true);
		$time = date("Y-m-d H:i:s", (int) $micro) . "." . sprintf("%03d", (int) (round($micro - (int) $micro, 3) * 1000));
		$rawLine = "[$time] $message\n";

		if(self::$fileHandle !== null){
			@fwrite(self::$fileHandle, $rawLine);
		}
		if(self::$latestHandle !== null){
			@fwrite(self::$latestHandle, $rawLine);
		}elseif(self::$latestPath !== ""){
			@file_put_contents(self::$latestPath, $rawLine, FILE_APPEND);
		}
	}

	public static function getLogPath() : string{
		return self::$logPath;
	}

	public static function getLatestPath() : string{
		return self::$latestPath;
	}

	public static function close() : void{
		if(self::$fileHandle !== null){
			self::log("SYSTEM", "Network Debugger closed. Session log saved.");
			@fclose(self::$fileHandle);
			self::$fileHandle = null;
		}
		if(self::$latestHandle !== null){
			@fclose(self::$latestHandle);
			self::$latestHandle = null;
		}
	}
}
