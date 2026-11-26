<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\info;

final class ServerInfo{

	public const DATA_VERSION = 7;

	public const TRANSPORT_LAYER_NETHERNET = 2;

	public const CONNECTION_TYPE_NETHERNET = 4;

	public function __construct(
		public readonly string $serverName,
		public readonly int $protocol,
		public readonly string $gameVersion,
		public readonly string $levelName,
		public readonly GameType $gameType = GameType::SURVIVAL,
		public readonly int $playerCount = 0,
		public readonly int $maxPlayerCount = 0,
		public readonly bool $editorWorld = false,
		public readonly bool $hardcore = false,
		public readonly bool $acceptsOnlineAuth = true,
		public readonly bool $acceptsSelfSignedAuth = true,
		public readonly string $nonce = ""
	){}
}
