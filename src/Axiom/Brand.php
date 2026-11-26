<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom;

final class Brand{

	public const NAME = "Axiom";
	public const WEBSITE = "axiommc.bond";
	public const CORE_DIRECTORY = "Axiom";
	public const EDITION_TARGET_JAVA = "1.21.4";
	public const PROTOCOL_TARGET_JAVA = 769;

	public static function signatureKey() : string{
		return hash("sha256", self::NAME . "::" . self::WEBSITE . "::" . self::CORE_DIRECTORY);
	}
}
