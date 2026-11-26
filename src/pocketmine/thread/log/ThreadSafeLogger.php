<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\thread\log;

use pmmp\thread\ThreadSafe;
use Logger;

abstract class ThreadSafeLogger extends ThreadSafe implements Logger{

}

/* Based on PocketMine-MP (LGPL-3.0) */
