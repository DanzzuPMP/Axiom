<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\command;

use pocketmine\lang\TextContainer;
use pocketmine\permission\Permissible;
use pocketmine\Server;

interface CommandSender extends Permissible{

	public function sendMessage($message);

	public function getServer();

	public function getName() : string;

	public function getScreenLineHeight() : int;

	public function setScreenLineHeight(int $height = null);
}

/* Based on PocketMine-MP (LGPL-3.0) */
