<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\command\CommandSender;
use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use pocketmine\utils\Internet;
use pocketmine\utils\TextFormat;
use Throwable;
use function dirname;
use function file_put_contents;
use function hash;
use function is_array;
use function is_string;
use function json_decode;
use function ltrim;
use function strlen;
use function strtolower;
use function version_compare;
use const pocketmine\BASE_VERSION;

final class AxiomUpdateTask extends AsyncTask{

	private const MANIFEST_URL = "https://axiommc.bond/data/version.json";

	public function __construct(
		private bool $downloadPhar,
		private string $targetPath,
		CommandSender $sender
	){
		$this->storeLocal($sender);
	}

	public function onRun() : void{
		try{
			$raw = Internet::getURL(self::MANIFEST_URL, 6);
			if(!is_string($raw) || $raw === ""){
				$this->setResult(["ok" => false, "error" => "Unable to reach axiommc.bond/data/version.json"]);
				return;
			}
			$meta = json_decode($raw, true);
			if(!is_array($meta) || !isset($meta["version"])){
				$this->setResult(["ok" => false, "error" => "Invalid version manifest JSON"]);
				return;
			}

			$latestVer = ltrim((string) $meta["version"], "AVav");
			$tagName = (string) ($meta["tag_name"] ?? ("AV" . $latestVer));
			$expectedSha = strtolower((string) ($meta["sha256"] ?? ""));
			$downloadUrl = "";
			foreach($meta["assets"] ?? [] as $asset){
				if(is_array($asset) && ($asset["name"] ?? "") === "PocketMine-MP.phar"){
					$downloadUrl = (string) ($asset["browser_download_url"] ?? "");
					break;
				}
			}
			if($downloadUrl === ""){
				$downloadUrl = "https://github.com/DanzzuPMP/Axiom/releases/download/" . $tagName . "/PocketMine-MP.phar";
			}

			$downloadedBytes = 0;
			$verified = false;
			if($this->downloadPhar){
				$pharBytes = Internet::getURL($downloadUrl, 25);
				if(!is_string($pharBytes) || strlen($pharBytes) < 1024 * 1024){
					$this->setResult(["ok" => false, "error" => "Failed to download PocketMine-MP.phar from $downloadUrl"]);
					return;
				}
				$actualSha = strtolower(hash("sha256", $pharBytes));
				if($expectedSha !== "" && $actualSha !== $expectedSha){
					$this->setResult(["ok" => false, "error" => "SHA-256 checksum mismatch (expected $expectedSha, got $actualSha)"]);
					return;
				}
				if(@file_put_contents($this->targetPath, $pharBytes) === false){
					$this->setResult(["ok" => false, "error" => "Failed to write " . $this->targetPath . " (check directory permissions under " . dirname($this->targetPath) . ")"]);
					return;
				}
				$downloadedBytes = strlen($pharBytes);
				$verified = true;
			}

			$this->setResult([
				"ok" => true,
				"latest" => $latestVer,
				"tag" => $tagName,
				"sha256" => $expectedSha,
				"htmlUrl" => (string) ($meta["html_url"] ?? "https://github.com/DanzzuPMP/Axiom/releases/latest"),
				"downloaded" => $this->downloadPhar,
				"bytes" => $downloadedBytes,
				"verified" => $verified,
				"targetPath" => $this->targetPath,
			]);
		}catch(Throwable $e){
			$this->setResult(["ok" => false, "error" => $e->getMessage()]);
		}
	}

	public function onCompletion(Server $server) : void{
		$sender = $this->fetchLocal();
		$res = $this->getResult();
		if(!($sender instanceof CommandSender) || !is_array($res)){
			return;
		}
		if(!($res["ok"] ?? false)){
			$sender->sendMessage(TextFormat::RED . "[AxiomUpdate] " . (string) ($res["error"] ?? "Unknown error"));
			return;
		}

		$current = ltrim((string) BASE_VERSION, "AVav");
		$latest = (string) $res["latest"];
		$cmp = version_compare($latest, $current);

		$sender->sendMessage(TextFormat::GOLD . "=== Axiom Update Check ===");
		$sender->sendMessage(TextFormat::GRAY . "Current: " . TextFormat::AQUA . "AV" . $current . TextFormat::GRAY . " | Latest: " . TextFormat::GREEN . $res["tag"]);
		if($cmp > 0){
			$sender->sendMessage(TextFormat::YELLOW . "New release available: " . $res["htmlUrl"]);
		}elseif($cmp === 0){
			$sender->sendMessage(TextFormat::GREEN . "You are running the latest official Axiom release.");
		}else{
			$sender->sendMessage(TextFormat::AQUA . "Running a newer local build than published " . $res["tag"] . ".");
		}
		if($res["downloaded"] && $res["verified"]){
			$mb = number_format($res["bytes"] / (1024 * 1024), 2);
			$sender->sendMessage(TextFormat::GREEN . "Downloaded & SHA-256 verified ($mb MB) -> " . $res["targetPath"]);
			$sender->sendMessage(TextFormat::YELLOW . "Run '/axiomupdate apply' to stage PocketMine-MP.phar (backup saved to PocketMine-MP.phar.bak), then restart.");
		}
	}
}
