<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\server;

use pocketmine\nethernet\identity\PeerIdentity;
use pocketmine\nethernet\protocol\DisconnectReason;
use pocketmine\nethernet\protocol\Reliability;
use pocketmine\nethernet\utils\InternetAddress;

interface ServerEventListener{

	public function onSessionOpen(int $sessionId, string $networkId, InternetAddress $address, ?string $clientAddress, ?PeerIdentity $identity) : void;

	public function onSessionClose(int $sessionId, DisconnectReason $reason) : void;

	public function canAcceptPackets() : bool;

	public function onPacketReceive(int $sessionId, string $payload, Reliability $reliability) : void;

	public function onPacketAck(int $sessionId, int $receiptId) : void;

	public function onBandwidthStatsUpdate(int $bytesSentDiff, int $bytesReceivedDiff) : void;

	public function onPingMeasure(int $sessionId, int $pingMs) : void;
}
