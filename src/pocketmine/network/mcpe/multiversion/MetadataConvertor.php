<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion;

use pocketmine\entity\Entity;
use pocketmine\network\mcpe\multiversion\utils\ActorMetadataConvertor;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataFlags;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use ReflectionClass;

final class MetadataConvertor{
    public static function init() : void{
        ActorMetadataConvertor::init(
            (new ReflectionClass(EntityMetadataProperties::class))->getConstants(),
            (new ReflectionClass(EntityMetadataFlags::class))->getConstants()
        );
    }

    public static function updateMeta(array $metadata, int $playerProtocol) : array{
        $flags = $flags2 = null;

        if(isset($metadata[EntityMetadataProperties::DATA_FLAGS])){
            $flags = $metadata[EntityMetadataProperties::DATA_FLAGS][1];
            unset($metadata[EntityMetadataProperties::DATA_FLAGS][1]);
        }
        if(isset($metadata[EntityMetadataProperties::DATA_FLAGS2])){
            $flags2 = $metadata[EntityMetadataProperties::DATA_FLAGS2][1];
            unset($metadata[EntityMetadataProperties::DATA_FLAGS2][1]);
        }

        if($playerProtocol < ProtocolInfo::PROTOCOL_90 && isset($metadata[EntityMetadataProperties::DATA_OWNER_EID]) && !isset($metadata[EntityMetadataProperties::DATA_PLAYER_BED_POSITION]) && !isset($metadata[EntityMetadataProperties::DATA_SHOOTER_ID])){
            $metadata[EntityMetadataProperties::DATA_SHOOTER_ID] = $metadata[EntityMetadataProperties::DATA_OWNER_EID];
        }

        if($flags !== null){
            $metadata[EntityMetadataProperties::DATA_ALWAYS_SHOW_NAMETAG] = [Entity::DATA_TYPE_BYTE, ($flags & (1 << EntityMetadataFlags::DATA_FLAG_ALWAYS_SHOW_NAMETAG)) > 0 ? 1 : 0];
            if($playerProtocol < ProtocolInfo::PROTOCOL_90){
                $metadata[EntityMetadataProperties::DATA_NO_AI] = [Entity::DATA_TYPE_BYTE, ($flags & (1 << EntityMetadataFlags::DATA_FLAG_IMMOBILE)) > 0 ? 1 : 0];
                $metadata[EntityMetadataProperties::DATA_SHOW_NAMETAG] = [Entity::DATA_TYPE_BYTE, ($flags & (1 << EntityMetadataFlags::DATA_FLAG_ALWAYS_SHOW_NAMETAG)) > 0 ? 1 : 0];
                $metadata[EntityMetadataProperties::DATA_SILENT] = [Entity::DATA_TYPE_BYTE, ($flags & (1 << EntityMetadataFlags::DATA_FLAG_SILENT)) > 0 ? 1 : 0];
                $metadata[EntityMetadataProperties::DATA_FLAGS][0] = Entity::DATA_TYPE_BYTE;
            }
        }

        (ActorMetadataConvertor::getMetadataFlags($playerProtocol))($flags, $flags2);
        if($flags !== null){
            $metadata[EntityMetadataProperties::DATA_FLAGS][1] = $flags;
        }else{
            unset($metadata[EntityMetadataProperties::DATA_FLAGS]);
        }
        if($flags2 !== null){
            $metadata[EntityMetadataProperties::DATA_FLAGS2][1] = $flags2;
        }else{
            unset($metadata[EntityMetadataProperties::DATA_FLAGS2]);
        }
        if($playerProtocol < ProtocolInfo::PROTOCOL_370 && isset($metadata[EntityMetadataProperties::DATA_TARGET_EID]) && $metadata[EntityMetadataProperties::DATA_TARGET_EID][1] === 0){
            $metadata[EntityMetadataProperties::DATA_TARGET_EID][1] = -1;
        }

        return (ActorMetadataConvertor::getMetadataProperties($playerProtocol))($metadata);
    }

    public static function rollbackMeta(array $metadata, int $playerProtocol) : array{
        $metadata = (ActorMetadataConvertor::getMetadataProperties($playerProtocol, true))($metadata);
        $flags = $flags2 = null;

        if(isset($metadata[EntityMetadataProperties::DATA_FLAGS])){
            $flags = $metadata[EntityMetadataProperties::DATA_FLAGS][1];
            unset($metadata[EntityMetadataProperties::DATA_FLAGS][1]);
        }
        if(isset($metadata[EntityMetadataProperties::DATA_FLAGS2])){
            $flags2 = $metadata[EntityMetadataProperties::DATA_FLAGS2][1];
            unset($metadata[EntityMetadataProperties::DATA_FLAGS2][1]);
        }

        if($flags !== null){
            if($playerProtocol < ProtocolInfo::PROTOCOL_90){
                $metadata[EntityMetadataProperties::DATA_FLAGS][0] = Entity::DATA_TYPE_LONG;
            }
        }

        (ActorMetadataConvertor::getMetadataFlags($playerProtocol, true))($flags, $flags2);
        if($flags !== null){
            $metadata[EntityMetadataProperties::DATA_FLAGS][1] = $flags;
        }else{
            unset($metadata[EntityMetadataProperties::DATA_FLAGS]);
        }
        if($flags2 !== null){
            $metadata[EntityMetadataProperties::DATA_FLAGS2][1] = $flags2;
        }else{
            unset($metadata[EntityMetadataProperties::DATA_FLAGS2]);
        }
        if($playerProtocol < ProtocolInfo::PROTOCOL_370 && isset($metadata[EntityMetadataProperties::DATA_TARGET_EID]) && $metadata[EntityMetadataProperties::DATA_TARGET_EID][1] === -1){
            $metadata[EntityMetadataProperties::DATA_TARGET_EID][1] = 0;
        }

        return $metadata;
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
