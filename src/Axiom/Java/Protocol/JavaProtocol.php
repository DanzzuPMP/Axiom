<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Protocol;

use function in_array;

final class JavaProtocol{

	public const PROTOCOL_1_21_4 = 769;
	public const PROTOCOL_26_1 = 775;
	public const PROTOCOL_26_2 = 776;
	public const PROTOCOL_26_3 = 777;

	public const LATEST_PROTOCOL = self::PROTOCOL_26_3;
	public const VERSION_RANGE_LABEL = "1.21.4, 26.1 - 26.3";
	public const SUPPORTED_PROTOCOLS = [
		self::PROTOCOL_1_21_4,
		self::PROTOCOL_26_1,
		self::PROTOCOL_26_2,
		self::PROTOCOL_26_3,
	];

	// Shared pre-play packet IDs (identical across 769, 775, 776, 777)
	public const HANDSHAKE_SET_PROTOCOL = 0x00;
	public const HANDSHAKE_LEGACY_PING = 0xfe;

	public const STATUS_S2C_SERVER_INFO = 0x00;
	public const STATUS_S2C_PING = 0x01;
	public const STATUS_C2S_PING_START = 0x00;
	public const STATUS_C2S_PING = 0x01;

	public const LOGIN_S2C_DISCONNECT = 0x00;
	public const LOGIN_S2C_ENCRYPTION_BEGIN = 0x01;
	public const LOGIN_S2C_SUCCESS = 0x02;
	public const LOGIN_S2C_COMPRESS = 0x03;

	public const LOGIN_C2S_START = 0x00;
	public const LOGIN_C2S_ENCRYPTION_BEGIN = 0x01;
	public const LOGIN_C2S_PLUGIN_RESPONSE = 0x02;
	public const LOGIN_C2S_ACKNOWLEDGED = 0x03;

	public const CONFIG_C2S_SETTINGS = 0x00;
	public const CONFIG_C2S_CUSTOM_PAYLOAD = 0x02;
	public const CONFIG_C2S_FINISH = 0x03;
	public const CONFIG_C2S_KEEP_ALIVE = 0x04;
	public const CONFIG_C2S_PONG = 0x05;
	public const CONFIG_C2S_RESOURCE_PACK = 0x06;
	public const CONFIG_C2S_SELECT_KNOWN_PACKS = 0x07;

	// Configuration S2C logical IDs
	public const CONFIG_S2C_CUSTOM_PAYLOAD = 0x01;
	public const CONFIG_S2C_DISCONNECT = 0x02;
	public const CONFIG_S2C_FINISH = 0x03;
	public const CONFIG_S2C_KEEP_ALIVE = 0x04;
	public const CONFIG_S2C_PING = 0x05;
	public const CONFIG_S2C_REGISTRY_DATA = 0x07;

	private const CONFIG_S2C_VERSIONED = [
		self::PROTOCOL_1_21_4 => [
			"remove_resource_pack" => 0x08,
			"add_resource_pack" => 0x09,
			"transfer" => 0x0b,
			"feature_flags" => 0x0c,
			"tags" => 0x0d,
			"known_packs" => 0x0e,
		],
		self::PROTOCOL_26_1 => [
			"remove_resource_pack" => 0x08,
			"add_resource_pack" => 0x09,
			"transfer" => 0x0b,
			"feature_flags" => 0x0c,
			"tags" => 0x0d,
			"known_packs" => 0x0e,
		],
		self::PROTOCOL_26_2 => [
			"remove_resource_pack" => 0x08,
			"add_resource_pack" => 0x09,
			"transfer" => 0x0b,
			"feature_flags" => 0x0c,
			"tags" => 0x0d,
			"known_packs" => 0x0e,
		],
		self::PROTOCOL_26_3 => [
			"remove_resource_pack" => 0x08,
			"add_resource_pack" => 0x09,
			"transfer" => 0x0c,
			"feature_flags" => 0x0d,
			"tags" => 0x0e,
			"known_packs" => 0x0f,
		],
	];

