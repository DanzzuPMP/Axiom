<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\scheduler;

use function time;

final class AsyncPoolWorkerEntry{

	public int $lastUsed;
	public \SplQueue $tasks;

	public function __construct(
		public readonly AsyncWorker $worker
	){
		$this->lastUsed = time();
		$this->tasks = new \SplQueue();
	}

	public function submit(AsyncTask $task) : void{
		$this->tasks->enqueue($task);
		$this->lastUsed = time();
		$this->worker->stack($task);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
