<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\item;

use InvalidArgumentException;
use pocketmine\block\Block;
use pocketmine\block\BlockFactory;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use RuntimeException;
use SplFixedArray;
use TypeError;
use function constant;
use function defined;
use function explode;
use function get_class;
use function gettype;
use function is_numeric;
use function is_object;
use function is_string;
use function str_replace;
use function strtoupper;
use function trim;

class ItemFactory{

	private static $list = null;

	public static function init(){
		self::$list = new SplFixedArray(65536);

		self::registerItem(new Shovel(Item::IRON_SHOVEL, 0, "Iron Shovel", TieredTool::TIER_IRON));
		self::registerItem(new Pickaxe(Item::IRON_PICKAXE, 0, "Iron Pickaxe", TieredTool::TIER_IRON));
		self::registerItem(new Axe(Item::IRON_AXE, 0, "Iron Axe", TieredTool::TIER_IRON));
		self::registerItem(new FlintSteel());
		self::registerItem(new Apple());
		self::registerItem(new Bow());
		self::registerItem(new Arrow());
		self::registerItem(new Coal());
		self::registerItem(new Item(Item::DIAMOND, 0, "Diamond"));
		self::registerItem(new Item(Item::IRON_INGOT, 0, "Iron Ingot"));
		self::registerItem(new Item(Item::GOLD_INGOT, 0, "Gold Ingot"));
		self::registerItem(new Sword(Item::IRON_SWORD, 0, "Iron Sword", TieredTool::TIER_IRON));
		self::registerItem(new Sword(Item::WOODEN_SWORD, 0, "Wooden Sword", TieredTool::TIER_WOODEN));
		self::registerItem(new Shovel(Item::WOODEN_SHOVEL, 0, "Wooden Shovel", TieredTool::TIER_WOODEN));
		self::registerItem(new Pickaxe(Item::WOODEN_PICKAXE, 0, "Wooden Pickaxe", TieredTool::TIER_WOODEN));
		self::registerItem(new Axe(Item::WOODEN_AXE, 0, "Wooden Axe", TieredTool::TIER_WOODEN));
		self::registerItem(new Sword(Item::STONE_SWORD, 0, "Stone Sword", TieredTool::TIER_STONE));
		self::registerItem(new Shovel(Item::STONE_SHOVEL, 0, "Stone Shovel", TieredTool::TIER_STONE));
		self::registerItem(new Pickaxe(Item::STONE_PICKAXE, 0, "Stone Pickaxe", TieredTool::TIER_STONE));
		self::registerItem(new Axe(Item::STONE_AXE, 0, "Stone Axe", TieredTool::TIER_STONE));
		self::registerItem(new Sword(Item::DIAMOND_SWORD, 0, "Diamond Sword", TieredTool::TIER_DIAMOND));
        self::registerItem(new NetheriteSword(), true);
        self::registerItem(new NetheritePickaxe(), true);
        self::registerItem(new NetheriteAxe(), true);
        self::registerItem(new NetheriteShovel(), true);
        self::registerItem(new NetheriteIngot(), true);
        self::registerItem(new NetheriteHoe(), true);
        self::registerItem(new NetheriteHelmet());
        self::registerItem(new NetheriteChestplate());
        self::registerItem(new NetheriteLeggings());
        self::registerItem(new NetheriteBoots());
        self::registerItem(new Item(Item::NETHERITE_SCRAP, 0, "Netherite Scrap"));
		self::registerItem(new Shovel(Item::DIAMOND_SHOVEL, 0, "Diamond Shovel", TieredTool::TIER_DIAMOND));
		self::registerItem(new Pickaxe(Item::DIAMOND_PICKAXE, 0, "Diamond Pickaxe", TieredTool::TIER_DIAMOND));
		self::registerItem(new Axe(Item::DIAMOND_AXE, 0, "Diamond Axe", TieredTool::TIER_DIAMOND));
		self::registerItem(new Stick());
		self::registerItem(new Bowl());
		self::registerItem(new MushroomStew());
		self::registerItem(new Sword(Item::GOLDEN_SWORD, 0, "Gold Sword", TieredTool::TIER_GOLD));
		self::registerItem(new Shovel(Item::GOLDEN_SHOVEL, 0, "Gold Shovel", TieredTool::TIER_GOLD));
		self::registerItem(new Pickaxe(Item::GOLDEN_PICKAXE, 0, "Gold Pickaxe", TieredTool::TIER_GOLD));
		self::registerItem(new Axe(Item::GOLDEN_AXE, 0, "Gold Axe", TieredTool::TIER_GOLD));
		self::registerItem(new StringItem());
		self::registerItem(new Item(Item::FEATHER, 0, "Feather"));
		self::registerItem(new Item(Item::GUNPOWDER, 0, "Gunpowder"));
		self::registerItem(new Hoe(Item::WOODEN_HOE, 0, "Wooden Hoe", TieredTool::TIER_WOODEN));
		self::registerItem(new Hoe(Item::STONE_HOE, 0, "Stone Hoe", TieredTool::TIER_STONE));
		self::registerItem(new Hoe(Item::IRON_HOE, 0, "Iron Hoe", TieredTool::TIER_IRON));
		self::registerItem(new Hoe(Item::DIAMOND_HOE, 0, "Diamond Hoe", TieredTool::TIER_DIAMOND));
		self::registerItem(new Hoe(Item::GOLDEN_HOE, 0, "Golden Hoe", TieredTool::TIER_GOLD));
		self::registerItem(new WheatSeeds());
		self::registerItem(new Item(Item::WHEAT, 0, "Wheat"));
		self::registerItem(new Bread());
		self::registerItem(new LeatherCap());
		self::registerItem(new LeatherTunic());
		self::registerItem(new LeatherPants());
		self::registerItem(new LeatherBoots());
		self::registerItem(new ChainHelmet());
		self::registerItem(new ChainChestplate());
		self::registerItem(new ChainLeggings());
		self::registerItem(new ChainBoots());
		self::registerItem(new IronHelmet());
		self::registerItem(new IronChestplate());
		self::registerItem(new IronLeggings());
		self::registerItem(new IronBoots());
		self::registerItem(new DiamondHelmet());
		self::registerItem(new DiamondChestplate());
		self::registerItem(new DiamondLeggings());
		self::registerItem(new DiamondBoots());
		self::registerItem(new GoldHelmet());
		self::registerItem(new GoldChestplate());
		self::registerItem(new GoldLeggings());
		self::registerItem(new GoldBoots());
		self::registerItem(new Item(Item::FLINT, 0, "Flint"));
		self::registerItem(new RawPorkchop());
		self::registerItem(new CookedPorkchop());
		self::registerItem(new PaintingItem());
		self::registerItem(new GoldenApple());
		self::registerItem(new Sign());
		self::registerItem(new ItemBlock(Block::OAK_DOOR_BLOCK, 0, Item::OAK_DOOR));
		self::registerItem(new Bucket());

		self::registerItem(new Minecart());
		self::registerItem(new Saddle());
		self::registerItem(new ItemBlock(Block::IRON_DOOR_BLOCK, 0, Item::IRON_DOOR));
		self::registerItem(new Redstone());
		self::registerItem(new Snowball());
		self::registerItem(new Boat());
		self::registerItem(new Item(Item::LEATHER, 0, "Leather"));
		
		self::registerItem(new Item(Item::BRICK, 0, "Brick"));
		self::registerItem(new Item(Item::CLAY_BALL, 0, "Clay"));
		self::registerItem(new ItemBlock(Block::SUGARCANE_BLOCK, 0, Item::SUGARCANE));
		self::registerItem(new Item(Item::PAPER, 0, "Paper"));
		self::registerItem(new Book());
		self::registerItem(new Item(Item::SLIME_BALL, 0, "Slimeball"));
		

		self::registerItem(new Egg());
		self::registerItem(new Compass());
		self::registerItem(new FishingRod());
		self::registerItem(new Clock());
		self::registerItem(new Item(Item::GLOWSTONE_DUST, 0, "Glowstone Dust"));
		self::registerItem(new RawFish());
		self::registerItem(new CookedFish());
		self::registerItem(new Dye());
		self::registerItem(new Item(Item::BONE, 0, "Bone"));
		self::registerItem(new Item(Item::SUGAR, 0, "Sugar"));
		self::registerItem(new Cake());
		self::registerItem(new Bed());
		self::registerItem(new ItemBlock(Block::REPEATER_BLOCK, 0, Item::REPEATER));
		self::registerItem(new Cookie());
		self::registerItem(new Map());
		self::registerItem(new Shears());
		self::registerItem(new Melon());
		self::registerItem(new PumpkinSeeds());
		self::registerItem(new MelonSeeds());
		self::registerItem(new RawBeef());
		self::registerItem(new Steak());
		self::registerItem(new RawChicken());
		self::registerItem(new CookedChicken());
		self::registerItem(new RottenFlesh());
		self::registerItem(new EnderPearl());
		self::registerItem(new BlazeRod());
		self::registerItem(new Item(Item::GHAST_TEAR, 0, "Ghast Tear"));
		self::registerItem(new Item(Item::GOLD_NUGGET, 0, "Gold Nugget"));
		self::registerItem(new ItemBlock(Block::NETHER_WART_PLANT, 0, Item::NETHER_WART));
		self::registerItem(new Potion());
		self::registerItem(new GlassBottle());
		self::registerItem(new SpiderEye());
		self::registerItem(new Item(Item::FERMENTED_SPIDER_EYE, 0, "Fermented Spider Eye"));
		self::registerItem(new Item(Item::BLAZE_POWDER, 0, "Blaze Powder"));
		self::registerItem(new Item(Item::MAGMA_CREAM, 0, "Magma Cream"));
		self::registerItem(new ItemBlock(Block::BREWING_STAND_BLOCK, 0, Item::BREWING_STAND));
		self::registerItem(new ItemBlock(Block::CAULDRON_BLOCK, 0, Item::CAULDRON));
		
		self::registerItem(new Item(Item::GLISTERING_MELON, 0, "Glistering Melon"));
		self::registerItem(new SpawnEgg());
		self::registerItem(new ExperienceBottle());
		
		self::registerItem(new WritableBook());
		self::registerItem(new WrittenBook());
		self::registerItem(new Item(Item::EMERALD, 0, "Emerald"));
		self::registerItem(new ItemBlock(Block::ITEM_FRAME_BLOCK, 0, Item::ITEM_FRAME));
		self::registerItem(new ItemBlock(Block::FLOWER_POT_BLOCK, 0, Item::FLOWER_POT));
		self::registerItem(new Carrot());
		self::registerItem(new Potato());
		self::registerItem(new BakedPotato());
		self::registerItem(new PoisonousPotato());
		self::registerItem(new EmptyMap());
		self::registerItem(new GoldenCarrot());
		self::registerItem(new ItemBlock(Block::SKULL_BLOCK, 0, Item::SKULL));
		
		self::registerItem(new Item(Item::NETHER_STAR, 0, "Nether Star"));
		self::registerItem(new PumpkinPie());
		self::registerItem(new Fireworks());
		
		self::registerItem(new EnchantedBook());
		self::registerItem(new ItemBlock(Block::COMPARATOR_BLOCK, 0, Item::COMPARATOR));
		self::registerItem(new Item(Item::NETHER_BRICK, 0, "Nether Brick"));
		self::registerItem(new Item(Item::NETHER_QUARTZ, 0, "Nether Quartz"));
		
		
		self::registerItem(new Item(Item::PRISMARINE_SHARD, 0, "Prismarine Shard"));
		self::registerItem(new ItemBlock(Block::HOPPER_BLOCK, 0, Item::HOPPER));
		self::registerItem(new RawRabbit());
		self::registerItem(new CookedRabbit());
		self::registerItem(new RabbitStew());
		self::registerItem(new Item(Item::RABBIT_FOOT, 0, "Rabbit's Foot"));
		self::registerItem(new Item(Item::RABBIT_HIDE, 0, "Rabbit Hide"));
		
		
		
		
		self::registerItem(new Item(Item::LEAD, 0, "Lead"));
		
		self::registerItem(new Item(Item::PRISMARINE_CRYSTALS, 0, "Prismarine Crystals"));
		self::registerItem(new RawMutton());
		self::registerItem(new CookedMutton());
		
		self::registerItem(new EndCrystal());
		self::registerItem(new ItemBlock(Block::SPRUCE_DOOR_BLOCK, 0, Item::SPRUCE_DOOR));
		self::registerItem(new ItemBlock(Block::BIRCH_DOOR_BLOCK, 0, Item::BIRCH_DOOR));
		self::registerItem(new ItemBlock(Block::JUNGLE_DOOR_BLOCK, 0, Item::JUNGLE_DOOR));
		self::registerItem(new ItemBlock(Block::ACACIA_DOOR_BLOCK, 0, Item::ACACIA_DOOR));
		self::registerItem(new ItemBlock(Block::DARK_OAK_DOOR_BLOCK, 0, Item::DARK_OAK_DOOR));
		self::registerItem(new ChorusFruit());
		self::registerItem(new Item(Item::CHORUS_FRUIT_POPPED, 0, "Popped Chorus Fruit"));

		self::registerItem(new Item(Item::DRAGON_BREATH, 0, "Dragon's Breath"));
		self::registerItem(new SplashPotion());

		
		
		
		self::registerItem(new Elytra());
		self::registerItem(new Item(Item::SHULKER_SHELL, 0, "Shulker Shell"));
		self::registerItem(new Banner());
		
		
		
		self::registerItem(new Totem());
		self::registerItem(new Item(Item::BLEACH, 0, "Bleach")); 
		self::registerItem(new Item(Item::IRON_NUGGET, 0, "Iron Nugget"));
		

		

		self::registerItem(new Beetroot());
		self::registerItem(new BeetrootSeeds());
		self::registerItem(new BeetrootSoup());
		self::registerItem(new RawSalmon());
		self::registerItem(new Clownfish());
		self::registerItem(new Pufferfish());
		self::registerItem(new CookedSalmon());
		self::registerItem(new DriedKelp());
		self::registerItem(new Item(Item::NAUTILUS_SHELL, 0, "Nautilus Shell"));
		self::registerItem(new GoldenAppleEnchanted());
		self::registerItem(new Item(Item::HEART_OF_THE_SEA, 0, "Heart of the Sea"));
		self::registerItem(new Item(Item::TURTLE_SHELL_PIECE, 0, "Scute"));
		self::registerItem(new Chain());
		

		
		
		
		
		
		
		
		
		
		
		
		
		
	}

