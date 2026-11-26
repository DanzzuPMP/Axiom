<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion\constants;

use pocketmine\network\mcpe\protocol\ProtocolInfo;

final class TextPacketTypeIds{
	private function __construct(){
		
	}

	public const TEXT_PACKET_TYPE_IDS = [
        ProtocolInfo::PROTOCOL_553 => [
            "TYPE_RAW" => 0,
            "TYPE_CHAT" => 1,
            "TYPE_TRANSLATION" => 2,
            "TYPE_POPUP" => 3,
            "TYPE_JUKEBOX_POPUP" => 4,
            "TYPE_TIP" => 5,
            "TYPE_SYSTEM" => 6,
            "TYPE_WHISPER" => 7,
            "TYPE_ANNOUNCEMENT" => 8,
            "TYPE_JSON_WHISPER" => 9,
            "TYPE_JSON" => 10,
            "TYPE_JSON_ANNOUNCEMENT" => 11
        ],
        ProtocolInfo::PROTOCOL_401 => [
            "TYPE_RAW" => 0,
            "TYPE_CHAT" => 1,
            "TYPE_TRANSLATION" => 2,
            "TYPE_POPUP" => 3,
            "TYPE_JUKEBOX_POPUP" => 4,
            "TYPE_TIP" => 5,
            "TYPE_SYSTEM" => 6,
            "TYPE_WHISPER" => 7,
            "TYPE_ANNOUNCEMENT" => 8,
            "TYPE_JSON_WHISPER" => 9,
            "TYPE_JSON" => 10
        ],
        ProtocolInfo::PROTOCOL_133 => [
            "TYPE_RAW" => 0,
            "TYPE_CHAT" => 1,
            "TYPE_TRANSLATION" => 2,
            "TYPE_POPUP" => 3,
            "TYPE_JUKEBOX_POPUP" => 4,
            "TYPE_TIP" => 5,
            "TYPE_SYSTEM" => 6,
            "TYPE_WHISPER" => 7,
            "TYPE_ANNOUNCEMENT" => 8,
            "TYPE_JSON" => 9
        ],
        ProtocolInfo::PROTOCOL_81 => [
            "TYPE_RAW" => 0,
            "TYPE_CHAT" => 1,
            "TYPE_TRANSLATION" => 2,
            "TYPE_POPUP" => 3,
            "TYPE_TIP" => 4,
            "TYPE_SYSTEM" => 5,
            "TYPE_WHISPER" => 6,
            "TYPE_ANNOUNCEMENT" => 7
        ]
	];
}

/* Based on PocketMine-MP (LGPL-3.0) */
