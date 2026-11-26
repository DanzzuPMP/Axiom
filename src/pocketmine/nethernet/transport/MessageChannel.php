<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\transport;

use pocketmine\nethernet\protocol\Reliability;

interface MessageChannel{

	public function getLabel() : string;

	public function getReliability() : ?Reliability;

	public function isOpen() : bool;

	public function isClosed() : bool;

	public function getMaxMessageSize() : int;

	public function send(string $message) : void;

	public function receive() : ?string;

	public function getBufferedAmount() : int;

	public function getAvailableAmount() : int;

	public function getQueuedMessageCount() : int;

	public function close() : void;
}
