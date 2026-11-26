<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion\block;

use pocketmine\network\mcpe\multiversion\block\palettes\Palette;
use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use pocketmine\thread\NonThreadSafeValue;
use Closure;

class BlockPaletteInitTask extends AsyncTask{
    private $pool;
    private $poolProtocol;

    public function __construct(Palette $pool, int $poolProtocol, Closure $onCompletion){
        $this->pool = new NonThreadSafeValue($pool);
        $this->poolProtocol = $poolProtocol;
        $this->storeLocal($onCompletion);
    }

	public function onRun() : void{
	    $pool = $this->pool->deserialize();
	    $pool::init();
		$this->setResult($pool);
	}

	public function onCompletion(Server $server) : void{
		$callback = $this->fetchLocal();
	    $callback($this->getResult(), $this->poolProtocol);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
