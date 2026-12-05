<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\cache;

use pocketmine\item\Durable;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\network\mcpe\protocol\CreativeContentPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\inventory\CreativeGroupEntry;
use pocketmine\network\mcpe\protocol\types\inventory\CreativeItemEntry;
use pocketmine\utils\SingletonTrait;
use function file_get_contents;
use function json_decode;
use function array_diff;
use function scandir;
use function array_keys;
use function krsort;
use const DIRECTORY_SEPARATOR;
use const pocketmine\RESOURCE_PATH;

final class CreativePacketCache{
    use SingletonTrait;

    public static array $COUNT_ITEMS = [];
    public static array $MAX_GROUP_ITEMS = [];

    private static function make() : self{
        $groups = $items  = [];

        $groupsDirectory = RESOURCE_PATH . DIRECTORY_SEPARATOR . "vanilla" . DIRECTORY_SEPARATOR . "creative_groups/";
        $itemsDirectory = RESOURCE_PATH . DIRECTORY_SEPARATOR . "vanilla" . DIRECTORY_SEPARATOR . "creative_items/";

        foreach(array_diff(scandir($groupsDirectory), ["..", "."]) as $protocol){
            $itemsProtocol = json_decode(file_get_contents($groupsDirectory . $protocol . '/creative_group.json'), true);

            $creativeGroupEntry = [];
            foreach($itemsProtocol as $group){
                $icon = isset($group["icon"]) ? Item::jsonDeserialize($group["icon"]) : ItemFactory::get(Item::AIR);
                if(!ItemFactory::isAllowedItemIn015($icon)){
                    $icon = ItemFactory::get(Item::AIR);
                }
                $creativeGroupEntry[] = new CreativeGroupEntry(
                    (int) $group["category_id"],
                    $group["category_name"],
                    $icon
                );
            }

            $groups[$protocol] = $creativeGroupEntry;
        }

        foreach(array_diff(scandir($itemsDirectory), ["..", "."]) as $protocol){
            if(!isset(self::$COUNT_ITEMS[$protocol])){
                self::$COUNT_ITEMS[$protocol] = 0;
            }

            if(!isset(self::$MAX_GROUP_ITEMS[$protocol])){
                self::$MAX_GROUP_ITEMS[$protocol] = 0;
            }

            $itemsProtocol = json_decode(file_get_contents($itemsDirectory . $protocol . '/creativeitems.json'), true);

            $rawEntries = [];
            $groupFirstItem = [];
            foreach($itemsProtocol as $itemJson){
                $item = Item::jsonDeserialize($itemJson);
                if($item->getName() === "Unknown"){
                    continue;
                }
                if(!ItemFactory::isAllowedItemIn015($item)){
                    continue;
                }
                
                if($item->getId() === 355 && $item->getDamage() === 14){
                    continue;
                }

                $groupId = isset($itemJson["groupId"]) ? (int) $itemJson["groupId"] : ($protocol < ProtocolInfo::PROTOCOL_406 ? CreativeContentPacket::CREATIVE_GROUP_NONE : 0);
                if(!isset($groupFirstItem[$groupId])){
                    $groupFirstItem[$groupId] = clone $item;
                }
                $rawEntries[] = [$item, $groupId];
            }

            
            $groupIdRemap = [];
            if(isset($groups[$protocol]) && !empty($groups[$protocol])){
                $filteredGroups = [];
                foreach($groups[$protocol] as $oldGroupId => $groupEntry){
                    if(!isset($groupFirstItem[$oldGroupId])){
                        continue;
                    }
                    $icon = $groupEntry->getIcon();
                    if($icon->isNull()){
                        $icon = $groupFirstItem[$oldGroupId];
                    }
                    $newGroupId = count($filteredGroups);
                    $groupIdRemap[$oldGroupId] = $newGroupId;
                    $filteredGroups[] = new CreativeGroupEntry(
                        $groupEntry->getCategoryId(),
                        $groupEntry->getCategoryName(),
                        $icon
                    );
                }
                $groups[$protocol] = $filteredGroups;
            }

            $creativeItemEntry = [];
            foreach($rawEntries as [$item, $groupId]){
                if(isset($groupIdRemap[$groupId])){
                    $groupId = $groupIdRemap[$groupId];
                }
                if($groupId > self::$MAX_GROUP_ITEMS[$protocol]){
                    self::$MAX_GROUP_ITEMS[$protocol] = $groupId;
                }

                $creativeItemEntry[] = new CreativeItemEntry(
                    ++self::$COUNT_ITEMS[$protocol],
                    $item,
                    $groupId
                );
            }

            $items[$protocol] = $creativeItemEntry;
        }

        krsort($groups);
        krsort($items);

        return new self($groups, $items);
    }

