<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\scheduler;

use pocketmine\MemoryManager;
use const DIRECTORY_SEPARATOR;

class DumpWorkerMemoryTask extends AsyncTask{
	private $outputFolder;
	private $maxNesting;
	private $maxStringSize;

	public function __construct(string $outputFolder, int $maxNesting, int $maxStringSize){
		$this->outputFolder = $outputFolder;
		$this->maxNesting = $maxNesting;
		$this->maxStringSize = $maxStringSize;
	}

	public function onRun() : void{
		MemoryManager::dumpMemory(
			$this->worker,
			$this->outputFolder . DIRECTORY_SEPARATOR . "AsyncWorker#" . $this->worker->getAsyncWorkerId(),
			$this->maxNesting,
			$this->maxStringSize,
			$this->worker->getLogger()
		);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
