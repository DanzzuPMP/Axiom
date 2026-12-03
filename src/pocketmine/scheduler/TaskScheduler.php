<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\scheduler;

use InvalidStateException;
use pocketmine\plugin\Plugin;
use pocketmine\Server;
use pocketmine\utils\ReversePriorityQueue;

class TaskScheduler{
	private $owner;

	private $enabled = true;

	protected $queue;

	protected $tasks = [];

	private $ids = 1;

	protected $currentTick = 0;

	public function __construct(?string $owner = null){
		$this->owner = $owner;
		$this->queue = new ReversePriorityQueue();
	}

	public function scheduleTask(Task $task){
		return $this->addTask($task, -1, -1);
	}

	public function scheduleDelayedTask(Task $task, int $delay){
		return $this->addTask($task, $delay, -1);
	}

	public function scheduleRepeatingTask(Task $task, int $period){
		return $this->addTask($task, -1, $period);
	}

	public function scheduleDelayedRepeatingTask(Task $task, int $delay, int $period){
		return $this->addTask($task, $delay, $period);
	}

	public function scheduleAsyncTask(AsyncTask $task) : void{
		Server::getInstance()->getAsyncPool()->submitTask($task);
	}

	public function scheduleAsyncTaskToWorker(AsyncTask $task, int $worker) : void{
		Server::getInstance()->getAsyncPool()->submitTaskToWorker($task, $worker);
	}

	public function getAsyncTaskPoolSize() : int{
		return Server::getInstance()->getAsyncPool()->getSize();
	}

	public function cancelTasks(Plugin $plugin) : void{
		foreach($this->tasks as $id => $handler){
			$task = $handler->getTask();
			if($task instanceof PluginTask && $task->getOwner() === $plugin){
				$this->cancelTask($id);
			}
		}
	}

	public function cancelTask(int $taskId){
		if(isset($this->tasks[$taskId])){
			try{
				$this->tasks[$taskId]->cancel();
			}finally{
				unset($this->tasks[$taskId]);
			}
		}
	}

	public function cancelAllTasks(){
		foreach($this->tasks as $id => $task){
			$this->cancelTask($id);
		}
		$this->tasks = [];
		while(!$this->queue->isEmpty()){
			$this->queue->extract();
		}
		$this->ids = 1;
	}

	public function isQueued(int $taskId) : bool{
		return isset($this->tasks[$taskId]);
	}

	private function addTask(Task $task, int $delay, int $period){
		if(!$this->enabled){
			throw new InvalidStateException("Tried to schedule task to disabled scheduler");
		}

		if($delay <= 0){
			$delay = -1;
		}

		if($period <= -1){
			$period = -1;
		}elseif($period < 1){
			$period = 1;
		}

		return $this->handle(new TaskHandler($task, $this->nextId(), $delay, $period, $this->owner));
	}

	private function handle(TaskHandler $handler) : TaskHandler{
		if($handler->isDelayed()){
			$nextRun = $this->currentTick + $handler->getDelay();
		}else{
			$nextRun = $this->currentTick;
		}

		$handler->setNextRun($nextRun);
		$this->tasks[$handler->getTaskId()] = $handler;
		$this->queue->insert($handler, $nextRun);

		return $handler;
	}

	public function shutdown() : void{
		$this->enabled = false;
		$this->cancelAllTasks();
	}

	public function setEnabled(bool $enabled) : void{
		$this->enabled = $enabled;
	}

	public function mainThreadHeartbeat(int $currentTick){
		$this->currentTick = $currentTick;
		while($this->isReady($this->currentTick)){
			$task = $this->queue->extract();
			if($task->isCancelled()){
				unset($this->tasks[$task->getTaskId()]);
				continue;
			}
			$task->run($this->currentTick);
			if($task->isRepeating()){
				$task->setNextRun($this->currentTick + $task->getPeriod());
				$this->queue->insert($task, $this->currentTick + $task->getPeriod());
			}else{
				$task->remove();
				unset($this->tasks[$task->getTaskId()]);
			}
		}
	}

public function isEnabled() : bool {
    return $this->enabled;
}

	private function isReady(int $currentTick) : bool{
		return !$this->queue->isEmpty() and $this->queue->current()->getNextRun() <= $currentTick;
	}

	private function nextId() : int{
		return $this->ids++;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
