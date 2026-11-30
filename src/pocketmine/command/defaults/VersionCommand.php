<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command\defaults;

use Axiom\Brand;
use Axiom\Java\Protocol\JavaProtocol;
use Axiom\Security\IntegrityGuard;
use pocketmine\command\CommandSender;
use pocketmine\lang\TranslationContainer;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\plugin\Plugin;
use pocketmine\utils\TextFormat;
use function count;
use function implode;
use function phpversion;
use function stripos;
use function strtolower;
use const PHP_INT_SIZE;

class VersionCommand extends VanillaCommand{

	public function __construct(string $name){
		parent::__construct(
			$name,
			"%pocketmine.command.version.description",
			"%pocketmine.command.version.usage",
			["ver", "about"]
		);
		$this->setPermission("pocketmine.command.version");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(!$this->testPermission($sender)){
			return true;
		}

		if(count($args) === 0){
			IntegrityGuard::verifyCheckpoint();
			$server = $sender->getServer();
			$arch = (PHP_INT_SIZE * 8) . "-bit";
			$sender->sendMessage(TextFormat::AQUA . $server->getName() . " " . TextFormat::WHITE . $server->getPocketMineVersion() . TextFormat::DARK_GRAY . " (LGPL-3.0)");
			$sender->sendMessage(" " . TextFormat::GRAY . "Engine   " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . "Cross-Edition Core (" . Brand::WEBSITE . ")");
			$sender->sendMessage(" " . TextFormat::GRAY . "Editions " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . "Bedrock " . $server->getVersion() . TextFormat::DARK_GRAY . " | " . TextFormat::WHITE . "Java " . JavaProtocol::VERSION_RANGE_LABEL);
			$sender->sendMessage(" " . TextFormat::GRAY . "Protocol " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . "Bedrock v" . ProtocolInfo::CURRENT_PROTOCOL . " (max v" . ProtocolInfo::PROTOCOL_2225 . ")" . TextFormat::DARK_GRAY . " | " . TextFormat::WHITE . "Java v769-v" . JavaProtocol::LATEST_PROTOCOL);
			$sender->sendMessage(" " . TextFormat::GRAY . "Runtime  " . TextFormat::DARK_GRAY . "> " . TextFormat::WHITE . "PHP " . phpversion() . " (" . $arch . ")");
		}else{
			$pluginName = implode(" ", $args);
			$exactPlugin = $sender->getServer()->getPluginManager()->getPlugin($pluginName);

			if($exactPlugin instanceof Plugin){
				$this->describeToSender($exactPlugin, $sender);

				return true;
			}

			$found = false;
			$pluginName = strtolower($pluginName);
			foreach($sender->getServer()->getPluginManager()->getPlugins() as $plugin){
				if(stripos($plugin->getName(), $pluginName) !== false){
					$this->describeToSender($plugin, $sender);
					$found = true;
				}
			}

			if(!$found){
				$sender->sendMessage(new TranslationContainer("pocketmine.command.version.noSuchPlugin"));
			}
		}

		return true;
	}

	private function describeToSender(Plugin $plugin, CommandSender $sender){
		$desc = $plugin->getDescription();
		$sender->sendMessage(TextFormat::DARK_GREEN . $desc->getName() . TextFormat::WHITE . " version " . TextFormat::DARK_GREEN . $desc->getVersion());

		if($desc->getDescription() !== ""){
			$sender->sendMessage($desc->getDescription());
		}

		if($desc->getWebsite() !== ""){
			$sender->sendMessage("Website: " . $desc->getWebsite());
		}

		if(count($authors = $desc->getAuthors()) > 0){
			if(count($authors) === 1){
				$sender->sendMessage("Author: " . implode(", ", $authors));
			}else{
				$sender->sendMessage("Authors: " . implode(", ", $authors));
			}
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
