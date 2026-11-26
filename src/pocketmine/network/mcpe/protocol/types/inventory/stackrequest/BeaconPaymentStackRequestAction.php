<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory\stackrequest;

use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\types\GetTypeIdFromConstTrait;

final class BeaconPaymentStackRequestAction extends ItemStackRequestAction{
    use GetTypeIdFromConstTrait;

	public const ID = ItemStackRequestActionType::BEACON_PAYMENT;

	private $primaryEffectId;
	private $secondaryEffectId;

	public function __construct(int $primaryEffectId, int $secondaryEffectId){
		$this->primaryEffectId = $primaryEffectId;
		$this->secondaryEffectId = $secondaryEffectId;
	}

	public function getPrimaryEffectId() : int{ return $this->primaryEffectId; }

	public function getSecondaryEffectId() : int{ return $this->secondaryEffectId; }

	public static function read(NetworkBinaryStream $in) : self{
		$primary = $in->getVarInt();
		$secondary = $in->getVarInt();
		return new self($primary, $secondary);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putVarInt($this->primaryEffectId);
		$out->putVarInt($this->secondaryEffectId);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
