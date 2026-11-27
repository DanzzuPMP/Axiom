<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Network;

use RuntimeException;
use function base64_decode;
use function hex2bin;
use function ltrim;
use function openssl_decrypt;
use function openssl_encrypt;
use function openssl_pkey_export;
use function openssl_pkey_get_details;
use function openssl_pkey_new;
use function openssl_private_decrypt;
use function ord;
use function preg_replace;
use function sha1;
use function strlen;
use function substr;

final class JavaCipher{

	private string $key;
	private string $encryptIv;
	private string $decryptIv;

	public function __construct(string $sharedSecret){
		if(strlen($sharedSecret) !== 16){
			throw new RuntimeException("AES-128-CFB8 requires a 16-byte shared secret");
		}
		$this->key = $sharedSecret;
		$this->encryptIv = $sharedSecret;
		$this->decryptIv = $sharedSecret;
	}

	public function encrypt(string $plaintext) : string{
		if($plaintext === ""){
			return "";
		}
		$cipher = openssl_encrypt($plaintext, "aes-128-cfb8", $this->key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $this->encryptIv);
		if($cipher === false){
			throw new RuntimeException("AES-128-CFB8 encryption failed");
		}
		$this->encryptIv = substr($this->encryptIv . $cipher, -16);
		return $cipher;
	}

	public function decrypt(string $ciphertext) : string{
		if($ciphertext === ""){
			return "";
		}
		$plain = openssl_decrypt($ciphertext, "aes-128-cfb8", $this->key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $this->decryptIv);
		if($plain === false){
			throw new RuntimeException("AES-128-CFB8 decryption failed");
		}
		$this->decryptIv = substr($this->decryptIv . $ciphertext, -16);
		return $plain;
	}

	/**
	 * Generates an ephemeral 1024-bit RSA keypair and exports DER SubjectPublicKeyInfo.
	 *
	 * @return array{privatePem: string, publicDer: string}
	 */
	public static function generateRsaKeyPair() : array{
		$config = [
			"private_key_bits" => 1024,
			"private_key_type" => OPENSSL_KEYTYPE_RSA
		];
		$tempConf = null;
		$res = @openssl_pkey_new($config);
		if($res === false){
			if(is_file("/etc/ssl/openssl.cnf")){
				$config["config"] = "/etc/ssl/openssl.cnf";
				$res = @openssl_pkey_new($config);
			}
			if($res === false){
				$tempConf = tempnam(sys_get_temp_dir(), "ax_ossl_");
				if($tempConf !== false){
					file_put_contents($tempConf, "[req]\ndistinguished_name=dn\n[dn]\n");
					$config["config"] = $tempConf;
					$res = @openssl_pkey_new($config);
				}
			}
		}
		if($res === false){
			if(is_string($tempConf)){
				@unlink($tempConf);
			}
			throw new RuntimeException("Failed to generate RSA keypair");
		}
		$privatePem = "";
		$exported = @openssl_pkey_export($res, $privatePem, null, isset($config["config"]) ? ["config" => $config["config"]] : []);
		if(is_string($tempConf)){
			@unlink($tempConf);
		}
		if(!$exported){
			throw new RuntimeException("Failed to export RSA private key");
		}
		$details = openssl_pkey_get_details($res);
		if(!is_array($details) || !isset($details["key"])){
			throw new RuntimeException("Failed to extract RSA public key");
		}
		$pemBody = preg_replace('/-----.*-----|\s+/', '', (string) $details["key"]);
		$der = base64_decode((string) $pemBody, true);
		if($der === false){
			throw new RuntimeException("Failed to decode RSA public key DER");
		}
		return [
			"privatePem" => $privatePem,
			"publicDer" => $der
		];
	}

	public static function rsaDecrypt(string $ciphertext, string $privatePem) : string{
		$plain = "";
		if(!openssl_private_decrypt($ciphertext, $plain, $privatePem, OPENSSL_PKCS1_PADDING)){
			throw new RuntimeException("RSA PKCS1 decryption failed");
		}
		return $plain;
	}

	/**
	 * Computes Mojang signed two's-complement SHA-1 server hash for session verification.
	 */
	public static function computeServerIdHash(string $serverId, string $sharedSecret, string $publicKeyDer) : string{
		$digest = sha1($serverId . $sharedSecret . $publicKeyDer, true);
		$negative = (ord($digest[0]) & 0x80) !== 0;
		if($negative){
			$bytes = unpack("C20", $digest);
			$carry = 1;
			for($i = 20; $i >= 1; $i--){
				$val = (~$bytes[$i] & 0xff) + $carry;
				$bytes[$i] = $val & 0xff;
				$carry = $val >> 8;
			}
			$hex = "";
			for($i = 1; $i <= 20; $i++){
				$hex .= sprintf("%02x", $bytes[$i]);
			}
			$trimmed = ltrim($hex, "0");
			return "-" . ($trimmed === "" ? "0" : $trimmed);
		}
		$trimmed = ltrim(bin2hex($digest), "0");
		return $trimmed === "" ? "0" : $trimmed;
	}
}
