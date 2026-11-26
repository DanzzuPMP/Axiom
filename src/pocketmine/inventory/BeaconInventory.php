<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

namespace pocketmine\inventory;

use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\ContainerIds;
use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\Player;
use pocketmine\tile\Beacon;

class BeaconInventory extends ContainerInventory{

	public function __construct(Beacon $tile){
		parent::__construct($tile);
	}

	public function getName() : string{
		return "Beacon";
	}

	public function getDefaultSize() : int{
		return 1;
	}

	public function getResultSlot() : int{
		return 0;
	}

	public function getNetworkType() : int{
		return WindowTypes::BEACON;
	}

	public function onClose(Player $who) : void{
		parent::onClose($who);

		$this->getHolder()->getLevelNonNull()->dropItem($this->getHolder()->add(0.5, 0.5, 0.5), $this->getItem($this->getResultSlot()));
		$this->clear($this->getResultSlot());
	}

	public function sendContents($target) : void{
		if($target instanceof Player){
			$target = [$target];
		}

		foreach($target as $player){
			if(($id = $player->getWindowId($this)) === ContainerIds::NONE){
				$this->close($player);
				continue;
			}
	    	if($player->getProtocol() < ProtocolInfo::PROTOCOL_130){
		    	continue;
			}
			parent::sendContents($player);
		}
	}

	public function sendSlot(int $index, $target) : void{
		if($target instanceof Player){
			$target = [$target];
		}

		foreach($target as $player){
			if(($id = $player->getWindowId($this)) === ContainerIds::NONE){
				$this->close($player);
				continue;
			}
	    	if($player->getProtocol() < ProtocolInfo::PROTOCOL_130){
		    	continue;
			}
			parent::sendSlot($index, $player);
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
