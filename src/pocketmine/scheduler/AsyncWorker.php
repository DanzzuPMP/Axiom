<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\scheduler;

use pmmp\thread\Thread as NativeThread;
use pocketmine\thread\log\ThreadSafeLogger;
use pocketmine\thread\Worker;
use pocketmine\utils\MainLogger;
use pocketmine\utils\Utils;
use Throwable;
use function gc_enable;
use function ini_set;

class AsyncWorker extends Worker{
    private static array $store = [];

    public function __construct(
        private ThreadSafeLogger $logger,
        private int $id,
        private int $memoryLimit
    ){}

    protected function onRun() : void{
        $this->registerClassLoader();
        \GlobalLogger::set($this->logger);

        
        set_error_handler([Utils::class, 'errorExceptionHandler']);

        gc_enable();

        if($this->memoryLimit > 0){
            ini_set('memory_limit', $this->memoryLimit . 'M');
            $this->logger->debug("Set memory limit to " . $this->memoryLimit . " MB");
        }else{
            ini_set('memory_limit', '-1');
            $this->logger->debug("No memory limit set");
        }
	}

    public function getLogger() : ThreadSafeLogger{
        return $this->logger;
    }

    public function handleException(Throwable $e) : void{
        $this->logger->logException($e);
    }

    public function getThreadName() : string{
        return "AsyncWorker#" . $this->id;
    }

    public function getAsyncWorkerId() : int{
        return $this->id;
    }

    public function saveToThreadStore(string $identifier, mixed $value) : void{
        if(NativeThread::getCurrentThread() !== $this){
            throw new \LogicException("Thread-local data can only be stored in the thread context");
        }
        self::$store[$identifier] = $value;
    }

    public function getFromThreadStore(string $identifier) : mixed{
        if(NativeThread::getCurrentThread() !== $this){
            throw new \LogicException("Thread-local data can only be fetched in the thread context");
        }
        return self::$store[$identifier] ?? null;
    }

    public function removeFromThreadStore(string $identifier) : void{
        if(NativeThread::getCurrentThread() !== $this){
            throw new \LogicException("Thread-local data can only be removed in the thread context");
        }
        unset(self::$store[$identifier]);
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
