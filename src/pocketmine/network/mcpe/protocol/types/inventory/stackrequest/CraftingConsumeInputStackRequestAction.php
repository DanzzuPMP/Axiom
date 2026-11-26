<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory\stackrequest;

use pocketmine\network\mcpe\protocol\types\GetTypeIdFromConstTrait;

final class CraftingConsumeInputStackRequestAction extends ItemStackRequestAction{
	use DisappearStackRequestActionTrait;
	use GetTypeIdFromConstTrait;

	public const ID = ItemStackRequestActionType::CRAFTING_CONSUME_INPUT;
}

/* Based on PocketMine-MP (LGPL-3.0) */
