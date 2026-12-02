<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\level\biome;

use pocketmine\block\Sapling;
use pocketmine\level\generator\populator\Flower;
use pocketmine\level\generator\populator\Tree;

class IcePlainsBiome extends SnowyBiome{

	public function __construct(){
		parent::__construct();

		$trees = new Tree(Sapling::SPRUCE);
		$trees->setBaseAmount(0);
		$trees->setRandomAmount(2);
		$this->addPopulator($trees);

		// Register empty Flower populator so Biome::register() does not inject plains flowers on snow
		$noFlowers = new Flower();
		$noFlowers->setBaseAmount(0);
		$noFlowers->setRandomAmount(0);
		$this->addPopulator($noFlowers);

		$this->setElevation(63, 74);

		$this->temperature = 0.05;
		$this->rainfall = 0.8;
	}

	public function getName() : string{
		return "Ice Plains";
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
