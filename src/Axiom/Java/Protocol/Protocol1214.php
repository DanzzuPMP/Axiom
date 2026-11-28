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

	// Play S2C
	public const PLAY_S2C_SPAWN_ENTITY = 0x01;
	public const PLAY_S2C_SPAWN_XP_ORB = 0x02;
	public const PLAY_S2C_ANIMATION = 0x03;
	public const PLAY_S2C_ACK_BLOCK_CHANGE = 0x05;
	public const PLAY_S2C_BLOCK_BREAK_ANIMATION = 0x06;
	public const PLAY_S2C_BLOCK_CHANGE = 0x09;
	public const PLAY_S2C_DIFFICULTY = 0x0b;
	public const PLAY_S2C_CHUNK_BATCH_FINISHED = 0x0c;
	public const PLAY_S2C_CHUNK_BATCH_START = 0x0d;
	public const PLAY_S2C_CLEAR_TITLES = 0x0f;
	public const PLAY_S2C_DECLARE_COMMANDS = 0x11;
	public const PLAY_S2C_CLOSE_WINDOW = 0x12;
	public const PLAY_S2C_WINDOW_ITEMS = 0x13;
	public const PLAY_S2C_CRAFT_PROGRESS_BAR = 0x14;
	public const PLAY_S2C_SET_SLOT = 0x15;
	public const PLAY_S2C_DAMAGE_EVENT = 0x1a;
	public const PLAY_S2C_KICK_DISCONNECT = 0x1d;
	public const PLAY_S2C_ENTITY_STATUS = 0x1f;
	public const PLAY_S2C_UNLOAD_CHUNK = 0x22;
	public const PLAY_S2C_GAME_STATE_CHANGE = 0x23;
	public const PLAY_S2C_HURT_ANIMATION = 0x25;
	public const PLAY_S2C_KEEP_ALIVE = 0x27;
	public const PLAY_S2C_MAP_CHUNK = 0x28;
	public const PLAY_S2C_WORLD_EVENT = 0x29;
	public const PLAY_S2C_LOGIN = 0x2c;
	public const PLAY_S2C_REL_ENTITY_MOVE = 0x2f;
	public const PLAY_S2C_ENTITY_MOVE_LOOK = 0x30;
	public const PLAY_S2C_ENTITY_LOOK = 0x32;
	public const PLAY_S2C_OPEN_WINDOW = 0x35;
	public const PLAY_S2C_ABILITIES = 0x3a;
	public const PLAY_S2C_DEATH_COMBAT_EVENT = 0x3e;
	public const PLAY_S2C_PLAYER_REMOVE = 0x3f;
	public const PLAY_S2C_PLAYER_INFO = 0x40;
	public const PLAY_S2C_POSITION = 0x42;
	public const PLAY_S2C_ENTITY_DESTROY = 0x47;
	public const PLAY_S2C_REMOVE_ENTITY_EFFECT = 0x48;
	public const PLAY_S2C_RESET_SCORE = 0x49;
	public const PLAY_S2C_RESPAWN = 0x4c;
	public const PLAY_S2C_ENTITY_HEAD_ROTATION = 0x4d;
	public const PLAY_S2C_MULTI_BLOCK_CHANGE = 0x4e;
	public const PLAY_S2C_ACTION_BAR = 0x51;
	public const PLAY_S2C_UPDATE_VIEW_POSITION = 0x58;
	public const PLAY_S2C_UPDATE_VIEW_DISTANCE = 0x59;
	public const PLAY_S2C_SET_CURSOR_ITEM = 0x5a;
	public const PLAY_S2C_SPAWN_POSITION = 0x5b;
	public const PLAY_S2C_SCOREBOARD_DISPLAY = 0x5c;
	public const PLAY_S2C_ENTITY_METADATA = 0x5d;
	public const PLAY_S2C_ENTITY_VELOCITY = 0x5f;
	public const PLAY_S2C_ENTITY_EQUIPMENT = 0x60;
	public const PLAY_S2C_EXPERIENCE = 0x61;
	public const PLAY_S2C_UPDATE_HEALTH = 0x62;
	public const PLAY_S2C_HELD_ITEM_SLOT = 0x63;
	public const PLAY_S2C_SCOREBOARD_OBJECTIVE = 0x64;
	public const PLAY_S2C_SET_PASSENGERS = 0x65;
	public const PLAY_S2C_TEAMS = 0x67;
	public const PLAY_S2C_SCOREBOARD_SCORE = 0x68;
	public const PLAY_S2C_SET_TITLE_SUBTITLE = 0x6a;
	public const PLAY_S2C_UPDATE_TIME = 0x6b;
	public const PLAY_S2C_SET_TITLE_TEXT = 0x6c;
	public const PLAY_S2C_SET_TITLE_TIME = 0x6d;
	public const PLAY_S2C_SOUND_EFFECT = 0x6f;
	public const PLAY_S2C_SYSTEM_CHAT = 0x73;
	public const PLAY_S2C_COLLECT = 0x76;
	public const PLAY_S2C_ENTITY_TELEPORT = 0x77;
	public const PLAY_S2C_ENTITY_EFFECT = 0x7d;

	// Play C2S
	public const PLAY_C2S_TELEPORT_CONFIRM = 0x00;
	public const PLAY_C2S_CHAT_COMMAND = 0x05;
	public const PLAY_C2S_CHAT_COMMAND_SIGNED = 0x06;
	public const PLAY_C2S_CHAT_MESSAGE = 0x07;
	public const PLAY_C2S_CHUNK_BATCH_RECEIVED = 0x09;
	public const PLAY_C2S_CLIENT_COMMAND = 0x0a;
	public const PLAY_C2S_SETTINGS = 0x0c;
	public const PLAY_C2S_WINDOW_CLICK = 0x10;
	public const PLAY_C2S_CLOSE_WINDOW = 0x11;
	public const PLAY_C2S_USE_ENTITY = 0x18;
	public const PLAY_C2S_KEEP_ALIVE = 0x1a;
	public const PLAY_C2S_POSITION = 0x1c;
	public const PLAY_C2S_POSITION_LOOK = 0x1d;
	public const PLAY_C2S_LOOK = 0x1e;
	public const PLAY_C2S_FLYING = 0x1f;
	public const PLAY_C2S_VEHICLE_MOVE = 0x20;
	public const PLAY_C2S_STEER_BOAT = 0x21;
	public const PLAY_C2S_PICK_ITEM_FROM_BLOCK = 0x22;
	public const PLAY_C2S_PICK_ITEM_FROM_ENTITY = 0x23;
	public const PLAY_C2S_ABILITIES = 0x26;
	public const PLAY_C2S_BLOCK_DIG = 0x27;
	public const PLAY_C2S_ENTITY_ACTION = 0x28;
	public const PLAY_C2S_PLAYER_INPUT = 0x29;
	public const PLAY_C2S_PLAYER_LOADED = 0x2a;
	public const PLAY_C2S_HELD_ITEM_SLOT = 0x33;
	public const PLAY_C2S_SET_CREATIVE_SLOT = 0x36;
	public const PLAY_C2S_ARM_ANIMATION = 0x3a;
	public const PLAY_C2S_BLOCK_PLACE = 0x3c;
	public const PLAY_C2S_USE_ITEM = 0x3d;
}
