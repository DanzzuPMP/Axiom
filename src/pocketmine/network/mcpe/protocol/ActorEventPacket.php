<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;

class ActorEventPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::ACTOR_EVENT_PACKET;

	public const HURT_ANIMATION = 2;
	public const DEATH_ANIMATION = 3;
	public const ARM_SWING = 4;

	public const TAME_FAIL = 6;
	public const TAME_SUCCESS = 7;
	public const SHAKE_WET = 8;
	public const USE_ITEM = 9;
	public const EAT_GRASS_ANIMATION = 10;
	public const FISH_HOOK_BUBBLE = 11;
	public const FISH_HOOK_POSITION = 12;
	public const FISH_HOOK_HOOK = 13;
	public const FISH_HOOK_TEASE = 14;
	public const SQUID_INK_CLOUD = 15;
	public const ZOMBIE_VILLAGER_CURE = 16;

	public const RESPAWN = 18;
	public const IRON_GOLEM_OFFER_FLOWER = 19;
	public const IRON_GOLEM_WITHDRAW_FLOWER = 20;
	public const LOVE_PARTICLES = 21; 

	public const WITCH_SPELL_PARTICLES = 24;
	public const FIREWORK_PARTICLES = 25;

	public const SILVERFISH_SPAWN_ANIMATION = 27;

	public const WITCH_DRINK_POTION = 29;
	public const WITCH_THROW_POTION = 30;
	public const MINECART_TNT_PRIME_FUSE = 31;
	public const CREEPER_PRIME_FUSE = 32;

	public const PLAYER_ADD_XP_LEVELS = 34;
	public const ELDER_GUARDIAN_CURSE = 35;
	public const AGENT_ARM_SWING = 36;
	public const ENDER_DRAGON_DEATH = 37;
	public const DUST_PARTICLES = 38; 
	public const ARROW_SHAKE = 39;

	public const EATING_ITEM = 57;

	public const BABY_ANIMAL_FEED = 60; 
	public const DEATH_SMOKE_CLOUD = 61;
	public const COMPLETE_TRADE = 62;
	public const REMOVE_LEASH = 63; 

	public const CONSUME_TOTEM = 65;
	public const TOTEM_SPEW = self::CONSUME_TOTEM;
	public const PLAYER_CHECK_TREASURE_HUNTER_ACHIEVEMENT = 66; 
    public const DEPRECATED_UPDATE_STRUCTURE_FEATURE = 66; 
	public const ENTITY_SPAWN = 67; 
	public const DRAGON_PUKE = 68; 
	public const ITEM_ENTITY_MERGE = 69;
	public const START_SWIM = 70;
	public const BALLOON_POP = 71;
	public const TREASURE_HUNT = 72;
	public const AGENT_SUMMON = 73;
	public const CHARGED_ITEM = 74;
	public const FALL = 75;
	public const GROW_UP = 76;
	public const VIBRATION_DETECTED = 77;
	public const DRINK_MILK = 78;

	

	public $entityRuntimeId;
	public $event;
	public $data = 0;
	public $firePosition = null;

	protected function decodePayload(){
		$this->entityRuntimeId = $this->getEntityRuntimeId();
		$this->event = $this->getByte();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->data = $this->getVarInt();
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			if($this->getBool()){
				$this->firePosition = $this->getVector3();
			}else{
				$this->firePosition = null;
			}
		}
	}

	protected function encodePayload(){
		$this->putEntityRuntimeId($this->entityRuntimeId);
        $this->putByte($this->event);
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarInt($this->data);
        }
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2225){
			if($this->firePosition !== null){
				$this->putBool(true);
				$this->putVector3($this->firePosition);
			}else{
				$this->putBool(false);
			}
		}
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleActorEvent($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