	/** @var array<int, array<string, int>> */
	private const PLAY_S2C_IDS = [
		self::PROTOCOL_1_21_4 => [
			"add_entity" => 0x01,
			"add_xp_orb" => 0x02,
			"animate" => 0x03,
			"block_changed_ack" => 0x05,
			"block_destruction" => 0x06,
			"block_entity_data" => 0x07,
			"block_update" => 0x09,
			"boss_event" => 0x0a,
			"change_difficulty" => 0x0b,
			"chunk_batch_finished" => 0x0c,
			"chunk_batch_start" => 0x0d,
			"clear_titles" => 0x0f,
			"commands" => 0x11,
			"container_close" => 0x12,
			"container_set_content" => 0x13,
			"container_set_data" => 0x14,
			"container_set_slot" => 0x15,
			"damage_event" => 0x1a,
			"disconnect" => 0x1d,
			"entity_event" => 0x1f,
			"forget_level_chunk" => 0x22,
			"game_event" => 0x23,
			"open_horse_window" => 0x24,
			"hurt_animation" => 0x25,
			"keep_alive" => 0x27,
			"level_chunk_with_light" => 0x28,
			"level_event" => 0x29,
			"level_particles" => 0x2a,
			"login" => 0x2c,
			"move_entity_pos" => 0x2f,
			"move_entity_pos_rot" => 0x30,
			"move_entity_rot" => 0x32,
			"open_screen" => 0x35,
			"player_abilities" => 0x3a,
			"player_combat_kill" => 0x3e,
			"player_info_remove" => 0x3f,
			"player_info_update" => 0x40,
			"player_position" => 0x42,
			"remove_entities" => 0x47,
			"remove_mob_effect" => 0x48,
			"reset_score" => 0x49,
			"remove_resource_pack" => 0x4a,
			"add_resource_pack" => 0x4b,
			"respawn" => 0x4c,
			"rotate_head" => 0x4d,
			"section_blocks_update" => 0x4e,
			"set_action_bar_text" => 0x51,
			"set_chunk_cache_center" => 0x58,
			"set_chunk_cache_radius" => 0x59,
			"set_cursor_item" => 0x5a,
			"set_default_spawn_position" => 0x5b,
			"set_display_objective" => 0x5c,
			"set_entity_data" => 0x5d,
			"set_entity_motion" => 0x5f,
			"set_equipment" => 0x60,
			"set_experience" => 0x61,
			"set_health" => 0x62,
			"set_held_slot" => 0x63,
			"set_objective" => 0x64,
			"set_passengers" => 0x65,
			"set_player_team" => 0x67,
			"set_score" => 0x68,
			"set_subtitle_text" => 0x6a,
			"set_time" => 0x6b,
			"set_title_text" => 0x6c,
			"set_titles_animation" => 0x6d,
			"sound" => 0x6f,
			"system_chat" => 0x73,
			"take_item_entity" => 0x76,
			"teleport_entity" => 0x77,
			"transfer" => 0x7a,
			"update_attributes" => 0x7c,
			"update_mob_effect" => 0x7d,
		],
		self::PROTOCOL_26_1 => [
			"add_entity" => 0x01,
			"animate" => 0x02,
			"block_changed_ack" => 0x04,
			"block_destruction" => 0x05,
			"block_entity_data" => 0x06,
			"block_update" => 0x08,
			"boss_event" => 0x09,
			"change_difficulty" => 0x0a,
			"chunk_batch_finished" => 0x0b,
			"chunk_batch_start" => 0x0c,
			"clear_titles" => 0x0e,
			"commands" => 0x10,
			"container_close" => 0x11,
			"container_set_content" => 0x12,
			"container_set_data" => 0x13,
			"container_set_slot" => 0x14,
			"damage_event" => 0x19,
			"disconnect" => 0x20,
			"entity_event" => 0x22,
			"forget_level_chunk" => 0x25,
			"game_event" => 0x26,
			"open_horse_window" => 0x29,
			"hurt_animation" => 0x2a,
			"keep_alive" => 0x2c,
			"level_chunk_with_light" => 0x2d,
			"level_event" => 0x2e,
			"level_particles" => 0x2f,
			"login" => 0x31,
			"move_entity_pos" => 0x35,
			"move_entity_pos_rot" => 0x36,
			"move_entity_rot" => 0x38,
			"open_screen" => 0x3b,
			"player_abilities" => 0x40,
			"player_combat_kill" => 0x44,
			"player_info_remove" => 0x45,
			"player_info_update" => 0x46,
			"player_position" => 0x48,
			"remove_entities" => 0x4d,
			"remove_mob_effect" => 0x4e,
			"reset_score" => 0x4f,
			"remove_resource_pack" => 0x50,
			"add_resource_pack" => 0x51,
			"respawn" => 0x52,
			"rotate_head" => 0x53,
			"section_blocks_update" => 0x54,
			"set_action_bar_text" => 0x57,
			"set_chunk_cache_center" => 0x5e,
			"set_chunk_cache_radius" => 0x5f,
			"set_cursor_item" => 0x60,
			"set_default_spawn_position" => 0x61,
			"set_display_objective" => 0x62,
			"set_entity_data" => 0x63,
			"set_entity_motion" => 0x65,
			"set_equipment" => 0x66,
			"set_experience" => 0x67,
			"set_health" => 0x68,
			"set_held_slot" => 0x69,
			"set_objective" => 0x6a,
			"set_passengers" => 0x6b,
			"set_player_team" => 0x6d,
			"set_score" => 0x6e,
			"set_subtitle_text" => 0x70,
			"set_time" => 0x71,
			"set_title_text" => 0x72,
			"set_titles_animation" => 0x73,
			"sound" => 0x75,
			"system_chat" => 0x79,
			"take_item_entity" => 0x7c,
			"teleport_entity" => 0x7d,
			"transfer" => 0x81,
			"update_attributes" => 0x83,
			"update_mob_effect" => 0x84,
		],
		self::PROTOCOL_26_3 => [
			"add_entity" => 0x01,
			"animate" => 0x02,
			"block_changed_ack" => 0x04,
			"block_destruction" => 0x05,
			"block_entity_data" => 0x06,
			"block_update" => 0x08,
			"boss_event" => 0x09,
			"change_difficulty" => 0x0a,
			"chunk_batch_finished" => 0x0b,
			"chunk_batch_start" => 0x0c,
			"clear_titles" => 0x0e,
			"commands" => 0x10,
			"container_close" => 0x11,
			"container_set_content" => 0x12,
			"container_set_data" => 0x13,
			"container_set_slot" => 0x14,
			"damage_event" => 0x19,
			"disconnect" => 0x20,
			"entity_event" => 0x22,
			"forget_level_chunk" => 0x26,
			"game_event" => 0x27,
			"open_horse_window" => 0x2a,
			"hurt_animation" => 0x2b,
			"keep_alive" => 0x2d,
			"level_chunk_with_light" => 0x2e,
			"level_event" => 0x2f,
			"level_particles" => 0x30,
			"login" => 0x32,
			"move_entity_pos" => 0x36,
			"move_entity_pos_rot" => 0x37,
			"move_entity_rot" => 0x39,
			"open_screen" => 0x3c,
			"player_abilities" => 0x41,
			"player_combat_kill" => 0x45,
			"player_info_remove" => 0x46,
			"player_info_update" => 0x47,
			"player_position" => 0x49,
			"remove_entities" => 0x4e,
			"remove_mob_effect" => 0x4f,
			"reset_score" => 0x50,
			"remove_resource_pack" => 0x51,
			"add_resource_pack" => 0x52,
			"respawn" => 0x54,
			"rotate_head" => 0x55,
			"section_blocks_update" => 0x56,
			"set_action_bar_text" => 0x59,
			"set_chunk_cache_center" => 0x60,
			"set_chunk_cache_radius" => 0x61,
			"set_cursor_item" => 0x62,
			"set_default_spawn_position" => 0x63,
			"set_display_objective" => 0x64,
			"set_entity_data" => 0x65,
			"set_entity_motion" => 0x67,
			"set_equipment" => 0x68,
			"set_experience" => 0x69,
			"set_health" => 0x6a,
			"set_held_slot" => 0x6b,
			"set_objective" => 0x6c,
			"set_passengers" => 0x6d,
			"set_player_team" => 0x6f,
			"set_score" => 0x70,
			"set_subtitle_text" => 0x72,
			"set_time" => 0x73,
			"set_title_text" => 0x74,
			"set_titles_animation" => 0x75,
			"sound" => 0x77,
			"swing_animation" => 0x7b,
			"system_chat" => 0x7c,
			"take_item_entity" => 0x7f,
			"teleport_entity" => 0x80,
			"transfer" => 0x84,
			"update_attributes" => 0x86,
			"update_mob_effect" => 0x87,
		],
	];

