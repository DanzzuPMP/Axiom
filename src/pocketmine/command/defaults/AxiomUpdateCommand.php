<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;
use function copy;
use function is_file;
use function rename;
use function strtolower;
use function unlink;

class AxiomUpdateCommand extends VanillaCommand{

	public function __construct(string $name){
		parent::__construct(
			$name,
			"Check, download, verify SHA-256, and stage Axiom server updates",
			"/$name [check|download|apply]"
		);
		$this->setPermission("pocketmine.command.op");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(!$this->testPermission($sender)){
			return true;
		}

		$server = $sender->getServer();
		$baseDir = $server->getDataPath();
		$newPhar = $baseDir . "PocketMine-MP.phar.new";
		$livePhar = $baseDir . "PocketMine-MP.phar";
		$bakPhar = $baseDir . "PocketMine-MP.phar.bak";

		$sub = isset($args[0]) ? strtolower($args[0]) : "check";
		if($sub === "apply"){
			if(!is_file($newPhar)){
				$sender->sendMessage(TextFormat::RED . "[AxiomUpdate] No staged update found at PocketMine-MP.phar.new. Run /$commandLabel download first.");
				return true;
			}
			if(is_file($livePhar)){
				@unlink($bakPhar);
				if(!@copy($livePhar, $bakPhar)){
					$sender->sendMessage(TextFormat::RED . "[AxiomUpdate] Could not create backup PocketMine-MP.phar.bak.");
					return true;
				}
			}
			if(@rename($newPhar, $livePhar)){
				$sender->sendMessage(TextFormat::GREEN . "[AxiomUpdate] Staged PocketMine-MP.phar updated! Restart your server to boot the new build.");
			}else{
				$sender->sendMessage(TextFormat::RED . "[AxiomUpdate] Failed to rename PocketMine-MP.phar.new -> PocketMine-MP.phar.");
			}
			return true;
		}

		$download = ($sub === "download" || $sub === "dl" || $sub === "fetch");
		if($sub !== "check" && !$download){
			$sender->sendMessage(TextFormat::RED . "Usage: " . $this->getUsage());
			return true;
		}

		$sender->sendMessage(TextFormat::GRAY . ($download ? "[AxiomUpdate] Downloading and verifying latest PocketMine-MP.phar..." : "[AxiomUpdate] Checking latest Axiom release..."));
		$server->getAsyncPool()->submitTask(new AxiomUpdateTask($download, $newPhar, $sender));
		return true;
	}
}
