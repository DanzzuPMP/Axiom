<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network;

use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\Player;
use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;

class CompressBatchedTask extends AsyncTask{

	public $level = 7;
	public $data;
	public $playersProtocol;

	public function __construct(BatchPacket $batch, array $targets, int $playersProtocol){
		$this->data = $batch->payload;
		$this->level = $batch->getCompressionLevel();
		$this->playersProtocol = $playersProtocol;
		$this->storeLocal($targets);
	}

	public function onRun() : void{
		$batch = new BatchPacket();
		$batch->payload = $this->data;
		$this->data = null;

		$batch->setCompressionLevel($this->level);
		$batch->setProtocol($this->playersProtocol);
		$batch->encode();

		$this->setResult($batch->buffer);
	}

	public function onCompletion(Server $server){
		$pk = new BatchPacket($this->getResult());
		$pk->setProtocol($this->playersProtocol);
		$pk->isEncoded = true;

		$targets = $this->fetchLocal();

		$server->broadcastPacketsCallback($pk, $targets);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
