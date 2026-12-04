<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\scheduler;

use BadMethodCallException;
use pmmp\thread\Runnable;
use pmmp\thread\ThreadSafe;
use pmmp\thread\ThreadSafeArray;
use pocketmine\Server;
use pocketmine\thread\NonThreadSafeValue;
use Throwable;
use function is_array;
use function is_scalar;

#[\AllowDynamicProperties]
abstract class AsyncTask extends Runnable{
    private static array $threadLocalStorage = [];

    private ?ThreadSafeArray $progressUpdates = null;

    private ThreadSafe|string|int|bool|null|float $result = null;

    private bool $submitted = false;
    private bool $finished = false;
    private bool $cancelRun = false;
    private bool $crashed = false;
    private bool $isGarbage = false;

    public int $workerId = 0;

    public function run() : void{
		$this->result = null;

		if(!$this->cancelRun){
			try{
				$this->onRun();
			}catch(Throwable $e){
				$this->crashed = true;

                \GlobalLogger::get()->logException($e);
			}
		}

        $this->finished = true;
        $this->setGarbage();
	}

	public function isCrashed() : bool{
		return $this->crashed or $this->isTerminated();
	}

    public function isFinished() : bool{
        return $this->finished || $this->isTerminated();
    }

    public function hasResult() : bool{
        return $this->result !== null;
    }

    public function getResult(){
        if($this->result instanceof NonThreadSafeValue){
            return $this->result->deserialize();
        }
        return $this->result;
    }

    public function setResult(mixed $result) : void{
        $this->result = is_scalar($result) || is_null($result) || $result instanceof ThreadSafe ? $result : new NonThreadSafeValue($result);
    }

	public function cancelRun() : void{
		$this->cancelRun = true;
	}

	public function hasCancelledRun() : bool{
		return $this->cancelRun;
	}

    public function setSubmitted() : void{
        $this->submitted = true;
    }

    public function isSubmitted() : bool{
        return $this->submitted;
    }

    abstract public function onRun();

    public function onCompletion(Server $server){

    }

    public function publishProgress(mixed $progress) : void{
        $progressUpdates = $this->progressUpdates;
        if($progressUpdates === null){
            $progressUpdates = $this->progressUpdates = new ThreadSafeArray();
        }
        $progressUpdates[] = igbinary_serialize($progress) ?? throw new \InvalidArgumentException("Progress must be serializable");
    }

    public function checkProgressUpdates(Server $server) : void{
        $progressUpdates = $this->progressUpdates;
        if($progressUpdates !== null){
            while(($progress = $progressUpdates->shift()) !== null){
                $this->onProgressUpdate(igbinary_unserialize($progress));
            }
        }
    }

    public function onProgressUpdate(Server $server, $progress) : void{

    }

    public function onError() : void{

    }

    /**
     * Converts non-thread-safe values (e.g. PHP arrays from legacy PHP 7 AsyncTask subclasses)
     * into ThreadSafe values compatible with pmmpthread property storage.
     */
    public static function compatThreadSafe($value){
        if($value === null || is_scalar($value) || $value instanceof ThreadSafe){
            return $value;
        }
        if(is_array($value)){
            $normalized = [];
            foreach($value as $k => $v){
                $normalized[$k] = self::compatThreadSafe($v);
            }
            return ThreadSafeArray::fromArray($normalized);
        }
        return new NonThreadSafeValue($value);
    }

    protected function storeLocal(mixed $complexData) : void{
        self::$threadLocalStorage[spl_object_id($this)] = $complexData;
    }

    protected function fetchLocal(){
        $id = spl_object_id($this);
        if(!isset(self::$threadLocalStorage[$id])){
            throw new \InvalidArgumentException("No matching thread-local data found on this thread");
        }

        return self::$threadLocalStorage[$id];
    }

    final public function __destruct(){
        $this->reallyDestruct();
        unset(self::$threadLocalStorage[spl_object_id($this)]);
    }

    protected function reallyDestruct() : void{

    }

    public function isGarbage() : bool{
        return $this->isGarbage;
    }

    public function setGarbage() : void{
        $this->isGarbage = true;
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
