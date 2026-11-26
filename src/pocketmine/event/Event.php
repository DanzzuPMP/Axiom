<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event;

use BadMethodCallException;
use RuntimeException;
use function assert;
use function get_class;

abstract class Event{
	private const MAX_EVENT_CALL_DEPTH = 50;
	private static $eventCallDepth = 1;

	protected $eventName = null;
	private $isCancelled = false;

	final public function getEventName() : string{
		return $this->eventName ?? get_class($this);
	}

	public function isCancelled() : bool{
		if(!($this instanceof Cancellable)){
			throw new BadMethodCallException(get_class($this) . " is not Cancellable");
		}

		return $this->isCancelled;
	}

	public function setCancelled(bool $value = true) : void{
		if(!($this instanceof Cancellable)){
			throw new BadMethodCallException(get_class($this) . " is not Cancellable");
		}

		$this->isCancelled = $value;
	}

	public function call() : void{
		if(self::$eventCallDepth >= self::MAX_EVENT_CALL_DEPTH){
			
			throw new RuntimeException("Recursive event call detected (reached max depth of " . self::MAX_EVENT_CALL_DEPTH . " calls)");
		}

		$handlerList = HandlerList::getHandlerListFor(get_class($this));
		assert($handlerList !== null, "Called event should have a valid HandlerList");

		++self::$eventCallDepth;
		try{
			foreach(EventPriority::ALL as $priority){
				$currentList = $handlerList;
				while($currentList !== null){
					foreach($currentList->getListenersByPriority($priority) as $registration){
						$registration->callEvent($this);
					}

					$currentList = $currentList->getParent();
				}
			}
		}finally{
			--self::$eventCallDepth;
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
