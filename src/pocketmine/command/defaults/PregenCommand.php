<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command\defaults;

use Axiom\World\PregenManager;
use pocketmine\command\CommandSender;
use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\utils\TextFormat;
use function count;
use function floor;
use function is_numeric;
use function strtolower;

class PregenCommand extends VanillaCommand{

	public function __construct(string $name){
		parent::__construct(
			$name,
			"Pre-generate chunks asynchronously around a world's spawn",
			"/$name <world> <radiusChunks> [batchSize] | /$name <status|stop>"
		);
		$this->setPermission("pocketmine.command.op");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(!$this->testPermission($sender)){
			return true;
		}

		if(count($args) === 0){
			$sender->sendMessage(TextFormat::RED . "Usage: " . $this->getUsage());
			return true;
		}

		$sub = strtolower($args[0]);
		if($sub === "stop" || $sub === "cancel"){
			$stopped = PregenManager::stop();
			if($stopped === null){
				$sender->sendMessage(TextFormat::YELLOW . "[Pregen] No pre-generation task is currently running.");
			}else{
				$sender->sendMessage(TextFormat::GREEN . "[Pregen] Stopped pre-generation for '{$stopped['levelName']}' ({$stopped['done']}/{$stopped['total']} chunks).");
			}
			return true;
		}

		if($sub === "status"){
			$job = PregenManager::getStatus();
			if($job === null){
				$sender->sendMessage(TextFormat::GRAY . "[Pregen] Idle. Usage: /$commandLabel <world> <radiusChunks> [batchSize]");
			}else{
				$pct = (int) floor(($job["done"] / max(1, $job["total"])) * 100);
				$sender->sendMessage(TextFormat::AQUA . "[Pregen] '{$job['levelName']}': {$job['done']}/{$job['total']} chunks ({$pct}%), batch={$job['batchSize']}");
			}
			return true;
		}

		if(PregenManager::isRunning()){
			$sender->sendMessage(TextFormat::RED . "[Pregen] Another pre-generation task is already running. Use /$commandLabel status or /$commandLabel stop.");
			return true;
		}

		if(count($args) < 2 || !is_numeric($args[1])){
			$sender->sendMessage(TextFormat::RED . "Usage: " . $this->getUsage());
			return true;
		}

		$server = $sender->getServer();
		$level = $server->getLevelByName($args[0]);
		if($level === null){
			$sender->sendMessage(TextFormat::RED . "[Pregen] World '{$args[0]}' is not loaded.");
			return true;
		}

		$radius = (int) $args[1];
		$batch = isset($args[2]) && is_numeric($args[2]) ? (int) $args[2] : 6;
		if($radius < 1 || $radius > 256){
			$sender->sendMessage(TextFormat::RED . "[Pregen] Radius in chunks must be between 1 and 256.");
			return true;
		}

		if(PregenManager::start($server, $level, $radius, $batch, $sender)){
			$side = ($radius * 2) + 1;
			$total = $side * $side;
			$sender->sendMessage(TextFormat::GREEN . "[Pregen] Started async pre-generation for '{$level->getFolderName()}' (radius={$radius} chunks, total={$total} chunks, batch={$batch}).");
		}
		return true;
	}
}
