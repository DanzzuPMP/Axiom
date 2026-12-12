<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\inventory;

use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\ProtocolInfo;

final class CreativeGroupEntry{
    public function __construct(
        private int $categoryId,
        private string $categoryName,
        private Item $icon
    ){}

    public function getCategoryId() : int{ return $this->categoryId; }

    public function getCategoryName() : string{ return $this->categoryName; }

    public function getIcon() : Item{ return $this->icon; }

    public static function read(NetworkBinaryStream $in) : self{
        if($in->getProtocol() < ProtocolInfo::PROTOCOL_406){
            $categoryName = $in->getString();
            $icon = ItemFactory::get($in->getLInt());
            $in->getUnsignedVarInt(); 
            return new self(0, $categoryName, $icon);
        }elseif($in->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
            $categoryId = $in->getByte();
            $categoryName = $in->getString();
            $icon = $in->getSlot(false);
            return new self($categoryId, $categoryName, $icon);
        }else{
            $categoryId = $in->getLInt();
            $categoryName = $in->getString();
            $icon = $in->getSlot(false);
            return new self($categoryId, $categoryName, $icon);
        }
    }

    public function write(NetworkBinaryStream $out) : void{
        if($out->getProtocol() < ProtocolInfo::PROTOCOL_406){
            $out->putString($this->categoryName);
            $out->putLInt($this->icon->getId());
            $out->putUnsignedVarInt(0); 
        }elseif($out->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
            $out->putByte($this->categoryId);
            $out->putString($this->categoryName);
            $out->putSlot($this->icon, false);
        }else{
            $out->putLInt($this->categoryId);
            $out->putString($this->categoryName);
            $out->putSlot($this->icon, false);
        }
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
