<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\scheduler;

use function gc_collect_cycles;
use function gc_enable;

class GarbageCollectionTask extends AsyncTask{

	public function onRun() : void{
		gc_enable();
		gc_collect_cycles();
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
