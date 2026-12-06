<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Backup;

use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use pocketmine\utils\TextFormat;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Throwable;
use ZipArchive;
use function basename;
use function class_exists;
use function count;
use function date;
use function dirname;
use function file_exists;
use function filesize;
use function glob;
use function is_dir;
use function is_string;
use function mkdir;
use function round;
use function sort;
use function strlen;
use function strpos;
use function str_replace;
use function unlink;

/**
 * Background ZIP archive creator & retention rotator for world backups (#13).
 */
final class BackupTask extends AsyncTask{

	/**
	 * @param string $worldsJson JSON-encoded list<array{name: string, path: string}>
	 */
	public function __construct(
		private string $backupDir,
		private string $worldsJson,
		private int $maxKeep,
		private bool $excludeLogs,
		private ?string $initiatorName = null
	){}

	public function onRun() : void{
		if(!class_exists(ZipArchive::class)){
			$this->setResult(["ok" => false, "error" => "PHP ZipArchive extension is unavailable."]);
			return;
		}
		$worlds = json_decode($this->worldsJson, true);
		if(!is_array($worlds) || count($worlds) === 0){
			$this->setResult(["ok" => false, "error" => "No worlds matched for backup."]);
			return;
		}
		if(!is_dir($this->backupDir) && !@mkdir($this->backupDir, 0755, true)){
			$this->setResult(["ok" => false, "error" => "Could not create backup directory."]);
			return;
		}

		$archiveName = "axiom_backup_" . date("Y-m-d_H-i-s") . ".zip";
		$archivePath = $this->backupDir . "/" . $archiveName;
		$zip = new ZipArchive();
		if($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true){
			$this->setResult(["ok" => false, "error" => "Failed opening backup archive $archivePath."]);
			return;
		}

		$fileCount = 0;
		try{
			foreach($worlds as $entry){
				$wName = (string) ($entry["name"] ?? "");
				$wPath = (string) ($entry["path"] ?? "");
				if($wName === "" || $wPath === "" || !is_dir($wPath)){
					continue;
				}
				$realBase = realpath($wPath);
				if(!is_string($realBase)){
					continue;
				}
				$iter = new RecursiveIteratorIterator(
					new RecursiveDirectoryIterator($realBase, RecursiveDirectoryIterator::SKIP_DOTS),
					RecursiveIteratorIterator::LEAVES_ONLY
				);
				$baseLen = strlen($realBase) + 1;
				/** @var SplFileInfo $file */
				foreach($iter as $file){
					if(!$file->isFile()){
						continue;
					}
					$full = $file->getRealPath();
					if(!is_string($full)){
						continue;
					}
					$rel = str_replace("\\", "/", substr($full, $baseLen));
					if($rel === "session.lock" || ($this->excludeLogs && strpos($rel, ".log") !== false)){
						continue;
					}
					$zip->addFile($full, "worlds/" . $wName . "/" . $rel);
					++$fileCount;
				}
			}
			$zip->close();
		}catch(Throwable $e){
			@$zip->close();
			@unlink($archivePath);
			$this->setResult(["ok" => false, "error" => $e->getMessage()]);
			return;
		}

		$pruned = 0;
		$archives = glob($this->backupDir . "/axiom_backup_*.zip");
		if(is_array($archives) && count($archives) > $this->maxKeep){
			sort($archives);
			while(count($archives) > $this->maxKeep){
				$oldest = array_shift($archives);
				if(is_string($oldest) && @unlink($oldest)){
					++$pruned;
				}
			}
		}

		$sizeBytes = file_exists($archivePath) ? (int) filesize($archivePath) : 0;
		$this->setResult([
			"ok" => true,
			"file" => $archiveName,
			"path" => $archivePath,
			"files" => $fileCount,
			"sizeMb" => round($sizeBytes / 1048576, 2),
			"pruned" => $pruned,
		]);
	}

	public function onCompletion(Server $server) : void{
		BackupManager::markFinished();
		$res = $this->getResult();
		if(!is_array($res) || !($res["ok"] ?? false)){
			$msg = TextFormat::RED . "[Backup] Failed: " . (string) ($res["error"] ?? "unknown error");
			$server->getLogger()->warning("[Backup] " . (string) ($res["error"] ?? "unknown error"));
		}else{
			$msg = TextFormat::GREEN . "[Backup] Saved {$res['file']} ({$res['sizeMb']} MB, {$res['files']} files"
				. ($res["pruned"] > 0 ? ", pruned {$res['pruned']} old" : "") . ").";
			$server->getLogger()->info("[Backup] Saved {$res['file']} ({$res['sizeMb']} MB, {$res['files']} files).");
		}
		if($this->initiatorName !== null && $this->initiatorName !== "CONSOLE"){
			$p = $server->getPlayerExact($this->initiatorName);
			if($p !== null && $p->isOnline()){
				$p->sendMessage($msg);
			}
		}
	}
}
