<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\World;

use Closure;
use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use function igbinary_serialize;
use function igbinary_unserialize;

final class JavaChunkTask extends AsyncTask{

	private string $serializedSnapshot;
	private int $chunkX;
	private int $chunkZ;
	private int $protocolVersion;

	public function __construct(array $snapshot, Closure $onComplete, int $protocolVersion = 769){
		$this->chunkX = (int) $snapshot["x"];
		$this->chunkZ = (int) $snapshot["z"];
		$this->protocolVersion = $protocolVersion;
		$this->serializedSnapshot = (string) igbinary_serialize($snapshot);
		$this->storeLocal($onComplete);
	}

	public function onRun() : void{
		$snapshot = igbinary_unserialize($this->serializedSnapshot);
		$payload = JavaChunkEncoder::encodeMapChunkPayload($snapshot, $this->protocolVersion);
		$this->setResult($payload);
	}

	public function onCompletion(Server $server) : void{
		$callback = $this->fetchLocal();
		if($callback instanceof Closure){
			$callback($this->chunkX, $this->chunkZ, (string) $this->getResult());
		}
	}
}
