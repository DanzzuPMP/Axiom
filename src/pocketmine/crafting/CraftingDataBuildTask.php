<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\crafting;

use pocketmine\thread\NonThreadSafeValue;
use pocketmine\block\BlockFactory;
use pocketmine\item\ItemFactory;
use pocketmine\network\mcpe\multiversion\block\BlockPalette;
use pocketmine\network\mcpe\multiversion\block\palettes\Palette;
use pocketmine\network\mcpe\multiversion\inventory\ItemPalette;
use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\network\mcpe\protocol\CraftingDataPacket;
use pocketmine\network\mcpe\protocol\PacketPool;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\PotionTypeRecipe;
use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use function assert;
use function strlen;

class CraftingDataBuildTask extends AsyncTask{
    protected $shapelessRecipes;
    protected $shapedRecipes;
    protected $furnaceRecipes;
	protected $brewingRecipes;
    protected $protocol;
    protected $palette;
    protected $compressionLevel;

	public function __construct(array $shapelessRecipes, array $shapedRecipes, array $furnaceRecipes, array $brewingRecipes, int $protocol, ?Palette $palette, int $networkCompressionLevel){
	    $this->shapelessRecipes = new NonThreadSafeValue($shapelessRecipes);
	    $this->shapedRecipes = new NonThreadSafeValue($shapedRecipes);
	    $this->furnaceRecipes = new NonThreadSafeValue($furnaceRecipes);
		$this->brewingRecipes = new NonThreadSafeValue($brewingRecipes);
	    $this->protocol = $protocol;
	    $this->palette = new NonThreadSafeValue($palette);
		$this->compressionLevel = $networkCompressionLevel;
	}

	public function onRun() : void{
	    ItemPalette::init();
	    if(($palette = $this->palette->deserialize()) !== null){
	        BlockPalette::addPalette($palette, $this->protocol);
	    }
	    PacketPool::init();
	    ItemFactory::init();
		BlockFactory::init();

	    $pk = new CraftingDataPacket();
	    $pk->cleanRecipes = $this->protocol >= ProtocolInfo::PROTOCOL_2225 ? false : true;
	    if($this->protocol < ProtocolInfo::PROTOCOL_2225){
		    foreach($this->shapelessRecipes->deserialize() as $list){
			    foreach($list as $recipe){
				    $pk->addShapelessRecipe($recipe);
			    }
		    }
		    foreach($this->shapedRecipes->deserialize() as $list){
			    foreach($list as $recipe){
				    $pk->addShapedRecipe($recipe);
			    }
		    }
		    foreach($this->furnaceRecipes->deserialize() as $recipe){
			    $pk->addFurnaceRecipe($recipe);
		    }
			foreach($this->brewingRecipes->deserialize() as $recipe){
				$input = $recipe->getPotion();
				$ingredient = $recipe->getInput();
				$output = $recipe->getResult();
				$pk->potionTypeRecipes[] = new PotionTypeRecipe(
					$input->getId(),
					$input->getDamage(),
					$ingredient->getId(),
					$ingredient->getDamage(),
					$output->getId(),
					$output->getDamage()
				);
			}
	    }
        $pk->setProtocol($this->protocol);
	    $pk->encode();

	    $batch = new BatchPacket();
	    $batch->setProtocol($this->protocol);
	    $batch->addPacket($pk);
	    $batch->setCompressionLevel($this->compressionLevel);
	    $batch->encode();

		$this->setResult($batch->getBuffer());
	}

	public function onCompletion(Server $server){
	    $result = $this->getResult();

		$batch = new BatchPacket($result);
		assert(strlen($batch->buffer) > 0);
		$batch->setProtocol($this->protocol);
		$batch->isEncoded = true;

		$server->getCraftingManager()->buildCraftingDataCache($batch, $this->protocol);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
