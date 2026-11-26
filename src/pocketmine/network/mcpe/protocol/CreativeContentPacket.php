<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\inventory\CreativeGroupEntry;
use pocketmine\network\mcpe\protocol\types\inventory\CreativeItemEntry;
use function count;

class CreativeContentPacket extends DataPacket{
    public const NETWORK_ID = ProtocolInfo::CREATIVE_CONTENT_PACKET;

    public const CATEGORY_CONSTRUCTION = 1;
    public const CATEGORY_NATURE = 2;
    public const CATEGORY_EQUIPMENT = 3;
    public const CATEGORY_ITEMS = 4;

    public const CREATIVE_GROUP_NONE = 0xffffffff;

    public $groups;
    public $items;

    public static function create(array $groups, array $items) : self{
        $result = new self;
        $result->groups = $groups;
        $result->items = $items;
        return $result;
    }

    public function getGroups() : array{ return $this->groups; }

    public function getItems() : array{ return $this->items; }

    protected function decodePayload(){
		$this->groups = [];
        if($this->getProtocol() < ProtocolInfo::PROTOCOL_406 || $this->getProtocol() >= ProtocolInfo::PROTOCOL_776){
	    	for($i = 0, $len = $this->getUnsignedVarInt(); $i < $len; ++$i){
		    	$this->groups[] = CreativeGroupEntry::read($this);
            }
		}

		$this->items = [];
		for($i = 0, $len = $this->getUnsignedVarInt(); $i < $len; ++$i){
			$this->items[] = CreativeItemEntry::read($this);
		}
    }

    protected function encodePayload(){
        if($this->getProtocol() < ProtocolInfo::PROTOCOL_406 || $this->getProtocol() >= ProtocolInfo::PROTOCOL_776){
            $this->putUnsignedVarInt(count($this->groups));
            foreach($this->groups as $entry){
                $entry->write($this);
            }
        }

        $this->putUnsignedVarInt(count($this->items));
        foreach($this->items as $entry){
            $entry->write($this);
        }
    }

	public function handle(NetworkSession $session) : bool{
		return $session->handleCreativeContent($this);
	}

}

/* Based on PocketMine-MP (LGPL-3.0) */
