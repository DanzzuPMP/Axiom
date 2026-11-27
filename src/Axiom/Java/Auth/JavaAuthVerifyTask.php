<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Auth;

use Closure;
use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use pocketmine\utils\Internet;
use function json_decode;
use function urlencode;

final class JavaAuthVerifyTask extends AsyncTask{

	private const KEY_CALLBACK = "callback";

	private string $username;
	private string $serverHash;
	private int $sessionId;

	public function __construct(int $sessionId, string $username, string $serverHash, Closure $onComplete){
		$this->sessionId = $sessionId;
		$this->username = $username;
		$this->serverHash = $serverHash;
		$this->storeLocal([self::KEY_CALLBACK => $onComplete]);
	}

	public function onRun() : void{
		$url = "https://sessionserver.mojang.com/session/minecraft/hasJoined?username="
			. urlencode($this->username)
			. "&serverId="
			. urlencode($this->serverHash);
		$err = "";
		$code = 0;
		$headers = [];
		$body = Internet::getURL($url, 8, [], $err, $headers, $code);
		if($body === false || $code !== 200){
			$this->setResult(["ok" => false, "error" => $err !== "" ? $err : "HTTP " . $code]);
			return;
		}
		$decoded = json_decode($body, true);
		if(!is_array($decoded) || !isset($decoded["id"], $decoded["name"])){
			$this->setResult(["ok" => false, "error" => "Invalid Mojang session response"]);
			return;
		}
		$this->setResult([
			"ok" => true,
			"id" => (string) $decoded["id"],
			"name" => (string) $decoded["name"],
			"properties" => is_array($decoded["properties"] ?? null) ? $decoded["properties"] : []
		]);
	}

	public function onCompletion(Server $server) : void{
		$local = $this->fetchLocal();
		$callback = $local[self::KEY_CALLBACK] ?? null;
		if($callback instanceof Closure){
			$callback($this->sessionId, $this->getResult());
		}
	}
}
