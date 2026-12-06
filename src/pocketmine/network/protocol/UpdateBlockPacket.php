<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\protocol;

use pocketmine\network\mcpe\protocol\UpdateBlockPacket as ModernUpdateBlockPacket;

class UpdateBlockPacket extends ModernUpdateBlockPacket{
	public $records = [];

	public function prepareLegacyCompat() : void{
		if($this->x === null && !empty($this->records) && isset($this->records[0]) && is_array($this->records[0])){
			$r = $this->records[0];
			$this->x = (int) ($r[0] ?? 0);
			$this->z = (int) ($r[1] ?? 0);
			$this->y = (int) ($r[2] ?? 0);
			$this->blockId = (int) ($r[3] ?? 0);
			$this->blockMeta = (int) ($r[4] ?? 0);
			$this->flags = (int) ($r[5] ?? self::FLAG_ALL);
		}
	}

	protected function encodePayload(){
		$this->prepareLegacyCompat();
		parent::encodePayload();
	}
}