	/** @var array<int, array<int, string>> */
	private const PLAY_C2S_NAMES = [
		self::PROTOCOL_1_21_4 => [
			0x00 => "accept_teleportation",
			0x05 => "chat_command",
			0x06 => "chat_command_signed",
			0x07 => "chat",
			0x09 => "chunk_batch_received",
			0x0a => "client_command",
			0x0c => "client_information",
			0x10 => "container_click",
			0x11 => "container_close",
			0x18 => "use_entity",
			0x1a => "keep_alive",
			0x1c => "move_player_pos",
			0x1d => "move_player_pos_rot",
			0x1e => "move_player_rot",
			0x1f => "move_player_status_only",
			0x20 => "move_vehicle",
			0x21 => "paddle_boat",
			0x22 => "pick_item_from_block",
			0x23 => "pick_item_from_entity",
			0x26 => "player_abilities",
			0x27 => "player_action",
			0x28 => "player_command",
			0x29 => "player_input",
			0x2a => "player_loaded",
			0x33 => "set_carried_item",
			0x36 => "set_creative_mode_slot",
			0x3a => "swing",
			0x3c => "use_item_on",
			0x3d => "use_item",
		],
		self::PROTOCOL_26_1 => [
			0x00 => "accept_teleportation",
			0x01 => "attack",
			0x07 => "chat_command",
			0x08 => "chat_command_signed",
			0x09 => "chat",
			0x0b => "chunk_batch_received",
			0x0c => "client_command",
			0x0e => "client_information",
			0x12 => "container_click",
			0x13 => "container_close",
			0x1a => "interact",
			0x1c => "keep_alive",
			0x1e => "move_player_pos",
			0x1f => "move_player_pos_rot",
			0x20 => "move_player_rot",
			0x21 => "move_player_status_only",
			0x22 => "move_vehicle",
			0x23 => "paddle_boat",
			0x24 => "pick_item_from_block",
			0x25 => "pick_item_from_entity",
			0x28 => "player_abilities",
			0x29 => "player_action",
			0x2a => "player_command",
			0x2b => "player_input",
			0x2c => "player_loaded",
			0x35 => "set_carried_item",
			0x38 => "set_creative_mode_slot",
			0x3f => "swing",
			0x42 => "use_item_on",
			0x43 => "use_item",
		],
		self::PROTOCOL_26_3 => [
			0x00 => "accept_teleportation",
			0x01 => "attack",
			0x07 => "chat_command",
			0x08 => "chat_command_signed",
			0x09 => "chat",
			0x0b => "chunk_batch_received",
			0x0c => "client_command",
			0x0e => "client_information",
			0x12 => "container_click",
			0x13 => "container_close",
			0x1a => "interact",
			0x1c => "keep_alive",
			0x1e => "move_player_pos",
			0x1f => "move_player_pos_rot",
			0x20 => "move_player_rot",
			0x21 => "move_player_status_only",
			0x22 => "move_vehicle",
			0x23 => "paddle_boat",
			0x24 => "pick_item_from_block",
			0x25 => "pick_item_from_entity",
			0x28 => "player_abilities",
			0x29 => "player_action",
			0x2a => "player_command",
			0x2b => "player_input",
			0x2c => "player_loaded",
			0x2e => "punch",
			0x36 => "set_carried_item",
			0x39 => "set_creative_mode_slot",
			0x42 => "use_item_on",
			0x43 => "use_item",
		],
	];

