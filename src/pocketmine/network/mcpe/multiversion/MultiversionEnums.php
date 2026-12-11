<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion;

use Closure;
use pocketmine\level\particle\Particle;
use pocketmine\network\mcpe\multiversion\constants\AttributeNameIds;
use pocketmine\network\mcpe\multiversion\constants\CommandArgumentTypeIds;
use pocketmine\network\mcpe\multiversion\constants\LevelSoundIds;
use pocketmine\network\mcpe\multiversion\constants\ParticleIds;
use pocketmine\network\mcpe\multiversion\constants\PlayerActionIds;
use pocketmine\network\mcpe\multiversion\constants\ResourcePackTypeIds;
use pocketmine\network\mcpe\multiversion\constants\TextPacketTypeIds;
use pocketmine\network\mcpe\multiversion\constants\ItemStackRequestActionTypeIds;
use pocketmine\network\mcpe\multiversion\utils\TableConverter;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\PlayerActionPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\TextPacket;
use pocketmine\network\mcpe\protocol\types\ResourcePackType;
use pocketmine\network\mcpe\protocol\types\inventory\stackrequest\ItemStackRequestActionType;
use ReflectionClass;
use RuntimeException;
use SplFixedArray;
use function array_filter;
use function array_search;
use function end;
use function is_int;
use function substr;
use const ARRAY_FILTER_USE_BOTH;

abstract class MultiversionEnums{
    public const FROM = 0;
    public const TO = 1;

    public static $attributesList = [];
    public static $soundList = [];
    public static $commandArgTypes = [];
    public static $playerActions = [];
    public static $resourcePackTypes = [];
    public static $textPacketTypes = [];
    public static $particleIds = [];
    public static $itemStackRequestActionIds = [];

    public static function init() : void{
        static::$attributesList = AttributeNameIds::ATTRIBUTE_NAMES;
        static::initList(LevelSoundEventPacket::class, LevelSoundIds::LEVEL_SOUND_IDS, static::$soundList,
        function(array $soundTypes) : int{
            return end($soundTypes);
        },
        function($value, string $name) : bool{
            return is_int($value) && substr($name, 0, 6) === "SOUND_";
        });
        static::initList(AvailableCommandsPacket::class, CommandArgumentTypeIds::COMMAND_ARGUMENT_TYPE_IDS, static::$commandArgTypes, null, function($value, string $name) : bool{
            return is_int($value) && substr($name, 0, 8) === "ARG_TYPE";
        });
        static::initList(PlayerActionPacket::class, PlayerActionIds::PLAYER_ACTION_IDS, static::$playerActions);
        static::initList(ResourcePackType::class, ResourcePackTypeIds::RESOURCE_PACK_TYPE_IDS, static::$resourcePackTypes);
        static::initList(TextPacket::class, TextPacketTypeIds::TEXT_PACKET_TYPE_IDS, static::$textPacketTypes);
        static::initList(ItemStackRequestActionType::class, ItemStackRequestActionTypeIds::ITEM_STACK_REQUEST_ACTION_TYPE_IDS, static::$itemStackRequestActionIds);
        static::initList(Particle::class, ParticleIds::PARTICLE_IDS, static::$particleIds);
    }

    public static function initList(string $class, array $protocolValues, array &$listToFill, ?Closure $onDefault = null, ?Closure $filter = null) : void{
        $classConstants = static::getClassConstants($class);
        if($filter !== null){
            $classConstants = array_filter($classConstants, $filter, ARRAY_FILTER_USE_BOTH);
        }

        foreach($protocolValues as $protocol => $value){
            $defaultValue = ($onDefault !== null) ? $onDefault($value) : 0;
            TableConverter::convert($classConstants, $value, $fromTo, $toFrom, $defaultValue);

            $protocolValues = new SplFixedArray(2);
            $protocolValues[self::FROM] = $fromTo;
            $protocolValues[self::TO] = $toFrom;

            $listToFill[$protocol] = $protocolValues;
        }
    }

    public static function getClassConstants(string $class) : array{
        return (new ReflectionClass($class))->getConstants();
    }

    private static function normalizeFloorProtocol(int $playerProtocol) : int{
        return $playerProtocol < ProtocolInfo::PROTOCOL_81 ? ProtocolInfo::PROTOCOL_81 : $playerProtocol;
    }

    public static function getAttributeName(int $playerProtocol, int $attributeId) : ?string{
        $playerProtocol = self::normalizeFloorProtocol($playerProtocol);
        foreach(static::$attributesList as $protocol => $attributeNames){
            if($playerProtocol >= $protocol){
                return $attributeNames[$attributeId] ?? null;
            }
        }
        throw new RuntimeException("Not founded attribute names list for protocol $playerProtocol, MCPE library need to update");
    }

    public static function getAttributeIdByName(int $playerProtocol, string $name) : ?int{
        $playerProtocol = self::normalizeFloorProtocol($playerProtocol);
        foreach(static::$attributesList as $protocol => $attributeNames){
            if($playerProtocol >= $protocol){
                $id = array_search($name, $attributeNames, true);
                return $id === false ? null : (int) $id;
            }
        }
        return null;
    }

