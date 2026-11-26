<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\permission;

interface PermissionRemovedExecutor{

	public function attachmentRemoved(PermissionAttachment $attachment);
}

/* Based on PocketMine-MP (LGPL-3.0) */
