<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network;

use pocketmine\Server;
use pocketmine\utils\MainLogger;
use pocketmine\utils\TextFormat;
use function bin2hex;
use function chr;
use function count;
use function date;
use function fclose;
use function file_put_contents;
use function fopen;
use function fwrite;
use function get_class;
use function implode;
use function is_dir;
use function max;
use function method_exists;
use function microtime;
use function min;
use function mkdir;
use function ord;
use function round;
use function sprintf;
use function str_pad;
use function str_repeat;
use function strlen;
use function strpos;
use function strtolower;
use function substr;
use function trim;
use const FILE_APPEND;
use const STR_PAD_RIGHT;

class NetworkDebugger{
	public const MODE_OFF = "off";
	public const MODE_NORMAL = "normal";
	public const MODE_DEEP = "deep";
	public const MODE_HEX = "hex";

	private static bool $enabled = false;
	private static string $mode = self::MODE_NORMAL;
	private static bool $hexDump = false;
	private static int $hexMaxBytes = 512;
	private static bool $rawLog = true;
	private static string $dataFolder = "";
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
		"JAVA-RECV" => true,
		"JAVA-SEND" => true,
		"HEX-DUMP" => true,
	];

	private const DEEP_ONLY_CATEGORIES = [
		"UDP-RECV" => true,
		"UDP-SEND" => true,
		"RAKNET-ENCAPSULATED" => true,
		"NETHERNET-RECV" => true,
		"NETHERNET-SEND" => true,
		"JAVA-RECV" => true,
		"JAVA-SEND" => true,
		"BATCH-UNPACK" => true,
	];

	private const IMPORTANT_BATCH_PACKETS = [
		"UpdateBlockPacket" => true,
		"LevelEventPacket" => true,
		"LevelSoundEventPacket" => true,
		"AnimatePacket" => true,
		"ActorEventPacket" => true,
		"InventoryContentPacket" => true,
		"CraftingDataPacket" => true,
		"DisconnectPacket" => true,
		"PlayStatusPacket" => true,
		"UpdateAttributesPacket" => true,
		"SetActorMotionPacket" => true,
		"MobEffectPacket" => true,
		"SetHealthPacket" => true,
		"PlayerListPacket" => true,
		"PlayerSkinPacket" => true,
	];

	public static function init(
		string $dataFolder,
		bool $enabled = true,
		string $mode = self::MODE_NORMAL,
		bool $hexDump = false,
		int $hexMaxBytes = 512,
		bool $rawLog = true
	) : void{
		self::$dataFolder = $dataFolder;
		self::$hexMaxBytes = max(0, $hexMaxBytes);
		self::$rawLog = $rawLog;

		$normalized = self::normalizeMode($mode);
		if(!$enabled || $normalized === self::MODE_OFF){
			self::$enabled = false;
			self::$mode = self::MODE_OFF;
			self::$hexDump = false;
			return;
		}

		self::$enabled = true;
		self::$mode = $normalized;
		self::$hexDump = $hexDump || ($normalized === self::MODE_HEX);
		if(self::$hexDump && self::$mode === self::MODE_NORMAL){
			self::$mode = self::MODE_HEX;
		}

		self::ensureLogHandles();
		self::log(
			"SYSTEM",
			"Network Debugger initialized (mode=" . self::$mode . ", hex=" . (self::$hexDump ? "on" : "off") . ", hexMaxBytes=" . self::$hexMaxBytes . ", rawLog=" . (self::$rawLog ? "on" : "off") . "). Logging to " . self::$logPath
		);
	}

	private static function ensureLogHandles() : void{
		if(self::$fileHandle !== null || self::$dataFolder === ""){
			return;
		}
		$dir = self::$dataFolder . "logs/debug/";
		if(!is_dir($dir)){
			@mkdir($dir, 0777, true);
		}
		$timestamp = date("Y-m-d_H-i-s");
		self::$logPath = $dir . "network_debug_" . $timestamp . ".log";
		self::$latestPath = $dir . "latest_network_debug.log";

		self::$fileHandle = @fopen(self::$logPath, "a");
		self::$latestHandle = @fopen(self::$latestPath, "w");
	}

	public static function normalizeMode(string $mode) : string{
		return match(strtolower(trim($mode))){
			"off", "0", "false", "disabled" => self::MODE_OFF,
			"deep", "detail", "detailed", "verbose" => self::MODE_DEEP,
			"hex", "raw", "full", "trace" => self::MODE_HEX,
			default => self::MODE_NORMAL,
		};
	}

	public static function isEnabled() : bool{
		return self::$enabled;
	}

	public static function isDeepEnabled() : bool{
		return self::$enabled && (self::$mode === self::MODE_DEEP || self::$mode === self::MODE_HEX);
	}

	public static function isHexEnabled() : bool{
		return self::$enabled && self::$hexDump;
	}

	public static function getMode() : string{
		return self::$enabled ? self::$mode : self::MODE_OFF;
	}

	public static function setMode(string $mode) : void{
		$normalized = self::normalizeMode($mode);
		if($normalized === self::MODE_OFF){
			self::$enabled = false;
			self::$mode = self::MODE_OFF;
			self::$hexDump = false;
			return;
		}
		self::$enabled = true;
		self::$mode = $normalized;
		self::$hexDump = ($normalized === self::MODE_HEX);
		self::ensureLogHandles();
	}

	public static function setEnabled(bool $val) : void{
		self::$enabled = $val;
		if($val){
			if(self::$mode === self::MODE_OFF){
				self::$mode = self::MODE_NORMAL;
			}
			self::ensureLogHandles();
		}
	}

	public static function setHexDump(bool $enabled) : void{
		self::$hexDump = $enabled;
		if($enabled && self::$enabled){
			self::$mode = self::MODE_HEX;
			self::ensureLogHandles();
		}
	}

	public static function getHexMaxBytes() : int{
		return self::$hexMaxBytes;
	}

	public static function setHexMaxBytes(int $maxBytes) : void{
		self::$hexMaxBytes = max(0, $maxBytes);
	}

	public static function isRawLogEnabled() : bool{
		return self::$rawLog;
	}

	public static function setRawLog(bool $enabled) : void{
		self::$rawLog = $enabled;
	}

	public static function formatHexDump(string $bytes, int $maxBytes = -1) : string{
		$totalLen = strlen($bytes);
		if($totalLen === 0){
			return "  <empty 0 bytes>";
		}
		if($maxBytes < 0){
			$maxBytes = self::$hexMaxBytes;
		}
		$limit = ($maxBytes > 0) ? min($totalLen, $maxBytes) : $totalLen;
		$lines = [];
		for($offset = 0; $offset < $limit; $offset += 16){
			$chunk = substr($bytes, $offset, min(16, $limit - $offset));
			$hexCols = [];
			$ascii = "";
			$chunkLen = strlen($chunk);
			for($i = 0; $i < $chunkLen; ++$i){
				$b = ord($chunk[$i]);
				$hexCols[] = sprintf("%02X", $b);
				$ascii .= ($b >= 0x20 && $b <= 0x7e) ? chr($b) : ".";
			}
			$left = implode(" ", array_slice($hexCols, 0, 8));
			$right = implode(" ", array_slice($hexCols, 8, 8));
			$hexPart = str_pad($left, 23, " ", STR_PAD_RIGHT) . "  " . str_pad($right, 23, " ", STR_PAD_RIGHT);
			$lines[] = sprintf("  %04X: %s | %s", $offset, $hexPart, $ascii);
		}
		if($limit < $totalLen){
			$lines[] = "  ... (" . ($totalLen - $limit) . " more bytes, total=$totalLen bytes)";
		}
		return implode("\n", $lines);
	}

	public static function logHex(string $category, string $summary, string $rawBytes, bool $force = false) : void{
		if(!$force && !self::isHexEnabled()){
			return;
		}
		if(!self::$enabled && !$force){
			return;
		}
		self::ensureLogHandles();

		$micro = microtime(true);
		$time = date("Y-m-d H:i:s", (int) $micro) . "." . sprintf("%03d", (int) (round($micro - (int) $micro, 3) * 1000));
		$totalLen = strlen($rawBytes);
		$dump = self::formatHexDump($rawBytes, self::$hexMaxBytes);
		$block = "[$time] [NET-DEBUG][$category] $summary (len=$totalLen)\n$dump\n";

		self::writeRawLine($block);
		self::appendToServerRawLog("[NET-DEBUG][$category] $summary (len=$totalLen)\n$dump");
	}

	public static function log(string $category, string $message) : void{
		if(!self::$enabled){
			return;
		}
		if(self::$mode === self::MODE_NORMAL && isset(self::DEEP_ONLY_CATEGORIES[$category])){
			return;
		}

		$micro = microtime(true);
		$time = date("Y-m-d H:i:s", (int) $micro) . "." . sprintf("%03d", (int) (round($micro - (int) $micro, 3) * 1000));
		$rawLine = "[$time] [NET-DEBUG][$category] $message\n";

		self::writeRawLine($rawLine);
		self::appendToServerRawLog("[NET-DEBUG][$category] $message");

		if(isset(self::NOISY_CONSOLE_CATEGORIES[$category])){
			return;
		}
		if(($category === "MCPE-RECV" || $category === "MCPE-SEND") && !self::isDeepEnabled() && (
			strpos($message, "PlayerAuthInputPacket") !== false ||
			strpos($message, "MovePlayerPacket") !== false ||
			strpos($message, "InteractPacket") !== false ||
			strpos($message, "BatchPacket") !== false ||
			strpos($message, "OldBatchPacket") !== false
		)){
			return;
		}
		if(($category === "MCPE-RECV" || $category === "MCPE-SEND") && (
			strpos($message, "PlayerAuthInputPacket") !== false ||
			strpos($message, "MovePlayerPacket") !== false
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
		if(!self::isDeepEnabled() && !isset(self::IMPORTANT_BATCH_PACKETS[$name])){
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
		if(self::isHexEnabled() && isset($packet->buffer) && is_string($packet->buffer) && $packet->buffer !== ""){
			self::logHex("HEX-S2C-BATCH", "To [" . implode(",", $names) . "] proto=$protocol $name ($pid)", $packet->buffer);
		}
	}

	public static function writeLogDirect(string $message) : void{
		if(!self::$enabled){
			return;
		}
		$micro = microtime(true);
		$time = date("Y-m-d H:i:s", (int) $micro) . "." . sprintf("%03d", (int) (round($micro - (int) $micro, 3) * 1000));
		$rawLine = "[$time] $message\n";

		self::writeRawLine($rawLine);
		self::appendToServerRawLog($message);
	}

	private static function writeRawLine(string $rawLine) : void{
		if(self::$fileHandle !== null){
			@fwrite(self::$fileHandle, $rawLine);
		}
		if(self::$latestHandle !== null){
			@fwrite(self::$latestHandle, $rawLine);
		}elseif(self::$latestPath !== ""){
			@file_put_contents(self::$latestPath, $rawLine, FILE_APPEND);
		}
	}

	private static function appendToServerRawLog(string $line) : void{
		if(!self::$rawLog){
			return;
		}
		try{
			$server = Server::getInstance();
			if($server !== null){
				$logger = $server->getLogger();
				if($logger instanceof MainLogger){
					$logger->writeRawOnly($line);
				}
			}
		}catch(\Throwable $e){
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
