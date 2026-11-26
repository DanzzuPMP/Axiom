<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\permission;

use InvalidStateException;

class PermissionAttachmentInfo{
	private $permissible;

	private $permission;

	private $attachment;

	private $value;

	public function __construct(Permissible $permissible, string $permission, PermissionAttachment $attachment = null, bool $value){
		$this->permissible = $permissible;
		$this->permission = $permission;
		$this->attachment = $attachment;
		$this->value = $value;
	}

	public function getPermissible() : Permissible{
		return $this->permissible;
	}

	public function getPermission() : string{
		return $this->permission;
	}

	public function getAttachment(){
		return $this->attachment;
	}

	public function getValue() : bool{
		return $this->value;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