	public static function registerItem(Item $item, bool $override = false){
		$id = $item->getId();
		if(!$override and self::isRegistered($id)){
			throw new RuntimeException("Trying to overwrite an already registered item");
		}

		self::$list[self::getListOffset($id)] = clone $item;
	}

	public static function get(int $id, int $meta = 0, int $count = 1, $tags = null) : Item{
		if(!is_string($tags) and !($tags instanceof CompoundTag) and $tags !== null){
			throw new TypeError("`tags` argument must be a string or CompoundTag instance, " . (is_object($tags) ? "instance of " . get_class($tags) : gettype($tags)) . " given");
		}

		if(isset(self::$list[self::getListOffset($id)])){
			$listed = self::$list[self::getListOffset($id)];
			$item = clone $listed;
			if($item instanceof Durable){
				if($meta < 0){
					$item->setDamage(0);
				}elseif($meta > $item->getMaxDurability()){
					$item->setDamage($item->getMaxDurability());
				}else{
					$item->setDamage($meta);
				}
			}else{
			    $item->setDamage($meta);
			}
		}elseif($id < 256){ 
			
			$item = new ItemBlock($id, $meta === -1 ? -1 : $meta & 0xf);
		}else{
			$item = new Item($id, $meta);
		}

		$item->setCount($count);
		$item->setCompoundTag($tags);
		return $item;
	}

