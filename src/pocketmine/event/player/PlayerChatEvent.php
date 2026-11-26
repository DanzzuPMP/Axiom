<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\command\CommandSender;
use pocketmine\event\Cancellable;
use pocketmine\permission\PermissionManager;
use pocketmine\Player;
use pocketmine\Server;
use function spl_object_id;

class PlayerChatEvent extends PlayerEvent implements Cancellable{
	protected $message;

	protected $format;

	protected $recipients = [];

	public function __construct(Player $player, string $message, string $format = "chat.type.text", array $recipients = null){
		$this->player = $player;
		$this->message = $message;

		$this->format = $format;

		if($recipients === null){
			foreach(PermissionManager::getInstance()->getPermissionSubscriptions(Server::BROADCAST_CHANNEL_USERS) as $permissible){
				if($permissible instanceof CommandSender){
					$this->recipients[spl_object_id($permissible)] = $permissible;
				}
			}
		}else{
			$this->recipients = $recipients;
		}
	}

	public function getMessage() : string{
		return $this->message;
	}

	public function setMessage(string $message) : void{
		$this->message = $message;
	}

	public function setPlayer(Player $player) : void{
		$this->player = $player;
	}

	public function getFormat() : string{
		return $this->format;
	}

	public function setFormat(string $format) : void{
		$this->format = $format;
	}

	public function getRecipients() : array{
		return $this->recipients;
	}

	public function setRecipients(array $recipients) : void{
		$this->recipients = $recipients;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
