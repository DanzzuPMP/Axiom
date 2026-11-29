<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\lang\TranslationContainer;
use pocketmine\utils\TextFormat;
use function array_chunk;
use function array_pop;
use function count;
use function explode;
use function implode;
use function is_numeric;
use function ksort;
use function min;
use function strtolower;
use const SORT_FLAG_CASE;
use const SORT_NATURAL;

class HelpCommand extends VanillaCommand{

	public function __construct(string $name){
		parent::__construct(
			$name,
			"%pocketmine.command.help.description",
			"%commands.help.usage",
			["?"]
		);
		$this->setPermission("pocketmine.command.help");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(!$this->testPermission($sender)){
			return true;
		}

		if(count($args) === 0){
			$command = "";
			$pageNumber = 1;
		}elseif(is_numeric($args[count($args) - 1])){
			$pageNumber = (int) array_pop($args);
			if($pageNumber <= 0){
				$pageNumber = 1;
			}
			$command = implode(" ", $args);
		}else{
			$command = implode(" ", $args);
			$pageNumber = 1;
		}

		$pageHeight = $sender->getScreenLineHeight();

		if($command === ""){
			$commands = [];
			foreach($sender->getServer()->getCommandMap()->getCommands() as $command){
				if($command->testPermissionSilent($sender)){
					$commands[$command->getName()] = $command;
				}
			}
			ksort($commands, SORT_NATURAL | SORT_FLAG_CASE);
			$commands = array_chunk($commands, $pageHeight);
			$pageNumber = (int) min(count($commands), $pageNumber);
			if($pageNumber < 1){
				$pageNumber = 1;
			}
			$sender->sendMessage(TextFormat::AQUA . "Command Guide " . TextFormat::DARK_GRAY . "| " . TextFormat::GRAY . "Page " . TextFormat::WHITE . $pageNumber . TextFormat::GRAY . "/" . TextFormat::WHITE . count($commands) . TextFormat::DARK_GRAY . " (/help <page|cmd>)");
			if(isset($commands[$pageNumber - 1])){
				foreach($commands[$pageNumber - 1] as $command){
					$sender->sendMessage(" " . TextFormat::AQUA . "/" . $command->getName() . TextFormat::DARK_GRAY . " > " . TextFormat::WHITE . $command->getDescription());
				}
			}

			return true;
		}else{
			if(($cmd = $sender->getServer()->getCommandMap()->getCommand(strtolower($command))) instanceof Command){
				if($cmd->testPermissionSilent($sender)){
					$message = TextFormat::AQUA . "/" . $cmd->getName() . "\n";
					$message .= " " . TextFormat::GRAY . "Description " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . $cmd->getDescription() . "\n";
					$message .= " " . TextFormat::GRAY . "Usage       " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . implode("\n" . TextFormat::WHITE, explode("\n", $cmd->getUsage()));
					if(count($cmd->getAliases()) > 0){
						$message .= "\n " . TextFormat::GRAY . "Aliases     " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . implode(", ", $cmd->getAliases());
					}
					$sender->sendMessage($message);

					return true;
				}
			}
			$sender->sendMessage(TextFormat::RED . "No help available for /" . strtolower($command));

			return true;
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
