<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom;

use Logger;
use Phar;
use pocketmine\utils\Internet;
use const pocketmine\BASE_VERSION;
use const pocketmine\BUILD_NUMBER;

final class StartupUpdater{

	private const ENDPOINT_PRIMARY = "https://axiommc.bond/version.json";
	private const ENDPOINT_GITHUB = "https://api.github.com/repos/DanzzuPMP/Axiom/releases/latest";

	public static function checkOnBoot(Logger $logger, string $dataPath, array $opts) : void{
		// Skip interactive startup network checks in automated/--no-wizard/--no-update-prompt launches.
		if(isset($opts["no-wizard"]) || isset($opts["no-update-prompt"]) || !Internet::$online){
			return;
		}

		$release = self::fetchLatestRelease();
		if($release === null){
			return;
		}

		$remoteTag = $release["tag"];
		if(!self::isNewerVersion($remoteTag, BASE_VERSION)){
			return;
		}

		$logger->warning("==================================================");
		$logger->warning("A newer Axiom update is available: " . $remoteTag . " (current: AV" . BASE_VERSION . ")");
		if($release["details_url"] !== ""){
			$logger->warning("Release notes: " . $release["details_url"]);
		}
		$logger->warning("Running an older version keeps previously fixed bugs active.");
		$logger->warning("==================================================");

		echo "[Axiom Updater] Download and install " . $remoteTag . " now? [y/N]: ";
		$answer = strtolower(trim((string) @fgets(STDIN)));
		if($answer !== "y" && $answer !== "yes"){
			$logger->warning("[Axiom Updater] Keeping AV" . BASE_VERSION . ". Note: older bugs may still occur until you update.");
			return;
		}

		$runningPhar = class_exists(Phar::class, false) ? Phar::running(false) : "";
		$preferredName = $runningPhar !== "" ? basename($runningPhar) : "Axiom.phar";
		$asset = self::selectAsset($release["assets"], $preferredName);
		if($asset === null){
			$logger->error("[Axiom Updater] Could not find a downloadable PHAR asset for " . $remoteTag . ".");
			return;
		}

		$logger->info("[Axiom Updater] Downloading " . $asset["name"] . " (" . $remoteTag . ")...");
		$err = "";
		$httpCode = 0;
		$headers = [];
		$binary = Internet::getURL($asset["url"], 30, [
			"Accept: application/octet-stream",
			"User-Agent: Axiom-Updater/" . BASE_VERSION
		], $err, $headers, $httpCode);

		if(!is_string($binary) || strlen($binary) < 102400 || ($httpCode !== 0 && $httpCode >= 400)){
			$logger->error("[Axiom Updater] Download failed" . ($err !== "" ? ": " . $err : "."));
			return;
		}
		if(strpos($binary, "__HALT_COMPILER();") === false){
			$logger->error("[Axiom Updater] Downloaded file is not a valid PHAR archive.");
			return;
		}
		if($release["sha256"] !== ""){
			$actualHash = hash("sha256", $binary);
			if(!hash_equals(strtolower($release["sha256"]), $actualHash)){
				$logger->error("[Axiom Updater] SHA-256 verification failed (expected " . $release["sha256"] . ", got " . $actualHash . ").");
				return;
			}
		}

		$targetPath = $runningPhar !== "" ? $runningPhar : rtrim($dataPath, "/\\") . DIRECTORY_SEPARATOR . $asset["name"];
		$tmpPath = $targetPath . ".update.tmp";
		if(@file_put_contents($tmpPath, $binary) === false){
			$logger->error("[Axiom Updater] Failed to write temporary update file: " . $tmpPath);
			return;
		}

		if(@rename($tmpPath, $targetPath)){
			$logger->info("[Axiom Updater] Successfully updated to " . $remoteTag . " at " . $targetPath);
			$logger->info("[Axiom Updater] Please start your server again to run " . $remoteTag . ".");
			exit(0);
		}

		$fallbackPath = rtrim($dataPath, "/\\") . DIRECTORY_SEPARATOR . $asset["name"] . "." . $remoteTag . ".new";
		@rename($tmpPath, $fallbackPath);
		$logger->warning("[Axiom Updater] Saved update to " . $fallbackPath . " because the active PHAR file is locked.");
		$logger->warning("[Axiom Updater] Stop the server, replace " . basename($targetPath) . " with the new file, and restart.");
		exit(0);
	}

