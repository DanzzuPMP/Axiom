<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\protocol;

use pocketmine\network\mcpe\protocol\SetActorLinkPacket as ModernSetActorLinkPacket;
use pocketmine\network\mcpe\protocol\types\EntityLink;

class SetEntityLinkPacket extends ModernSetActorLinkPacket{
	public $from = null;
	public $to = null;
	public $type = null;
	public $immediate = false;

	public function prepareLegacyCompat() : void{
		if($this->link === null && ($this->from !== null || $this->to !== null || $this->type !== null)){
			$this->link = new EntityLink(
				$this->from !== null ? (int) $this->from : null,
				$this->to !== null ? (int) $this->to : null,
				$this->type !== null ? (int) $this->type : null,
				(bool) $this->immediate
			);
		}
	}

	protected function encodePayload(){
		$this->prepareLegacyCompat();
		parent::encodePayload();
	}
}