    public function __construct(
        private array $groups = [],
        private array $items = []
    ) {}

    public function getGroups(int $protocolVersion) : array{
        foreach($this->groups as $protocol => $groups){
            if($protocolVersion >= $protocol){
                return $groups;
            }
        }

        return [];
    }

    public function getItems(int $protocolVersion) : array{
        $lookupProtocol = $protocolVersion < ProtocolInfo::PROTOCOL_81 ? ProtocolInfo::PROTOCOL_81 : $protocolVersion;
        foreach($this->items as $protocol => $items){
            if($lookupProtocol >= $protocol){
                if($protocolVersion <= ProtocolInfo::PROTOCOL_70){
                    static $excluded015Only = [
                        29 => true, 33 => true, 34 => true, 250 => true, 251 => true,
                        385 => true, 416 => true, 417 => true, 418 => true, 419 => true,
                        420 => true, 421 => true, 423 => true, 424 => true,
                    ];
                    $filtered = [];
                    foreach($items as $entry){
                        if(!isset($excluded015Only[$entry->getItem()->getId()])){
                            $filtered[] = $entry;
                        }
                    }
                    return $filtered;
                }
                return $items;
            }
        }

        return [];
    }

    public function clearItems(?int $protocolVersion = null) : void{
        if($protocolVersion === null){
            foreach($this->items as $protocol => $items){
                if($protocolVersion >= $protocol){
                    unset($this->items[$protocol]);
                }
            }
        }else{
            foreach($this->items as $protocol => $items){
                unset($this->items[$protocol]);
            }
        }

        krsort($this->items);
    }

    public function addItem(Item $item, ?int $groupId = null, ?int $protocolVersion = null) : void{
        if(!ItemFactory::isAllowedItemIn015($item)){
            return;
        }
        $addItemClosure = function(int $protocol, Item $item, ?int $groupId) : void {
            if(!isset(self::$COUNT_ITEMS[$protocol])){
                self::$COUNT_ITEMS[$protocol] = 0;
            }

            if(!isset(self::$MAX_GROUP_ITEMS[$protocol])){
                self::$MAX_GROUP_ITEMS[$protocol] = 0;
            }

            $groupId = $groupId ?? ($protocol < ProtocolInfo::PROTOCOL_406 ? CreativeContentPacket::CREATIVE_GROUP_NONE : ++self::$MAX_GROUP_ITEMS[$protocol]);

            $creativeItemEntry = new CreativeItemEntry(++self::$COUNT_ITEMS[$protocol], $item, $groupId);

            $this->items[$protocol][] = $creativeItemEntry;
        };

        if($protocolVersion !== null){
            foreach($this->items as $protocol => $items){
                if($protocolVersion >= $protocol){
                    $addItemClosure($protocol, $item, $groupId);
                }
            }
        }else{
            foreach($this->items as $protocol => $items){
                $addItemClosure($protocol, $item, $groupId);
            }
        }

        krsort($this->items);
    }

    public function removeItem(Item $item, ?int $protocolVersion = null) : void {
        if($protocolVersion !== null){
            foreach($this->items as $protocol => $items){
                if($protocolVersion >= $protocol){
                    foreach($items as $index => $itemEntry){
                        if($item->equals($itemEntry->getItem(), !($item instanceof Durable))){
                            unset($this->items[$protocol][$index]);
                        }
                    }
                }
            }
        }else{
            foreach($this->items as $protocol => $items){
                foreach($items as $index => $itemEntry){
                    if($item->equals($itemEntry->getItem(), !($item instanceof Durable))){
                        unset($this->items[$protocol][$index]);
                    }
                }
            }
        }

        krsort($this->items);
    }

    public function getItemIndex(Item $item, ?int $protocolVersion = null) : int{
        if($protocolVersion !== null){
            foreach($this->items as $protocol => $items){
                if($protocolVersion >= $protocol){
                    foreach($items as $index => $itemEntry){
                        if($item->equals($itemEntry->getItem(), !($item instanceof Durable))){
                            return $index;
                        }
                    }
                }
            }
        }else{
            foreach($this->items as $protocol => $items){
                foreach($items as $index => $itemEntry){
                    if($item->equals($itemEntry->getItem(), !($item instanceof Durable))){
                        return $index;
                    }
                }
            }
        }

        return -1;
    }

    public function getCreativeItemProtocols() : array{
        return array_keys($this->items);
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
