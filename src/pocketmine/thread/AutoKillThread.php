<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\thread;

use pocketmine\thread\log\ThreadSafeLogger;
use pocketmine\snooze\SleeperNotifier;
use pocketmine\utils\Utils;
use function getmypid;

class AutoKillThread extends Thread{
	public $isResponded = true;

	private $running = true;

	private $preTimeout = 0;

	private $notifier;

	private $timeout;

	private $logger;

	public function __construct(SleeperNotifier $notifier, int $timeout, ThreadSafeLogger $logger){
	    $this->notifier = $notifier;
	    $this->timeout = $timeout;
	    $this->logger = $logger;
	}

	public function onRun() : void{
		$this->registerClassLoader();
		$unit = 1000000;
		while($this->running){
			if(!$this->isResponded){
				$this->performTimeout();
				$this->notifier->wakeupSleeper();

				$this->synchronized(function() use ($unit){
					$this->wait($unit); 
				});
			}else{
				$this->preTimeout = 0;

				
				$this->synchronized(function() use ($unit){
					$this->wait(15 * $unit); 

					$this->notifier->wakeupSleeper();
					$this->isResponded = false;
				});
			}
		}
	}

	private function performTimeout() : void{
		$this->preTimeout++;
		if ($this->preTimeout > $this->timeout) {
			$this->logger->emergency("The server has been stopped! Killing it...");
	    	@Utils::kill(getmypid());
			exit(5);
		}
	}

	public function quit() : void{
		$this->running = false;
		parent::quit();
	}

	public function getThreadName() : string{
		return 'Auto Kill';
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
