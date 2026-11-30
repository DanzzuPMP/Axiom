<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Telemetry;

use pocketmine\Server;
use pocketmine\utils\Internet;
use Throwable;
use function bin2hex;
use function chr;
use function file_get_contents;
use function file_put_contents;
use function is_file;
use function json_encode;
use function max;
use function ord;
use function random_bytes;
use function rtrim;
use function sprintf;
use function substr;
use function time;
use function trim;
use const PHP_OS_FAMILY;
use const pocketmine\BASE_VERSION;
use const pocketmine\DATA;

final class TelemetryManager{

	private static ?string $serverId = null;
	private static string $cachedRemoteUrl = "";
	private static string $cachedRemoteKey = "";
	private static int $lastLookupAt = 0;
	private static int $intervalTicks = 1800;
	private static int $nextHeartbeatTick = -1;

	public static function start(Server $server) : void{
		if(!(bool) $server->getProperty("telemetry.enabled", true) || !Internet::$online){
			self::$nextHeartbeatTick = -1;
			return;
		}
		$intervalSeconds = max(60, (int) $server->getProperty("telemetry.interval", 90));
		self::$intervalTicks = $intervalSeconds * 20;
		self::$nextHeartbeatTick = 300;
	}

	public static function tick(Server $server, int $currentTick) : void{
		if(self::$nextHeartbeatTick < 0 || $currentTick < self::$nextHeartbeatTick){
			return;
		}
		self::$nextHeartbeatTick = $currentTick + self::$intervalTicks;
		self::dispatch($server);
	}

	public static function cacheRemoteConfig(string $url, string $key) : void{
		self::$cachedRemoteUrl = rtrim(trim($url), "/");
		self::$cachedRemoteKey = trim($key);
		self::$lastLookupAt = time();
	}

	public static function markRemoteConfigChecked() : void{
		self::$lastLookupAt = time();
	}

	public static function buildPayload(Server $server) : array{
		$bedrockPlayers = 0;
		$javaPlayers = 0;
		foreach($server->getOnlinePlayers() as $player){
			if($player->isJavaClient()){
				$javaPlayers++;
			}else{
				$bedrockPlayers++;
			}
		}
		return [
			"p_server_id" => self::getOrCreateServerId($server),
			"p_version" => "AV" . BASE_VERSION,
			"p_os" => PHP_OS_FAMILY,
			"p_bedrock" => $bedrockPlayers,
			"p_java" => $javaPlayers
		];
	}

	public static function dispatch(Server $server) : void{
		if(!Internet::$online || !(bool) $server->getProperty("telemetry.enabled", true)){
			return;
		}
		$url = trim((string) $server->getProperty("telemetry.supabase-url", ""));
		$key = trim((string) $server->getProperty("telemetry.supabase-anon-key", ""));
		if($url === "" || $key === ""){
			$url = self::$cachedRemoteUrl;
			$key = self::$cachedRemoteKey;
		}
		$allowLookup = ($url === "" || $key === "") && ((time() - self::$lastLookupAt) >= 900);
		if($url === "" && !$allowLookup){
			return;
		}
		if($allowLookup){
			self::$lastLookupAt = time();
		}
		$payload = json_encode(self::buildPayload($server));
		if($payload === false){
			return;
		}
		$server->getAsyncPool()->submitTask(new TelemetryTask($url, $key, $payload, $allowLookup));
	}

	public static function getOrCreateServerId(Server $server) : string{
		if(self::$serverId !== null){
			return self::$serverId;
		}
		$idFile = (defined('pocketmine\\DATA') ? DATA : $server->getDataPath()) . ".axiom_server_id";
		if(is_file($idFile)){
			$existing = trim((string) @file_get_contents($idFile));
			if($existing !== ""){
				return self::$serverId = $existing;
			}
		}
		try{
			$b = random_bytes(16);
			$b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
			$b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
			$hex = bin2hex($b);
			$uuid = sprintf(
				"%s-%s-%s-%s-%s",
				substr($hex, 0, 8),
				substr($hex, 8, 4),
				substr($hex, 12, 4),
				substr($hex, 16, 4),
				substr($hex, 20, 12)
			);
			@file_put_contents($idFile, $uuid);
			return self::$serverId = $uuid;
		}catch(Throwable $e){
			return self::$serverId = $server->getServerUniqueId()->toString();
		}
	}
}