    public static function getLevelSoundEventName(int $playerProtocol, int $soundId) : int{
        $playerProtocol = self::normalizeFloorProtocol($playerProtocol);
        foreach(static::$soundList as $protocol => $soundTypes){
            if($playerProtocol >= $protocol){
                return $soundTypes[self::TO][$soundId];
            }
        }
        throw new RuntimeException("Not founded sound list for protocol $playerProtocol, MCPE library need to update");
    }

    public static function getLevelSoundEventId(int $playerProtocol, int $soundName) : int{
        $playerProtocol = self::normalizeFloorProtocol($playerProtocol);
        foreach(static::$soundList as $protocol => $soundTypes){
            if($playerProtocol >= $protocol){
                return $soundTypes[self::FROM][$soundName];
            }
        }
        throw new RuntimeException("Not founded sound list for protocol $playerProtocol, MCPE library need to update");
    }

    public static function getMessageType(int $playerProtocol, int $messageTypeId) : int{
        $playerProtocol = self::normalizeFloorProtocol($playerProtocol);
        foreach(self::$textPacketTypes as $protocol => $messageTypes){
            if($playerProtocol >= $protocol){
                return $messageTypes[self::TO][$messageTypeId];
            }
        }
        throw new RuntimeException("Not founded message types list for protocol $playerProtocol, MCPE library need to update");
    }

    public static function getMessageTypeId(int $playerProtocol, int $messageType) : int{
        if($playerProtocol <= ProtocolInfo::PROTOCOL_70 && ($messageType === TextPacket::TYPE_WHISPER || $messageType === TextPacket::TYPE_ANNOUNCEMENT)){
            return 1; // 0.14 TextPacket supports 0..5 (RAW..SYSTEM); map whisper/announcement to TYPE_CHAT
        }
        $playerProtocol = self::normalizeFloorProtocol($playerProtocol);
        foreach(self::$textPacketTypes as $protocol => $messageTypes){
            if($playerProtocol >= $protocol){
                return $messageTypes[self::FROM][$messageType];
            }
        }
        throw new RuntimeException("Not founded message types list for protocol $playerProtocol, MCPE library need to update");
    }

    public static function getPlayerActionName(int $playerProtocol, int $actionId) : int{
        return self::getPlayerActionListByProtocol($playerProtocol)[self::TO][$actionId];
    }

    public static function getPlayerActionId(int $playerProtocol, int $actionName) : int{
        return self::getPlayerActionListByProtocol($playerProtocol)[self::FROM][$actionName];
    }

    public static function getPlayerActionListByProtocol(int $playerProtocol) : SplFixedArray{
        $playerProtocol = self::normalizeFloorProtocol($playerProtocol);
        foreach(static::$playerActions as $protocol => $actionTypes){
            if($playerProtocol >= $protocol){
                return $actionTypes;
            }
        }
        throw new RuntimeException("Not founded player actions list for protocol $playerProtocol, MCPE library need to update");
    }

    public static function getCommandArgType(int $commandType, int $playerProtocol) : int{
        foreach(static::$commandArgTypes as $protocol => $commandTypes){
            if($playerProtocol >= $protocol){
                return $commandTypes[self::FROM][$commandType];
            }
        }
        throw new RuntimeException("Not founded command argument types list for protocol $playerProtocol, MCBE library need to update");
    }

    public static function getPackType(int $playerProtocol, int $packTypeId) : int{
        foreach(self::$resourcePackTypes as $protocol => $packTypes){
            if($playerProtocol >= $protocol){
                return $packTypes[self::TO][$packTypeId];
            }
        }
        return ResourcePackType::INVALID;
    }

    public static function getPackTypeId(int $playerProtocol, int $packType) : int{
        foreach(static::$resourcePackTypes as $protocol => $packTypes){
            if($playerProtocol >= $protocol){
                if($packType >= $packTypes[self::FROM]->getSize()){
                    return ResourcePackType::INVALID;
                }
                return $packTypes[self::FROM][$packType];
            }
        }
        return ResourcePackType::INVALID;
    }

    public static function getParticleId(int $playerProtocol, int $particleType) : int{
        $playerProtocol = self::normalizeFloorProtocol($playerProtocol);
        foreach(self::$particleIds as $protocol => $particleTypes){
            if($playerProtocol >= $protocol){
                if($particleType >= $particleTypes[self::FROM]->getSize()){
                    return 0;
                }
                return $particleTypes[self::FROM][$particleType];
            }
        }
        throw new RuntimeException("Not founded particle ids list for protocol $playerProtocol, MCPE library need to update");
    }

    public static function getItemStackRequestActionType(int $playerProtocol, int $itemStackRequestActionTypeId) : int{
        foreach(self::$itemStackRequestActionIds as $protocol => $itemStackRequestActions){
            if($playerProtocol >= $protocol){
                return $itemStackRequestActions[self::TO][$itemStackRequestActionTypeId];
            }
        }
        throw new RuntimeException("Not founded item stack action types list for protocol $playerProtocol, MCPE library need to update");
    }

    public static function getItemStackRequestActionTypeId(int $playerProtocol, int $itemStackRequestActionType) : int{
        foreach(self::$itemStackRequestActionIds as $protocol => $itemStackRequestActions){
            if($playerProtocol >= $protocol){
                return $itemStackRequestActions[self::FROM][$itemStackRequestActionType];
            }
        }
        throw new RuntimeException("Not founded item stack action types list for protocol $playerProtocol, MCPE library need to update");
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
