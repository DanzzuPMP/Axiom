<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\tile\Dispenser as TileDispenser;
use pocketmine\tile\Tile;
use function abs;

class Dispenser extends Solid implements ElectricalAppliance{
	protected $id = self::DISPENSER;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getHardness() : float{
		return 3.5;
	}

	public function getName() : string{
		return "Dispenser";
	}

	public function getToolType() : int{
		return BlockToolType::TYPE_PICKAXE;
	}

	public function place(Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, Player $player = null) : bool{
		if($player instanceof Player){
			$pitch = $player->getPitch();
			if(abs($pitch) >= 45){
				if($pitch < 0){
					$f = 4;
				}else{
					$f = 5;
			    }
			}else{
				$f = $player->getDirection();
			}
		}else{
			$f = 0;
		}

		$faces = [
			3 => 3,
			0 => 4,
			2 => 5,
			1 => 2,
			4 => 0,
			5 => 1
		];
		$this->meta = $faces[$f];

		$this->getLevelNonNull()->setBlock($blockReplace, $this, true, true);
		Tile::createTile(Tile::DISPENSER, $this->getLevelNonNull(), TileDispenser::createNBT($this, $face, $item, $player));

		return true;
	}

	public function activate(array $ignore = []){
		$tile = $this->getLevelNonNull()->getTile($this);
		if($tile instanceof TileDispenser){
			$tile->activate();
		}
	}

	public function onActivate(Item $item, Player $player = null) : bool{
		if($player instanceof Player){

			$t = $this->getLevelNonNull()->getTile($this);
			$dispenser = null;
			if($t instanceof TileDispenser){
				$dispenser = $t;
			}else{
				$dispenser = Tile::createTile(Tile::DISPENSER, $this->getLevelNonNull(), TileDispenser::createNBT($this));
				if(!($dispenser instanceof TileDispenser)){
					return true;
				}
			}

			$player->addWindow($dispenser->getInventory());
		}

		return true;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
