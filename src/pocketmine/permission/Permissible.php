<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\permission;

use pocketmine\plugin\Plugin;

interface Permissible extends ServerOperator{

	public function isPermissionSet($name) : bool;

	public function hasPermission($name) : bool;

	public function addAttachment(Plugin $plugin, string $name = null, bool $value = null) : PermissionAttachment;

	public function removeAttachment(PermissionAttachment $attachment);

	public function recalculatePermissions();

	public function getEffectivePermissions() : array;

}

/* Based on PocketMine-MP (LGPL-3.0) */
