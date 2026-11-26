<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\format\io;

use InvalidArgumentException;
use pocketmine\level\format\io\leveldb\LevelDB;
use pocketmine\level\format\io\region\Anvil;
use pocketmine\level\format\io\region\McRegion;
use pocketmine\level\format\io\region\PMAnvil;
use ReflectionClass;
use ReflectionException;
use function strtolower;
use function trim;

abstract class LevelProviderManager{
	protected static $providers = [];

	public static function init() : void{
		self::addProvider(Anvil::class);
		self::addProvider(McRegion::class);
		self::addProvider(PMAnvil::class);
		self::addProvider(LevelDB::class);
	}

	public static function addProvider(string $class){
		try{
			$reflection = new ReflectionClass($class);
		}catch(ReflectionException $e){
			throw new InvalidArgumentException("Class $class does not exist");
		}
		if(!$reflection->implementsInterface(LevelProvider::class)){
			throw new InvalidArgumentException("Class $class does not implement " . LevelProvider::class);
		}
		if(!$reflection->isInstantiable()){
			throw new InvalidArgumentException("Class $class cannot be constructed");
		}

		self::$providers[strtolower($class::getProviderName())] = $class;
	}

	public static function getProvider(string $path){
		foreach(self::$providers as $provider){
			if($provider::isValid($path)){
				return $provider;
			}
		}

		return null;
	}

	public static function getProviderByName(string $name){
		return self::$providers[trim(strtolower($name))] ?? null;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
