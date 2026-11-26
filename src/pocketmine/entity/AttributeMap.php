<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity;

use ArrayAccess;
use RuntimeException;
use function array_filter;

class AttributeMap implements ArrayAccess{
	private $attributes = [];

	public function addAttribute(Attribute $attribute) : void{
		$this->attributes[$attribute->getId()] = $attribute;
	}

	public function getAttribute(int $id) : ?Attribute{
		return $this->attributes[$id] ?? null;
	}

	public function getAll() : array{
		return $this->attributes;
	}

	public function needSend() : array{
		return array_filter($this->attributes, function(Attribute $attribute){
			return $attribute->isSyncable() and $attribute->isDesynchronized();
		});
	}

	public function offsetExists($offset) : bool{
		return isset($this->attributes[$offset]);
	}

	public function offsetGet($offset) : float{
		return $this->attributes[$offset]->getValue();
	}

	public function offsetSet($offset, $value) : void{
		$this->attributes[$offset]->setValue($value);
	}

	public function offsetUnset($offset) : void{
		throw new RuntimeException("Could not unset an attribute from an attribute map");
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
