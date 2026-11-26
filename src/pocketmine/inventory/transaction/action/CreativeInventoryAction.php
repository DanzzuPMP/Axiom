<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\inventory\transaction\action;

use pocketmine\item\Item;
use pocketmine\Player;

class CreativeInventoryAction extends InventoryAction{

	public const TYPE_DELETE_ITEM = 0;
	public const TYPE_CREATE_ITEM = 1;

	protected $actionType;

	public function __construct(Item $sourceItem, Item $targetItem, int $actionType){
		parent::__construct($sourceItem, $targetItem);
		$this->actionType = $actionType;
	}

	public function isValid(Player $source) : bool{
		return $source->isCreative(true) and
			($this->actionType === self::TYPE_DELETE_ITEM or Item::getCreativeItemIndex($this->sourceItem, $source->getProtocol()) !== -1);
	}

	public function getActionType() : int{
		return $this->actionType;
	}

	public function execute(Player $source) : bool{
		return true;
	}

	public function onExecuteSuccess(Player $source) : void{

	}

	public function onExecuteFail(Player $source) : void{

	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
