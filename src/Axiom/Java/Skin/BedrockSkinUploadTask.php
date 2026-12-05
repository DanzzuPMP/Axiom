<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Skin;

use Closure;
use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use pocketmine\utils\Internet;
use Throwable;
use function count;
use function curl_close;
use function curl_exec;
use function curl_getinfo;
use function curl_init;
use function curl_setopt_array;
use function file_get_contents;
use function file_put_contents;
use function is_array;
use function is_file;
use function is_string;
use function json_decode;
use function json_encode;
use function preg_match;
use function uniqid;
use function urlencode;
use const CURLINFO_HTTP_CODE;
use const CURLOPT_CONNECTTIMEOUT_MS;
use const CURLOPT_HTTPHEADER;
use const CURLOPT_POST;
use const CURLOPT_POSTFIELDS;
use const CURLOPT_RETURNTRANSFER;
use const CURLOPT_SSL_VERIFYPEER;
use const CURLOPT_TIMEOUT_MS;
use const CURLOPT_USERAGENT;

final class BedrockSkinUploadTask extends AsyncTask{

	private const KEY_CALLBACK = "callback";

	public function __construct(
		private string $skinHash,
		private ?string $pngBytes,
		private bool $slim,
		private string $playerName,
		private string $playerUuidBin,
		private string $cacheDir,
		Closure $onComplete
	){
		$this->storeLocal([self::KEY_CALLBACK => $onComplete]);
	}

	public function onRun() : void{
		$properties = [];

		if($this->cacheDir !== "" && preg_match('/^[a-f0-9]{64}$/', $this->skinHash) === 1){
			$path = $this->cacheDir . "bed_" . $this->skinHash . ".json";
			if(is_file($path)){
				$cached = json_decode((string) @file_get_contents($path), true);
				if(is_array($cached) && count($cached) > 0){
					$this->setResult($cached);
					return;
				}
			}
		}

		// Try MineSkin upload so any custom Bedrock PNG gets genuine Mojang-signed texture data
		if($this->pngBytes !== null && $this->pngBytes !== "" && function_exists("curl_init")){
			try{
				$boundary = "----AxiomSkin" . uniqid("", true);
				$eol = "\r\n";
				$body = "--" . $boundary . $eol
					. "Content-Disposition: form-data; name=\"variant\"" . $eol . $eol
					. ($this->slim ? "slim" : "classic") . $eol
					. "--" . $boundary . $eol
					. "Content-Disposition: form-data; name=\"visibility\"" . $eol . $eol
					. "1" . $eol
					. "--" . $boundary . $eol
					. "Content-Disposition: form-data; name=\"file\"; filename=\"skin.png\"" . $eol
					. "Content-Type: image/png" . $eol . $eol
					. $this->pngBytes . $eol
					. "--" . $boundary . "--" . $eol;

				$ch = curl_init("https://api.mineskin.org/generate/upload");
				if($ch !== false){
					curl_setopt_array($ch, [
						CURLOPT_POST => true,
						CURLOPT_POSTFIELDS => $body,
						CURLOPT_RETURNTRANSFER => true,
						CURLOPT_CONNECTTIMEOUT_MS => 2000,
						CURLOPT_TIMEOUT_MS => 4500,
						CURLOPT_SSL_VERIFYPEER => true,
						CURLOPT_USERAGENT => "AxiomMC/1.2",
						CURLOPT_HTTPHEADER => [
							"Content-Type: multipart/form-data; boundary=" . $boundary,
							"Accept: application/json",
						],
					]);
					$resp = curl_exec($ch);
					$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
					curl_close($ch);
					if(is_string($resp) && $code >= 200 && $code < 300){
						$json = json_decode($resp, true);
						$tex = $json["data"]["texture"] ?? null;
						if(is_array($tex) && isset($tex["value"], $tex["signature"]) && $tex["value"] !== "" && $tex["signature"] !== ""){
							$properties[] = [
								"name" => "textures",
								"value" => (string) $tex["value"],
								"signature" => (string) $tex["signature"],
							];
						}
					}
				}
			}catch(Throwable $e){
			}
		}

		// Fallback to Mojang account texture matching Bedrock username if persona/rate-limited
		if(count($properties) === 0 && preg_match('/^[a-zA-Z0-9_]{1,16}$/', $this->playerName) === 1){
			try{
				$opts = [CURLOPT_CONNECTTIMEOUT_MS => 1500, CURLOPT_TIMEOUT_MS => 2000];
				$lookup = Internet::simpleCurl("https://api.mojang.com/users/profiles/minecraft/" . urlencode($this->playerName), 2, [], $opts);
				if($lookup->getCode() === 200){
					$u = json_decode($lookup->getBody(), true);
					$uuid = is_array($u) ? (string) ($u["id"] ?? "") : "";
					if($uuid !== ""){
						$prof = Internet::simpleCurl("https://sessionserver.mojang.com/session/minecraft/profile/" . urlencode($uuid) . "?unsigned=false", 2, [], $opts);
						if($prof->getCode() === 200){
							$p = json_decode($prof->getBody(), true);
							if(is_array($p["properties"] ?? null)){
								foreach($p["properties"] as $prop){
									if(is_array($prop) && isset($prop["name"], $prop["value"])){
										$properties[] = [
											"name" => (string) $prop["name"],
											"value" => (string) $prop["value"],
											"signature" => isset($prop["signature"]) ? (string) $prop["signature"] : null,
										];
									}
								}
							}
						}
					}
				}
			}catch(Throwable $e){
			}
		}

		if(count($properties) > 0 && $this->cacheDir !== "" && preg_match('/^[a-f0-9]{64}$/', $this->skinHash) === 1){
			@file_put_contents($this->cacheDir . "bed_" . $this->skinHash . ".json", json_encode($properties));
		}

		$this->setResult($properties);
	}

	public function onCompletion(Server $server) : void{
		$local = $this->fetchLocal();
		$cb = $local[self::KEY_CALLBACK] ?? null;
		$res = $this->getResult();
		if($cb instanceof Closure && is_array($res)){
			$cb($this->skinHash, $this->playerUuidBin, $res);
		}
	}
}
