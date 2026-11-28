<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom;

use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use pocketmine\utils\Internet;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;

class CreditsSyncTask extends AsyncTask{

	private string $sourcesJson;

	/**
	 * @param string[] $sources
	 */
	public function __construct(array $sources){
		$this->sourcesJson = (string) json_encode($sources);
	}

	public function onRun() : void{
		$sources = json_decode($this->sourcesJson, true);
		if(!is_array($sources)){
			return;
		}
		foreach($sources as $url){
			if(!is_string($url) || $url === ""){
				continue;
			}
			$err = "";
			$httpCode = 0;
			$headers = [];
			$raw = Internet::getURL($url, 3, [
				"Accept: application/json",
				"User-Agent: Axiom-CreditsSync"
			], $err, $headers, $httpCode);
			if(!is_string($raw) || $raw === "" || ($httpCode !== 0 && $httpCode >= 400)){
				continue;
			}
			$decoded = json_decode($raw, true);
			if(is_array($decoded) && isset($decoded["testers"]) && is_array($decoded["testers"])){
				$this->setResult((string) json_encode($decoded["testers"]));
				return;
			}
		}
	}

	public function onCompletion(Server $server){
		$raw = $this->getResult();
		if(is_string($raw) && $raw !== ""){
			$result = json_decode($raw, true);
			if(is_array($result)){
				Credits::applyRemoteSnapshot($result);
				$server->getLogger()->debug("[Credits] Synced remote Axiom tester credits list.");
			}
		}
	}
}