	public static function fromString(string $str, bool $multiple = false){
		if($multiple){
			$blocks = [];
			foreach(explode(",", $str) as $b){
				$blocks[] = self::fromString($b, false);
			}

			return $blocks;
		}else{
			$b = explode(":", str_replace([" ", "minecraft:"], ["_", ""], trim($str)));
			if(!isset($b[1])){
				$meta = 0;
			}elseif(is_numeric($b[1])){
				$meta = (int) $b[1];
			}else{
				throw new InvalidArgumentException("Unable to parse \"" . $b[1] . "\" from \"" . $str . "\" as a valid meta value");
			}

			if(is_numeric($b[0])){
				$item = self::get((int) $b[0], $meta);
			}elseif(defined(ItemIds::class . "::" . strtoupper($b[0]))){
				$item = self::get(constant(ItemIds::class . "::" . strtoupper($b[0])), $meta);
			}else{
				throw new InvalidArgumentException("Unable to resolve \"" . $str . "\" to a valid item");
			}

			return $item;
		}
	}

	public static function isAllowedIn015(int $id, int $meta = 0, ?CompoundTag $tags = null) : bool{
		if($id <= 0){
			return false;
		}

		if(!self::hasAllowed015Enchantments($tags)){
			return false;
		}

		// Blocks added after 0.15.10 (0.16+, 1.0+, 1.2+)
		if($id < 256){
			
			
			if(
				$id === 122 || $id === 130 || $id === 137 || $id === 138 ||
				$id === 160 || $id === 166 || $id === 168 || $id === 169 ||
				($id >= 199 && $id <= 242) || $id >= 250
			){
				return false;
			}
			// Sponge: 0.15.10 only had Dry Sponge (0); Wet Sponge (1) was added in 0.16.0
			if($id === 19 && $meta !== 0){
				return false;
			}
			
			if($id === 139 && ($meta < 0 || $meta > 1)){
				return false;
			}
			
			if($id === 182 && $meta !== 0 && $meta !== 8){
				return false;
			}
			return true;
		}

		
		static $disallowedPost015 = [
			368 => true, 
			386 => true, 
			387 => true, 
			399 => true, 
			401 => true, 
			402 => true, 
			409 => true, 
			416 => true, 
			422 => true, 
			425 => true, 
			426 => true, 
			432 => true, 
			433 => true, 
			434 => true, 
			435 => true,
			436 => true,
			437 => true, 
			456 => true, 
		];
		if(isset($disallowedPost015[$id])){
			return false;
		}

		
		if($id === 325 && $meta !== 0 && $meta !== 1 && $meta !== 8 && $meta !== 10){
			
			return false;
		}
		if($id === 333 && ($meta < 0 || $meta > 5)){
			
			return false;
		}
		if($id === 351 && ($meta < 0 || $meta > 15)){
			
			return false;
		}
		if($id === 355 && $meta !== 0 && $meta !== 14){
			
			return false;
		}
		if($id === 383){
			// Spawn Egg: restrict strictly to 0.15.10 mob IDs (no Wither Skeleton 48, Guardian, Shulker, etc.)
			static $allowed015Eggs = [
				10 => true, 11 => true, 12 => true, 13 => true, 14 => true, 15 => true,
				16 => true, 17 => true, 18 => true, 19 => true, 22 => true, 23 => true,
				24 => true, 25 => true, 26 => true, 27 => true, 32 => true, 33 => true,
				34 => true, 35 => true, 36 => true, 37 => true, 38 => true, 39 => true,
				40 => true, 41 => true, 42 => true, 43 => true, 44 => true, 45 => true,
				46 => true, 47 => true,
			];
			return isset($allowed015Eggs[$meta]);
		}
		if($id === 395 && $meta !== 0){
			return false;
		}
		if($id === 397 && ($meta < 0 || $meta > 4)){
			
			return false;
		}
		if(($id === 373 || $id === 438) && ($meta < 0 || $meta > 35)){
			// Potions / Splash Potions: 0.15.10 stops at Strong Weakness (35); Decay/Wither (36) is 0.16+
			return false;
		}
		if($id === 262 && $meta !== 0 && ($meta < 6 || $meta > 35)){
			
			return false;
		}

		if($id >= 256 && $id <= 425){
			return true;
		}

		if($id >= 427 && $id <= 431){
			return true;
		}

		if($id === 438){
			return true;
		}

		if($id >= 457 && $id <= 459){
			return true;
		}

		return false;
	}

