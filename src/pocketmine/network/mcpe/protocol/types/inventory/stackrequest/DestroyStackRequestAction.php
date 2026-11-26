<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory\stackrequest;

use pocketmine\network\mcpe\protocol\types\GetTypeIdFromConstTrait;

final class DestroyStackRequestAction extends ItemStackRequestAction{
	use GetTypeIdFromConstTrait;
	use DisappearStackRequestActionTrait;

	public const ID = ItemStackRequestActionType::DESTROY;
}

/* Based on PocketMine-MP (LGPL-3.0) */