	public static function isSupported(int $protocol) : bool{
		return in_array($protocol, self::SUPPORTED_PROTOCOLS, true);
	}

	public static function versionName(int $protocol) : string{
		return match($protocol){
			self::PROTOCOL_1_21_4 => "1.21.4",
			self::PROTOCOL_26_1 => "26.1.2",
			self::PROTOCOL_26_2 => "26.2",
			self::PROTOCOL_26_3 => "26.3",
			default => "26.3"
		};
	}

	public static function configS2cId(int $protocol, string $key) : int{
		$table = self::CONFIG_S2C_VERSIONED[$protocol] ?? self::CONFIG_S2C_VERSIONED[self::PROTOCOL_26_3];
		return $table[$key] ?? 0;
	}

	public static function playS2cId(int $protocol, string $name) : ?int{
		$tableKey = $protocol === self::PROTOCOL_26_2 ? self::PROTOCOL_26_1 : $protocol;
		$table = self::PLAY_S2C_IDS[$tableKey] ?? self::PLAY_S2C_IDS[self::PROTOCOL_1_21_4];
		return $table[$name] ?? null;
	}

	public static function playC2sName(int $protocol, int $packetId) : ?string{
		$tableKey = $protocol === self::PROTOCOL_26_2 ? self::PROTOCOL_26_1 : $protocol;
		$table = self::PLAY_C2S_NAMES[$tableKey] ?? self::PLAY_C2S_NAMES[self::PROTOCOL_1_21_4];
		return $table[$packetId] ?? null;
	}

