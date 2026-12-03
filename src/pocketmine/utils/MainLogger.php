<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\utils;

use DateTime;
use DateTimeZone;
use LogLevel;
use pmmp\thread\Thread as NativeThread;
use pocketmine\thread\log\AttachableThreadSafeLogger;
use pocketmine\thread\log\ThreadSafeLoggerAttachment;
use pocketmine\thread\Thread;
use pocketmine\thread\Worker;
use pocketmine\utils\TextFormat;
use pocketmine\utils\Terminal;
use pocketmine\utils\Utils;

class MainLogger extends AttachableThreadSafeLogger{

    private $format = TextFormat::GRAY . "%s " . TextFormat::DARK_GRAY . "| " . "%s%-5s " . TextFormat::DARK_GRAY . "| " . TextFormat::DARK_AQUA . "%s " . TextFormat::DARK_GRAY . "> " . TextFormat::RESET . "%s" . TextFormat::RESET;
	protected $shutdown;
	protected $logDebug;
	protected $logToFile = true;
	protected $timezone;
	private $logWriterThread;

	public function __construct(?string $logFile, DateTimeZone $timezone, bool $logDebug = false) {
        parent::__construct();
		$this->logDebug = $logDebug;
		$this->timezone = $timezone->getName();
		if($logFile !== null){
			$this->logWriterThread = new MainLoggerThread($logFile);
			$this->logWriterThread->start(NativeThread::INHERIT_NONE);
		}else{
			$this->logToFile = false;
			$this->logWriterThread = null;
		}
	}

	public function emergency(mixed $message) : void{
		$this->send($message, LogLevel::EMERGENCY, "EMERGENCY", TextFormat::RED);
	}

	public function alert(mixed $message) : void{
		$this->send($message, LogLevel::ALERT, "ALERT", TextFormat::RED);
	}

	public function critical(mixed $message) : void{
		$this->send($message, LogLevel::CRITICAL, "CRITICAL", TextFormat::RED);
	}

	public function error(mixed $message) : void{
		$this->send($message, LogLevel::ERROR, "ERROR", TextFormat::DARK_RED);
	}

	public function warning(mixed $message) : void{
		$this->send($message, LogLevel::WARNING, "WARNING", TextFormat::YELLOW);
	}

	public function notice(mixed $message) : void{
		$this->send($message, LogLevel::NOTICE, "NOTICE", TextFormat::AQUA);
	}

	public function info(mixed $message) : void{
		$this->send($message, LogLevel::INFO, "INFO", TextFormat::WHITE);
	}

	public function debug(mixed $message) : void{
		if($this->logDebug === false){
			return;
		}
		$this->send($message, LogLevel::DEBUG, "DEBUG", TextFormat::GRAY);
	}

	public function setLogDebug(bool $logDebug) : void{
		$this->logDebug = $logDebug;
	}

	public function setLogToFile(bool $logToFile) : void{
		$this->logToFile = $logToFile && $this->logWriterThread !== null;
	}

	/**
	 * Writes a detail/HEX entry straight to the raw log file (*_raw.log) without printing to console.
	 */
	public function writeRawOnly(string $message) : void{
		if(!$this->logToFile || $this->logWriterThread === null){
			return;
		}
		$time = new DateTime('now', new DateTimeZone($this->timezone));
		$clean = TextFormat::clean($message);
		$this->synchronized(function() use ($time, $clean) : void{
			$this->logWriterThread->write($time->format("Y-m-d H:i:s") . " | RAW   > " . $clean . PHP_EOL, false);
		});
	}

	public function logException(\Throwable $e, $trace = null) : void{
		$this->critical(implode("\n", Utils::printableExceptionInfo($e, $trace)));
	}

	public function shutdownLogWriterThread() : void{
		if($this->logWriterThread === null){
			return;
		}
		if(NativeThread::getCurrentThreadId() === $this->logWriterThread->getCreatorId()){
			$this->logWriterThread->shutdown();
		}else{
			throw new \LogicException("Only the creator thread can shutdown the logger thread");
		}
	}

	public function log($level, $message) : void{
		switch($level){
			case LogLevel::EMERGENCY:
				$this->emergency($message);
				break;
			case LogLevel::ALERT:
				$this->alert($message);
				break;
			case LogLevel::CRITICAL:
				$this->critical($message);
				break;
			case LogLevel::ERROR:
				$this->error($message);
				break;
			case LogLevel::WARNING:
				$this->warning($message);
				break;
			case LogLevel::NOTICE:
				$this->notice($message);
				break;
			case LogLevel::INFO:
				$this->info($message);
				break;
			case LogLevel::DEBUG:
				$this->debug($message);
				break;
		}
	}

	public function shutdown() : void{
		$this->shutdownLogWriterThread();
		$this->shutdown = true;
		$this->notify();
	}

	private function isImportantMessage(string $cleanMessage, string $level) : bool{
		if($level !== LogLevel::INFO && $level !== LogLevel::DEBUG){
			return true;
		}

		if(str_contains($cleanMessage, "[NET-DEBUG]")){
			if(
				str_contains($cleanMessage, "[PACKET-VIOLATION]") ||
				str_contains($cleanMessage, "[PLAYER-DISCONNECT]") ||
				str_contains($cleanMessage, "[PLAYER-CONNECT]") ||
				str_contains($cleanMessage, "[SYSTEM]") ||
				str_contains($cleanMessage, "CLOSE") ||
				str_contains($cleanMessage, "closed")
			){
				return true;
			}
			return false;
		}

		return true;
	}

	protected function send($message, $level, $prefix, $color) : void{
		$time = new DateTime('now', new DateTimeZone($this->timezone));

		$thread = NativeThread::getCurrentThread();
		if($thread === null){
			$threadName = "Server";
		}elseif($thread instanceof Thread or $thread instanceof Worker){
			$threadName = $thread->getThreadName();
		}else{
			$threadName = (new \ReflectionClass($thread))->getShortName();
		}

		$shortPrefix = match($prefix){
			"WARNING" => "WARN",
			"NOTICE" => "NOTE",
			"CRITICAL" => "CRIT",
			"EMERGENCY" => "EMERG",
			default => $prefix
		};

		$formattedMessage = sprintf($this->format, $time->format("H:i:s"), $color, $shortPrefix, $threadName, TextFormat::addBase($color, TextFormat::clean($message, false)));
		$cleanFormatted = TextFormat::clean($formattedMessage);
		$isImportant = $this->isImportantMessage($cleanFormatted, $level);

		$this->synchronized(function() use ($formattedMessage, $cleanFormatted, $level, $time, $isImportant) : void{
			if($isImportant){
				Terminal::writeLine($formattedMessage);
			}
			if ($this->logToFile && $this->logWriterThread !== null) {
				$this->logWriterThread->write($time->format("Y-m-d") . " " . $cleanFormatted . PHP_EOL, $isImportant);
			}

			if ($this->attachments !== NULL) {
				foreach($this->attachments as $attachment){
					$attachment->log($level, $formattedMessage);
				}
			}
		});
	}

	public function syncFlushBuffer() : void{
		if($this->logWriterThread !== null){
			$this->logWriterThread->syncFlushBuffer();
		}
	}

	public function __destruct(){
		if($this->logWriterThread !== null && !$this->logWriterThread->isJoined() && NativeThread::getCurrentThreadId() === $this->logWriterThread->getCreatorId()){
			$this->shutdownLogWriterThread();
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
