<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine;

use pocketmine\permission\ServerOperator;

interface IPlayer extends ServerOperator{

	public function isOnline() : bool;

	public function getName() : string;

	public function isBanned() : bool;

	public function setBanned(bool $banned);

	public function isWhitelisted() : bool;

	public function setWhitelisted(bool $value);

	public function getPlayer();

	public function getFirstPlayed();

	public function getLastPlayed();

	public function hasPlayedBefore() : bool;

}

/* Based on PocketMine-MP (LGPL-3.0) */
