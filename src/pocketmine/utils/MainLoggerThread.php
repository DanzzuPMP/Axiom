<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\utils;

use pmmp\thread\Thread;
use pmmp\thread\ThreadSafeArray;
use function dirname;
use function fclose;
use function fopen;
use function fwrite;
use function is_resource;
use function pathinfo;
use function substr;
use function touch;
use const DIRECTORY_SEPARATOR;
use const PATHINFO_DIRNAME;
use const PATHINFO_FILENAME;
use RuntimeException;

final class MainLoggerThread extends Thread{
	private $buffer;
	private $syncFlush = false;
	private $shutdown = false;
	private $rawLogFile;

	public function __construct(
		private string $logFile,
		?string $rawLogFile = null
	){
		$this->buffer = new ThreadSafeArray();
		$this->rawLogFile = $rawLogFile ?? (dirname($this->logFile) . DIRECTORY_SEPARATOR . pathinfo($this->logFile, PATHINFO_FILENAME) . "_raw.log");
		touch($this->logFile);
	}

	public function write(string $line, bool $isImportant = true) : void{
		$chunk = ($isImportant ? 'F' : 'R') . $line;
		$this->synchronized(function() use ($chunk) : void{
			$this->buffer[] = $chunk;
			$this->notify();
		});
	}

	public function syncFlushBuffer() : void{
		$this->synchronized(function() : void{
			$this->syncFlush = true;
			$this->notify(); 
		});
		$this->synchronized(function() : void{
			while($this->syncFlush){
				$this->wait(); 
			}
		});
	}

	public function shutdown() : void{
		$this->synchronized(function() : void{
			$this->shutdown = true;
			$this->notify();
		});
		$this->join();
	}

	private function writeLogStream($logResource, &$rawLogResource) : void{
		while(($chunk = $this->buffer->shift()) !== null){
			$type = $chunk[0] ?? 'F';
			$line = substr($chunk, 1);
			if($type === 'F'){
				fwrite($logResource, $line);
				if($rawLogResource !== null){
					fwrite($rawLogResource, $line);
				}
			}else{
				// Lazily open _raw.log only when filtered/raw debug lines actually exist
				if($rawLogResource === null){
					$opened = @fopen($this->rawLogFile, "ab");
					if(is_resource($opened)){
						$rawLogResource = $opened;
					}
				}
				if($rawLogResource !== null){
					fwrite($rawLogResource, $line);
				}
			}
		}

		$this->synchronized(function() : void{
			if($this->syncFlush){
				$this->syncFlush = false;
				$this->notify(); 
			}
		});
	}

	public function run() : void{
		$logResource = fopen($this->logFile, "ab");
		if(!is_resource($logResource)){
			throw new RuntimeException("Couldn't open log file: " . $this->logFile);
		}
		$rawLogResource = null;

		while(!$this->shutdown){
			$this->writeLogStream($logResource, $rawLogResource);
			$this->synchronized(function() : void{
				if(!$this->shutdown && !$this->syncFlush){
					$this->wait();
				}
			});
		}

		$this->writeLogStream($logResource, $rawLogResource);

		fclose($logResource);
		if(is_resource($rawLogResource)){
			fclose($rawLogResource);
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
