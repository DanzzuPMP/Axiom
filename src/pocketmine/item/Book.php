<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

class Book extends Item{
	public function __construct(int $meta = 0){
		parent::__construct(self::BOOK, $meta, "Book");
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
