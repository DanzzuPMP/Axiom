<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

namespace pocketmine\scheduler;

use pocketmine\Server;
use pocketmine\thread\ThreadSafeClosure;
use Closure;

class AsyncClosureTask extends AsyncTask{

	private ThreadSafeClosure $closure;
	private bool $hasOnCompletionClosure = false;

	public function __construct(Closure $asyncClosure, Closure $onCompletionClosure = null){
		$this->closure = new ThreadSafeClosure($asyncClosure, $this);

		if($onCompletionClosure !== null){
			$onCompletionClosure = Closure::bind($onCompletionClosure, $this);
			$this->storeLocal($onCompletionClosure);
			$this->hasOnCompletionClosure = true;
		}
	}

	public function onRun(): void{
		$this->closure->execute();
		unset($this->closure);
	}

	public function onCompletion(Server $server): void{
		if(!$this->hasOnCompletionClosure){
			return;
		}

		$closure = $this->fetchLocal();
		if($closure === null){
			return;
		}
		$closure($server);

		unset($closure);
		unset($this->closure);
		unset($this->hasOnCompletionClosure);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
