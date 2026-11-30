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
use function is_array;
use function json_decode;
use function rtrim;
use function str_starts_with;
use function strlen;
use function trim;
use const CURLOPT_CONNECTTIMEOUT_MS;
use const CURLOPT_POST;
use const CURLOPT_POSTFIELDS;
use const CURLOPT_TIMEOUT_MS;

final class TelemetryTask extends AsyncTask{

	private const CONFIG_URL = "https://axiommc.bond/data/telemetry.json";

	public function __construct(
		private string $supabaseUrl,
		private string $supabaseAnonKey,
		private string $payloadJson,
		private bool $allowRemoteConfigLookup = true
	){}

	public function onRun() : void{
		$url = rtrim(trim($this->supabaseUrl), "/");
		$key = trim($this->supabaseAnonKey);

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
							$this->setResult(["url" => $url, "key" => $key]);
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

		$endpoint = $url . "/rest/v1/rpc/upsert_axiom_heartbeat";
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
				$endpoint,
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
	}
}
