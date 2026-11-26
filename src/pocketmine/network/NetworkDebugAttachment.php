<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network;

use pocketmine\thread\log\ThreadSafeLoggerAttachment;
use pocketmine\utils\TextFormat;
use function file_put_contents;
use function str_contains;
use const FILE_APPEND;

class NetworkDebugAttachment extends ThreadSafeLoggerAttachment{
	private string $filePath;
	private string $latestPath;

	public function __construct(string $filePath, string $latestPath = ""){
		$this->filePath = $filePath;
		$this->latestPath = $latestPath;
	}

	public function log(string $level, string $message) : void{
		$clean = TextFormat::clean($message);
		if(str_contains($clean, "[NET-DEBUG]")){
			
			
			if(str_contains($clean, "[RakLibServer thread")){
				@file_put_contents($this->filePath, $clean . "\n", FILE_APPEND);
				if($this->latestPath !== ""){
					@file_put_contents($this->latestPath, $clean . "\n", FILE_APPEND);
				}
			}
		}
	}
}
