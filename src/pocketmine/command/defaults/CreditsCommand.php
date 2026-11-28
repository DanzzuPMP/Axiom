<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command\defaults;

use Axiom\Credits;
use Axiom\Security\IntegrityGuard;
use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;

class CreditsCommand extends VanillaCommand{

	public function __construct(string $name){
		parent::__construct(
			$name,
			"Displays Axiom project and tester credits",
			"/credits"
		);
		$this->setPermission("pocketmine.command.version");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(!$this->testPermission($sender)){
			return true;
		}

		IntegrityGuard::verifyCheckpoint();
		$lines = Credits::commandLines();
		foreach($lines as $idx => $line){
			if($idx === 0){
				$sender->sendMessage(TextFormat::AQUA . $line);
			}elseif(strpos($line, "Open Tester Slot") !== false){
				$sender->sendMessage(TextFormat::DARK_GRAY . $line);
			}elseif(strpos($line, "[") !== false){
				$sender->sendMessage(TextFormat::WHITE . $line);
			}else{
				$sender->sendMessage(TextFormat::GRAY . $line);
			}
		}

		return true;
	}
}
