<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command\defaults;

use Axiom\Backup\BackupManager;
use Axiom\Brand;
use Axiom\World\TpsGuardManager;
use pocketmine\command\CommandSender;
use pocketmine\lang\TranslationContainer;
use pocketmine\Player;
use pocketmine\utils\TextFormat;
use pocketmine\utils\Utils;
use function array_slice;
use function count;
use function implode;
use function is_numeric;
use function memory_get_usage;
use function round;
use function strtolower;

class AxiomCommand extends VanillaCommand{

	public function __construct(string $name){
		parent::__construct(
			$name,
			"Manage Axiom Core information, diagnostics, protection, pregen, backups, transfers, updates, and configuration",
			"/$name <help|info|status|lag|anti|pregen|backup|transfer|update|reload|credits>"
		);
		$this->setPermission("pocketmine.command.version");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(!$this->testPermission($sender)){
			return true;
		}

		$sub = isset($args[0]) ? strtolower($args[0]) : "help";
		$rest = array_slice($args, 1);

		switch($sub){
			case "help":
			case "?":
				$server = $sender->getServer();
				$sender->sendMessage(TextFormat::AQUA . Brand::NAME . " " . TextFormat::WHITE . $server->getPocketMineVersion() . TextFormat::DARK_GRAY . " (" . Brand::WEBSITE . ")");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel info" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Engine version, supported editions & protocol");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel status" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "TPS, players, worlds, memory & TPS Guard");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel lag" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Detailed world & network interface profiler");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel anti [status|...]" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Anti-DDoS & Anti-McBot protection");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel pregen <world> <r> [batch]|status|stop" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Async chunk pre-generator");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel backup [now|status|list]" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "World backups & rotation");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel transfer <player> <host> [bPort] [jPort]" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Cross-edition transfer");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel update [check|download|apply]" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Check/stage Axiom updates");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel reload" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Reload axiom.yml settings");
				$sender->sendMessage(" " . TextFormat::YELLOW . "/$commandLabel credits" . TextFormat::DARK_GRAY . " > " . TextFormat::GRAY . "Axiom project credits");
				return true;

			case "info":
			case "version":
			case "ver":
			case "about":
				$cmd = $sender->getServer()->getCommandMap()->getCommand("version");
				if($cmd !== null){
					return $cmd->execute($sender, $commandLabel, $rest);
				}
				return true;

			case "credits":
				$cmd = $sender->getServer()->getCommandMap()->getCommand("credits");
				if($cmd !== null){
					return $cmd->execute($sender, $commandLabel, $rest);
				}
				return true;

			case "status":
				$server = $sender->getServer();
				$online = count($server->getOnlinePlayers());
				$max = $server->getMaxPlayers();
				$worlds = count($server->getLevels());
				$memMb = round(memory_get_usage(true) / 1048576, 1);
				$guard = TpsGuardManager::getStatusSnapshot();
				$bak = BackupManager::getStatusSnapshot($server);
				$guardText = !$guard["enabled"]
					? TextFormat::GRAY . "OFF"
					: ($guard["throttled"] ? TextFormat::YELLOW . "THROTTLING" : TextFormat::GREEN . "NORMAL");
				$bakText = $bak["enabled"] ? TextFormat::GREEN . "ON ({$bak['count']}/{$bak['maxKeep']})" : TextFormat::GRAY . "MANUAL ({$bak['count']})";

				$mobText = $server->mobAiEnabled ? TextFormat::YELLOW . "ON [EXPERIMENTAL]" : TextFormat::GRAY . "OFF [EXPERIMENTAL]";
				$rsText = $server->redstoneEnabled ? TextFormat::GREEN . "FULL" : ($server->essentialRedstoneEnabled ? TextFormat::AQUA . "ESSENTIAL (anti-lag)" : TextFormat::GRAY . "OFF");

				$sender->sendMessage(TextFormat::AQUA . "Axiom Runtime Status");
				$sender->sendMessage(" " . TextFormat::GRAY . "TPS      " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . $server->getTicksPerSecond() . " (" . $server->getTickUsage() . "%)");
				$sender->sendMessage(" " . TextFormat::GRAY . "TPSGuard " . TextFormat::DARK_GRAY . "> " . $guardText . TextFormat::DARK_GRAY . " (activations: " . $guard["activations"] . ")");
				$sender->sendMessage(" " . TextFormat::GRAY . "Players  " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . "$online / $max");
				$sender->sendMessage(" " . TextFormat::GRAY . "Worlds   " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . $worlds);
				$sender->sendMessage(" " . TextFormat::GRAY . "Memory   " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . $memMb . " MB");
				$sender->sendMessage(" " . TextFormat::GRAY . "Backups  " . TextFormat::DARK_GRAY . "> " . $bakText);
				$sender->sendMessage(" " . TextFormat::GRAY . "Mob AI   " . TextFormat::DARK_GRAY . "> " . $mobText);
				$sender->sendMessage(" " . TextFormat::GRAY . "Redstone " . TextFormat::DARK_GRAY . "> " . $rsText);
				return true;

			case "lag":
			case "profiler":
				return $this->executeLagProfiler($sender);

			case "anti":
			case "shield":
			case "antiddos":
				if(!$sender->hasPermission("pocketmine.command.op")){
					$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.permission"));
					return true;
				}
				return (new ShieldCommand("$commandLabel anti"))->execute($sender, "$commandLabel anti", $rest);

			case "pregen":
				if(!$sender->hasPermission("pocketmine.command.op")){
					$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.permission"));
					return true;
				}
				return (new PregenCommand("$commandLabel pregen"))->execute($sender, "$commandLabel pregen", $rest);

			case "update":
			case "checkupdate":
				if(!$sender->hasPermission("pocketmine.command.op")){
					$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.permission"));
					return true;
				}
				return (new AxiomUpdateCommand("$commandLabel update"))->execute($sender, "$commandLabel update", $rest);

			case "backup":
			case "backups":
				if(!$sender->hasPermission("pocketmine.command.op")){
					$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.permission"));
					return true;
				}
				return $this->executeBackup($sender, $commandLabel, $rest);

			case "transfer":
				if(!$sender->hasPermission("pocketmine.command.op")){
					$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.permission"));
					return true;
				}
				return $this->executeTransfer($sender, $commandLabel, $rest);

			case "reload":
				if(!$sender->hasPermission("pocketmine.command.op")){
					$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.permission"));
					return true;
				}
				$sender->getServer()->reloadAdvancedConfig();
				$sender->sendMessage(TextFormat::GREEN . "[Axiom] Reloaded axiom.yml settings, TPS Guard, Backups, and Shield policy.");
				return true;
		}

		$sender->sendMessage(TextFormat::RED . "Unknown Axiom subcommand '" . implode(" ", $args) . "'. Try /$commandLabel help");
		return true;
	}

	private function executeLagProfiler(CommandSender $sender) : bool{
		$server = $sender->getServer();
		$tps = $server->getTicksPerSecond();
		$tpsAvg = $server->getTicksPerSecondAverage();
		$tickUse = $server->getTickUsage();
		$tickMs = round($tickUse * 0.5, 2);
		$mUsage = Utils::getMemoryUsage(true);
		$rUsage = Utils::getRealMemoryUsage();
		$guard = TpsGuardManager::getStatusSnapshot();

		$javaCount = 0;
		$legacyBedrockCount = 0;
		$modernBedrockCount = 0;
		foreach($server->getOnlinePlayers() as $p){
			if($p->isJavaClient()){
				++$javaCount;
			}elseif($p->getProtocol() < 90){
				++$legacyBedrockCount;
			}else{
				++$modernBedrockCount;
			}
		}

		$sender->sendMessage(TextFormat::AQUA . "Axiom Performance Profiler");
		$sender->sendMessage(
			" " . TextFormat::GRAY . "TPS        " . TextFormat::DARK_GRAY . "> " .
			TextFormat::WHITE . $tps . TextFormat::GRAY . " (avg " . $tpsAvg . ", " . $tickUse . "% / ~" . $tickMs . " ms/tick)"
		);
		$sender->sendMessage(
			" " . TextFormat::GRAY . "TPS Guard  " . TextFormat::DARK_GRAY . "> " .
			($guard["throttled"] ? TextFormat::YELLOW . "THROTTLED" : ($guard["enabled"] ? TextFormat::GREEN . "IDLE" : TextFormat::GRAY . "DISABLED")) .
			TextFormat::GRAY . " (triggers: " . $guard["activations"] . ")"
		);
		$sender->sendMessage(
			" " . TextFormat::GRAY . "Memory     " . TextFormat::DARK_GRAY . "> " .
			TextFormat::WHITE . round($mUsage[0] / 1048576, 1) . " MB main" .
			TextFormat::DARK_GRAY . " | " . TextFormat::WHITE . round($mUsage[2] / 1048576, 1) . " MB all threads" .
			TextFormat::DARK_GRAY . " | " . TextFormat::GRAY . "RSS " . round($rUsage[0] / 1048576, 1) . " MB"
		);
		$sender->sendMessage(
			" " . TextFormat::GRAY . "Interfaces " . TextFormat::DARK_GRAY . "> " .
			TextFormat::WHITE . "Bedrock(0.14-0.15): " . $legacyBedrockCount .
			TextFormat::DARK_GRAY . " | " . TextFormat::WHITE . "Bedrock(Modern): " . $modernBedrockCount .
			TextFormat::DARK_GRAY . " | " . TextFormat::WHITE . "Java: " . $javaCount .
			TextFormat::DARK_GRAY . " | " . TextFormat::GRAY . "AsyncWorkers: " . $server->getAsyncPool()->getSize() . " (pending: " . $server->getAsyncPool()->getPendingTaskCount() . ")"
		);
		$sender->sendMessage(" " . TextFormat::GRAY . "Worlds Breakdown:");
		foreach($server->getLevels() as $level){
			$sender->sendMessage(
				"  " . TextFormat::YELLOW . $level->getFolderName() .
				TextFormat::DARK_GRAY . " > " .
				TextFormat::GRAY . "Chunks: " . TextFormat::WHITE . count($level->getChunks()) .
				TextFormat::DARK_GRAY . " | " . TextFormat::GRAY . "Entities: " . TextFormat::WHITE . count($level->getEntities()) .
				TextFormat::DARK_GRAY . " | " . TextFormat::GRAY . "Tiles: " . TextFormat::WHITE . count($level->getTiles()) .
				TextFormat::DARK_GRAY . " | " . TextFormat::GRAY . "Tick: " . TextFormat::WHITE . round($level->tickRateTime, 2) . " ms"
			);
		}
		return true;
	}

	private function executeBackup(CommandSender $sender, string $commandLabel, array $args) : bool{
		$server = $sender->getServer();
		$action = isset($args[0]) ? strtolower($args[0]) : "status";
		if($action === "now" || $action === "create" || $action === "run"){
			if(BackupManager::isRunning()){
				$sender->sendMessage(TextFormat::YELLOW . "[Backup] A backup task is already running.");
				return true;
			}
			if(BackupManager::runNow($server, $sender)){
				$sender->sendMessage(TextFormat::AQUA . "[Backup] World snapshot started asynchronously in backups/...");
			}else{
				$sender->sendMessage(TextFormat::RED . "[Backup] Failed to start backup task.");
			}
			return true;
		}
		if($action === "list"){
			$list = BackupManager::listBackups($server);
			if(count($list) === 0){
				$sender->sendMessage(TextFormat::GRAY . "[Backup] No backups found in backups/. Run /$commandLabel backup now.");
				return true;
			}
			$sender->sendMessage(TextFormat::AQUA . "Axiom World Backups (" . count($list) . ")");
			foreach($list as $item){
				$sender->sendMessage(" " . TextFormat::WHITE . $item["name"] . TextFormat::DARK_GRAY . " (" . $item["sizeMb"] . " MB)");
			}
			return true;
		}

		$snap = BackupManager::getStatusSnapshot($server);
		$sender->sendMessage(
			TextFormat::AQUA . "[Backup] Auto=" . ($snap["enabled"] ? "ON" : "OFF") .
			" | Interval=" . $snap["intervalMinutes"] . "m | MaxKeep=" . $snap["maxKeep"] .
			" | Stored=" . $snap["count"] . " | Running=" . ($snap["running"] ? "YES" : "NO")
		);
		$sender->sendMessage(TextFormat::GRAY . " Usage: /$commandLabel backup <now|list|status>");
		return true;
	}

	private function executeTransfer(CommandSender $sender, string $commandLabel, array $args) : bool{
		$server = $sender->getServer();
		if(count($args) < 2){
			$sender->sendMessage(TextFormat::RED . "Usage: /$commandLabel transfer <player|me> <host> [bedrockPort=19132] [javaPort=25565]");
			return true;
		}

		$targetArg = $args[0];
		$host = $args[1];
		$bPort = (isset($args[2]) && is_numeric($args[2])) ? (int) $args[2] : 19132;
		$jPort = (isset($args[3]) && is_numeric($args[3])) ? (int) $args[3] : ((isset($args[2]) && is_numeric($args[2])) ? (int) $args[2] : 25565);

		$target = ($targetArg === "@s" || strtolower($targetArg) === "me") && $sender instanceof Player
			? $sender
			: $server->getPlayerExact($targetArg) ?? $server->getPlayer($targetArg);

		if($target === null){
			$sender->sendMessage(TextFormat::RED . "[Transfer] Player '$targetArg' is not online.");
			return true;
		}

		$destPort = $target->isJavaClient() ? $jPort : $bPort;
		if($target->transferCrossEdition($host, $bPort, $jPort)){
			$sender->sendMessage(TextFormat::GREEN . "[Transfer] Transferring {$target->getName()} to $host:$destPort...");
		}else{
			$sender->sendMessage(TextFormat::RED . "[Transfer] Transfer failed or unsupported for {$target->getName()}.");
		}
		return true;
	}
}
