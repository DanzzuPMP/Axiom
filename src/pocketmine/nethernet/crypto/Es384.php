<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\crypto;

use function openssl_sign;
use function openssl_verify;
use const OPENSSL_ALGO_SHA384;

final class Es384{

	public const ALGORITHM = "ES384";

	private function __construct(){
		
	}

	public static function sign(string $input, \OpenSSLAsymmetricKey $privateKey) : string{
		$der = "";
		if(!openssl_sign($input, $der, $privateKey, OPENSSL_ALGO_SHA384)){
			throw new CryptoException("OpenSSL failed to sign: " . OpenSsl::lastError());
		}

		return EcdsaSignature::derToJose($der);
	}

	public static function verify(string $input, string $signature, \OpenSSLAsymmetricKey $publicKey) : bool{
		return match(openssl_verify($input, EcdsaSignature::joseToDer($signature), $publicKey, OPENSSL_ALGO_SHA384)){
			1 => true,
			0 => false,
			default => throw new CryptoException("OpenSSL failed to verify: " . OpenSsl::lastError())
		};
	}
}
