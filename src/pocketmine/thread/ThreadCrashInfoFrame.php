<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\thread;

use pmmp\thread\ThreadSafe;

final class ThreadCrashInfoFrame extends ThreadSafe{

	public function __construct(
		private string $printableFrame,
		private ?string $file,
		private int $line,
	){}

	public function getPrintableFrame() : string{ return $this->printableFrame; }

	public function getFile() : ?string{ return $this->file; }

	public function getLine() : int{ return $this->line; }
}

/* Based on PocketMine-MP (LGPL-3.0) */
