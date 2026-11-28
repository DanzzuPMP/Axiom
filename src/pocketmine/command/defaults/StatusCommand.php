<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;
use pocketmine\utils\Utils;
use function count;
use function floor;
use function microtime;
use function number_format;
use function round;
use const pocketmine\START_TIME;

class StatusCommand extends VanillaCommand{

	public function __construct(string $name){
		parent::__construct(
			$name,
			"%pocketmine.command.status.description",
			"%pocketmine.command.status.usage"
		);
		$this->setPermission("pocketmine.command.status");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(!$this->testPermission($sender)){
			return true;
		}

		$rUsage = Utils::getRealMemoryUsage();
		$mUsage = Utils::getMemoryUsage(true);

		$server = $sender->getServer();
		$sender->sendMessage(TextFormat::AQUA . "Axiom Server Status");

		$time = (int) (microtime(true) - START_TIME);

		$seconds = $time % 60;
		$minutes = null;
		$hours = null;
		$days = null;

		if($time >= 60){
			$minutes = floor(($time % 3600) / 60);
			if($time >= 3600){
				$hours = floor(($time % (3600 * 24)) / 3600);
				if($time >= 3600 * 24){
					$days = floor($time / (3600 * 24));
				}
			}
		}

		$uptime = ($minutes !== null ?
				($hours !== null ?
					($days !== null ?
						"$days days "
					: "") . "$hours hours "
					: "") . "$minutes minutes "
			: "") . "$seconds seconds";

		$sender->sendMessage(TextFormat::GRAY . "Uptime: " . TextFormat::WHITE . $uptime);

		$tpsColor = TextFormat::GREEN;
		if($server->getTicksPerSecond() < 12){
			$tpsColor = TextFormat::RED;
		}elseif($server->getTicksPerSecond() < 17){
			$tpsColor = TextFormat::YELLOW;
		}

		$sender->sendMessage(TextFormat::GRAY . "Current TPS: {$tpsColor}{$server->getTicksPerSecond()} ({$server->getTickUsage()}%)");
		$sender->sendMessage(TextFormat::GRAY . "Average TPS: {$tpsColor}{$server->getTicksPerSecondAverage()} ({$server->getTickUsageAverage()}%)");
		$sender->sendMessage(TextFormat::GRAY . "Online: " . TextFormat::GREEN . count($server->getOnlinePlayers()) . TextFormat::GRAY . "/" . TextFormat::WHITE . $server->getMaxPlayers());

		$sender->sendMessage(TextFormat::GRAY . "Network upload: " . TextFormat::WHITE . round($server->getNetwork()->getUpload() / 1024, 2) . " kB/s");
		$sender->sendMessage(TextFormat::GRAY . "Network download: " . TextFormat::WHITE . round($server->getNetwork()->getDownload() / 1024, 2) . " kB/s");

		$sender->sendMessage(TextFormat::GRAY . "Thread count: " . TextFormat::WHITE . Utils::getThreadCount());

		$sender->sendMessage(TextFormat::GRAY . "Main thread memory: " . TextFormat::WHITE . number_format(round(($mUsage[0] / 1024) / 1024, 2), 2) . " MB");
		$sender->sendMessage(TextFormat::GRAY . "Total memory: " . TextFormat::WHITE . number_format(round(($mUsage[1] / 1024) / 1024, 2), 2) . " MB");
		$sender->sendMessage(TextFormat::GRAY . "Total virtual memory: " . TextFormat::WHITE . number_format(round(($mUsage[2] / 1024) / 1024, 2), 2) . " MB");
		$sender->sendMessage(TextFormat::GRAY . "Heap memory: " . TextFormat::WHITE . number_format(round(($rUsage[0] / 1024) / 1024, 2), 2) . " MB");
		$sender->sendMessage(TextFormat::GRAY . "Maximum memory (system): " . TextFormat::WHITE . number_format(round(($mUsage[2] / 1024) / 1024, 2), 2) . " MB");

		if($server->getProperty("memory.global-limit") > 0){
			$sender->sendMessage(TextFormat::GRAY . "Maximum memory (manager): " . TextFormat::WHITE . number_format(round($server->getProperty("memory.global-limit"), 2), 2) . " MB");
		}

		foreach($server->getLevels() as $level){
			$levelName = $level->getFolderName() !== $level->getName() ? " (" . $level->getName() . ")" : "";
			$timeColor = $level->getTickRateTime() > 40 ? TextFormat::RED : TextFormat::GREEN;
			$sender->sendMessage(TextFormat::GRAY . "World \"{$level->getFolderName()}\"$levelName: " .
				TextFormat::WHITE . number_format(count($level->getChunks())) . TextFormat::GRAY . " chunks, " .
				TextFormat::WHITE . number_format(count($level->getEntities())) . TextFormat::GRAY . " entities, " .
				"tick {$timeColor}" . round($level->getTickRateTime(), 2) . " ms"
			);
		}

		return true;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
