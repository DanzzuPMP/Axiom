<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\utils;

use InvalidArgumentException;
use function getmypid;

trait EnumTrait{
	use RegistryTrait;
	use NotCloneable;
	use NotSerializable;

	protected static function register(self $member) : void{
		self::_registryRegister($member->name(), $member);
	}

	protected static function registerAll(self ...$members) : void{
		foreach($members as $member){
			self::register($member);
		}
	}

	public static function getAll() : array{
		
		$result = self::_registryGetAll();
		return $result;
	}

    public static function fromString(string $enumName) : self{
        return self::_registryFromString($enumName);
    }

	private static $nextId = null;

	private $enumName;
	private $runtimeId;

	private function __construct(string $enumName){
		self::verifyName($enumName);
		$this->enumName = $enumName;
		if(self::$nextId === null){
			self::$nextId = getmypid(); 
		}
		$this->runtimeId = self::$nextId++;
	}

	public function name() : string{
		return $this->enumName;
	}

	public function id() : int{
		return $this->runtimeId;
	}

	public function equals(self $other) : bool{
		return $this->enumName === $other->enumName;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
