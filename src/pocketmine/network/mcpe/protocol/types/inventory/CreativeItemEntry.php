<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory;

use pocketmine\item\Item;
use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\ProtocolInfo;

final class CreativeItemEntry{
    public function __construct(
        private int $entryId,
        private Item $item,
        private int $groupId
    ){}

    public function getEntryId() : int{ return $this->entryId; }

    public function getItem() : Item{ return $this->item; }

    public function getGroupId() : int{ return $this->groupId; }

    public function setEntryId(int $entryId) : void{ $this->entryId = $entryId; }

    public static function read(NetworkBinaryStream $in) : self{
        if($in->getProtocol() >= ProtocolInfo::PROTOCOL_776){
            $entryId = $in->getUnsignedVarInt();
        }elseif($in->getProtocol() >= ProtocolInfo::PROTOCOL_419){
            $entryId = $in->getVarInt();
        }else{
            $entryId = $in->getUnsignedVarInt();
            if($in->getProtocol() < ProtocolInfo::PROTOCOL_406){
                $in->getUnsignedVarInt();
            }
        }

        $item = $in->getSlot(false);
        if($in->getProtocol() >= ProtocolInfo::PROTOCOL_776){
            $groupId = $in->getUnsignedVarInt();
        }

        return new self($entryId, $item, $groupId ?? 0);
    }

    public function write(NetworkBinaryStream $out) : void{
        if($out->getProtocol() >= ProtocolInfo::PROTOCOL_776){
            $out->putUnsignedVarInt($this->entryId);
        }elseif($out->getProtocol() >= ProtocolInfo::PROTOCOL_419){
            $out->putVarInt($this->entryId);
        }else{
            $out->putUnsignedVarInt($this->entryId);
            if($out->getProtocol() < ProtocolInfo::PROTOCOL_406){
                $out->putUnsignedVarInt($this->groupId);
            }
        }

        $out->putSlot($this->item, false);
        if($out->getProtocol() >= ProtocolInfo::PROTOCOL_776){
            $out->putUnsignedVarInt($this->groupId);
        }
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
