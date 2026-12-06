<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\World;

use pocketmine\command\CommandSender;
use pocketmine\level\Level;
use pocketmine\Server;
use function count;
use function floor;
use function max;
use function microtime;
use function min;
use function round;

/**
 * Throttled async chunk pre-generator (/pregen) that keeps player chunk queues responsive
 * and periodically saves/unloads unused generated chunks to bound VPS RAM usage.
 */
final class PregenManager{

	private static ?array $job = null;

	public static function isRunning() : bool{
		return self::$job !== null;
	}

	public static function start(Server $server, Level $level, int $radiusChunks, int $batchSize = 6, ?CommandSender $initiator = null) : bool{
		if(self::$job !== null){
			return false;
		}
		$radiusChunks = max(1, min(256, $radiusChunks));
		$batchSize = max(1, min(32, $batchSize));

		$spawn = $level->getSafeSpawn();
		$centerX = ((int) floor($spawn->x)) >> 4;
		$centerZ = ((int) floor($spawn->z)) >> 4;
		$diameter = ($radiusChunks * 2) + 1;
		$total = $diameter * $diameter;

		self::$job = [
			"levelId" => $level->getId(),
			"levelName" => $level->getFolderName(),
			"centerX" => $centerX,
			"centerZ" => $centerZ,
			"radius" => $radiusChunks,
			"batchSize" => $batchSize,
			"x" => -$radiusChunks,
			"z" => -$radiusChunks,
			"done" => 0,
			"generated" => 0,
			"total" => $total,
			"lastPctReported" => -10,
			"unsaved" => 0,
			"startTime" => microtime(true),
			"initiatorName" => $initiator !== null ? $initiator->getName() : null,
		];
		return true;
	}

	public static function stop() : ?array{
		$prev = self::$job;
		self::$job = null;
		return $prev;
	}

	public static function getStatus() : ?array{
		return self::$job;
	}

	public static function tick(Server $server) : void{
		if(self::$job === null){
			return;
		}
		$job = &self::$job;
		$level = $server->getLevel($job["levelId"]);
		if($level === null || $level->isClosed()){
			$server->getLogger()->warning("[Pregen] World '" . $job["levelName"] . "' was unloaded; pre-generation stopped.");
			self::$job = null;
			return;
		}

		$pool = $server->getAsyncPool();
		$maxQueue = max(8, $pool->getSize() * 6);
		if($pool->getPendingTaskCount() >= $maxQueue){
			return;
		}

		$r = $job["radius"];
		$queuedThisTick = 0;
		$batchLimit = $job["batchSize"];

		while($job["x"] <= $r && $queuedThisTick < $batchLimit){
			$cx = $job["centerX"] + $job["x"];
			$cz = $job["centerZ"] + $job["z"];

			if($level->isChunkPopulated($cx, $cz)){
				$job["done"]++;
			}else{
				$level->loadChunk($cx, $cz, true);
				if($level->populateChunk($cx, $cz, true)){
					$job["generated"]++;
					$job["unsaved"]++;
				}
				$job["done"]++;
				$queuedThisTick++;
			}

			$job["z"]++;
			if($job["z"] > $r){
				$job["z"] = -$r;
				$job["x"]++;
			}
		}

		if($job["unsaved"] >= 64){
			$level->saveChunks();
			foreach($level->getChunks() as $chunk){
				if(count($level->getChunkLoaders($chunk->getX(), $chunk->getZ())) === 0){
					$level->unloadChunk($chunk->getX(), $chunk->getZ(), true, false);
				}
			}
			$job["unsaved"] = 0;
		}

		$pct = (int) floor(($job["done"] / max(1, $job["total"])) * 100);
		if($pct >= $job["lastPctReported"] + 10 || $job["x"] > $r){
			$job["lastPctReported"] = $pct;
			$msg = "§b[Pregen]§f {$job['levelName']}: §a{$job['done']}/{$job['total']} chunks ({$pct}%)§7 (new: {$job['generated']})";
			self::notify($server, $job["initiatorName"], $msg);
		}

		if($job["x"] > $r){
			$level->saveChunks();
			$elapsed = round(microtime(true) - $job["startTime"], 2);
			$doneMsg = "§a[Pregen] Completed '{$job['levelName']}' ({$job['total']} chunks, {$job['generated']} generated) in {$elapsed}s.";
			self::notify($server, $job["initiatorName"], $doneMsg);
			self::$job = null;
		}
	}

	private static function notify(Server $server, ?string $initiatorName, string $message) : void{
		$server->getLogger()->info($message);
		if($initiatorName !== null && $initiatorName !== "CONSOLE"){
			$player = $server->getPlayerExact($initiatorName);
			if($player !== null && $player->isOnline()){
				$player->sendMessage($message);
			}
		}
	}
}
