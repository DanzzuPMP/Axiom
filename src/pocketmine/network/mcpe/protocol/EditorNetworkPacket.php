<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\NetworkSession;

class EditorNetworkPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::EDITOR_NETWORK_PACKET;

    private bool $isRouteToManager;
	private CompoundTag $payload;

	public static function create(bool $isRouteToManager, CompoundTag $payload) : self{
		$result = new self;
        $result->isRouteToManager = $isRouteToManager;
        $result->payload = $payload;
		return $result;
	}

	public function getPayload() : CompoundTag{ return $this->payload; }

    public function isRouteToManager() : bool{ return $this->isRouteToManager; }

	protected function decodePayload(){
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
            $this->isRouteToManager = $this->getBool();
        }
		$this->payload = $this->getNbtCompoundRoot();
	}

	protected function encodePayload(){
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
            $this->putBool($this->isRouteToManager);
        }
		$this->put((new NetworkLittleEndianNBTStream())->write($this->payload));
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleEditorNetwork($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
