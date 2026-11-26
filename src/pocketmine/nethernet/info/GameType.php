<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\info;

enum GameType : int{

	case SURVIVAL = 0;
	case CREATIVE = 1;
	case ADVENTURE = 2;
}