	/**
	 * Data component IDs [damage, custom_name, potion_contents].
	 *
	 * @return array{damage: int, custom_name: int, potion_contents: int}
	 */
	public static function dataComponentIds(int $protocol) : array{
		return match($protocol){
			self::PROTOCOL_1_21_4 => ["damage" => 3, "custom_name" => 5, "potion_contents" => 41],
			self::PROTOCOL_26_1, self::PROTOCOL_26_2 => ["damage" => 3, "custom_name" => 6, "potion_contents" => 51],
			default => ["damage" => 3, "custom_name" => 6, "potion_contents" => 53],
		};
	}

	/**
	 * Entity metadata Pose type ID (21 in 1.21.4, 20 in 26.x).
	 */
	public static function entityPoseDataType(int $protocol) : int{
		return $protocol >= self::PROTOCOL_26_1 ? 20 : 21;
	}

	/**
	 * Displayed Skin Parts metadata index on Player/Avatar (17 in 1.21.4, 16 in 26.x).
	 */
	public static function playerSkinPartsMetaIndex(int $protocol) : int{
		return $protocol >= self::PROTOCOL_26_1 ? 16 : 17;
	}

	/**
	 * Horse flags metadata index (17 in 1.21.4, 18 in 26.x due to age_locked). Type variant is always base + 1.
	 */
	public static function horseMetaBaseIndex(int $protocol) : int{
		return $protocol >= self::PROTOCOL_26_1 ? 18 : 17;
	}

	/**
	 * Attribute registry ID for minecraft:jump_strength (14 in 1.21.4, 15 in 26.x).
	 */
	public static function attributeJumpStrengthId(int $protocol) : int{
		return $protocol >= self::PROTOCOL_26_1 ? 15 : 14;
	}

	/**
	 * Attribute registry ID for minecraft:movement_speed (21 in 1.21.4, 22 in 26.x).
	 */
	public static function attributeMovementSpeedId(int $protocol) : int{
		return $protocol >= self::PROTOCOL_26_1 ? 22 : 21;
	}
}
