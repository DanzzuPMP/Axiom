<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\info;

final class MutableServerInfoProvider implements ServerInfoProvider{

	public function __construct(
		private ?ServerInfo $info = null
	){}

	public function getServerInfo() : ?ServerInfo{ return $this->info; }

	public function setServerInfo(?ServerInfo $info) : void{
		$this->info = $info;
	}
}
