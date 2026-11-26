<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\entity;

use pocketmine\network\mcpe\NetworkBinaryStream;

final class AttributeModifier{

	public function __construct(
		private string $id,
		private string $name,
		private float $amount,
		private int $operation,
		private int $operand,
		private bool $serializable 
	){}

	public function getId() : string{ return $this->id; }

	public function getName() : string{ return $this->name; }

	public function getAmount() : float{ return $this->amount; }

	public function getOperation() : int{ return $this->operation; }

	public function getOperand() : int{ return $this->operand; }

	public function isSerializable() : bool{ return $this->serializable; }

	public static function read(NetworkBinaryStream $in) : self{
		$id = $in->getString();
		$name = $in->getString();
		$amount = $in->getLFloat();
		$operation = $in->getLInt();
		$operand = $in->getLInt();
		$serializable = $in->getBool();

		return new self($id, $name, $amount, $operation, $operand, $serializable);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putString($this->id);
		$out->putString($this->name);
		$out->putLFloat($this->amount);
		$out->putLInt($this->operation);
		$out->putLInt($this->operand);
		$out->putBool($this->serializable);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
