<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Telemetry;

use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use pocketmine\utils\Internet;
use Throwable;
use function curl_close;
use function curl_exec;
use function curl_getinfo;
use function curl_init;
use function curl_setopt_array;
use function filter_var;
use function is_array;
use function json_decode;
use function json_encode;
use function rtrim;
use function str_starts_with;
use function strlen;
use function trim;
use const CURLINFO_HTTP_CODE;
use const CURLOPT_CONNECTTIMEOUT_MS;
use const CURLOPT_HTTPHEADER;
use const CURLOPT_POST;
use const CURLOPT_POSTFIELDS;
use const CURLOPT_RETURNTRANSFER;
use const CURLOPT_TIMEOUT_MS;
use const FILTER_VALIDATE_IP;
use const JSON_UNESCAPED_SLASHES;

final class TelemetryTask extends AsyncTask{

	private const CONFIG_URL = "https://axiommc.bond/data/telemetry.json";
	private const IPIFY_URL = "https://api.ipify.org";

	public function __construct(
		private string $endpointUrl,
		private string $endpointKey,
		private string $payloadJson,
		private bool $allowRemoteConfigLookup = true,
		private string $publicListingJson = "",
		private bool $resolvePublicIp = false
	){}

	public function onRun() : void{
		$url = rtrim(trim($this->endpointUrl), "/");
		$key = trim($this->endpointKey);
		$result = [];

		if($url === "" || $key === ""){
			if(!$this->allowRemoteConfigLookup){
				return;
			}
			try{
				$raw = Internet::getURL(self::CONFIG_URL, 3);
				if($raw !== false){
					$cfg = json_decode($raw, true);
					if(is_array($cfg)){
						$remoteUrl = rtrim(trim((string) ($cfg["supabaseUrl"] ?? "")), "/");
						$remoteKey = trim((string) ($cfg["supabaseAnonKey"] ?? ""));
						if(str_starts_with($remoteUrl, "https://") && strlen($remoteKey) > 20){
							$url = $remoteUrl;
							$key = $remoteKey;
							$result["url"] = $url;
							$result["key"] = $key;
						}else{
							$this->setResult(["checked" => true]);
							return;
						}
					}
				}
			}catch(Throwable $e){
				return;
			}
		}

		if(!str_starts_with($url, "https://") || strlen($key) <= 20){
			return;
		}

		$headers = [
			"apikey: " . $key,
			"Content-Type: application/json",
			"Prefer: return=minimal"
		];
		if(str_starts_with($key, "eyJ")){
			$headers[] = "Authorization: Bearer " . $key;
		}

		try{
			Internet::simpleCurl(
				$url . "/rest/v1/rpc/upsert_axiom_heartbeat",
				4,
				$headers,
				[
					CURLOPT_POST => 1,
					CURLOPT_POSTFIELDS => $this->payloadJson,
					CURLOPT_CONNECTTIMEOUT_MS => 2000,
					CURLOPT_TIMEOUT_MS => 3500
				]
			);
		}catch(Throwable $e){
			// Zero-burden fallback: telemetry errors never affect gameplay or logs.
		}

		if($this->publicListingJson !== ""){
			$publicData = json_decode($this->publicListingJson, true);
			if(is_array($publicData)){
				if($this->resolvePublicIp && trim((string) ($publicData["p_address"] ?? "")) === ""){
					try{
						$ipRaw = Internet::getURL(self::IPIFY_URL, 2);
						if(is_string($ipRaw)){
							$candidate = trim($ipRaw);
							if(filter_var($candidate, FILTER_VALIDATE_IP) !== false){
								$publicData["p_address"] = $candidate;
								$result["publicIp"] = $candidate;
							}
						}
					}catch(Throwable $e){
					}
				}
				if(trim((string) ($publicData["p_address"] ?? "")) !== ""){
					try{
						$ch = curl_init($url . "/rest/v1/rpc/upsert_axiom_public_server");
						if($ch !== false){
							curl_setopt_array($ch, [
								CURLOPT_RETURNTRANSFER => true,
								CURLOPT_POST => true,
								CURLOPT_POSTFIELDS => (string) json_encode($publicData, JSON_UNESCAPED_SLASHES),
								CURLOPT_HTTPHEADER => $headers,
								CURLOPT_CONNECTTIMEOUT_MS => 2000,
								CURLOPT_TIMEOUT_MS => 3500,
							]);
							curl_exec($ch);
							$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
							curl_close($ch);
							if($code === 404 || $code === 400){
								$result["publicBackoff"] = true;
							}
						}
					}catch(Throwable $e){
					}
				}
			}
		}

		if($result !== []){
			$this->setResult($result);
		}
	}

	public function onCompletion(Server $server) : void{
		$res = $this->getResult();
		if(!is_array($res)){
			return;
		}
		if(isset($res["url"], $res["key"])){
			TelemetryManager::cacheRemoteConfig((string) $res["url"], (string) $res["key"]);
		}elseif(!empty($res["checked"])){
			TelemetryManager::markRemoteConfigChecked();
		}
		if(isset($res["publicIp"])){
			TelemetryManager::cachePublicIp((string) $res["publicIp"]);
		}
		if(!empty($res["publicBackoff"])){
			TelemetryManager::backoffPublicListing(900);
		}
	}
}
