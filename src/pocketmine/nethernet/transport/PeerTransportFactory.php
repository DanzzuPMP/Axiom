<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\transport;

interface PeerTransportFactory{

	public function create(ConnectionBudgetConfiguration $budget) : PeerTransport;
}
