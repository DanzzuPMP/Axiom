<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\info;

interface ServerInfoProvider{

	public function getServerInfo() : ?ServerInfo;
}
