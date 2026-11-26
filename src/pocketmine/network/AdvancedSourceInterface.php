<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network;

interface AdvancedSourceInterface extends SourceInterface{

	public function blockAddress(string $address, int $timeout = 300);

	public function unblockAddress(string $address);

	public function setNetwork(Network $network);

	public function sendRawPacket(string $address, int $port, string $payload);

}

/* Based on PocketMine-MP (LGPL-3.0) */
