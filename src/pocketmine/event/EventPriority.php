<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event;

use InvalidArgumentException;
use function constant;
use function defined;
use function strtoupper;

abstract class EventPriority{
	public const ALL = [
		self::LOWEST,
		self::LOW,
		self::NORMAL,
		self::HIGH,
		self::HIGHEST,
		self::MONITOR
	];

	public const LOWEST = 5;
	public const LOW = 4;
	public const NORMAL = 3;
	public const HIGH = 2;
	public const HIGHEST = 1;
	public const MONITOR = 0;

	public static function fromString(string $name) : int{
		$name = strtoupper($name);
		$const = self::class . "::" . $name;
		if($name !== "ALL" and defined($const)){
			return constant($const);
		}

		throw new InvalidArgumentException("Unable to resolve priority \"$name\"");
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
