<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\identity;

use function array_is_list;
use function is_array;
use function json_decode;
use function json_encode;
use function ucfirst;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

final class Json{

	private function __construct(){
		
	}

	public static function decodeObject(string $json, string $what) : array{
		try{
			$decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
		}catch(\JsonException $e){
			throw new IdentityException("Malformed $what: " . $e->getMessage(), 0, $e);
		}
		if(!is_array($decoded) || ($decoded !== [] && array_is_list($decoded))){
			throw new IdentityException(ucfirst($what) . " is not a JSON object");
		}

		return $decoded;
	}

	public static function encode(array $value) : string{
		try{
			return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
		}catch(\JsonException $e){
			throw new IdentityException("Could not encode JSON: " . $e->getMessage(), 0, $e);
		}
	}
}
