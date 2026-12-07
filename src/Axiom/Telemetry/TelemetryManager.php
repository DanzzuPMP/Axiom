<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Telemetry;

use Axiom\Java\JavaServerIcon;
use pocketmine\Server;
use pocketmine\utils\Internet;
use pocketmine\utils\TextFormat;
use Throwable;
use function bin2hex;
use function chr;
use function count;
use function file_get_contents;
use function file_put_contents;
use function is_file;
use function json_encode;
use function ord;
use function random_bytes;
use function rtrim;
use function sprintf;
use function strlen;
use function substr;
use function time;
use function trim;
use const PHP_OS_FAMILY;
use const pocketmine\BASE_VERSION;
use const pocketmine\DATA;

final class TelemetryManager{

	private const DEFAULT_INTERVAL_SECONDS = 60;

	private static ?string $serverId = null;
	private static string $cachedRemoteUrl = "";
	private static string $cachedRemoteKey = "";
	private static string $cachedPublicIp = "";
	private static int $lastLookupAt = 0;
	private static int $publicListingBackoffUntil = 0;
	private static int $intervalTicks = 1200;
	private static int $nextHeartbeatTick = -1;

	public static function start(Server $server) : void{
		if(!Internet::$online){
			self::$nextHeartbeatTick = -1;
			return;
		}
		self::$intervalTicks = self::DEFAULT_INTERVAL_SECONDS * 20;
		self::$nextHeartbeatTick = 100;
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

	public static function cachePublicIp(string $ip) : void{
		$ip = trim($ip);
		if($ip !== "" && strlen($ip) <= 64){
			self::$cachedPublicIp = $ip;
		}
	}

	public static function backoffPublicListing(int $seconds = 900) : void{
		self::$publicListingBackoffUntil = time() + $seconds;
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

	public static function buildPublicListingPayload(Server $server) : ?array{
		if(!(bool) $server->getAdvancedProperty("server-list.enabled", false)){
			return null;
		}
		if(time() < self::$publicListingBackoffUntil){
			return null;
		}

		$bedrockPlayers = 0;
		$javaPlayers = 0;
		foreach($server->getOnlinePlayers() as $player){
			if($player->isJavaClient()){
				$javaPlayers++;
			}else{
				$bedrockPlayers++;
			}
		}

		$customName = trim((string) $server->getAdvancedProperty("server-list.name", ""));
		$name = $customName !== "" ? $customName : trim(TextFormat::clean($server->getMotd()));
		if($name === ""){
			$name = "Axiom Server";
		}

		$address = trim((string) $server->getAdvancedProperty("server-list.address", ""));
		if($address === "" && self::$cachedPublicIp !== ""){
			$address = self::$cachedPublicIp;
		}

		$bedrockPort = (int) $server->getAdvancedProperty("server-list.bedrock-port", 0);
		if($bedrockPort <= 0){
			$bedrockPort = $server->getPort();
		}

		$ipMode = strtolower(trim((string) $server->getAdvancedProperty("server-list.ip-mode", "single")));
		if($ipMode === "both" || $ipMode === "dual" || $ipMode === "split"){
			$javaPort = (int) $server->getAdvancedProperty("server-list.java-port", 0);
			if($javaPort <= 0){
				$javaPort = $server->getConfigInt("java-port", (int) $server->getProperty("java-port", 25565));
			}
		}else{
			$javaPort = 0;
		}

		$icon = "";
		if((bool) $server->getAdvancedProperty("server-list.share-icon", true)){
			$favicon = JavaServerIcon::getFavicon($server);
			if($favicon !== null && strlen($favicon) <= 32768){
				$icon = $favicon;
			}
		}

		return [
			"p_server_id" => self::getOrCreateServerId($server),
			"p_name" => substr($name, 0, 80),
			"p_address" => substr($address, 0, 128),
			"p_bedrock_port" => $bedrockPort,
			"p_java_port" => $javaPort,
			"p_version" => "AV" . BASE_VERSION,
			"p_online_players" => count($server->getOnlinePlayers()),
			"p_max_players" => $server->getMaxPlayers(),
			"p_bedrock_players" => $bedrockPlayers,
			"p_java_players" => $javaPlayers,
			"p_description" => substr(trim((string) $server->getAdvancedProperty("server-list.description", "")), 0, 180),
			"p_icon" => $icon
		];
	}

	public static function dispatch(Server $server) : void{
		if(!Internet::$online){
			return;
		}
		// Hardcoded exclusively to Axiom's telemetry endpoint without user-facing overrides
		$url = self::$cachedRemoteUrl;
		$key = self::$cachedRemoteKey;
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
		$publicPayloadArr = self::buildPublicListingPayload($server);
		$publicPayload = $publicPayloadArr !== null ? (string) json_encode($publicPayloadArr, JSON_UNESCAPED_SLASHES) : "";
		$needIpResolve = $publicPayloadArr !== null && ($publicPayloadArr["p_address"] ?? "") === "";
		$server->getAsyncPool()->submitTask(new TelemetryTask($url, $key, $payload, $allowLookup, $publicPayload, $needIpResolve));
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
