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
use function file_get_contents;
use function file_put_contents;
use function filemtime;
use function is_array;
use function is_file;
use function is_string;
use function json_decode;
use function json_encode;
use function preg_match;
use function str_starts_with;
use function time;
use function urlencode;
use const CURLOPT_CONNECTTIMEOUT_MS;
use const CURLOPT_TIMEOUT_MS;

final class MojangSkinFetchTask extends AsyncTask{

	private const KEY_CALLBACK = "callback";

	public function __construct(
		private int $sessionId,
		private string $username,
		array $existingProperties,
		private string $diskCachePath,
		Closure $onComplete
	){
		$encoded = json_encode($existingProperties);
		$this->existingPropertiesJson = is_string($encoded) ? $encoded : "[]";
		$this->storeLocal([self::KEY_CALLBACK => $onComplete]);
	}

	private string $existingPropertiesJson = "[]";

	public function onRun() : void{
		$decodedExisting = json_decode($this->existingPropertiesJson, true);
		$properties = is_array($decodedExisting) ? $decodedExisting : [];
		$opts = [
			CURLOPT_CONNECTTIMEOUT_MS => 1500,
			CURLOPT_TIMEOUT_MS => 1800,
		];

		if(count($properties) === 0 && $this->diskCachePath !== "" && is_file($this->diskCachePath)){
			$mtime = @filemtime($this->diskCachePath);
			if($mtime !== false && (time() - $mtime) < 3600){
				$cached = json_decode((string) @file_get_contents($this->diskCachePath), true);
				if(is_array($cached) && is_array($cached["properties"] ?? null) && count($cached["properties"]) > 0){
					$properties = $cached["properties"];
				}
			}
		}

		if(count($properties) === 0 && preg_match('/^[a-zA-Z0-9_]{1,16}$/', $this->username) === 1){
			try{
				$err = "";
				$code = 0;
				$headers = [];
				$lookup = Internet::simpleCurl(
					"https://api.mojang.com/users/profiles/minecraft/" . urlencode($this->username),
					2,
					[],
					$opts
				);
				if($lookup->getCode() === 200){
					$userJson = json_decode($lookup->getBody(), true);
					$uuid = is_array($userJson) ? (string) ($userJson["id"] ?? "") : "";
					if($uuid !== ""){
						$prof = Internet::simpleCurl(
							"https://sessionserver.mojang.com/session/minecraft/profile/" . urlencode($uuid) . "?unsigned=false",
							2,
							[],
							$opts
						);
						if($prof->getCode() === 200){
							$profJson = json_decode($prof->getBody(), true);
							if(is_array($profJson["properties"] ?? null)){
								foreach($profJson["properties"] as $prop){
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
			if(count($properties) > 0 && $this->diskCachePath !== ""){
				@file_put_contents($this->diskCachePath, json_encode(["properties" => $properties]));
			}
		}

		$meta = JavaSkinHelper::extractTextureUrls($properties);
		$skinRgba = null;
		$capeRgba = "";

		if(is_string($meta["skinUrl"]) && str_starts_with($meta["skinUrl"], "http")){
			try{
				$res = Internet::simpleCurl($meta["skinUrl"], 2, [], $opts);
				if($res->getCode() === 200 && $res->getBody() !== ""){
					$skinRgba = JavaSkinHelper::pngToRgba($res->getBody(), 64, 64);
				}
			}catch(Throwable $e){
			}
		}

		if(is_string($meta["capeUrl"]) && str_starts_with($meta["capeUrl"], "http")){
			try{
				$res = Internet::simpleCurl($meta["capeUrl"], 2, [], $opts);
				if($res->getCode() === 200 && $res->getBody() !== ""){
					$capeRgba = JavaSkinHelper::pngToRgba($res->getBody(), 64, 32) ?? "";
				}
			}catch(Throwable $e){
			}
		}

		$this->setResult([
			"properties" => $properties,
			"skinRgba" => $skinRgba,
			"capeRgba" => $capeRgba,
			"slim" => $meta["slim"],
		]);
	}

	public function onCompletion(Server $server) : void{
		$local = $this->fetchLocal();
		$cb = $local[self::KEY_CALLBACK] ?? null;
		$res = $this->getResult();
		if($cb instanceof Closure && is_array($res)){
			$cb($res);
		}
	}
}
