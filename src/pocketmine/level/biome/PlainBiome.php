<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\biome;

use pocketmine\block\BlockIds;
use pocketmine\block\Flower as FlowerBlock;
use pocketmine\block\Sapling;
use pocketmine\entity\passive\Horse;
use pocketmine\level\generator\populator\Flower;
use pocketmine\level\generator\populator\TallGrass;
use pocketmine\level\generator\populator\Tree;

class PlainBiome extends GrassyBiome{

	public function __construct(){
		parent::__construct();

		// Medieval Plains oak groves (open meadows alternated with natural multi-branch oak clusters)
		$trees = new Tree(Sapling::OAK);
		$trees->setBaseAmount(0);
		$trees->setRandomAmount(4);
		$this->addPopulator($trees);

		$tallGrass = new TallGrass();
		$tallGrass->setBaseAmount(12);

		$flower = new Flower();
		$flower->setBaseAmount(2);
		$flower->addType([BlockIds::DANDELION, 0]);
		$flower->addType([BlockIds::RED_FLOWER, FlowerBlock::TYPE_POPPY]);
		$flower->addType([BlockIds::RED_FLOWER, FlowerBlock::TYPE_AZURE_BLUET]);
		$flower->addType([BlockIds::RED_FLOWER, FlowerBlock::TYPE_RED_TULIP]);
		$flower->addType([BlockIds::RED_FLOWER, FlowerBlock::TYPE_ORANGE_TULIP]);
		$flower->addType([BlockIds::RED_FLOWER, FlowerBlock::TYPE_WHITE_TULIP]);
		$flower->addType([BlockIds::RED_FLOWER, FlowerBlock::TYPE_PINK_TULIP]);
		$flower->addType([BlockIds::RED_FLOWER, FlowerBlock::TYPE_OXEYE_DAISY]);

		$this->addPopulator($tallGrass);
		$this->addPopulator($flower);

		$this->setElevation(63, 68);

		$this->temperature = 0.8;
		$this->rainfall = 0.4;

		$this->spawnableCreatureList[] = new SpawnListEntry(Horse::class, 5, 2, 6);
	}

	public function getName() : string{
		return "Plains";
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
