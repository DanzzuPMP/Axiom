<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\thread;

use pmmp\thread\ThreadSafe;
use pmmp\thread\ThreadSafeArray;
use function spl_object_id;
use GlobalLogger;

class ThreadManager extends ThreadSafe{

	private static ?self $instance = null;

	private ThreadSafeArray $threads;

	private function __construct(){
		$this->threads = new ThreadSafeArray();
	}

	public static function init() : void{
		self::$instance = new ThreadManager();
	}

	public static function getInstance() : ThreadManager{
		if(self::$instance === null){
			self::$instance = new ThreadManager();
		}
		return self::$instance;
	}

	public function add(Worker|Thread $thread) : void{
		$this->threads[spl_object_id($thread)] = $thread;
	}

	public function remove(Worker|Thread $thread) : void{
		unset($this->threads[spl_object_id($thread)]);
	}

	public function getAll() : array{
		$array = [];
		foreach($this->threads as $key => $thread){
			$array[$key] = $thread;
		}

		return $array;
	}

	public function stopAll() : int{
		$logger = GlobalLogger::get();

		$erroredThreads = 0;

		foreach($this->getAll() as $thread){
			$logger->debug("Stopping " . $thread->getThreadName() . " thread");
			try{
				$thread->quit();
				$logger->debug($thread->getThreadName() . " thread stopped successfully.");
			}catch(ThreadException $e){
				++$erroredThreads;
				$logger->debug("Could not stop " . $thread->getThreadName() . " thread: " . $e->getMessage());
			}
		}

		return $erroredThreads;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
