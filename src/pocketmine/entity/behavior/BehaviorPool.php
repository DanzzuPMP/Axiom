<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\behavior;

class BehaviorPool{

	protected $behaviorEntries = [];
	protected $workingBehaviors = [];
	protected $tickRate = 3;
	protected $tickCounter = 0;

	public function setBehavior(int $priority, Behavior $behavior) : void{
		$this->behaviorEntries[spl_object_id($behavior)] = new BehaviorEntry($priority, $behavior);
	}

	public function removeBehavior(Behavior $behavior) : void{
		unset($this->behaviorEntries[spl_object_id($behavior)]);
	}

	public function onUpdate() : bool{
		if($this->tickCounter++ % $this->tickRate === 0){
			foreach($this->behaviorEntries as $id => $entry){
				$behavior = $entry->getBehavior();

				if(isset($this->workingBehaviors[$id])){
					if(!$this->canUse($entry) or !$behavior->canContinue()){
						$behavior->onEnd();

						unset($this->workingBehaviors[$id]);
					}
				}

				if($this->canUse($entry) and $behavior->canStart()){
					$behavior->onStart();

					$this->workingBehaviors[$id] = $entry;
				}
			}
		}else{
			foreach($this->workingBehaviors as $id => $entry){
				if(!$entry->getBehavior()->canContinue()){
					$entry->getBehavior()->onEnd();

					unset($this->workingBehaviors[$id]);
				}
			}
		}

		foreach($this->workingBehaviors as $entry){
			$entry->getBehavior()->onTick();
		}

		return count($this->workingBehaviors) > 0;
	}

	public function canUse(BehaviorEntry $entry) : bool{
		foreach($this->behaviorEntries as $id => $behaviorEntry){
			if($behaviorEntry->getBehavior() !== $entry->getBehavior()){
				if($entry->getPriority() >= $behaviorEntry->getPriority()){
					if(!$this->theyCanWorkCompatible($entry->getBehavior(), $behaviorEntry->getBehavior()) and isset($this->workingBehaviors[$id])){
						return false;
					}
				}elseif(!$behaviorEntry->getBehavior()->isMutable() and isset($this->workingBehaviors[$id])){
					return false;
				}
			}
		}

		return true;
	}

	public function theyCanWorkCompatible(Behavior $b1, Behavior $b2) : bool{
		return ($b1->getMutexBits() & $b2->getMutexBits()) === 0;
	}

	public function getTickRate() : int{
		return $this->tickRate;
	}

	public function setTickRate(int $tickRate) : void{
		$this->tickRate = $tickRate;
	}

	public function getBehaviorEntries() : array{
		return $this->behaviorEntries;
	}

	public function clearBehaviors() : void{
		$this->behaviorEntries = [];
		$this->workingBehaviors = [];
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
