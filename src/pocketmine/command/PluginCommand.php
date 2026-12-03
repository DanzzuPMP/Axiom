<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command;

use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\plugin\Plugin;

class PluginCommand extends Command implements PluginIdentifiableCommand{

	private $owningPlugin;

	private $executor;

	public function __construct(string $name, Plugin $owner){
		parent::__construct($name);
		$this->owningPlugin = $owner;
		$this->executor = $owner;
		$this->usageMessage = "";
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){

		if(!$this->owningPlugin->isEnabled()){
			return false;
		}

		if(!$this->testPermission($sender)){
			return false;
		}

		$success = $this->executor->onCommand($sender, $this, $commandLabel, $args);

		if(!$success and $this->usageMessage !== ""){
			throw new InvalidCommandSyntaxException();
		}

		return (bool) $success;
	}

	public function getExecutor() : CommandExecutor{
		return $this->executor;
	}

	public function setExecutor(CommandExecutor $executor){
		$this->executor = $executor;
	}

	public function getPlugin() : Plugin{
		return $this->owningPlugin;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
