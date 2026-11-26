<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\utils;

use pocketmine\thread\Thread;

class ServerKiller extends Thread{

	public $time;

	public function __construct($time = 15){
		$this->time = $time;
	}

	public function onRun() : void{
		$start = time();
		$this->synchronized(function(){
			$this->wait($this->time * 1000000);
		});
		if(time() - $start >= $this->time){
			echo "\nTook too long to stop, server was killed forcefully!\n";
			Process::kill(getmypid(), true);
		}
	}

	public function getThreadName() : string{
		return "Server Killer";
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
