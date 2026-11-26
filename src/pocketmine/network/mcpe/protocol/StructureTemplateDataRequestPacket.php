<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\StructureSettings;
use function chr;
use function ord;

class StructureTemplateDataRequestPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::STRUCTURE_TEMPLATE_DATA_REQUEST_PACKET;

	public const TYPE_ALWAYS_LOAD = 1;
	public const TYPE_CREATE_AND_LOAD = 2;

	public $structureTemplateName;
	public $structureBlockX;
	public $structureBlockY;
	public $structureBlockZ;
	public $structureSettings;
	public $structureTemplateResponseType;

	protected function decodePayload() : void{
		$this->structureTemplateName = $this->getString();
		$this->getBlockPosition($this->structureBlockX, $this->structureBlockY, $this->structureBlockZ);
		$this->structureSettings = $this->getStructureSettings();
		$this->structureTemplateResponseType = $this->getByte();
	}

	protected function encodePayload() : void{
		$this->putString($this->structureTemplateName);
		$this->putBlockPosition($this->structureBlockX, $this->structureBlockY, $this->structureBlockZ);
		$this->putStructureSettings($this->structureSettings);
        $this->putByte($this->structureTemplateResponseType);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleStructureTemplateDataRequest($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
