<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\generator;

use pocketmine\level\Level;
use pocketmine\scheduler\AsyncTask;

class GeneratorUnregisterTask extends AsyncTask{

	public $levelId;

	public function __construct(Level $level){
		$this->levelId = $level->getId();
	}

	public function onRun() : void{
		ThreadLocalGeneratorContext::unregister($this->levelId);
		ThreadLocalManagerContext::unregister($this->levelId);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