	private static function hasAllowed015Enchantments(?CompoundTag $tags) : bool{
		if($tags === null || !$tags->hasTag("ench", ListTag::class)){
			return true;
		}
		foreach($tags->getListTag("ench") as $enchTag){
			$eid = $enchTag->getShort("id", -1);
			if($eid < 0 || $eid > 24){
				// Enchantments > 24 (Frost Walker, Mending, Curses, Trident, Crossbow, Soul Speed, Swift Sneak, Mace) are post-0.15
				return false;
			}
		}
		return true;
	}

	public static function isAllowedItemIn015(Item $item) : bool{
		if($item->isNull()){
			return true;
		}
		return self::isAllowedIn015(
			$item->getId(),
			$item->getDamage(),
			$item->hasCompoundTag() ? $item->getNamedTag() : null
		);
	}

	public static function sanitizeItemFor015(Item $item) : Item{
		return self::isAllowedItemIn015($item) ? $item : self::get(Item::AIR, 0, 0);
	}

	public static function isRegistered(int $id) : bool{
		if($id < 256){
			return BlockFactory::isRegistered($id);
		}
		return isset(self::$list[self::getListOffset($id)]);
	}

	private static function getListOffset(int $id) : int{
		if($id < -0x8000 or $id > 0x7fff){
			throw new InvalidArgumentException("ID must be in range " . -0x8000 . " - " . 0x7fff);
		}
		return $id & 0xffff;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
