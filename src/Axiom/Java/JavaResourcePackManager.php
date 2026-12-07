<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java;

use pocketmine\Server;
use pocketmine\utils\UUID;
use function basename;
use function file_get_contents;
use function filemtime;
use function filesize;
use function glob;
use function is_array;
use function is_dir;
use function is_file;
use function md5;
use function mkdir;
use function natsort;
use function preg_match;
use function reset;
use function round;
use function sha1;
use function strlen;
use function trim;
use const DIRECTORY_SEPARATOR;

/**
 * Manages Java Edition custom resource packs (external HTTPS URL or auto-loaded .zip
 * inside resource_packs/java_packs/ exposed via /axiom-java-pack.zip).
 */
final class JavaResourcePackManager{

	private static ?string $cachedBytes = null;
	private static string $cachedSha1 = "";
	private static string $cachedUuidBin = "";
	private static string $cachedSourcePath = "";
	private static int $cachedMtime = 0;

	public static function init(Server $server) : void{
		$dir = $server->getDataPath() . "resource_packs" . DIRECTORY_SEPARATOR . "java_packs";
		if(!is_dir($dir)){
			@mkdir($dir, 0777, true);
		}
		if(!(bool) $server->getAdvancedProperty("resource-packs.java.enabled", true)){
			return;
		}
		self::ensureLoaded($server);
		if(self::$cachedBytes !== null && self::$cachedSourcePath !== ""){
			$sizeKb = round(strlen(self::$cachedBytes) / 1024, 1);
			$server->getLogger()->info("Loaded Java resource pack: " . basename(self::$cachedSourcePath) . " ({$sizeKb} KB) -> /axiom-java-pack.zip");
		}
	}

	private static function findLocalPackPath(Server $server) : ?string{
		$configuredFile = trim((string) $server->getAdvancedProperty("resource-packs.java.file", ""));
		if($configuredFile !== ""){
			$candidate = ($configuredFile[0] === "/" || preg_match('/^[A-Za-z]:[\\\\\/]/', $configuredFile) === 1)
				? $configuredFile
				: ($server->getDataPath() . $configuredFile);
			return is_file($candidate) ? $candidate : null;
		}

		$dataPath = $server->getDataPath();
		$candidates = [
			$dataPath . "resource_packs" . DIRECTORY_SEPARATOR . "java_packs",
			$dataPath . "resource_packs" . DIRECTORY_SEPARATOR . "java",
			$dataPath . "java_packs",
		];
		foreach($candidates as $dir){
			if(!is_dir($dir)){
				continue;
			}
			$zips = glob($dir . DIRECTORY_SEPARATOR . "*.zip");
			if(is_array($zips) && count($zips) > 0){
				natsort($zips);
				$first = reset($zips);
				if(is_string($first) && is_file($first)){
					return $first;
				}
			}
		}
		return null;
	}

	private static function ensureLoaded(Server $server) : void{
		$path = self::findLocalPackPath($server);
		if($path === null){
			self::$cachedBytes = null;
			self::$cachedSha1 = "";
			self::$cachedUuidBin = "";
			self::$cachedSourcePath = "";
			self::$cachedMtime = 0;
			return;
		}
		$mtime = (int) @filemtime($path);
		$size = (int) @filesize($path);
		if(self::$cachedBytes !== null && self::$cachedSourcePath === $path && self::$cachedMtime === $mtime && strlen(self::$cachedBytes) === $size){
			return;
		}
		$bytes = @file_get_contents($path);
		if($bytes === false || $bytes === ""){
			self::$cachedBytes = null;
			return;
		}
		self::$cachedBytes = $bytes;
		self::$cachedSha1 = sha1($bytes);
		$hex = md5("axiom-java-pack:" . basename($path) . ":" . self::$cachedSha1);
		self::$cachedUuidBin = UUID::fromString(
			substr($hex, 0, 8) . "-" . substr($hex, 8, 4) . "-4" . substr($hex, 13, 3) . "-8" . substr($hex, 17, 3) . "-" . substr($hex, 20, 12)
		)->toBinary();
		self::$cachedSourcePath = $path;
		self::$cachedMtime = $mtime;
	}

	public static function getLocalPackBytes() : ?string{
		$server = Server::getInstance();
		if($server !== null){
			self::ensureLoaded($server);
		}
		return self::$cachedBytes;
	}

	/**
	 * Resolves resource pack metadata to push during Java Configuration phase, or null if disabled/unconfigured.
	 *
	 * @return array{uuidBin: string, url: string, sha1: string, forced: bool, prompt: string}|null
	 */
	public static function resolveForSession(Server $server, string $handshakeHost, int $handshakePort) : ?array{
		if(!(bool) $server->getAdvancedProperty("resource-packs.java.enabled", true)){
			return null;
		}
		$forced = (bool) $server->getAdvancedProperty("resource-packs.java.forced", false);
		$prompt = trim((string) $server->getAdvancedProperty("resource-packs.java.prompt", ""));
		$url = trim((string) $server->getAdvancedProperty("resource-packs.java.url", ""));
		$sha1 = trim((string) $server->getAdvancedProperty("resource-packs.java.sha1", ""));
		$uuidStr = trim((string) $server->getAdvancedProperty("resource-packs.java.uuid", ""));

		if($url !== ""){
			$hex = md5("axiom-java-url:" . $url);
			$uuidBin = $uuidStr !== ""
				? UUID::fromString($uuidStr)->toBinary()
				: UUID::fromString(substr($hex, 0, 8) . "-" . substr($hex, 8, 4) . "-4" . substr($hex, 13, 3) . "-8" . substr($hex, 17, 3) . "-" . substr($hex, 20, 12))->toBinary();
			return [
				"uuidBin" => $uuidBin,
				"url" => $url,
				"sha1" => $sha1,
				"forced" => $forced,
				"prompt" => $prompt,
			];
		}

		self::ensureLoaded($server);
		if(self::$cachedBytes === null){
			return null;
		}

		$publicAddr = trim((string) $server->getAdvancedProperty("server-list.address", ""));
		$host = $handshakeHost !== "" ? $handshakeHost : ($publicAddr !== "" ? $publicAddr : "127.0.0.1");
		if(strpos($host, ":") !== false && $host[0] !== "["){
			$host = "[" . $host . "]";
		}
		$httpPort = $server->getPort();
		$packUrl = "http://" . $host . ":" . $httpPort . "/axiom-java-pack.zip";

		return [
			"uuidBin" => $uuidStr !== "" ? UUID::fromString($uuidStr)->toBinary() : self::$cachedUuidBin,
			"url" => $packUrl,
			"sha1" => self::$cachedSha1,
			"forced" => $forced,
			"prompt" => $prompt,
		];
	}
}
