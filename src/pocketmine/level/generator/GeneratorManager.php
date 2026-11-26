<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator;

use InvalidArgumentException;
use pocketmine\level\generator\ender\Ender;
use pocketmine\level\generator\hell\Nether;
use pocketmine\level\generator\normal\Normal;
use function array_keys;
use function is_subclass_of;
use function strtolower;

final class GeneratorManager{
	private static $list = [];

	public static function registerDefaultGenerators() : void{
		self::addGenerator(Flat::class, "flat");
    self::addGenerator(VoidGenerator::class, "void");
		self::addGenerator(Normal::class, "normal");
		self::addGenerator(Normal::class, "default");
		self::addGenerator(Nether::class, "hell");
		self::addGenerator(Nether::class, "nether");
		self::addGenerator(Ender::class, "ender");
	}

	public static function addGenerator(string $class, string $name, bool $overwrite = false) : void{
		if(!is_subclass_of($class, Generator::class)){
			throw new InvalidArgumentException("Class $class does not extend " . Generator::class);
		}

		if(!$overwrite and isset(self::$list[$name = strtolower($name)])){
			throw new InvalidArgumentException("Alias \"$name\" is already assigned");
		}

		self::$list[$name] = $class;
	}

	public static function getGeneratorList() : array{
		return array_keys(self::$list);
	}

	public static function getGenerator(string $name, bool $throwOnMissing = false){
		if(isset(self::$list[$name = strtolower($name)])){
			return self::$list[$name];
		}

		if($throwOnMissing){
			throw new InvalidArgumentException("Alias \"$name\" does not map to any known generator");
		}
		return Normal::class;
	}

	public static function getGeneratorName(string $class) : string{
		foreach(self::$list as $name => $c){
			if($c === $class){
				return $name;
			}
		}

		return "unknown";
	}

	private function __construct(){
		
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