	/**
	 * @return array{tag: string, details_url: string, sha256: string, assets: array<int, array{name: string, url: string}>}|null
	 */
	private static function fetchLatestRelease() : ?array{
		foreach([self::ENDPOINT_PRIMARY, self::ENDPOINT_GITHUB] as $url){
			$err = "";
			$httpCode = 0;
			$headers = [];
			$raw = Internet::getURL($url, 3, [
				"Accept: application/vnd.github+json, application/json",
				"User-Agent: Axiom-Updater/" . BASE_VERSION
			], $err, $headers, $httpCode);
			if(!is_string($raw) || $raw === "" || ($httpCode !== 0 && $httpCode >= 400)){
				continue;
			}
			$data = json_decode($raw, true);
			if(!is_array($data)){
				continue;
			}

			$tag = (string) ($data["tag_name"] ?? $data["tag"] ?? $data["version"] ?? "");
			if($tag === ""){
				continue;
			}

			$assets = [];
			if(isset($data["assets"]) && is_array($data["assets"])){
				foreach($data["assets"] as $a){
					if(is_array($a) && isset($a["name"]) && isset($a["browser_download_url"])){
						$assets[] = ["name" => (string) $a["name"], "url" => (string) $a["browser_download_url"]];
					}elseif(is_array($a) && isset($a["name"]) && isset($a["url"])){
						$assets[] = ["name" => (string) $a["name"], "url" => (string) $a["url"]];
					}
				}
			}elseif(isset($data["download_url"]) && is_string($data["download_url"])){
				$assets[] = ["name" => "Axiom.phar", "url" => $data["download_url"]];
			}

			$body = (string) ($data["body"] ?? "");
			$sha256 = (string) ($data["sha256"] ?? "");
			if($sha256 === "" && preg_match('/SHA-256:\s*`?([a-fA-F0-9]{64})`?/', $body, $m) === 1){
				$sha256 = strtolower($m[1]);
			}

			return [
				"tag" => $tag,
				"details_url" => (string) ($data["html_url"] ?? $data["details_url"] ?? ""),
				"sha256" => $sha256,
				"assets" => $assets,
			];
		}

		return null;
	}

	/**
	 * @param array<int, array{name: string, url: string}> $assets
	 * @return array{name: string, url: string}|null
	 */
	private static function selectAsset(array $assets, string $preferredName) : ?array{
		foreach($assets as $asset){
			if(strcasecmp($asset["name"], $preferredName) === 0){
				return $asset;
			}
		}
		foreach($assets as $asset){
			if(str_ends_with(strtolower($asset["name"]), ".phar")){
				return $asset;
			}
		}
		return null;
	}

	public static function isNewerVersion(string $remoteTag, string $currentBaseVersion) : bool{
		$r = self::parseVersionTuple($remoteTag);
		$c = self::parseVersionTuple($currentBaseVersion);
		if($r === null || $c === null){
			return false;
		}
		for($i = 0; $i < 4; $i++){
			if($r[$i] > $c[$i]){
				return true;
			}
			if($r[$i] < $c[$i]){
				return false;
			}
		}
		return false;
	}

	/**
	 * @return array{0: int, 1: int, 2: int, 3: int}|null
	 */
	private static function parseVersionTuple(string $ver) : ?array{
		$clean = ltrim(trim($ver), "aAvV");
		if(preg_match('/^(\d+)\.(\d+)\.(\d+)(?:-(\d+))?/', $clean, $m) !== 1){
			return null;
		}
		return [(int) $m[1], (int) $m[2], (int) $m[3], isset($m[4]) ? (int) $m[4] : 0];
	}
}
