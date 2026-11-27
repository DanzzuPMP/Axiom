<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Protocol;

final class Protocol1214{

	public const PROTOCOL_VERSION = 769;
	public const MINECRAFT_VERSION = "1.21.4";

	public const STATE_HANDSHAKING = 0;
	public const STATE_STATUS = 1;
	public const STATE_LOGIN = 2;
	public const STATE_CONFIGURATION = 3;
	public const STATE_PLAY = 4;

	// Handshaking C2S
	public const HANDSHAKE_SET_PROTOCOL = 0x00;
	public const HANDSHAKE_LEGACY_PING = 0xfe;

	// Status S2C and C2S
	public const STATUS_S2C_SERVER_INFO = 0x00;
	public const STATUS_S2C_PING = 0x01;
	public const STATUS_C2S_PING_START = 0x00;
	public const STATUS_C2S_PING = 0x01;

	// Login S2C
	public const LOGIN_S2C_DISCONNECT = 0x00;
	public const LOGIN_S2C_ENCRYPTION_BEGIN = 0x01;
	public const LOGIN_S2C_SUCCESS = 0x02;
	public const LOGIN_S2C_COMPRESS = 0x03;

	// Login C2S
	public const LOGIN_C2S_START = 0x00;
	public const LOGIN_C2S_ENCRYPTION_BEGIN = 0x01;
	public const LOGIN_C2S_PLUGIN_RESPONSE = 0x02;
	public const LOGIN_C2S_ACKNOWLEDGED = 0x03;

	// Configuration S2C
	public const CONFIG_S2C_CUSTOM_PAYLOAD = 0x01;
	public const CONFIG_S2C_DISCONNECT = 0x02;
	public const CONFIG_S2C_FINISH = 0x03;
	public const CONFIG_S2C_KEEP_ALIVE = 0x04;
	public const CONFIG_S2C_PING = 0x05;
	public const CONFIG_S2C_REGISTRY_DATA = 0x07;
	public const CONFIG_S2C_FEATURE_FLAGS = 0x0c;
	public const CONFIG_S2C_TAGS = 0x0d;
	public const CONFIG_S2C_SELECT_KNOWN_PACKS = 0x0e;

	// Configuration C2S
	public const CONFIG_C2S_SETTINGS = 0x00;
	public const CONFIG_C2S_CUSTOM_PAYLOAD = 0x02;
	public const CONFIG_C2S_FINISH = 0x03;
	public const CONFIG_C2S_KEEP_ALIVE = 0x04;
	public const CONFIG_C2S_PONG = 0x05;
	public const CONFIG_C2S_RESOURCE_PACK = 0x06;
	public const CONFIG_C2S_SELECT_KNOWN_PACKS = 0x07;

	// Play S2C entry and lifecycle packets
	public const PLAY_S2C_DIFFICULTY = 0x0b;
	public const PLAY_S2C_KICK_DISCONNECT = 0x1d;
	public const PLAY_S2C_GAME_STATE_CHANGE = 0x23;
	public const PLAY_S2C_KEEP_ALIVE = 0x27;
	public const PLAY_S2C_LOGIN = 0x2c;
	public const PLAY_S2C_PLAYER_INFO = 0x40;
	public const PLAY_S2C_POSITION = 0x42;
	public const PLAY_S2C_SPAWN_POSITION = 0x5b;
	public const PLAY_S2C_UPDATE_HEALTH = 0x62;

	// Play C2S Phase 2 lifecycle packets
	public const PLAY_C2S_TELEPORT_CONFIRM = 0x00;
	public const PLAY_C2S_CLIENT_COMMAND = 0x0a;
	public const PLAY_C2S_SETTINGS = 0x0c;
	public const PLAY_C2S_KEEP_ALIVE = 0x1a;
}
