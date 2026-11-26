<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\thread;

use pocketmine\errorhandler\ErrorToExceptionHandler;
use pocketmine\Server;
use function error_get_last;
use function error_reporting;
use function implode;
use function register_shutdown_function;
use function set_exception_handler;
use Throwable;
use ReflectionClass;
use GlobalLogger;

trait CommonThreadPartsTrait{
	private ?ThreadSafeClassLoader $classLoader = null;
	protected ?ThreadCrashInfo $crashInfo = null;
	protected ?string $composerAutoloaderPath = null;

	protected $isKilled = false;

	public function getCrashInfo() : ?ThreadCrashInfo{
		return $this->crashInfo;
	}

	public function getClassLoader() : ?ThreadSafeClassLoader{
		return $this->classLoader;
	}

	public function setClassLoader(ThreadSafeClassLoader $loader = null){
		$this->composerAutoloaderPath = \pocketmine\COMPOSER_AUTOLOADER_PATH;
		if($loader === null){
			$loader = Server::getInstance()->getLoader();
		}
		$this->classLoader = $loader;
	}

	public function registerClassLoader() : void{
		if($this->classLoader !== null){
			$this->classLoader->register(true);
		}
		if ($this->composerAutoloaderPath !== null) {
			require $this->composerAutoloaderPath;
		}
	}

	final public function run() : void{
		error_reporting(-1);
		$this->registerClassLoader();
		
		ErrorToExceptionHandler::set();
		set_exception_handler($this->onUncaughtException(...));
		register_shutdown_function($this->onShutdown(...));

		$this->onRun();
		$this->isKilled = true;
	}

	protected function onUncaughtException(Throwable $e) : void{
		$this->synchronized(function() use ($e) : void{
			$this->crashInfo = ThreadCrashInfo::fromThrowable($e, $this->getThreadName());
			GlobalLogger::get()->logException($e);
		});
	}

	protected function onShutdown() : void{
		$this->synchronized(function() : void{
			if(!$this->isTerminated() && $this->crashInfo === null){
				$last = error_get_last();
				if($last !== null){
					
					$crashInfo = ThreadCrashInfo::fromLastErrorInfo($last, $this->getThreadName());
				}else{
					
					
					return;
				}
				$this->crashInfo = $crashInfo;

				$lines = [];
				
				$lines[] = "Fatal error: " . $crashInfo->makePrettyMessage();
				$lines[] = "--- Stack trace ---";
				foreach($crashInfo->getTrace() as $frame){
					$lines[] = "  " . $frame->getPrintableFrame();
				}
				$lines[] = "--- End of fatal error information ---";
				GlobalLogger::get()->critical(implode("\n", $lines));
			}
		});
	}

	abstract protected function onRun() : void;

	public function getThreadName() : string{
		return (new ReflectionClass($this))->getShortName();
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
