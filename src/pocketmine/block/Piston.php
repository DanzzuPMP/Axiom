<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\level\sound\PistonInSound;
use pocketmine\level\sound\PistonOutSound;
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\tile\PistonHead as PistonHeadTile;
use pocketmine\tile\Tile;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use function abs;
use function in_array;
use function count;

class Piston extends Solid implements ElectricalAppliance{
	protected $id = self::PISTON;

	public $maxMoveBlocks = 13;

	public $noMoveBlocks = [
		BlockIds::AIR,
		BlockIds::OBSIDIAN,
		BlockIds::BEDROCK,
		BlockIds::COMMAND_BLOCK
	];

    protected $activated = false;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function isSticky() : bool{
	    return false;
	}

	public function getHardness() : float{
		return 1;
	}

	public function getToolType() : int{
		return BlockToolType::TYPE_AXE;
	}

	public function getName() : string{
		return "Piston";
	}

	public function getFace() : int{
		return $this->meta & 0x07; 
	}

    public function isSolid() : bool{
        return true;
    }

	private function isExtendedState() : bool{
		if(!$this->isValid()){
			return $this->activated;
		}
		$tile = $this->getLevelNonNull()->getTile($this);
		if($tile instanceof PistonHeadTile){
			return $tile->getState() === 1;
		}
		return $this->activated;
	}

	public function activate(array $ignore = []){
		if($this->isExtendedState()){
			return;
		}
		if($this->moveNextBlocks()){
			$this->activated = true;
			$this->getLevelNonNull()->addSound(new PistonInSound($this));

			$tile = $this->getLevelNonNull()->getTile($this);
			if($tile instanceof Tile){
				$tile->close();
			}

			$nbt = PistonHeadTile::createNBT($this);
			$nbt->setFloat(PistonHeadTile::TAG_PROGRESS, 1.0);
			$nbt->setByte(PistonHeadTile::TAG_STATE, 1);
			$nbt->setByte(PistonHeadTile::TAG_STICKY, $this->isSticky() ? 1 : 0);

			$tile = Tile::createTile(Tile::PISTON_HEAD, $this->getLevelNonNull(), $nbt);
			$tile->spawnToAll();
		}
	}

	public function deactivate(array $ignore = []){
		if(!$this->isExtendedState()){
			return;
		}
		$this->activated = false;
		$this->getLevelNonNull()->addSound(new PistonOutSound($this));

		if($this->isSticky()){
			$this->moveBlockBackwards();
		}

		$tile = $this->getLevelNonNull()->getTile($this);
		if($tile instanceof Tile){
			$tile->close();
		}

		$nbt = PistonHeadTile::createNBT($this);
		$nbt->setFloat(PistonHeadTile::TAG_PROGRESS, 0.0);
		$nbt->setByte(PistonHeadTile::TAG_STATE, 0);
		$nbt->setByte(PistonHeadTile::TAG_STICKY, $this->isSticky() ? 1 : 0);

		$tile = Tile::createTile(Tile::PISTON_HEAD, $this->getLevelNonNull(), $nbt);
		$tile->spawnToAll();
	}

    public function moveNextBlocks() : bool{
        $extendSide = $this->getExtendSide();
        $blocksToMove = [];

        for ($i = 1; $i <= $this->maxMoveBlocks; $i++) {
            $currentBlock = $this->getSide($extendSide, $i);

            if (in_array($currentBlock->getId(), $this->noMoveBlocks) || !$currentBlock->isSolid()) {
                if (!$currentBlock->isSolid() && !$currentBlock->isTransparent()) {
                    $drops = $currentBlock->getDrops(ItemFactory::get(Item::AIR));
                    foreach ($drops as $item) {
                        if ($item->getCount() > 0) {
                            $this->getLevelNonNull()->dropItem($currentBlock->add(0.5, 0.5, 0.5), $item);
                        }
                    }
                    $currentBlock->onBreak(ItemFactory::get(Item::AIR));
                    return true;
                } elseif ($currentBlock->getId() !== 0) {
                    return false;
                }
                break;
            }

            $blocksToMove[] = $currentBlock;

            if (count($blocksToMove) >= $this->maxMoveBlocks) {
                return false;
            }
        }

        for ($i = count($blocksToMove) - 1; $i >= 0; $i--) {
            $currentBlock = $blocksToMove[$i];
            $nextBlock = $this->getSide($extendSide, $i + 2);

            $this->getLevelNonNull()->setBlock($nextBlock, $currentBlock);
        }

        if (!empty($blocksToMove)) {
            $this->getLevelNonNull()->setBlock($this->getSide($extendSide), new Air());
        }

        return true;
    }

    

    public function moveBlockBackwards(): void{
		$nextBlock = $this->getSide($this->getExtendSide(), 2);
		if(!in_array($nextBlock->getId(), $this->noMoveBlocks) and $nextBlock->isSolid()){
			$this->getLevelNonNull()->setBlock($this->getSide($this->getExtendSide()), $nextBlock);
			$this->getLevelNonNull()->setBlock($nextBlock, new Air());
		}
	}

	public function getExtendSide() : ?int{
		$faces = [
			0 => self::SIDE_DOWN,
			1 => self::SIDE_UP,
			2 => self::SIDE_SOUTH,
			3 => self::SIDE_NORTH,
			4 => self::SIDE_EAST,
			5 => self::SIDE_WEST,
		];

		return $faces[$this->getFace()] ?? null;
	}

	public function createPistonArm() : void{
		$nbt = PistonHeadTile::createNBT($this);
		$nbt->setFloat(PistonHeadTile::TAG_PROGRESS, 0.0);
		$nbt->setByte(PistonHeadTile::TAG_STATE, 0);
		$nbt->setByte(PistonHeadTile::TAG_STICKY, $this->isSticky() ? 1 : 0);

		Tile::createTile(Tile::PISTON_HEAD, $this->getLevelNonNull(), $nbt);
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
			0 => 5,
			1 => 3,
			2 => 4,
			3 => 2,
			4 => 0,
			5 => 1,
		];
		$this->meta = $faces[$f];

		$this->createPistonArm();
		$this->getLevelNonNull()->setBlock($this, $this, true, true);

		return true;
	}

	public function getBlockProtocol(int $protocol) : ?Block{
		if($protocol <= ProtocolInfo::PROTOCOL_70){
			return $this->isSticky() ? new MossyCobblestone() : new Cobblestone();
		}
		return parent::getBlockProtocol($protocol);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
