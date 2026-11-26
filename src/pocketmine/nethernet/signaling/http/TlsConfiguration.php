<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\signaling\http;

use pocketmine\nethernet\signaling\SignalingException;
use function array_filter;
use function is_file;
use function is_readable;

final class TlsConfiguration{

	public function __construct(
		public readonly string $certificateFile,
		public readonly ?string $privateKeyFile = null,
		public readonly ?string $passphrase = null
	){}

	public function checkReadable() : void{
		foreach([$this->certificateFile, $this->privateKeyFile] as $path){
			if($path !== null && (!is_file($path) || !is_readable($path))){
				throw new SignalingException("TLS is configured with $path, which cannot be read");
			}
		}
	}

	public function getContextOptions() : array{
		return array_filter([
			"local_cert" => $this->certificateFile,
			"local_pk" => $this->privateKeyFile,
			"passphrase" => $this->passphrase
		], static fn(?string $value) : bool => $value !== null);
	}
}
