<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\thread;

use pmmp\thread\Thread as NativeThread;
use pmmp\thread\Worker as NativeWorker;

abstract class Worker extends NativeWorker{
	use CommonThreadPartsTrait;

	public function start(int $options = NativeThread::INHERIT_CONSTANTS) : bool{
		
		ThreadManager::getInstance()->add($this);

		if($this->getClassLoader() === null){
			$this->setClassLoader();
		}
		return parent::start($options);
	}

	public function quit() : void{
		$this->isKilled = true;

		if(!$this->isShutdown()){
			$this->synchronized(function() : void{
				while($this->unstack() !== null);
			});
			$this->notify();
			$this->shutdown();
		}

		ThreadManager::getInstance()->remove($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
