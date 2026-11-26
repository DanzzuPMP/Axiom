<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\entity\object;

use pocketmine\block\Block;
use pocketmine\block\BlockFactory;
use pocketmine\block\Fallable;
use pocketmine\entity\Entity;
use pocketmine\event\entity\EntityBlockChangeEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\ItemFactory;
use pocketmine\level\Level;
use pocketmine\level\Position;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\network\mcpe\multiversion\block\BlockPalette;
use pocketmine\network\mcpe\protocol\AddActorPacket;
use pocketmine\network\mcpe\protocol\SetActorDataPacket;
use pocketmine\network\mcpe\protocol\types\entity\PropertySyncData;
use pocketmine\Player;
use UnexpectedValueException;
use function abs;
use function get_class;

class FallingBlock extends Entity{
	public const NETWORK_ID = self::FALLING_BLOCK;

	public $width = 0.98;
	public $height = 0.98;

	protected $baseOffset = 0.49;

	protected $gravity = 0.04;
	protected $drag = 0.02;

	protected $block;

	public $canCollide = false;

	protected function initEntity() : void{
		parent::initEntity();

		$blockId = 0;

		
		if($this->namedtag->hasTag("TileID", IntTag::class)){
			$blockId = $this->namedtag->getInt("TileID");
		}elseif($this->namedtag->hasTag("Tile", ByteTag::class)){
			$blockId = $this->namedtag->getByte("Tile");
			$this->namedtag->removeTag("Tile");
		}

		if($blockId === 0){
			throw new UnexpectedValueException("Invalid " . get_class($this) . " entity: block ID is 0 or missing");
		}

		$damage = $this->namedtag->getByte("Data", 0);

		$this->block = BlockFactory::get($blockId, $damage);

		$this->propertyManager->setInt(self::DATA_VARIANT, $this->getBlock() | ($this->getDamage() << 8));
	}

	public function canCollideWith(Entity $entity) : bool{
		return false;
	}

	public function canBeMovedByCurrents() : bool{
		return false;
	}

	public function attack(EntityDamageEvent $source) : void{
		if($source->getCause() === EntityDamageEvent::CAUSE_VOID){
			parent::attack($source);
		}
	}

	public function entityBaseTick(int $tickDiff = 1) : bool{
		if($this->closed){
			return false;
		}

		$hasUpdate = parent::entityBaseTick($tickDiff);

		if(!$this->isFlaggedForDespawn()){
			$pos = Position::fromObject($this->add(-$this->width / 2, $this->height, -$this->width / 2)->floor(), $this->getLevelNonNull());

			$this->block->position($pos);

			$blockTarget = null;
			if($this->block instanceof Fallable){
				$blockTarget = $this->block->tickFalling();
			}

			if($this->onGround or $blockTarget !== null){
				$this->flagForDespawn();

				$block = $this->level->getBlock($pos);
				if(($block->isTransparent() and !$block->canBeReplaced()) or ($this->onGround and abs($this->y - $this->getFloorY()) > 0.001)){
					
					$this->getLevelNonNull()->dropItem($this, ItemFactory::get($this->getBlock(), $this->getDamage()));
				}else{
					$ev = new EntityBlockChangeEvent($this, $block, $blockTarget ?? $this->block);
					$ev->call();
					if(!$ev->isCancelled()){
						$this->getLevelNonNull()->setBlock($pos, $ev->getTo(), true);
					}
				}
				$hasUpdate = true;
			}
		}

		return $hasUpdate;
	}

	public function getBlock() : int{
		return $this->block->getId();
	}

	public function getDamage() : int{
		return $this->block->getDamage();
	}

	public function saveNBT() : void{
		parent::saveNBT();
		$this->namedtag->setInt("TileID", $this->block->getId(), true);
		$this->namedtag->setByte("Data", $this->block->getDamage());
	}

	public function spawnTo(Player $player) : void{
		if(
            !isset($this->hasSpawned[$player->getLoaderId()]) and
            $this->chunk !== null and
            isset($player->usedChunks[Level::chunkHash($this->chunk->getX(), $this->chunk->getZ())])
        ){
			$this->hasSpawned[$player->getLoaderId()] = $player;

	    	$pk = new AddActorPacket();
	    	$pk->entityRuntimeId = $this->getId();
	    	$pk->type = static::NETWORK_ID;
	    	$pk->position = $this->asVector3();
	    	$pk->motion = $this->getMotion();
	    	$pk->yaw = $this->yaw;
	    	$pk->headYaw = $this->yaw; 
	    	$pk->pitch = $this->pitch;
	    	$pk->attributes = $this->attributeMap->getAll();
	    	$pk->metadata = $this->propertyManager->getAll();
	    	$pk->syncedProperties = new PropertySyncData([], []);
	    	if(isset($pk->metadata[self::DATA_VARIANT])){
		    	$palette = BlockPalette::getPalette($player->getProtocol());
		    	if(!is_null($palette)){
			    	$pk->metadata[self::DATA_VARIANT][1] = $palette::toStaticRuntimeId($this->getBlock(), $this->getDamage());
		    	}
			}

	    	$player->dataPacket($pk);
		}
	}

	public function sendData($player, ?array $data = null) : void{
		if(!is_array($player)){
			$player = [$player];
		}

		$pk = new SetActorDataPacket();
		$pk->entityRuntimeId = $this->getId();
		$pk->metadata = $data ?? $this->propertyManager->getAll();
		$pk->syncedProperties = new PropertySyncData([], []);

		foreach($player as $p){
		    if(isset($pk->metadata[self::DATA_VARIANT])){
		    	$palette = BlockPalette::getPalette($p->getProtocol());
		    	if(!is_null($palette)){
			    	$pk->metadata[self::DATA_VARIANT][1] = $palette::toStaticRuntimeId($this->getBlock(), $this->getDamage());
		    	}
			}

			$p->dataPacket(clone $pk);
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
