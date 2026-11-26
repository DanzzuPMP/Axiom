<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion\utils;
use function max;
use SplFixedArray;

final class TableConverter{
	private function __construct(){
		
	}

	public static function convert(array $from, array $to, ?SplFixedArray &$fromTo, ?SplFixedArray &$toFrom, int $defaultValue = -1) : void{
		$fromTo = new SplFixedArray(max($from) + 1);
		$toFrom = new SplFixedArray(max($to) + 1);
		foreach($from as $name => $value){
			if(isset($to[$name])){
				$fromTo[$value] = $to[$name];
			}
		}

		foreach($to as $name => $value){
			if(isset($from[$name])){
				$toFrom[$value] = $from[$name];
			}
		}

		static::fillDefaultValue($fromTo, $defaultValue);
		static::fillDefaultValue($toFrom, $defaultValue);
	}

	private static function fillDefaultValue(SplFixedArray $array, int $defaultValue) : void{
		for($i = 0; $i < $array->getSize(); $i++){
			if($array[$i] === null){
				$array[$i] = $defaultValue;
			}
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
