<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine;

use BadMethodCallException;
use InvalidArgumentException;
use InvalidStateException;
use pocketmine\block\Anvil;
use pocketmine\block\Bed;
use pocketmine\block\Block;
use pocketmine\block\BlockFactory;
use pocketmine\block\UnknownBlock;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\entity\Effect;
use pocketmine\entity\EffectInstance;
use pocketmine\entity\Entity;
use pocketmine\entity\EntityIds;
use pocketmine\entity\Human;
use pocketmine\entity\Living;
use pocketmine\entity\object\ItemEntity;
use pocketmine\entity\passive\AbstractHorse;
use pocketmine\entity\passive\Cow;
use pocketmine\entity\passive\Sheep;
use pocketmine\entity\hostile\Creeper;
use pocketmine\entity\projectile\Arrow;
use pocketmine\entity\projectile\FishingHook;
use pocketmine\entity\Skin;
use pocketmine\entity\vehicle\Boat;
use pocketmine\event\block\ItemFrameDropItemEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\inventory\InventoryCloseEvent;
use pocketmine\event\player\cheat\PlayerIllegalMoveEvent;
use pocketmine\event\player\PlayerAchievementAwardedEvent;
use pocketmine\event\player\PlayerAnimationEvent;
use pocketmine\event\player\PlayerBedEnterEvent;
use pocketmine\event\player\PlayerBedLeaveEvent;
use pocketmine\event\player\PlayerBlockPickEvent;
use pocketmine\event\player\PlayerChangeSkinEvent;
use pocketmine\event\player\PlayerChatEvent;
use pocketmine\event\player\PlayerCommandPreprocessEvent;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\event\player\PlayerEditBookEvent;
use pocketmine\event\player\PlayerExhaustEvent;
use pocketmine\event\player\PlayerGameModeChangeEvent;
use pocketmine\event\player\PlayerInteractEntityEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemConsumeEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerJumpEvent;
use pocketmine\event\player\PlayerKickEvent;
use pocketmine\event\player\PlayerLoginEvent;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\event\player\PlayerMissSwingEvent;
use pocketmine\event\player\PlayerPreLoginEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerRespawnEvent;
use pocketmine\event\player\PlayerToggleFlightEvent;
use pocketmine\event\player\PlayerToggleGlideEvent;
use pocketmine\event\player\PlayerToggleSneakEvent;
use pocketmine\event\player\PlayerToggleSprintEvent;
use pocketmine\event\player\PlayerToggleSwimEvent;
use pocketmine\event\player\PlayerTransferEvent;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\form\Form;
use pocketmine\form\FormValidationException;
use pocketmine\inventory\BaseInventory;
use pocketmine\inventory\ContainerInventory;
use pocketmine\inventory\CraftingGrid;
use pocketmine\inventory\Inventory;
use pocketmine\inventory\InventoryHolder;
use pocketmine\inventory\PETransaction\DropItemTransaction;
use pocketmine\inventory\PETransaction\Transaction;
use pocketmine\inventory\PETransaction\TransactionQueue;
use pocketmine\inventory\PlayerCursorInventory;
use pocketmine\inventory\AnvilInventory;
use pocketmine\inventory\EnchantInventory;
use pocketmine\inventory\transaction\action\InventoryAction;
use pocketmine\inventory\transaction\action\SlotChangeAction;
use pocketmine\inventory\transaction\CraftingTransaction;
use pocketmine\inventory\transaction\InventoryTransaction;
use pocketmine\inventory\transaction\TransactionValidationException;
use pocketmine\item\Consumable;
use pocketmine\item\Durable;
use pocketmine\item\Elytra;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\MeleeWeaponEnchantment;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\item\WritableBook;
use pocketmine\item\WrittenBook;
use pocketmine\lang\TextContainer;
use pocketmine\lang\TranslationContainer;
use pocketmine\level\ChunkLoader;
use pocketmine\level\format\Chunk;
use pocketmine\level\Level;
use pocketmine\level\Location;
use pocketmine\level\particle\DustParticle;
use pocketmine\level\particle\PortalParticle;
use pocketmine\level\Position;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\metadata\MetadataValue;
use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\nbt\LittleEndianNBTStream;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\network\mcpe\encryption\EncryptionContext;
use pocketmine\network\mcpe\encryption\PrepareEncryptionTask;
use pocketmine\network\mcpe\multiversion\biomes\BiomeDefinitionPalette;
use pocketmine\network\mcpe\multiversion\block\BlockPalette;
use pocketmine\network\mcpe\multiversion\inventory\ItemPalette;
use pocketmine\network\mcpe\multiversion\ProtocolConvertor;
use pocketmine\network\mcpe\PacketRateLimiter;
use pocketmine\network\mcpe\PlayerNetworkSessionAdapter;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\AddActorPacket;
use pocketmine\network\mcpe\protocol\AddPlayerPacket;
use pocketmine\network\mcpe\protocol\AdventureSettingsPacket;
use pocketmine\network\mcpe\protocol\AnimatePacket;
use pocketmine\network\mcpe\protocol\AnvilDamagePacket;
use pocketmine\network\mcpe\protocol\AvailableActorIdentifiersPacket;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\network\mcpe\protocol\BlockActorDataPacket;
use pocketmine\network\mcpe\protocol\BlockPickRequestPacket;
use pocketmine\network\mcpe\protocol\BookEditPacket;
use pocketmine\network\mcpe\protocol\BossEventPacket;
use pocketmine\network\mcpe\protocol\ChangeDimensionPacket;
use pocketmine\network\mcpe\protocol\ChunkRadiusUpdatedPacket;
use pocketmine\network\mcpe\protocol\CommandStepPacket;
use pocketmine\network\mcpe\protocol\ContainerClosePacket;
use pocketmine\network\mcpe\protocol\ContainerOpenPacket;
use pocketmine\network\mcpe\protocol\ContainerSetSlotPacket;
use pocketmine\network\mcpe\protocol\CraftingEventPacket;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\mcpe\protocol\DisconnectPacket;
use pocketmine\network\mcpe\protocol\DropItemPacket;
use pocketmine\network\mcpe\protocol\EmotePacket;
use pocketmine\network\mcpe\protocol\InteractPacket;
use pocketmine\network\mcpe\protocol\InventoryTransactionPacket;
use pocketmine\network\mcpe\protocol\ItemFrameDropItemPacket;
use pocketmine\network\mcpe\protocol\ItemRegistryPacket;
use pocketmine\network\mcpe\protocol\JigsawStructureDataPacket;
use pocketmine\network\mcpe\protocol\LevelEventPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\LoginPacket;
use pocketmine\network\mcpe\protocol\MobEffectPacket;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\ModalFormRequestPacket;
use pocketmine\network\mcpe\protocol\MoveActorAbsolutePacket;
use pocketmine\network\mcpe\protocol\MovePlayerPacket;
use pocketmine\network\mcpe\protocol\NetworkChunkPublisherUpdatePacket;
use pocketmine\network\mcpe\protocol\NetworkSettingsPacket;
use pocketmine\network\mcpe\protocol\OldBatchPacket;
use pocketmine\network\mcpe\protocol\OpenSignPacket;
use pocketmine\network\mcpe\protocol\PacketPool;
use pocketmine\network\mcpe\protocol\PlayerActionPacket;
use pocketmine\network\mcpe\protocol\PlayerAuthInputPacket;
use pocketmine\network\mcpe\protocol\PlayerListPacket;
use pocketmine\network\mcpe\protocol\PlayStatusPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\RemoveActorPacket;
use pocketmine\network\mcpe\protocol\RequestAbilityPacket;
use pocketmine\network\mcpe\protocol\RequestNetworkSettingsPacket;
use pocketmine\network\mcpe\protocol\ResourcePackChunkDataPacket;
use pocketmine\network\mcpe\protocol\ResourcePackChunkRequestPacket;
use pocketmine\network\mcpe\protocol\ResourcePackClientResponsePacket;
use pocketmine\network\mcpe\protocol\ResourcePackDataInfoPacket;
use pocketmine\network\mcpe\protocol\ResourcePacksInfoPacket;
use pocketmine\network\mcpe\protocol\ResourcePackStackPacket;
use pocketmine\network\mcpe\protocol\RespawnPacket;
use pocketmine\network\mcpe\protocol\ServerToClientHandshakePacket;
use pocketmine\network\mcpe\protocol\SetActorDataPacket;
use pocketmine\network\mcpe\protocol\SetActorMotionPacket;
use pocketmine\network\mcpe\protocol\SetActorLinkPacket;
use pocketmine\network\mcpe\protocol\SetPlayerGameTypePacket;
use pocketmine\network\mcpe\protocol\SetSpawnPositionPacket;
use pocketmine\network\mcpe\protocol\SetTitlePacket;
use pocketmine\network\mcpe\protocol\StartGamePacket;
use pocketmine\network\mcpe\protocol\TextPacket;
use pocketmine\network\mcpe\protocol\TransferPacket;
use pocketmine\network\mcpe\protocol\VoxelShapesPacket;
use pocketmine\network\mcpe\protocol\types\AbilitiesData;
use pocketmine\network\mcpe\protocol\types\AbilitiesLayer;
use pocketmine\network\mcpe\protocol\types\CommandData;
use pocketmine\network\mcpe\protocol\types\entity\PropertySyncData;
use pocketmine\network\mcpe\protocol\types\CommandEnum;
use pocketmine\network\mcpe\protocol\types\CommandOverload;
use pocketmine\network\mcpe\protocol\types\CommandParameter;
use pocketmine\network\mcpe\protocol\types\CompressionAlgorithm;
use pocketmine\network\mcpe\protocol\types\ContainerIds;
use pocketmine\network\mcpe\protocol\types\EntityLink;
use pocketmine\network\mcpe\protocol\types\Experiments;
use pocketmine\network\mcpe\protocol\types\GameMode;
use pocketmine\network\mcpe\protocol\types\NetworkPermissions;
use pocketmine\network\mcpe\protocol\types\PlayerListEntry;
use pocketmine\network\mcpe\protocol\types\NetworkInventoryAction;
use pocketmine\network\mcpe\protocol\types\inventory\MismatchTransactionData;
use pocketmine\network\mcpe\protocol\types\inventory\NormalTransactionData;
use pocketmine\network\mcpe\protocol\types\inventory\ReleaseItemTransactionData;
use pocketmine\network\mcpe\protocol\types\inventory\UseItemOnEntityTransactionData;
use pocketmine\network\mcpe\protocol\types\inventory\UseItemTransactionData;
use pocketmine\network\mcpe\protocol\types\PersonaPieceTintColor;
use pocketmine\network\mcpe\protocol\types\PersonaSkinPiece;
use pocketmine\network\mcpe\protocol\types\PlayerMovementSettings;
use pocketmine\network\mcpe\protocol\types\PlayerAuthInputFlags;
use pocketmine\network\mcpe\protocol\types\ServerAuthMovementMode;
use pocketmine\network\mcpe\protocol\types\PlayerBlockActionStopBreak;
use pocketmine\network\mcpe\protocol\types\PlayerBlockActionWithBlockInfo;
use pocketmine\network\mcpe\protocol\types\PlayerPermissions;
use pocketmine\network\mcpe\protocol\types\SerializedSkin;
use pocketmine\network\mcpe\protocol\types\SkinAnimation;
use pocketmine\network\mcpe\protocol\types\SkinImage;
use pocketmine\network\mcpe\protocol\types\SpawnSettings;
use pocketmine\network\mcpe\protocol\types\WindowTypes;
use pocketmine\network\mcpe\protocol\UpdateAbilitiesPacket;
use pocketmine\network\mcpe\protocol\UpdateAdventureSettingsPacket;
use pocketmine\network\mcpe\protocol\UpdateAttributesPacket;
use pocketmine\network\mcpe\protocol\UpdateBlockPacket;
use pocketmine\network\mcpe\protocol\UseItemPacket;
use pocketmine\network\mcpe\VerifyLoginTask;
use pocketmine\network\SourceInterface;
use pocketmine\permission\PermissibleBase;
use pocketmine\permission\PermissionAttachment;
use pocketmine\permission\PermissionAttachmentInfo;
use pocketmine\permission\PermissionManager;
use pocketmine\plugin\Plugin;
use pocketmine\resourcepacks\ResourcePack;
use pocketmine\tile\ItemFrame;
use pocketmine\tile\Sign as TileSign;
use pocketmine\tile\Spawnable;
use pocketmine\tile\Tile;
use pocketmine\timings\Timings;
use pocketmine\utils\Color;
use pocketmine\utils\TextFormat;
use pocketmine\utils\UUID;
use SplFixedArray;
use UnexpectedValueException;
use function abs;
use function array_merge;
use function assert;
use function base64_decode;
use function ceil;
use function count;
use function explode;
use function floor;
use function fmod;
use function get_class;
use function gettype;
use function implode;
use function in_array;
use function is_bool;
use function is_countable;
use function stripos;
use function is_int;
use function is_object;
use function is_string;
use function json_encode;
use function json_last_error_msg;
use function lcg_value;
use function max;
use function mb_strlen;
use function microtime;
use function min;
use function preg_match;
use function round;
use function spl_object_hash;
use function sprintf;
use function sqrt;
use function strlen;
use function strpos;
use function strtolower;
use function str_replace;
use function substr;
use function trim;
use function ucfirst;
use const M_PI;
use const M_SQRT3;
use const PHP_INT_MAX;

class Player extends Human implements CommandSender, ChunkLoader, IPlayer{

	public const SURVIVAL = 0;
	public const CREATIVE = 1;
	public const ADVENTURE = 2;
	public const SPECTATOR = 3;
	public const VIEW = Player::SPECTATOR;

	private const MOVES_PER_TICK = 2;
	private const MOVE_BACKLOG_SIZE = 100 * self::MOVES_PER_TICK; 

	
	
	
	private const RESERVED_WINDOW_ID_RANGE_START = ContainerIds::LAST - 10;
	private const RESERVED_WINDOW_ID_RANGE_END = ContainerIds::LAST;
	public const HARDCODED_CRAFTING_GRID_WINDOW_ID = self::RESERVED_WINDOW_ID_RANGE_START + 1;
	public const HARDCODED_INVENTORY_WINDOW_ID = self::RESERVED_WINDOW_ID_RANGE_START + 2;

	public const BEACON_WINDOW_ID = 4;

	private const MAX_CHAT_CHAR_LENGTH = 512;
	private const MAX_CHAT_BYTE_LENGTH = self::MAX_CHAT_CHAR_LENGTH * 4;

	private const INCOMING_PACKET_BATCH_PER_TICK = 20; 
	private const INCOMING_PACKET_BATCH_BUFFER_TICKS = 100; 

	private const INCOMING_GAME_PACKETS_PER_TICK = 40;
	private const INCOMING_GAME_PACKETS_BUFFER_TICKS = 100;

    private const MAX_INPUT_JSON = 15;

	private const DEFAULT_FX_INTERVAL_TICKS = 5;

	public static function isValidRawUserName(?string $name) : bool{
		if($name === null){
			return false;
		}

		$lname = strtolower($name);
		$len = strlen($name);
		return $lname !== "rcon" and $lname !== "console" and $len >= 1 and $len <= 16 and preg_match("/[^A-Za-z0-9_ ]/", $name) === 0 and trim($lname) !== "" and trim($lname) === $lname;
	}

	public static function isValidUserName(?string $name) : bool{
		if(self::isValidRawUserName($name)){
			return true;
		}
		if($name === null || strlen($name) > 16){
			return false;
		}
		$prefix = ".";
		try{
			$prefix = Server::getInstance()->getJavaUsernamePrefix();
		}catch(\Throwable $e){
		}
		if($prefix !== "" && substr($name, 0, strlen($prefix)) === $prefix){
			$rest = substr($name, strlen($prefix));
			return $rest !== "" && self::isValidRawUserName($rest);
		}
		return false;
	}

	protected $interface;

	protected $sessionAdapter;

    protected $enableCompression = true;

	protected $cipher = null;

	protected $ip;
	protected $port;
    protected $raknetProtocol;

	private $needACK = [];

	private $batchedPackets = [];

	protected $lastPingMeasure = 1;

	public $creationTime = 0;

	public $loggedIn = false;

	private $resourcePacksDone = false;

	private $haveAllPacks = false;

	private bool $javaClient = false;
	private string $rawUsername = "";

	private string $lastJavaDeathMessage = "You died";
	private ?int $axiomBossEid = null;

	public $spawned = false;

	protected $xboxAuthenticated = false;

	protected $username = "";
	protected $iusername = "";
	protected $displayName = "";
	protected $originalProtocol = ProtocolInfo::CURRENT_PROTOCOL;
	protected $protocol = ProtocolInfo::CURRENT_PROTOCOL;
	protected $chunkProtocol = ProtocolInfo::CURRENT_PROTOCOL;
	protected $craftingProtocol = ProtocolInfo::CURRENT_PROTOCOL;
	protected $vanillaVersion = "";
	protected $randomClientId;
	protected $xuid = "";

	protected $windowCnt = 2;
	protected $windows = [];
	protected $windowIndex = [];
	protected $permanentWindows = [];
	protected $cursorInventory;
	protected $craftingGrid = null;
	protected $craftingTransaction = null;

	public $openHardcodedWindows = [];

	protected $messageCounter = 2;
	protected $removeFormat = true;

	protected $achievements = [];
	protected $playedBefore;
	protected $gamemode;

	private $loaderId = 0;
	public $usedChunks = [];
	protected $loadQueue = [];
	/** @var array<int, bool> */
	private array $javaPendingChunks = [];
	protected $nextChunkOrderRun = 5;

	protected $viewDistance = -1;
	protected $spawnThreshold;
	protected $spawnChunkLoadCount = 0;
	protected $chunksPerTick;

	protected $hiddenPlayers = [];
	protected int $lastSlapperClickTick = -10;
	protected int $lastCancelledAttackTick = -10;
	protected int $levelSwitchBurstTicks = 0;
	/** @var float[] */
	private array $combatClickWindow = [];
	protected int $endGatewayCooldownTick = 0;
	/** @var array<string, bool> */
	private array $sentPlayerListUuids = [];

    protected $moveRateLimit = 10 * self::MOVES_PER_TICK;
	protected $lastMovementProcess = null;
	protected $forceMoveSync = null;

	protected $inAirTicks = 0;
	protected $stepHeight = 0.6;
	protected $allowMovementCheats = false;

	protected $sleeping = null;
	private $spawnPosition = null;

	
	protected $autoJump = true;
	protected $allowFlight = false;
	protected $flying = false;

	private $perm = null;

	
	public $fromPos = null;
	private $portalTime = 0;
	private $portalCooldownTick = 0;
	private $shouldResPos;

	protected $lineHeight = null;
	protected $locale = "en_US";
    protected $deviceOS = null;
    protected $deviceModel = null;

	protected $startAction = -1;
	protected $usedItemsCooldown = [];

	protected $formIdCounter = 0;
	protected $forms = [];

	protected $lastRightClickTime = 0.0;
	protected $lastRightClickData = null;

	private $breakingBlockPos = null;

    private $lastPlayerAuthInputFlags = null;
    private $lastPlayerAuthInputPitch = null;
    private $lastPlayerAuthInputYaw = null;
    private $lastPlayerAuthInputPosition = null;

    protected $lastRequestedFullSkinId = null;

	private $currentItemStackRequestId = null;

	protected $fishingHook = null;

	protected $awaitingEncryptionHandshake = false;

	protected $packetBatchLimiter;
	protected $gamePacketLimiter;

	private $fxTicker = 0;
	private $fxTickInterval = self::DEFAULT_FX_INTERVAL_TICKS;

	protected $chunkHack = 0;
	protected $chunkHackDone = false;

	public function getLeaveMessage(){
		if($this->spawned){
			return new TranslationContainer(TextFormat::YELLOW . "%multiplayer.player.left", [
				$this->getDisplayName()
			]);
		}

		return "";
	}

	public function getClientId(){
		return $this->randomClientId;
	}

	public function isBanned() : bool{
		return $this->server->getNameBans()->isBanned($this->username);
	}

	public function setBanned(bool $value){
		if($value){
			$this->server->getNameBans()->addBan($this->getName(), null, null, null);
			$this->kick("You have been banned");
		}else{
			$this->server->getNameBans()->remove($this->getName());
		}
	}

	public function isWhitelisted() : bool{
		return $this->server->isWhitelisted($this->username);
	}

	public function setWhitelisted(bool $value){
		if($value){
			$this->server->addWhitelist($this->username);
		}else{
			$this->server->removeWhitelist($this->username);
		}
	}

	public function isAuthenticated() : bool{
		return $this->xboxAuthenticated;
	}

	public function getXuid() : string{
		return $this->xuid;
	}

	public function getUniqueId() : ?UUID{
		return parent::getUniqueId();
	}

	public function getPlayer(){
		return $this;
	}

	public function getFirstPlayed(){
		return $this->namedtag instanceof CompoundTag ? $this->namedtag->getLong("firstPlayed", 0, true) : null;
	}

	public function getLastPlayed(){
		return $this->namedtag instanceof CompoundTag ? $this->namedtag->getLong("lastPlayed", 0, true) : null;
	}

	public function hasPlayedBefore() : bool{
		return $this->playedBefore;
	}

	public function setAllowFlight(bool $value){
		$this->allowFlight = $value;
		$this->syncAbilities();
	}

	public function getAllowFlight() : bool{
		return $this->allowFlight;
	}

	public function setFlying(bool $value){
		if($this->flying !== $value){
			$this->flying = $value;
			$this->resetFallDistance();
			$this->syncAbilities();
		}
	}

	public function isFlying() : bool{
		return $this->flying;
	}

	public function setAutoJump(bool $value){
		$this->autoJump = $value;
		$this->syncAdventureSettings();
	}

	public function hasAutoJump() : bool{
		return $this->autoJump;
	}

	public function getFishingHook() : ?FishingHook{
		return $this->fishingHook;
	}

	public function setFishingHook(?FishingHook $fishingHook) : void{
		$this->fishingHook = $fishingHook;
	}

	public function allowMovementCheats() : bool{
		return $this->allowMovementCheats;
	}

	public function setAllowMovementCheats(bool $value = true){
		$this->allowMovementCheats = $value;
	}

	public function spawnTo(Player $player) : void{
		if($this->spawned and $player->spawned and $this->isAlive() and $player->isAlive() and $player->getLevel() === $this->level and $player->canSee($this) and !$this->isSpectator()){
			parent::spawnTo($player);
		}
	}

	public function getServer(){
		return $this->server;
	}

	public function getRemoveFormat() : bool{
		return $this->removeFormat;
	}

	public function setRemoveFormat(bool $remove = true){
		$this->removeFormat = $remove;
	}

	public function getScreenLineHeight() : int{
		return $this->lineHeight ?? 7;
	}

	public function setScreenLineHeight(int $height = null){
		if($height !== null and $height < 1){
			throw new InvalidArgumentException("Line height must be at least 1");
		}
		$this->lineHeight = $height;
	}

	public function canSee(Player $player) : bool{
		return !isset($this->hiddenPlayers[$player->getRawUniqueId()]);
	}

	public function hidePlayer(Player $player){
		if($player === $this){
			return;
		}
		$this->hiddenPlayers[$player->getRawUniqueId()] = true;
		$player->despawnFrom($this);
	}

	public function showPlayer(Player $player){
		if($player === $this){
			return;
		}
		unset($this->hiddenPlayers[$player->getRawUniqueId()]);
		if($player->isOnline()){
			$player->spawnTo($this);
		}
	}

	public function canCollideWith(Entity $entity) : bool{
		return false;
	}

	public function canBeCollidedWith() : bool{
		return !$this->isSpectator() and parent::canBeCollidedWith();
	}

	public function resetFallDistance() : void{
		parent::resetFallDistance();
		$this->inAirTicks = 0;
	}

	public function getViewDistance() : int{
		return $this->viewDistance;
	}

	public function setViewDistance(int $distance){
		if(!$this->constructed){
			return;
		}

		$this->viewDistance = $this->server->getAllowedViewDistance($distance);

		$this->spawnThreshold = (int) (min($this->viewDistance, $this->server->getProperty("chunk-sending.spawn-radius", 4)) ** 2 * M_PI);
		if($this->javaClient){
			$this->spawnThreshold = 1;
		}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			$this->spawnThreshold = min($this->spawnThreshold, 16);
		}

		$this->nextChunkOrderRun = 0;

		$pk = new ChunkRadiusUpdatedPacket();
		$pk->radius = $this->viewDistance;
		$this->dataPacket($pk);

		$this->server->getLogger()->debug("Setting view distance for " . $this->getName() . " to " . $this->viewDistance . " (requested " . $distance . ")");
	}

	public function isOnline() : bool{
		return $this->isConnected() and $this->loggedIn;
	}

	public function isOp() : bool{
		return $this->server->isOp($this->getName());
	}

	public function setOp(bool $value){
		if($value === $this->isOp()){
			return;
		}

		if($value){
			$this->server->addOp($this->getName());
		}else{
			$this->server->removeOp($this->getName());
		}

        $this->syncAbilities();
	}

	public function isPermissionSet($name) : bool{
		return $this->perm->isPermissionSet($name);
	}

	public function hasPermission($name) : bool{
		if($this->closed){
			throw new InvalidStateException("Trying to get permissions of closed player");
		}
		return $this->perm->hasPermission($name);
	}

	public function addAttachment(Plugin $plugin, string $name = null, bool $value = null) : PermissionAttachment{
		return $this->perm->addAttachment($plugin, $name, $value);
	}

	public function removeAttachment(PermissionAttachment $attachment){
		$this->perm->removeAttachment($attachment);
	}

	public function recalculatePermissions(){
		$permManager = PermissionManager::getInstance();
		$permManager->unsubscribeFromPermission(Server::BROADCAST_CHANNEL_USERS, $this);
		$permManager->unsubscribeFromPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE, $this);

		if($this->perm === null){
			return;
		}

		$this->perm->recalculatePermissions();

		if($this->spawned){
			if($this->hasPermission(Server::BROADCAST_CHANNEL_USERS)){
				$permManager->subscribeToPermission(Server::BROADCAST_CHANNEL_USERS, $this);
			}
			if($this->hasPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE)){
				$permManager->subscribeToPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE, $this);
			}

			$this->sendCommandData();
		}
	}

	public function getEffectivePermissions() : array{
		return $this->perm->getEffectivePermissions();
	}

	public function sendCommandData(){
		$pk = new AvailableCommandsPacket();
		foreach($this->server->getCommandMap()->getCommands() as $name => $command){
			if(isset($pk->commandData[$command->getName()]) or $command->getName() === "help" or !$command->testPermissionSilent($this)){
				continue;
			}

			$pk->commandData[$command->getName()] = $command->getCommandData();
		}

		$this->dataPacket($pk);
	}

	public function __construct(SourceInterface $interface, string $ip, int $port, int $raknetProtocol){
		$this->interface = $interface;
		$this->perm = new PermissibleBase($this);
		$this->namedtag = new CompoundTag();
		$this->server = Server::getInstance();
		$this->ip = $ip;
		$this->port = $port;
		$this->raknetProtocol = $raknetProtocol;
		if($interface instanceof \Axiom\Java\JavaInterface){
			$this->javaClient = true;
			$this->enableCompression = false;
			$this->protocol = ProtocolInfo::PROTOCOL_81;
		}elseif($this->raknetProtocol >= 11){ 
		    $this->enableCompression = false;
		    $this->protocol = ProtocolInfo::PROTOCOL_2225;
		}elseif($this->raknetProtocol >= 8){ 
		    $this->protocol = ProtocolInfo::PROTOCOL_90;
		}elseif($this->raknetProtocol > 0 && $this->raknetProtocol <= 7){
		    $this->protocol = ProtocolInfo::PROTOCOL_70;
		}
		$this->loaderId = Level::generateChunkLoaderId($this);
		$this->chunksPerTick = (int) $this->server->getProperty("chunk-sending.per-tick", 4);
		$this->spawnThreshold = (int) (($this->server->getProperty("chunk-sending.spawn-radius", 4) ** 2) * M_PI);
		if($this->javaClient){
			$this->chunksPerTick = max($this->chunksPerTick, 10);
			$this->spawnThreshold = min($this->spawnThreshold, 16);
		}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			$this->spawnThreshold = min($this->spawnThreshold, 16);
		}
		$this->gamemode = $this->server->getGamemode();
		$this->setLevel($this->server->getDefaultLevel());
		$this->boundingBox = new AxisAlignedBB(0, 0, 0, 0, 0, 0);

		$this->creationTime = microtime(true);

		$this->allowMovementCheats = (bool) $this->server->getProperty("player.anti-cheat.allow-movement-cheats", false);

		$this->sessionAdapter = new PlayerNetworkSessionAdapter($this->server, $this);

		$this->packetBatchLimiter = new PacketRateLimiter("Packet Batches", self::INCOMING_PACKET_BATCH_PER_TICK, self::INCOMING_PACKET_BATCH_BUFFER_TICKS);
		$this->gamePacketLimiter = new PacketRateLimiter("Game Packets", self::INCOMING_GAME_PACKETS_PER_TICK, self::INCOMING_GAME_PACKETS_BUFFER_TICKS);
	}

    public function getPacketBatchLimiter() : PacketRateLimiter{
		return $this->packetBatchLimiter;
	}

    public function getGamePacketLimiter() : PacketRateLimiter{
		return $this->gamePacketLimiter;
	}

    public function isCompressionEnabled() : bool{
        return $this->enableCompression;
    }

	public function isJavaClient() : bool{
		return $this->javaClient;
	}

	public function isBedrockClient() : bool{
		return !$this->javaClient;
	}

	public function getClientEdition() : string{
		return $this->javaClient ? "java" : "bedrock";
	}

	public function getRawUsername() : string{
		return ($this->javaClient && $this->rawUsername !== "") ? $this->rawUsername : $this->username;
	}

	public function isLegacyBedrockClient() : bool{
		return !$this->javaClient && $this->protocol < ProtocolInfo::PROTOCOL_91;
	}

	public function isModernClient() : bool{
		return $this->javaClient || $this->protocol >= ProtocolInfo::PROTOCOL_130;
	}

	public function getClientProtocolVersion() : int{
		return $this->originalProtocol;
	}

	public function getClientVersionName() : string{
		if($this->vanillaVersion !== ""){
			return $this->vanillaVersion;
		}
		if($this->javaClient){
			return \Axiom\Java\Protocol\JavaProtocol::versionName($this->originalProtocol);
		}
		return "Bedrock #" . $this->originalProtocol;
	}

	public function supportsForm() : bool{
		return !$this->javaClient && $this->protocol >= ProtocolInfo::PROTOCOL_130;
	}

	public function supportsBossBar() : bool{
		return $this->javaClient || $this->protocol >= ProtocolInfo::PROTOCOL_91;
	}

	public function supportsTitle() : bool{
		return $this->javaClient || $this->protocol >= ProtocolInfo::PROTOCOL_105;
	}

	public function supportsActionBar() : bool{
		return $this->javaClient || $this->protocol >= ProtocolInfo::PROTOCOL_105;
	}

	public function supportsScoreboard() : bool{
		return $this->javaClient || $this->protocol >= ProtocolInfo::PROTOCOL_280;
	}

	public function isConnected() : bool{
		return $this->sessionAdapter !== null;
	}

	public function getName() : string{
		return $this->username;
	}

	public function getLowerCaseName() : string{
		return $this->iusername;
	}

	public function getDisplayName() : string{
		return $this->displayName;
	}

	public function setDisplayName(string $name){
		$this->displayName = $name;
		if($this->constructed){
			$this->server->updatePlayerListData($this->getUniqueId(), $this->getId(), $this->getDisplayName(), $this->getSkin(), $this->getXuid());
		}
	}

	public function getLocale() : string{
		return $this->locale;
	}

    public function getDeviceOS() : ?int{
        return $this->deviceOS;
    }

    public function getDeviceModel() : ?string{
        return $this->deviceModel;
    }

	public function changeSkin(Skin $skin, string $newSkinName, string $oldSkinName) : bool{
		if($skin->getSerializedSkin()->getFullSkinId() === $this->lastRequestedFullSkinId){
			
			
			$this->server->getLogger()->debug("Refused duplicate skin change request");
			return true;
		}
		$this->lastRequestedFullSkinId = $skin->getSerializedSkin()->getFullSkinId();

		if(!$skin->isValid()){
			return false;
		}

		$ev = new PlayerChangeSkinEvent($this, $this->getSkin(), $skin);
		$ev->call();

		if($ev->isCancelled()){
			$this->sendSkin([$this]);
			return true;
		}

		$this->setSkin($ev->getNewSkin());
		$this->sendSkin($this->server->getOnlinePlayers());
		return true;
	}

	public function sendSkin(?array $targets = null) : void{
		parent::sendSkin($targets ?? $this->server->getOnlinePlayers());
	}

	public function getAddress() : string{
		return $this->ip;
	}

	public function getPort() : int{
		return $this->port;
	}

    public function getRaknetProtocol() : int{
        return $this->raknetProtocol;
    }

	public function getNetworkInterface() : ?SourceInterface{
		return $this->interface;
	}

	public function getPing() : int{
		return $this->lastPingMeasure;
	}

	public function updatePing(int $pingMS){
		$this->lastPingMeasure = $pingMS;
	}

	public function getNextPosition() : Position{
		return $this->getPosition();
	}

	public function getInAirTicks() : int{
		return $this->inAirTicks;
	}

	public function isUsingItem() : bool{
		return $this->getGenericFlag(self::DATA_FLAG_ACTION) and $this->startAction > -1;
	}

	public function setUsingItem(bool $value){
		$this->startAction = $value ? $this->server->getTick() : -1;
		if($value){
			\Axiom\Security\AntiCheatManager::onStartUsingItem($this);
		}
		$this->setGenericFlag(self::DATA_FLAG_ACTION, $value);
	}

	public function getItemUseDuration() : int{
		return $this->startAction === -1 ? -1 : ($this->server->getTick() - $this->startAction);
	}

	public function hasItemCooldown(Item $item) : bool{
		$this->checkItemCooldowns();
		return isset($this->usedItemsCooldown[$item->getId()]);
	}

	public function resetItemCooldown(Item $item) : void{
		$ticks = $item->getCooldownTicks();
		if($ticks > 0){
			$this->usedItemsCooldown[$item->getId()] = $this->server->getTick() + $ticks;
		}
	}

	protected function checkItemCooldowns() : void{
		$serverTick = $this->server->getTick();
		foreach($this->usedItemsCooldown as $itemId => $cooldownUntil){
			if($cooldownUntil <= $serverTick){
				unset($this->usedItemsCooldown[$itemId]);
			}
		}
	}

	protected function switchLevel(Level $targetLevel) : bool{
		$oldLevel = $this->level;
		if(parent::switchLevel($targetLevel)){
			if($oldLevel !== null) {
                foreach ($this->usedChunks as $index => $d) {
                    Level::getXZ($index, $X, $Z);
                    $this->unloadChunk($X, $Z, $oldLevel);
                }
            }

			$this->usedChunks = [];
			$this->loadQueue = [];
			$this->javaPendingChunks = [];
			$this->levelSwitchBurstTicks = 12;
			$this->nextChunkOrderRun = 0;
			$this->level->sendTime($this);
			$this->level->sendDifficulty($this);

			$oldFriendlyDim = $oldLevel !== null ? $this->getClientFriendlyDimension($oldLevel->getDimensionId()) : 0;
			$targetFriendlyDim = $this->getClientFriendlyDimension($targetLevel->getDimensionId());
			if(!$this->javaClient){
				if($targetFriendlyDim !== $oldFriendlyDim || ($this->getProtocol() >= ProtocolInfo::PROTOCOL_100 && $oldLevel !== null && $targetLevel->getDimensionId() !== $oldLevel->getDimensionId())){
					$pk = new ChangeDimensionPacket();
					$pk->dimension = $targetFriendlyDim;
					$pk->position = $this->asVector3();
					$this->dataPacket($pk);

					$pk1 = new PlayerActionPacket();
					$pk1->entityRuntimeId = $this->getId();
					$pk1->action = PlayerActionPacket::ACTION_DIMENSION_CHANGE_ACK;
					[$pk1->x, $pk1->y, $pk1->z] = [(int) $this->x, (int) $this->y, (int) $this->z];
					[$pk1->rx, $pk1->ry, $pk1->rz] = [(int) $this->x, (int) $this->y, (int) $this->z];
					$pk1->face = 0;
					$this->dataPacket($pk1);
				}
			}

			$targetLevel->getWeather()->sendWeather($this);

			if($this->sanitizeDisallowedItems() > 0){
				$this->sendAllInventories();
			}

			return true;
		}

		return false;
	}

	protected function unloadChunk(int $x, int $z, Level $level = null){
		$level = $level ?? $this->level;
        $index = Level::chunkHash($x, $z);
		if(isset($this->usedChunks[$index])){
			foreach($level->getChunkEntities($x, $z) as $entity){
				if($entity !== $this){
					$entity->despawnFrom($this);
				}
			}

			unset($this->usedChunks[$index]);
		}
		$level->unregisterChunkLoader($this, $x, $z);
		unset($this->loadQueue[$index]);
		unset($this->javaPendingChunks[$index]);
		if($this->javaClient){
			\Axiom\Java\JavaInterface::unloadJavaChunkForPlayer($this, $x, $z);
		}
	}

	public function markJavaSpawnChunkSent(int $x, int $z) : void{
		$index = Level::chunkHash($x, $z);
		$this->level->registerChunkLoader($this, $x, $z, false);
		$this->usedChunks[$index] = false;
		unset($this->javaPendingChunks[$index], $this->loadQueue[$index]);
		$this->onJavaChunkEncoded($x, $z);
	}

	public function onJavaChunkEncoded(int $x, int $z) : bool{
		$index = Level::chunkHash($x, $z);
		unset($this->javaPendingChunks[$index]);
		if(!$this->isConnected() || !isset($this->usedChunks[$index])){
			return false;
		}
		$this->usedChunks[$index] = true;
		if($this->spawned){
			foreach($this->level->getChunkEntities($x, $z) as $entity){
				if($entity !== $this and !$entity->isClosed() and $entity->isAlive()){
					$entity->spawnTo($this);
				}
			}
		}
		if($this->spawnChunkLoadCount !== -1 and ++$this->spawnChunkLoadCount >= $this->spawnThreshold){
			$this->doFirstSpawn();
			$this->spawnChunkLoadCount = -1;
		}
		return true;
	}

	public function sendChunk(int $x, int $z, BatchPacket $payload){
		if(!$this->isConnected()){
			return;
		}

		$this->usedChunks[Level::chunkHash($x, $z)] = true;
		$this->dataPacket($payload);

		if($this->spawned){
			foreach($this->level->getChunkEntities($x, $z) as $entity){
				if($entity !== $this and !$entity->isClosed() and $entity->isAlive()){
					$entity->spawnTo($this);
				}
			}
		}

		if($this->spawnChunkLoadCount !== -1 and ++$this->spawnChunkLoadCount >= $this->spawnThreshold){
			$this->sendPlayStatus(PlayStatusPacket::PLAYER_SPAWN);
			if($this->getProtocol() < ProtocolInfo::PROTOCOL_274){
			    $this->doFirstSpawn();
			}
			if($this->getProtocol() < ProtocolInfo::PROTOCOL_130 and !$this->chunkHackDone){
				$this->chunkHack = 2;
				$this->chunkHackDone = true;
			}

			$this->spawnChunkLoadCount = -1;
		}
	}

	protected function sendNextChunk(){
        if(!$this->isConnected()){
            return;
        }

        Timings::$playerChunkSendTimer->startTiming();

        $limit = !$this->spawned ? max($this->chunksPerTick, 12) : $this->chunksPerTick;
        if($this->levelSwitchBurstTicks > 0){
            $limit = max($limit, 16);
            --$this->levelSwitchBurstTicks;
        }
        if($this->javaClient){
            $limit = max($limit, 10);
        }elseif($this->interface instanceof \pocketmine\network\mcpe\nethernet\NetherNetInterface){
            $limit = min($limit, 6);
        }
        $count = 0;
        foreach ($this->loadQueue as $index => $distance) {
            if ($count >= $limit) {
                break;
            }

            Level::getXZ($index, $X, $Z);
            assert(is_int($X) and is_int($Z));

            ++$count;

            $this->usedChunks[$index] = false;
            $this->level->registerChunkLoader($this, $X, $Z, false);

            if (!$this->level->populateChunk($X, $Z)) {
                continue;
            }

            unset($this->loadQueue[$index]);
            if($this->javaClient){
                $this->javaPendingChunks[$index] = true;
                \Axiom\Java\JavaInterface::requestJavaChunkForPlayer($this, $X, $Z);
            }else{
                $this->level->requestChunk($X, $Z, $this);
            }
        }

        Timings::$playerChunkSendTimer->stopTiming();
    }

	public function sanitizeDisallowedItems() : int{
		$removed = 0;
		$inventories = [
			$this->inventory,
			$this->armorInventory,
			$this->offHandInventory,
			$this->enderChestInventory,
			$this->cursorInventory,
		];
		foreach($inventories as $inv){
			if($inv === null){
				continue;
			}
			foreach($inv->getContents(false) as $slot => $item){
				if(!$item->isNull() && !ItemFactory::isAllowedItemIn015($item)){
					$inv->clear($slot, false);
					++$removed;
				}
			}
		}
		return $removed;
	}

	public function doFirstSpawn(){
		if($this->spawned || !$this->constructed){
			return; 
		}
		$this->spawned = true;
		\Axiom\Security\IntegrityGuard::verifyCheckpoint();
		if(!$this->javaClient){
			\Axiom\Security\ShieldManager::getInstance()?->markPlayerVerified($this->ip, $this->username);
		}
		if(!$this->playedBefore || $this->isInsideOfSolid()){
			$safe = $this->level->getSafeSpawn($this->playedBefore ? $this : null);
			if($safe->distanceSquared($this) > 0.25 || $this->isInsideOfSolid()){
				$this->teleport($safe);
			}
		}
		\Axiom\Security\AntiCheatManager::onPlayerJoin($this);
		$this->setImmobile(false);

		$this->sanitizeDisallowedItems();
		$this->inventory->sendContents($this);
		$this->armorInventory->sendContents($this);
		$this->inventory->sendHeldItem($this);

		
		$this->sendAttributes(true);
		$this->level->sendTime($this);
		$this->level->sendDifficulty($this);

		if($this->hasPermission(Server::BROADCAST_CHANNEL_USERS)){
			PermissionManager::getInstance()->subscribeToPermission(Server::BROADCAST_CHANNEL_USERS, $this);
		}
		if($this->hasPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE)){
			PermissionManager::getInstance()->subscribeToPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE, $this);
		}

		$ev = new PlayerJoinEvent($this,
			new TranslationContainer(TextFormat::YELLOW . "%multiplayer.player.joined", [
				$this->getDisplayName()
			])
		);
		$ev->call();
		if(strlen(trim((string) $ev->getJoinMessage())) > 0){
			$this->server->broadcastMessage($ev->getJoinMessage());
		}

		$this->noDamageTicks = 60;

		foreach($this->usedChunks as $index => $hasSent) {
            if (!$hasSent) {
                continue; 
            }

            Level::getXZ($index, $chunkX, $chunkZ);
            foreach ($this->level->getChunkEntities($chunkX, $chunkZ) as $entity) {
                if ($entity !== $this and !$entity->isClosed() and $entity->isAlive() and !$entity->isFlaggedForDespawn()) {
                    $entity->spawnTo($this);
                }
            }
        }

		$this->spawnToAll();

		if($this->level instanceof Level){
		    $this->level->getWeather()->sendWeather($this);
		}

		if($this->server->getUpdater()->hasUpdate() and $this->hasPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE) and $this->server->getProperty("auto-updater.on-update.warn-ops", true)){
			$this->server->getUpdater()->showPlayerUpdate($this);
		}

		if($this->getHealth() <= 0){
			$this->respawn();
		}
	}

	protected function sendRespawnPacket(Vector3 $pos, int $respawnState = RespawnPacket::SEARCHING_FOR_SPAWN){
		$pk = new RespawnPacket();
		$pk->position = $pos->add(0, $this->baseOffset, 0);
		$pk->respawnState = $respawnState;
		$pk->entityRuntimeId = $this->getId();

		$this->dataPacket($pk);
	}

	protected function broadcastMovement(bool $teleport = false) : void{
		$legacyViewers = [];
		$modernViewers = [];
		foreach($this->getViewers() as $viewer){
			if($viewer->getProtocol() < ProtocolInfo::PROTOCOL_100 && !$viewer->isJavaClient()){
				$legacyViewers[] = $viewer;
			}else{
				$modernViewers[] = $viewer;
			}
		}
		if(count($legacyViewers) > 0){
			$pk = new MovePlayerPacket();
			$pk->entityRuntimeId = $this->id;
			$pk->position = $this->getOffsetPosition($this);
			$pk->pitch = $this->pitch;
			$pk->yaw = $this->yaw;
			$pk->headYaw = $this->headYaw ?? $this->yaw;
			$pk->mode = $teleport ? MovePlayerPacket::MODE_TELEPORT : MovePlayerPacket::MODE_NORMAL;
			$pk->onGround = $this->onGround;
			$this->server->broadcastImmediatePacket($legacyViewers, $pk);
		}
		if(count($modernViewers) > 0){
			$pk = new MoveActorAbsolutePacket();
			$pk->entityRuntimeId = $this->id;
			$pk->position = $this->getOffsetPosition($this);
			$pk->pitch = $this->pitch;
			$pk->yaw = $this->yaw;
			$pk->headYaw = $this->headYaw ?? $this->yaw;
			if($teleport){
				$pk->flags |= MoveActorAbsolutePacket::FLAG_TELEPORT;
			}
			if($this->onGround){
				$pk->flags |= MoveActorAbsolutePacket::FLAG_GROUND;
			}
			$this->server->broadcastImmediatePacket($modernViewers, $pk);
		}
	}

    protected function selectChunks(): \Generator
    {
        $radius = $this->server->getAllowedViewDistance($this->viewDistance);
        $radiusSquared = $radius ** 2;

        $centerX = $this->getFloorX() >> 4;
        $centerZ = $this->getFloorZ() >> 4;

        for ($x = 0; $x < $radius; ++$x) {
            for ($z = 0; $z <= $x; ++$z) {
                if (($x ** 2 + $z ** 2) > $radiusSquared) {
                    break; 
                }

                

                
                yield Level::chunkHash($centerX + $x, $centerZ + $z);
                
                yield Level::chunkHash($centerX - $x - 1, $centerZ + $z);
                
                yield Level::chunkHash($centerX + $x, $centerZ - $z - 1);
                
                yield Level::chunkHash($centerX - $x - 1, $centerZ - $z - 1);

                if ($x !== $z) {
                    
                    yield Level::chunkHash($centerX + $z, $centerZ + $x);
                    
                    yield Level::chunkHash($centerX - $z - 1, $centerZ + $x);
                    
                    yield Level::chunkHash($centerX + $z, $centerZ - $x - 1);
                    
                    yield Level::chunkHash($centerX - $z - 1, $centerZ - $x - 1);
                }
            }
        }
    }

    protected function orderChunks() : void{
        if(!$this->isConnected() or $this->viewDistance === -1){
            return;
        }

        Timings::$playerChunkOrderTimer->startTiming();

        $newOrder = [];
        $unloadChunks = $this->usedChunks;

        foreach ($this->selectChunks() as $hash) {
            if ((!isset($this->usedChunks[$hash]) or $this->usedChunks[$hash] === false) and !isset($this->javaPendingChunks[$hash])) {
                $newOrder[$hash] = true;
            }
            unset($unloadChunks[$hash]);
        }

        foreach ($unloadChunks as $index => $bool) {
            Level::getXZ($index, $X, $Z);
            $this->unloadChunk($X, $Z);
        }

        $this->loadQueue = $newOrder;
        if($this->javaClient || $this->getProtocol() >= ProtocolInfo::PROTOCOL_310){
            if(!empty($this->loadQueue) or !empty($unloadChunks)){
                $pk = new NetworkChunkPublisherUpdatePacket();
                $pk->x = $this->getFloorX();
                $pk->y = $this->getFloorY();
                $pk->z = $this->getFloorZ();
                $pk->radius = $this->viewDistance * 16; 
                $this->sendDataPacket($pk);
            }
        }

        Timings::$playerChunkOrderTimer->stopTiming();
    }

	public function getSpawn(){
		if($this->hasValidSpawnPosition()){
			return $this->spawnPosition;
		}else{
			$level = $this->server->getDefaultLevel();

			return $level->getSafeSpawn();
		}
	}

	public function hasValidSpawnPosition() : bool{
		return $this->spawnPosition !== null and $this->spawnPosition->isValid();
	}

	public function setSpawn(Vector3 $pos){
		if(!($pos instanceof Position)){
			$level = $this->level;
		}else{
			$level = $pos->getLevelNonNull();
		}
		$this->spawnPosition = new Position($pos->x, $pos->y, $pos->z, $level);
		$pk = new SetSpawnPositionPacket();
		$pk->x = $pk->x2 = $this->spawnPosition->getFloorX();
		$pk->y = $pk->y2 = $this->spawnPosition->getFloorY();
		$pk->z = $pk->z2 = $this->spawnPosition->getFloorZ();
		$pk->dimension = $this->getClientFriendlyDimension($this->spawnPosition->getLevelNonNull()->getDimensionId());
		$pk->spawnType = SetSpawnPositionPacket::TYPE_PLAYER_SPAWN;
		$pk->spawnForced = false;
		$this->dataPacket($pk);
	}

	public function isSleeping() : bool{
		return $this->sleeping !== null;
	}

	public function sleepOn(Vector3 $pos) : bool{
		if(!$this->isOnline()){
			return false;
		}

		$pos = $pos->floor();
		$b = $this->level->getBlock($pos);

		$ev = new PlayerBedEnterEvent($this, $b);
		$ev->call();
		if($ev->isCancelled()){
			return false;
		}

		if($b instanceof Bed){
			$b->setOccupied();
		}

		$this->sleeping = clone $pos;

		$this->propertyManager->setBlockPos(self::DATA_PLAYER_BED_POSITION, $pos);
		$this->setPlayerFlag(self::DATA_PLAYER_FLAG_SLEEP, true);

		$this->setSpawn($pos);

		$this->level->setSleepTicks(60);
		$this->updateBoundingBox(0.2, 0.2);

		return true;
	}

	public function stopSleep(){
		if($this->sleeping instanceof Vector3){
			$b = $this->level->getBlock($this->sleeping);
			if($b instanceof Bed){
				$b->setOccupied(false);
			}
			(new PlayerBedLeaveEvent($this, $b))->call();

			$this->sleeping = null;
			$this->updateBoundingBox(1.8, 0.6);
			$this->propertyManager->setBlockPos(self::DATA_PLAYER_BED_POSITION, null);
			$this->setPlayerFlag(self::DATA_PLAYER_FLAG_SLEEP, false);

			$this->level->setSleepTicks(0);

			$pk = new AnimatePacket();
			$pk->entityRuntimeId = $this->id;
			$pk->action = AnimatePacket::ACTION_STOP_SLEEP;
			$this->dataPacket($pk);
		}
	}

	public function setSneaking(bool $value = true) : void{
		parent::setSneaking($value);

		if($value){
			$this->updateBoundingBox(1.65, 0.6);
		}else{
			$this->updateBoundingBox(1.8, 0.6);
		}
	}

	public function setGliding(bool $value = true) : void{
		parent::setGliding($value);

		if($value){
			$this->updateBoundingBox(0.6, 0.6);
		}else{
			$this->updateBoundingBox(1.8, 0.6);
		}
	}

	public function setSwimming(bool $value = true) : void{
		// Classic 0.15.10 parity: keep swimming animation/prone pose disabled across all client versions.
		parent::setSwimming(false);
		$this->updateBoundingBox($this->isSneaking() ? 1.65 : 1.8, 0.6);
	}

	public function hasAchievement(string $achievementId) : bool{
		if(!isset(Achievement::$list[$achievementId])){
			return false;
		}

		return $this->achievements[$achievementId] ?? false;
	}

	public function awardAchievement(string $achievementId) : bool{
		if(isset(Achievement::$list[$achievementId]) and !$this->hasAchievement($achievementId)){
			foreach(Achievement::$list[$achievementId]["requires"] as $requirementId){
				if(!$this->hasAchievement($requirementId)){
					return false;
				}
			}
			$ev = new PlayerAchievementAwardedEvent($this, $achievementId);
			$ev->call();
			if(!$ev->isCancelled()){
				$this->achievements[$achievementId] = true;
				Achievement::broadcast($this, $achievementId);

				return true;
			}else{
				return false;
			}
		}

		return false;
	}

	public function removeAchievement(string $achievementId){
		if($this->hasAchievement($achievementId)){
			$this->achievements[$achievementId] = false;
		}
	}

	public function getGamemode() : int{
		return $this->gamemode;
	}

	public static function getClientFriendlyGamemode(int $gamemode) : int{
	  static $map = [
			self::SURVIVAL => GameMode::SURVIVAL,
			self::CREATIVE => GameMode::CREATIVE,
			self::ADVENTURE => GameMode::ADVENTURE,
			self::SPECTATOR => GameMode::CREATIVE
		];
		return $map[$gamemode & 0x3];
	}

    public static function gamemodeToNetworkId(int $gamemode, int $playerProtocol) : int{
		return (($playerProtocol >= ProtocolInfo::PROTOCOL_560 && ($gamemode & 0x3) === self::SPECTATOR) ? GameMode::SPECTATOR : self::getClientFriendlyGamemode($gamemode));
	}

	public static function protocolGameModeToCore(int $gameMode) : ?int{
		static $map = [
			GameMode::SURVIVAL => self::SURVIVAL,
			GameMode::CREATIVE => self::CREATIVE,
			GameMode::ADVENTURE => self::ADVENTURE,
			GameMode::SURVIVAL_VIEWER => self::SPECTATOR,
			GameMode::CREATIVE_VIEWER => self::SPECTATOR,
			GameMode::SPECTATOR => self::SPECTATOR,
		];
		return $map[$gameMode] ?? null;
	}

	public function getClientFriendlyDimension(int $dimension) : int{
		return ($this->getProtocol() >= ProtocolInfo::PROTOCOL_100 ? $dimension : ($dimension & 0x1));
	}

	public function setGamemode(int $gm, bool $client = false) : bool{
		if($gm < 0 or $gm > 3 or $this->gamemode === $gm){
			return false;
		}

		$ev = new PlayerGameModeChangeEvent($this, $gm);
		$ev->call();
		if($ev->isCancelled()){
			if($client){ 
				$this->sendGamemode();
			}
			return false;
		}

		$this->gamemode = $gm;

		$this->allowFlight = $this->isCreative();
		if($this->isSpectator()){
			$this->setGenericFlag(self::DATA_FLAG_HAS_COLLISION, false);
			$this->setFlying(true);
			$this->keepMovement = true;
			$this->onGround = false;

			
			
			$this->sendPosition($this, null, null, MovePlayerPacket::MODE_TELEPORT);

			$this->despawnFromAll();
		}else{
			$this->setGenericFlag(self::DATA_FLAG_HAS_COLLISION, true);
			$this->keepMovement = $this->allowMovementCheats;
			$this->checkGroundState(0, 0, 0, 0, 0, 0);
			if($this->isSurvival()){
				$this->setFlying(false);
			}
			$this->spawnToAll();
		}

		$this->namedtag->setInt("playerGameType", $this->gamemode);
		if(!$client){ 
			$this->sendGamemode();
		}else{
			Command::broadcastCommandMessage($this, new TranslationContainer("commands.gamemode.success.self", [Server::getGamemodeString($gm)]));
		}

		$this->inventory->sendContents($this);
		$this->inventory->sendHeldItem($this->hasSpawned);

		$this->syncAbilitiesAndAdventureSettings(); 
		$this->inventory->sendCreativeContents();

		return true;
	}

	public function sendGamemode(){
		$pk = new SetPlayerGameTypePacket();
		$pk->gamemode = Player::gamemodeToNetworkId($this->gamemode, $this->getProtocol());
		$this->dataPacket($pk);
	}

    public function syncAbilities(){
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_534){
	    	
	    	$boolAbilities = [
		    	AbilitiesLayer::ABILITY_ALLOW_FLIGHT => $this->getAllowFlight(),
		    	AbilitiesLayer::ABILITY_FLYING => $this->isFlying(),
		    	AbilitiesLayer::ABILITY_NO_CLIP => $this->isSpectator(),
		    	AbilitiesLayer::ABILITY_OPERATOR => ($this->isOp() && !$this->isSpectator()),
		    	AbilitiesLayer::ABILITY_TELEPORT => $this->hasPermission("pocketmine.command.teleport"),
		    	AbilitiesLayer::ABILITY_INVULNERABLE => $this->isCreative(),
		    	AbilitiesLayer::ABILITY_MUTED => false,
		    	AbilitiesLayer::ABILITY_WORLD_BUILDER => false,
		    	AbilitiesLayer::ABILITY_INFINITE_RESOURCES => !$this->hasFiniteResources(),
		    	AbilitiesLayer::ABILITY_LIGHTNING => false,
		    	AbilitiesLayer::ABILITY_BUILD => !$this->isSpectator(),
		    	AbilitiesLayer::ABILITY_MINE => !$this->isSpectator(),
		    	AbilitiesLayer::ABILITY_DOORS_AND_SWITCHES => !$this->isSpectator(),
		    	AbilitiesLayer::ABILITY_OPEN_CONTAINERS => !$this->isSpectator(),
		    	AbilitiesLayer::ABILITY_ATTACK_PLAYERS => !$this->isSpectator(),
		    	AbilitiesLayer::ABILITY_ATTACK_MOBS => !$this->isSpectator(),
	    	];

            $layers = [
				
				new AbilitiesLayer(AbilitiesLayer::LAYER_BASE, $boolAbilities, 0.05, 1.0, 0.1),
			];

			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_582){
				if($this->isSpectator()){
					
					
					
					
		
					$layers[] = new AbilitiesLayer(AbilitiesLayer::LAYER_SPECTATOR, [
						AbilitiesLayer::ABILITY_FLYING => true,
					], null, null, null);
				}
			}

	    	$this->sendDataPacket(UpdateAbilitiesPacket::create(new AbilitiesData(
		    	(($this->isOp() && !$this->isSpectator()) ? AdventureSettingsPacket::PERMISSION_OPERATOR : AdventureSettingsPacket::PERMISSION_NORMAL),
		    	(($this->isOp() && !$this->isSpectator()) ? PlayerPermissions::OPERATOR : PlayerPermissions::MEMBER),
		    	$this->getId(),
				$layers
	    	)));
        }else{
	    	$pk = new AdventureSettingsPacket();

			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
		        	$pk->setFlag(AdventureSettingsPacket::BUILD, !$this->isSpectator());
		        	$pk->setFlag(AdventureSettingsPacket::MINE, !$this->isSpectator());
		        	$pk->setFlag(AdventureSettingsPacket::DOORS_AND_SWITCHES, !$this->isSpectator());
			    	$pk->setFlag(AdventureSettingsPacket::OPEN_CONTAINERS, !$this->isSpectator());
			    	$pk->setFlag(AdventureSettingsPacket::ATTACK_PLAYERS, !$this->isSpectator());
			    	$pk->setFlag(AdventureSettingsPacket::ATTACK_MOBS, !$this->isSpectator());
			    	$pk->setFlag(AdventureSettingsPacket::OPERATOR, ($this->isOp() && !$this->isSpectator()));
			    	$pk->setFlag(AdventureSettingsPacket::TELEPORT, $this->hasPermission("pocketmine.command.teleport"));
		    	}
	        	$pk->setFlag(AdventureSettingsPacket::AUTO_JUMP, $this->autoJump);
	        	$pk->setFlag(AdventureSettingsPacket::ALLOW_FLIGHT, $this->allowFlight);
	        	$pk->setFlag(AdventureSettingsPacket::NO_CLIP, $this->isSpectator());
	        	$pk->setFlag(AdventureSettingsPacket::FLYING, $this->flying);
	        	$pk->setFlag(AdventureSettingsPacket::WORLD_IMMUTABLE, $this->isSpectator());
	        	$pk->setFlag(AdventureSettingsPacket::NO_PVP, $this->isSpectator());

	        	$pk->commandPermission = (($this->isOp() && !$this->isSpectator()) ? AdventureSettingsPacket::PERMISSION_OPERATOR : AdventureSettingsPacket::PERMISSION_NORMAL);
	        	$pk->playerPermission = (($this->isOp() && !$this->isSpectator()) ? PlayerPermissions::OPERATOR : PlayerPermissions::MEMBER);
	    	$pk->entityUniqueId = $this->getId();
			}else{
			    if($this->autoJump){
			        $pk->flags |= AdventureSettingsPacket::PRE_V_0_15_0_AUTO_JUMP;
			    }
			    if($this->allowFlight){
			        $pk->flags |= AdventureSettingsPacket::PRE_V_0_15_0_ALLOW_FLIGHT;
			    }
			    if($this->isSpectator()){
	            	$pk->flags |= AdventureSettingsPacket::PRE_V_0_15_0_NO_CLIP;
	            	$pk->flags |= AdventureSettingsPacket::WORLD_IMMUTABLE;
	            	$pk->flags |= AdventureSettingsPacket::NO_PVP;
			    }

			    $pk->commandPermission = AdventureSettingsPacket::PERMISSION_HOST; 
			    $pk->playerPermission = AdventureSettingsPacket::PERMISSION_HOST; 
			}

	    	$this->dataPacket($pk);
        }
    }

	public function syncAdventureSettings(){
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_534){
	    	
	    	$this->sendDataPacket(UpdateAdventureSettingsPacket::create(
		    	false, 
		    	false, 
		    	false, 
		    	true, 
		    	$this->hasAutoJump() 
	    	));
        }else{
            $this->syncAbilities();
        }
	}

    public function syncAbilitiesAndAdventureSettings(){
        $this->syncAbilities();
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_534){
            $this->syncAdventureSettings();
        }
    }

	public function isSurvival(bool $literal = false) : bool{
		if($literal){
			return $this->gamemode === Player::SURVIVAL;
		}else{
			return ($this->gamemode & 0x01) === 0;
		}
	}

	public function isCreative(bool $literal = false) : bool{
		if($literal){
			return $this->gamemode === Player::CREATIVE;
		}else{
			return ($this->gamemode & 0x01) === 1;
		}
	}

	public function isAdventure(bool $literal = false) : bool{
		if($literal){
			return $this->gamemode === Player::ADVENTURE;
		}else{
			return ($this->gamemode & 0x02) > 0;
		}
	}

	public function isSpectator() : bool{
		return $this->gamemode === Player::SPECTATOR;
	}

	public function hasFiniteResources() : bool{
		return $this->gamemode === Player::SURVIVAL || $this->gamemode === Player::ADVENTURE;
	}

	public function isFireProof() : bool{
		return $this->isCreative();
	}

	public function getDrops() : array{
		if(!$this->isCreative()){
			return parent::getDrops();
		}

		return [];
	}

	public function getXpDropAmount() : int{
		if(!$this->isCreative()){
			return parent::getXpDropAmount();
		}

		return 0;
	}

	protected function checkGroundState(float $movX, float $movY, float $movZ, float $dx, float $dy, float $dz) : void{
		if($this->isSpectator()){
			$this->onGround = false;
		}else{
			$bb = clone $this->boundingBox;
			$bb->minY = $this->y - 0.2;
			$bb->maxY = $this->y + 0.2;

			$this->onGround = $this->isCollided = count($this->level->getCollisionBlocks($bb, true)) > 0;
		}
	}

	public function canBeMovedByCurrents() : bool{
		return false; 
	}

	protected function checkNearEntities(){
		foreach($this->level->getNearbyEntities($this->boundingBox->expandedCopy(1, 0.5, 1), $this) as $entity){
			$entity->scheduleUpdate();

			if(!$entity->isAlive() or $entity->isFlaggedForDespawn()){
				continue;
			}

			$entity->onCollideWithPlayer($this);
		}
	}

	protected function handleMovement(Vector3 $newPos) : void{
		$this->moveRateLimit--;
		if($this->moveRateLimit < 0){
			return;
		}

		$oldPos = $this->asLocation();
		$distanceSquared = $newPos->distanceSquared($oldPos);

		$revert = false;

		if($distanceSquared > 100){
			
			
			$this->server->getLogger()->debug($this->getName() . " moved too fast, reverting movement");
			$this->server->getLogger()->debug("Old position: " . $this->asVector3() . ", new position: " . $newPos);
			$revert = true;
		}elseif(!$this->level->isInLoadedTerrain($newPos) or !$this->level->isChunkGenerated($newPos->getFloorX() >> 4, $newPos->getFloorZ() >> 4)){
			$revert = true;
			$this->nextChunkOrderRun = 0;
		}

		if(!$revert and $distanceSquared != 0){
			$dx = $newPos->x - $this->x;
			$dy = $newPos->y - $this->y;
			$dz = $newPos->z - $this->z;

			
			
			$expectedClipDistance = $this->ySize * (1 - self::STEP_CLIP_MULTIPLIER);
			$dy -= $expectedClipDistance;
			$this->move($dx, $dy, $dz);

			$diff = $this->distanceSquared($newPos);

			
			$illegalDiff = $this->javaClient ? 1.0 : 0.0625;
			if($this->isSurvival() and $diff > $illegalDiff){
				$ev = new PlayerIllegalMoveEvent($this, $newPos, new Vector3($this->lastX, $this->lastY, $this->lastZ));
				$ev->setCancelled($this->allowMovementCheats);

				$ev->call();

				if(!$ev->isCancelled()){
					$revert = true;
					$this->server->getLogger()->debug($this->getServer()->getLanguage()->translateString("pocketmine.player.invalidMove", [$this->getName()]));
					$this->server->getLogger()->debug("Old position: " . $this->asVector3() . ", new position: " . $newPos . ", expected clip distance: $expectedClipDistance");
				}
			}

			if($diff > 0 and !$revert){
				$this->setPosition($newPos);
			}
		}

		if($revert){
			$this->revertMovement($oldPos);
		}
	}

	protected function processMostRecentMovements() : void{
		$now = microtime(true);
		$multiplier = $this->lastMovementProcess !== null ? ($now - $this->lastMovementProcess) * 20 : 1;
		$exceededRateLimit = $this->moveRateLimit < 0;
		$this->moveRateLimit = min(self::MOVE_BACKLOG_SIZE, max(0, $this->moveRateLimit) + self::MOVES_PER_TICK * $multiplier);
		$this->lastMovementProcess = $now;

		$from = new Location($this->lastX, $this->lastY, $this->lastZ, $this->lastYaw, $this->lastPitch, $this->level);
		$to = $this->getLocation();

		$delta = (($this->lastX - $to->x) ** 2) + (($this->lastY - $to->y) ** 2) + (($this->lastZ - $to->z) ** 2);
		$deltaAngle = abs($this->lastYaw - $to->yaw) + abs($this->lastPitch - $to->pitch);

		if($delta > 0.0001 or $deltaAngle > 0.25){
			$ev = new PlayerMoveEvent($this, $from, $to);

			$ev->call();

			if($ev->isCancelled()){
				$this->revertMovement($from);
				return;
			}

			if($to->distanceSquared($ev->getTo()) > 0.01){ 
				$this->teleport($ev->getTo());
				return;
			}

			if(\Axiom\World\WorldBorder::enforce($this, $to)){
				return;
			}
			if(($acRevert = \Axiom\Security\AntiCheatManager::checkMovement($this, $from, $to)) !== null){
				$this->revertMovement($acRevert);
				return;
			}

			$this->lastX = $to->x;
			$this->lastY = $to->y;
			$this->lastZ = $to->z;

			$this->lastYaw = $to->yaw;
			$this->lastPitch = $to->pitch;
			$this->broadcastMovement();

			$distance = sqrt((($from->x - $to->x) ** 2) + (($from->z - $to->z) ** 2));
			if($this->isSprinting() && $this->isUnderwater()){
				// Prevent Java 1.13+ and Bedrock 1.4+ clients from entering prone sprint-swim animation underwater.
				$this->setSprinting(false);
				$this->sendData([$this]);
			}
			if($this->isSprinting()){
				$this->exhaust(0.1 * $distance, PlayerExhaustEvent::CAUSE_SPRINTING);
			}elseif($this->isSwimming()){
				$this->exhaust(0.015 * $distance, PlayerExhaustEvent::CAUSE_SWIMMING);
			}else{
				$this->exhaust(0.01 * $distance, PlayerExhaustEvent::CAUSE_WALKING);
			}

			if($this->server->netherEnabled){
				if($this->isInsideOfPortal()){
					if($this->server->getTick() < $this->portalCooldownTick){
						$this->portalTime = 0;
					}elseif($this->portalTime === 0){
						$this->portalTime = $this->server->getTick();
					}
				}else{
					$this->portalTime = 0;
					$this->portalCooldownTick = 0;
				}
			}

			if($this->isOnGround() && $this->isGliding()){
				$this->toggleGlide(false);
			}

			if($this->javaClient && ((((int) floor($from->x)) >> 4) !== (((int) floor($to->x)) >> 4) || (((int) floor($from->z)) >> 4) !== (((int) floor($to->z)) >> 4))){
				$this->nextChunkOrderRun = 0;
			}elseif($this->nextChunkOrderRun > 20){
				$this->nextChunkOrderRun = 20;
			}
		}

		if($exceededRateLimit){ 
			$this->server->getLogger()->debug("Player " . $this->getName() . " exceeded movement rate limit, forcing to last accepted position");
			$this->sendPosition($this, $this->yaw, $this->pitch, MovePlayerPacket::MODE_RESET);
		}
	}

	protected function revertMovement(Location $from) : void{
		$this->setPosition($from);
		$this->sendPosition($from, $from->yaw, $from->pitch, MovePlayerPacket::MODE_RESET);
	}

	public function fall(float $fallDistance) : void{
		if(!$this->flying){
			parent::fall($fallDistance);
		}
	}

    public function setSkin(Skin|string $skin, string $skinId = "Standard_Custom"): void
    {
        if(is_string($skin)){
            $skin = new Skin($skinId, $skin);
        }
        parent::setSkin($skin);
        if ($this->spawned) {
            $this->server->updatePlayerListData($this->getUniqueId(), $this->getId(), $this->getDisplayName(), $this->getSkin(), $this->getXuid());
            if(!$this->javaClient){
                \Axiom\Java\Skin\JavaSkinHelper::requestBedrockPlayerJavaSkin($this);
            }
        }
    }

	public function jump() : void{
		(new PlayerJumpEvent($this))->call();
		parent::jump();
	}

	public function setMotion(Vector3 $motion) : bool{
		if(parent::setMotion($motion)){
			$this->broadcastMotion();

			if($this->spawned){
				$pk = new SetActorMotionPacket();
				$pk->entityRuntimeId = $this->id;
				$pk->motion = $motion;
				$pk->tick = 0;
				$this->dataPacket($pk);
			}

			return true;
		}
		return false;
	}

	protected function broadcastMotion() : void{
		$pk = new SetActorMotionPacket();
		$pk->entityRuntimeId = $this->id;
		$pk->motion = $this->getMotion();
		$pk->tick = 0;
		$this->server->broadcastPacket($this->getViewers(), $pk);
	}

	protected function updateMovement(bool $teleport = false) : void{

	}

	protected function tryChangeMovement() : void{

	}

	public function sendAttributes(bool $sendAll = false){
		$entries = $sendAll ? $this->attributeMap->getAll() : $this->attributeMap->needSend();
		if(count($entries) > 0){
			$pk = new UpdateAttributesPacket();
			$pk->entityRuntimeId = $this->id;
			$pk->entries = $entries;
			$this->dataPacket($pk);
			foreach($entries as $entry){
				$entry->markSynchronized();
			}
		}
	}

	public function onUpdate(int $currentTick) : bool{
		if(!$this->loggedIn){
			return false;
		}

		$tickDiff = $currentTick - $this->lastUpdate;

		if($tickDiff <= 0){
			return true;
		}

		$this->messageCounter = 2;

		$this->lastUpdate = $currentTick;

		$this->sendAttributes();

		if(!$this->isAlive() and $this->spawned){
			$this->onDeathUpdate($tickDiff);
			return true;
		}

		$this->timings->startTiming();

		if($this->spawned){
			if($this->server->netherEnabled){
				$inPortalNow = $this->isInsideOfPortal();
				if(!$inPortalNow){
					$this->portalTime = 0;
					$this->portalCooldownTick = 0;
				}elseif($this->server->getTick() < $this->portalCooldownTick){
					$this->portalTime = 0;
				}else{
					if($this->portalTime === 0){
						$this->portalTime = $this->server->getTick();
					}
					if($this->isCreative() || ($this->server->getTick() - $this->portalTime >= 80)){
						$netherLevel = null;
						if($this->server->isLevelLoaded($this->server->netherName) || $this->server->loadLevel($this->server->netherName)){
							$netherLevel = $this->server->getLevelByName($this->server->netherName);
						}

						if($netherLevel instanceof Level){
							if($this->getLevelNonNull() !== $netherLevel){
								$this->fromPos = $this->getPosition();
								$dest = \Axiom\World\PortalLinker::resolveNetherPortalDestination($this->fromPos, $netherLevel, true);
								$this->teleport($this->shouldResPos = $dest);
							}else{
								$overworld = $this->fromPos instanceof Position ? $this->fromPos->getLevelNonNull() : $this->server->getDefaultLevel();
								$dest = \Axiom\World\PortalLinker::resolveNetherPortalDestination($this->getPosition(), $overworld, false, $this->fromPos);
								$this->teleport($this->shouldResPos = $dest);
								$this->fromPos = null;
							}
							$this->portalTime = 0;
							$this->portalCooldownTick = $this->server->getTick() + 100;
						}
					}
				}
			}
			if($this->server->enderEnabled && $this->isInsideOfEndPortal() && $this->server->getTick() >= $this->portalCooldownTick){
				$enderLevel = null;
				if($this->server->isLevelLoaded($this->server->enderName) or $this->server->loadLevel($this->server->enderName)){
					$enderLevel = $this->server->getLevelByName($this->server->enderName);
				}
				if($enderLevel instanceof Level){
					if($this->getLevelNonNull() !== $enderLevel){
						$this->teleport($this->shouldResPos = \Axiom\World\PortalLinker::resolveEndDestination($enderLevel, true));
					}else{
						$this->teleport($this->shouldResPos = \Axiom\World\PortalLinker::resolveEndDestination($this->server->getDefaultLevel(), false));
					}
					$this->portalTime = 0;
					$this->portalCooldownTick = $this->server->getTick() + 100;
				}
			}
			if($this->server->enderEnabled && $this->isInsideOfEndGateway() && $this->server->getTick() >= $this->endGatewayCooldownTick){
				$this->endGatewayCooldownTick = $this->server->getTick() + 60;
				$this->teleport($this->shouldResPos = \Axiom\World\PortalLinker::resolveEndGatewayDestination($this->getPosition(), $this->getLevelNonNull()));
			}
			if($this->server->enderEnabled && !$this->javaClient && $this->getProtocol() < ProtocolInfo::PROTOCOL_90 && ($this->server->getTick() % 4) === 0){
				$this->emitLegacyEndGatewayParticles();
			}
			if($this->getInventory() !== null){
				$this->inventory->getItemInHand()->onUpdate($this);
			}
			if($this->getOffHandInventory() !== null){
				$this->offHandInventory->getItemInHand()->onUpdate($this);
			}
			if($this->javaClient && $this->isUsingItem() && $this->getItemUseDuration() >= 32){
				if($this->inventory->getItemInHand() instanceof Consumable){
					$this->consumeHeldConsumable(true);
				}
			}
			$this->processMostRecentMovements();
			if($this->closed or !$this->isConnected()){
				$this->timings->stopTiming();
				return false;
			}
			$this->motion->x = $this->motion->y = $this->motion->z = 0; 
			if($this->onGround){
				$this->inAirTicks = 0;
			}else{
				$this->inAirTicks += $tickDiff;
			}

			Timings::$timerEntityBaseTick->startTiming();
			$this->entityBaseTick($tickDiff);
			Timings::$timerEntityBaseTick->stopTiming();

			if(!$this->isSpectator() and $this->isAlive()){
				Timings::$playerCheckNearEntitiesTimer->startTiming();
				$this->checkNearEntities();
				Timings::$playerCheckNearEntitiesTimer->stopTiming();
			}

			if($this->isOnFire() or $this->lastUpdate % 10 == 0){
				if($this->isCreative() and !$this->isInsideOfFire()){
					$this->extinguish();
				}
			}

            if($this->getTransactionQueue() !== null){
                $this->getTransactionQueue()->execute();
            }

			if($this->getProtocol() < ProtocolInfo::PROTOCOL_130 and $this->chunkHack > 0){
				--$this->chunkHack;
				if($this->chunkHack === 0){
					$pk = new ChunkRadiusUpdatedPacket();
					$pk->radius = $this->viewDistance;
					$this->sendDataPacket($pk);
				}elseif($this->chunkHack === 1){
					$pk = new ChunkRadiusUpdatedPacket();
					$pk->radius = $this->viewDistance + 1;
					$this->sendDataPacket($pk);
				}
			}
		}

		$this->timings->stopTiming();

		return true;
	}

	protected function doFoodTick(int $tickDiff = 1) : void{
		if($this->isSurvival()){
			parent::doFoodTick($tickDiff);
		}
	}

	public function exhaust(float $amount, int $cause = PlayerExhaustEvent::CAUSE_CUSTOM) : float{
		if($this->isSurvival()){
			return parent::exhaust($amount, $cause);
		}

		return 0.0;
	}

	public function isHungry() : bool{
		return $this->isSurvival() and parent::isHungry();
	}

	public function canBreathe() : bool{
		return $this->isCreative() or parent::canBreathe();
	}

	protected function sendEffectAdd(EffectInstance $effect, bool $replacesOldEffect) : void{
		$pk = new MobEffectPacket();
		$pk->entityRuntimeId = $this->getId();
		$pk->eventId = $replacesOldEffect ? MobEffectPacket::EVENT_MODIFY : MobEffectPacket::EVENT_ADD;
		$pk->effectId = $effect->getId();
		$pk->amplifier = $effect->getAmplifier();
		$pk->particles = $effect->isVisible();
		$pk->duration = $effect->getDuration();
		$pk->tick = $this->server->getTick();
		$pk->ambient = $effect->isAmbient();

		if(\pocketmine\network\NetworkDebugger::isEnabled()){
			\pocketmine\network\NetworkDebugger::log("GAMEPLAY-EFFECT", sprintf(
				"ADD %s@%d event=%d effect=%d amp=%d dur=%d",
				$this->getName(),
				$this->getProtocol(),
				$pk->eventId,
				$pk->effectId,
				$pk->amplifier,
				$pk->duration
			));
		}

		$this->dataPacket($pk);
	}

	protected function sendEffectRemove(EffectInstance $effect) : void{
		$pk = new MobEffectPacket();
		$pk->entityRuntimeId = $this->getId();
		$pk->eventId = MobEffectPacket::EVENT_REMOVE;
		$pk->effectId = $effect->getId();
		$pk->tick = $this->server->getTick();

		if(\pocketmine\network\NetworkDebugger::isEnabled()){
			\pocketmine\network\NetworkDebugger::log("GAMEPLAY-EFFECT", sprintf(
				"REMOVE %s@%d effect=%d",
				$this->getName(),
				$this->getProtocol(),
				$pk->effectId
			));
		}

		$this->dataPacket($pk);
	}

	public function checkNetwork(){
		if(!$this->isOnline()){
			return;
		}

		if($this->nextChunkOrderRun !== PHP_INT_MAX and $this->nextChunkOrderRun-- <= 0){
			$this->nextChunkOrderRun = PHP_INT_MAX;
			$this->orderChunks();
		}

		if(count($this->loadQueue) > 0){
			$this->sendNextChunk();
		}

		if(count($this->batchedPackets) > 0){
			$this->server->batchPackets([$this], $this->batchedPackets, false);
			$this->batchedPackets = [];
		}
	}

	public function canInteract(Vector3 $pos, float $maxDistance, float $maxDiff = M_SQRT3 / 2) : bool{
		$eyePos = $this->getPosition()->add(0, $this->getEyeHeight(), 0);
		if($eyePos->distanceSquared($pos) > $maxDistance ** 2){
			return false;
		}

		$dV = $this->getDirectionVector();
		$eyeDot = $dV->dot($eyePos);
		$targetDot = $dV->dot($pos);
		return ($targetDot - $eyeDot) >= -$maxDiff;
	}

	public function canInteractEntity(Entity $target, float $maxDistance) : bool{
		$eyePos = $this->getPosition()->add(0, $this->getEyeHeight(), 0);
		$bb = $target->getBoundingBox();
		$closest = new Vector3(
			max($bb->minX, min($eyePos->x, $bb->maxX)),
			max($bb->minY, min($eyePos->y, $bb->maxY)),
			max($bb->minZ, min($eyePos->z, $bb->maxZ))
		);
		if($eyePos->distanceSquared($closest) > $maxDistance ** 2){
			return false;
		}
		$center = $target->add(0, $target->height / 2, 0);
		$tolerance = max(M_SQRT3 / 2, ($target->height / 2) + $target->width);
		return $this->canInteract($center, $maxDistance + $target->height, $tolerance);
	}

	protected function initHumanData() : void{
		$this->setNameTag($this->username);
	}

	protected function initEntity() : void{
		parent::initEntity();
		$this->addDefaultWindows();
	}

	public function handleRequestNetworkSettings(RequestNetworkSettingsPacket $packet) : bool{
	    if($this->enableCompression) {
	        return false;
	    }

		$rawProtocol = $packet->getProtocolVersion();
		$this->originalProtocol = $rawProtocol;
		$this->protocol = ProtocolConvertor::convertProtocol($rawProtocol);
		\Axiom\Security\DevClientProbe::recordNetworkSettings($this, $rawProtocol, $this->protocol, ProtocolInfo::isAcceptedProtocol($rawProtocol));
		if(\pocketmine\network\NetworkDebugger::isEnabled()){
			\pocketmine\network\NetworkDebugger::log("MCPE-SETTINGS", "Client " . $this->getName() . " (" . $this->ip . ":" . $this->port . ") requested network settings with protocol " . $rawProtocol . " (mapped " . $this->protocol . ")");
		}
		if(!ProtocolInfo::isAcceptedProtocol($rawProtocol)){
	    	$packet = new PlayStatusPacket();
	    	$packet->status = ($rawProtocol < ProtocolInfo::CURRENT_PROTOCOL ? PlayStatusPacket::LOGIN_FAILED_CLIENT : PlayStatusPacket::LOGIN_FAILED_SERVER);
	    	$packet->setProtocol($this->protocol);

	    	$pk = new BatchPacket();
	    	$pk->setProtocol($this->protocol);
	    	$pk->addPacket($packet);
	    	$pk->compressionEnabled = false;
	    	$this->sendDataPacket($pk, false, true);

			
			$this->close("", $this->server->getLanguage()->translateString("pocketmine.disconnect.incompatibleProtocol", [$rawProtocol ?? "unknown"]), false);

			return true;
		}

		
		$packet = NetworkSettingsPacket::create(
			NetworkSettingsPacket::COMPRESS_EVERYTHING,
			CompressionAlgorithm::ZLIB,
			false,
			0,
			0
		);
		$packet->setProtocol($this->protocol);

		$pk = new BatchPacket();
		$pk->setProtocol($this->protocol);
		$pk->addPacket($packet);
		$pk->compressionEnabled = false;
		$this->sendDataPacket($pk);

        $this->enableCompression = true;

		return true;
	}

	public function handleLogin(LoginPacket $packet) : bool{
		if($this->loggedIn){
			return false;
		}

        $this->protocol = $packet->protocol;
		if(!$packet->isValidProtocol){
			\Axiom\Security\DevClientProbe::recordBedrockLogin($this, $packet, false);
			if($packet->protocol < ProtocolInfo::PROTOCOL_41){
				$this->sendPlayStatus(PlayStatusPacket::LOGIN_FAILED_CLIENT, true);
			}else{
				$this->sendPlayStatus(PlayStatusPacket::LOGIN_FAILED_SERVER, true);
			}

			
			$this->close("", $this->server->getLanguage()->translateString("pocketmine.disconnect.incompatibleProtocol", [$packet->protocol ?? "unknown"]), false);

			return true;
		}

		if(!self::isValidRawUserName($packet->username)){
			$this->close("", "disconnectionScreen.invalidName");

			return true;
		}

        if((isset($packet->clientData["DeviceModel"]) ? $packet->clientData["DeviceModel"] : "") === "Asus xyefon 4"){
			$this->close("", $this->server->getLanguage()->translateString("pocketmine.disconnect.invalidSession", ["%pocketmine.disconnect.invalidSession.badSignature"]));
			
            return true;
        }
        
        if((isset($packet->clientData["ServerAddress"]) ? $packet->clientData["ServerAddress"] : "") === "okda.net:19132"){
			$this->close("", $this->server->getLanguage()->translateString("pocketmine.disconnect.invalidSession", ["%pocketmine.disconnect.invalidSession.badSignature"]));

            return true;
        }
        
        $this->protocol = ProtocolConvertor::convertProtocol($packet->protocol);
        $this->originalProtocol = $packet->protocol;
        $this->chunkProtocol = ProtocolConvertor::convertChunkProtocol($this->protocol);
        $this->craftingProtocol = ProtocolConvertor::convertCraftingProtocol($this->protocol);
		BlockPalette::initPalette($this->protocol);

		$this->username = str_replace(" ", "_", TextFormat::clean($packet->username));
		$this->displayName = $this->username;
		$this->iusername = strtolower($this->username);

		if($packet->locale !== null){
			$this->locale = $packet->locale;
		}

        $this->deviceOS = $packet->clientData["DeviceOS"] ?? null;
        $this->deviceModel = $packet->clientData["DeviceModel"] ?? "";

        $this->vanillaVersion = $packet->clientData["GameVersion"] ?? "";
		\Axiom\Security\DevClientProbe::recordBedrockLogin($this, $packet, true);

		if(count($this->server->getOnlinePlayers()) >= $this->server->getMaxPlayers() and $this->kick("disconnectionScreen.serverFull", false)){
			return true;
		}

		$this->randomClientId = $packet->clientId;

		$this->uuid = UUID::fromString($packet->clientUUID);
		$this->rawUUID = $this->uuid->toBinary();

        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_370){
	    	$animations = [];
	    	foreach($packet->clientData["AnimatedImageData"] ?? [] as $animation){
		    	$animations[] = new SkinAnimation(
		    	    new SkinImage(
		    	        $animation["ImageHeight"] ?? 0,
		    	        $animation["ImageWidth"] ?? 0,
		    	        base64_decode($animation["Image"] ?? "", true)
		    	    ),
		    	    $animation["Type"] ?? 0,
		    	    $animation["Frames"] ?? 0,
		    	    ($this->getProtocol() >= ProtocolInfo::PROTOCOL_419) ? ($animation["AnimationExpression"] ?? 0) : 0
		    	);
	    	}

	    	if($this->getProtocol() === ProtocolInfo::PROTOCOL_390 || $this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
	        	$personaPieces = [];
	        	foreach($packet->clientData["PersonaPieces"] ?? [] as $piece){
		        	$personaPieces[] = new PersonaSkinPiece(
		        	    $piece["PieceId"] ?? "",
		        	    $piece["PieceType"] ?? "",
		        	    $piece["PackId"] ?? "",
		        	    $piece["IsDefault"] ?? false,
		        	    $piece["ProductId"] ?? ""
		        	);
	        	}

	        	$pieceTintColors = [];
	        	foreach($packet->clientData["PieceTintColors"] ?? [] as $tintColor){
		        	$pieceTintColors[] = new PersonaPieceTintColor($tintColor["PieceType"] ?? "", $tintColor["Colors"] ?? []);
	        	}

		    	$armSize = $packet->clientData["ArmSize"] ?? "wide";
		    	$skinColor = isset($packet->clientData["SkinColor"]) ? Color::fromHexString($packet->clientData["SkinColor"]) : new Color(0, 0, 0);
		    	$personaPieces = SplFixedArray::fromArray($personaPieces);
		    	$pieceTintColors = SplFixedArray::fromArray($pieceTintColors);
	    	}else{
	    	    $armSize = "wide";
	    	    $skinColor = new Color(0, 0, 0);
		    	$personaPieces = SplFixedArray::fromArray([]);
		    	$pieceTintColors = SplFixedArray::fromArray([]);
	    	}

	    	$serializedSkin = new SerializedSkin(
		    	$packet->clientData["SkinId"] ?? "",
		    	$packet->clientData["PlayFabId"] ?? "",
		    	new SkinImage(
		    	    $packet->clientData["SkinImageHeight"] ?? 64,
		    	    $packet->clientData["SkinImageWidth"] ?? 64,
		    	    base64_decode($packet->clientData["SkinData"] ?? "", true)
		    	),
		    	$packet->clientData["CapeId"] ?? "",
		    	new SkinImage(
		    	    $packet->clientData["CapeImageHeight"] ?? 0,
		    	    $packet->clientData["CapeImageWidth"] ?? 0,
		    	    base64_decode($packet->clientData["CapeData"] ?? "", true)
		    	),
		    	base64_decode($packet->clientData["SkinResourcePatch"] ?? "", true),
		    	base64_decode($packet->clientData["SkinGeometryData"] ?? "", true),
                base64_decode($packet->clientData["SkinGeometryDataEngineVersion"] ?? "", true),
		    	base64_decode($packet->clientData["AnimationData"] ?? "", true),
		    	$animations,
		    	$packet->clientData["PremiumSkin"] ?? false,
		    	$packet->clientData["PersonaSkin"] ?? false,
		    	$packet->clientData["CapeOnClassicSkin"] ?? false,
		    	null,
		    	$armSize,
		    	$skinColor,
		    	$personaPieces,
		    	$pieceTintColors,
		    	true, 
		    	$packet->clientData["OverrideSkin"] ?? true,
	    	);

	    	$skin = $serializedSkin->toSkin();
        }else{
	    	$skin = new Skin(
		    	$packet->clientData["SkinId"],
		    	base64_decode($packet->clientData["SkinData"], true),
		    	base64_decode($packet->clientData["CapeData"] ?? "", true),
		    	$packet->clientData["SkinGeometryName"] ?? "",
		    	base64_decode($packet->clientData["SkinGeometry"] ?? "", true)
	    	);
        }

		if(!$skin->isValid()){
			$this->close("", "disconnectionScreen.invalidSkin");

			return true;
		}

		$this->setSkin($skin);

		$ev = new PlayerPreLoginEvent($this, "Plugin reason");
		$ev->call();
		if($ev->isCancelled()){
			$this->close("", $ev->getKickMessage());

			return true;
		}

		if(!$this->server->isWhitelisted($this->username) and $this->kick("Server is white-listed", false)){
			return true;
		}

		if(
			($this->isBanned() or $this->server->getIPBans()->isBanned($this->getAddress())) and
			$this->kick("You are banned", false)
		){
			return true;
		}

		$shield = \Axiom\Security\ShieldManager::getInstance();
		if($shield !== null){
			$check = $shield->checkPreLogin($this->ip, $this->username, "bedrock", (string) $this->deviceModel, false);
			if(!$check["allowed"]){
				$this->close("", $check["reason"], false);
				return true;
			}
		}

		if(!$packet->skipVerification && $this->server->getOnlineMode()){
			$this->server->getAsyncPool()->submitTask(new VerifyLoginTask($this, $packet));
		}else{
			$this->onVerifyCompleted($packet, null, true);
		}

		return true;
	}

	public function sendPlayStatus(int $status, bool $immediate = false){
		$pk = new PlayStatusPacket();
		$pk->status = $status;
		$this->sendDataPacket($pk, false, $immediate);
	}

	public function onVerifyCompleted(LoginPacket $packet, ?string $error, bool $signedByMojang) : void{
		if($this->closed){
			return;
		}

		if($error !== null){
			$this->close("", $this->server->getLanguage()->translateString("pocketmine.disconnect.invalidSession", [$error]));
			return;
		}

        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
	    	$xuid = $packet->xuid;

	    	if(!$signedByMojang and $xuid !== ""){
		    	$this->server->getLogger()->warning($this->getName() . " has an XUID, but their login keychain is not signed by Mojang");
		    	$xuid = "";
	    	}

	    	if($xuid === "" or !is_string($xuid)){
		    	if($signedByMojang){
			    	$this->server->getLogger()->error($this->getName() . " should have an XUID, but none found");
		    	}

		    	if($this->server->requiresAuthentication() and $this->kick("disconnectionScreen.notAuthenticated", false)){ 
			    	return;
		    	}

                $this->xboxAuthenticated = false;
		    	$this->server->getLogger()->debug($this->getName() . " is NOT logged into Xbox Live");
	    	}else{
		    	$this->server->getLogger()->debug($this->getName() . " is logged into Xbox Live");
		    	$this->xuid = $xuid;
		    	$this->xboxAuthenticated = true;
	    	}
        }else{
            $this->xboxAuthenticated = $signedByMojang;
            if(!$this->xboxAuthenticated){
		    	if($this->server->requiresAuthentication() and $this->kick("disconnectionScreen.notAuthenticated", false)){ 
			    	return;
		    	}

		    	$this->server->getLogger()->debug($this->getName() . " is NOT logged into Xbox Live");
	    	}else{
		    	$this->server->getLogger()->debug($this->getName() . " is logged into Xbox Live");
	    	}
        }

		$identityPublicKey = base64_decode((string) ($packet->identityPublicKey ?? ""), true);

		if($identityPublicKey === false){
			
			throw new InvalidArgumentException("We should never have reached here if the key is invalid");
		}

		// Skip application layer encryption handshake if transport layer is already encrypted (WebRTC NetherNet DTLS) or 0.14
		if(EncryptionContext::$ENABLED && $this->protocol >= ProtocolInfo::PROTOCOL_81 && $this->protocol < ProtocolInfo::PROTOCOL_2225 && !($this->interface instanceof \pocketmine\network\mcpe\nethernet\NetherNetInterface)){
			$this->server->getAsyncPool()->submitTask(new PrepareEncryptionTask(
				$identityPublicKey,
				function(string $encryptionKey, string $handshakeJwt, string $publicServerKey, string $serverToken) : void{
					if(!$this->isConnected()){
						return;
					}

					$pk = new ServerToClientHandshakePacket();
					$pk->publicKey = $publicServerKey;
					$pk->serverToken = $serverToken;
					$pk->jwt = $handshakeJwt;
					$this->sendDataPacket($pk, false, true); 

                    $this->awaitingEncryptionHandshake = true;

                    if($this->getProtocol() < ProtocolInfo::PROTOCOL_429){
				    	$this->cipher = EncryptionContext::cfb8($encryptionKey);
                    }else{
                        $this->cipher = EncryptionContext::fakeGCM($encryptionKey);
                    }

				    $this->server->getLogger()->debug("Enabled encryption for " . $this->username);
				}
			));
		}else{
			$this->processLogin();
		}
	}

	public function onEncryptionHandshake() : bool{
		if(!$this->awaitingEncryptionHandshake){
			return false;
		}
		$this->awaitingEncryptionHandshake = false;

		$this->server->getLogger()->debug("Encryption handshake completed for " . $this->username);

		$this->processLogin();
		return true;
	}

	public function getCipher(): ?EncryptionContext{
		return $this->cipher;
	}

	public function initializeJavaSession(string $username, UUID $uuid, string $rawUsername = "") : bool{
		if(!self::isValidUserName($username)){
			$this->close("", "Invalid username");
			return false;
		}

		$this->javaClient = true;
		$this->rawUsername = $rawUsername !== "" ? $rawUsername : $username;
		$this->protocol = ProtocolInfo::PROTOCOL_81;
		$javaProto = \Axiom\Java\Protocol\JavaProtocol::isSupported($this->raknetProtocol)
			? $this->raknetProtocol
			: \Axiom\Java\Protocol\JavaProtocol::PROTOCOL_1_21_4;
		$this->originalProtocol = $javaProto;
		$this->chunkProtocol = ProtocolInfo::PROTOCOL_81;
		$this->craftingProtocol = ProtocolInfo::PROTOCOL_81;

		$this->username = str_replace(" ", "_", TextFormat::clean($username));
		$this->displayName = $this->username;
		$this->iusername = strtolower($this->username);
		$this->deviceOS = 7;
		$this->deviceModel = "Java Edition";
		$this->vanillaVersion = \Axiom\Java\Protocol\JavaProtocol::versionName($javaProto);
		$this->randomClientId = 0;
		$this->uuid = $uuid;
		$this->rawUUID = $uuid->toBinary();

		if(count($this->server->getOnlinePlayers()) >= $this->server->getMaxPlayers() && $this->kick("Server is full", false)){
			return false;
		}

		$javaSess = \Axiom\Java\JavaInterface::getSessionForPlayer($this);
		\Axiom\Security\DevClientProbe::recordJavaLogin($this, $javaSess);
		if($javaSess !== null && $javaSess->getBedrockSkin() !== null){
			$this->setSkin($javaSess->getBedrockSkin());
		}else{
			$skinPath = \pocketmine\RESOURCE_PATH . "vanilla/skins/steve.skindata";
			$skinBytes = is_file($skinPath) ? file_get_contents($skinPath) : false;
			if(!is_string($skinBytes) || strlen($skinBytes) !== 16384){
				$skinBytes = str_repeat("\x00", 16384);
			}
			$this->setSkin(new Skin("Standard_Steve", $skinBytes));
		}

		$ev = new PlayerPreLoginEvent($this, "Plugin reason");
		$ev->call();
		if($ev->isCancelled()){
			$this->close("", $ev->getKickMessage());
			return false;
		}

		if(!$this->server->isWhitelisted($this->username) && $this->kick("Server is white-listed", false)){
			return false;
		}

		if(($this->isBanned() || $this->server->getIPBans()->isBanned($this->getAddress())) && $this->kick("You are banned", false)){
			return false;
		}

		$this->processLogin();
		if(!$this->isClosed() && $this->loggedIn){
			$this->resourcePacksDone = true;
			$this->haveAllPacks = true;
			if(!$this->constructed){
				$this->completeLoginSequence();
			}
		}
		return !$this->isClosed();
	}

	protected function processLogin(){
		foreach($this->server->getLoggedInPlayers() as $p){
			if($p !== $this and ($p->iusername === $this->iusername or $this->getUniqueId()->equals($p->getUniqueId()))){
				if(!$p->kick("logged in from another location")){
					$this->close($this->getLeaveMessage(), "Logged in from another location");

					return;
				}
			}
		}

		$this->namedtag = $this->server->getOfflinePlayerData($this->username);

		$this->playedBefore = ($this->getLastPlayed() - $this->getFirstPlayed()) > 1; 
		$this->namedtag->setString("NameTag", $this->username);

		$this->gamemode = $this->namedtag->getInt("playerGameType", self::SURVIVAL) & 0x03;
		if($this->server->getForceGamemode()){
			$this->gamemode = $this->server->getGamemode();
			$this->namedtag->setInt("playerGameType", $this->gamemode);
		}

		$this->allowFlight = $this->isCreative();
		$this->keepMovement = $this->isSpectator() || $this->allowMovementCheats();

		if(($level = $this->server->getLevelByName($this->namedtag->getString("Level", "", true))) === null){
			$this->setLevel($this->server->getDefaultLevel());
			$this->namedtag->setString("Level", $this->level->getFolderName());
			$spawnLocation = $this->level->getSafeSpawn();
			$this->namedtag->setTag(new ListTag("Pos", [
				new DoubleTag("", $spawnLocation->x),
				new DoubleTag("", $spawnLocation->y),
				new DoubleTag("", $spawnLocation->z)
			]));
		}else{
			$this->setLevel($level);
		}

		$this->achievements = [];

		$achievements = $this->namedtag->getCompoundTag("Achievements") ?? [];
		foreach($achievements as $achievement){
			$this->achievements[$achievement->getName()] = $achievement->getValue() !== 0;
		}

		$this->sendPlayStatus(PlayStatusPacket::LOGIN_SUCCESS);

		$this->loggedIn = true;
		$this->server->onPlayerLogin($this);

		
		if(!$this->javaClient && $this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$pk = new ResourcePacksInfoPacket();
			if($this->server->areResourcePacksEnabled()){
				$manager = $this->server->getResourcePackManager($this->getOriginalProtocol());
				$pk->resourcePackEntries = $manager->getResourceStack();
				$pk->cdnUrls = $manager->getCdnUrls();
				$pk->mustAccept = $manager->resourcePacksRequired();
			}else{
				$pk->resourcePackEntries = [];
				$pk->mustAccept = false;
			}
	    	$pk->forceDisableVibrantVisuals = false;
	    	$pk->worldTemplateId = UUID::fromBinary(str_repeat("\x00", 16), 0);
	    	$pk->worldTemplateVersion = "";
	    	$this->dataPacket($pk);
		}else{
			$this->resourcePacksDone = true;
			$this->haveAllPacks = true;
		    $this->completeLoginSequence();
		}
	}

	public function handleResourcePackClientResponse(ResourcePackClientResponsePacket $packet) : bool{
		if($this->resourcePacksDone){
			return false;
		}
		switch($packet->status){
			case ResourcePackClientResponsePacket::STATUS_REFUSED:
				$manager = $this->server->getResourcePackManager($this->getOriginalProtocol());
				if($this->server->areResourcePacksEnabled() && $manager->resourcePacksRequired()){
					$this->close("", "You must accept resource packs to join this server.", true);
					break;
				}
				$this->haveAllPacks = true;
				$pk = new ResourcePackStackPacket();
				$pk->resourcePackStack = [];
				$pk->mustAccept = false;
				$pk->baseGameVersion = $this->vanillaVersion !== "" ? $this->vanillaVersion : ProtocolInfo::MINECRAFT_VERSION_NETWORK;
				$pk->experiments = new Experiments([], false);
				$pk->useVanillaEditorPacks = false;
				$this->dataPacket($pk);
				break;
			case ResourcePackClientResponsePacket::STATUS_SEND_PACKS:
				if(!$this->server->areResourcePacksEnabled()){
					$this->close("", "disconnectionScreen.resourcePack", true);
					return false;
				}
				$manager = $this->server->getResourcePackManager($this->getOriginalProtocol());
				$chunkSize = $this->server->getResourcePackChunkSize();
				foreach($packet->packIds as $uuid){
					
					$splitPos = strpos($uuid, "_");
					if($splitPos !== false){
						$uuid = substr($uuid, 0, $splitPos);
					}

					$pack = $manager->getPackById($uuid);
					if(!($pack instanceof ResourcePack)){
						
						$this->close("", "disconnectionScreen.resourcePack", true);
						$this->server->getLogger()->debug("Got a resource pack request for unknown pack with UUID " . $uuid . ", available packs: " . implode(", ", $manager->getPackIdList()));

						return false;
					}

					$pk = new ResourcePackDataInfoPacket();
					$pk->packId = $pack->getPackId();
					$pk->maxChunkSize = $chunkSize; 
					$pk->chunkCount = (int) ceil($pack->getPackSize() / $chunkSize);
					$pk->compressedPackSize = $pack->getPackSize();
					$pk->sha256 = $pack->getSha256();
					$this->dataPacket($pk);
				}

				break;
			case ResourcePackClientResponsePacket::STATUS_HAVE_ALL_PACKS:
				$this->haveAllPacks = true;
				$pk = new ResourcePackStackPacket();
				$manager = $this->server->getResourcePackManager($this->getOriginalProtocol());
				$pk->resourcePackStack = $this->server->areResourcePacksEnabled() ? $manager->getResourceStack() : [];
				
				
				
				$pk->mustAccept = false;
				$pk->baseGameVersion = $this->vanillaVersion !== "" ? $this->vanillaVersion : ProtocolInfo::MINECRAFT_VERSION_NETWORK;
				$pk->experiments = new Experiments([], false);
				$pk->useVanillaEditorPacks = false;
				$this->dataPacket($pk);
				break;
			case ResourcePackClientResponsePacket::STATUS_COMPLETED:
				if($this->haveAllPacks){
			    	$this->resourcePacksDone = true;
			    	$this->completeLoginSequence();
				}
				break;
			default:
				return false;
		}

		return true;
	}

	protected function completeLoginSequence(){
		$pos = $this->namedtag->getListTag("Pos")->getAllValues();
		$this->level->registerChunkLoader($this, ((int) floor($pos[0])) >> 4, ((int) floor($pos[2])) >> 4, true);
		$this->usedChunks[Level::chunkHash((((int) floor($pos[0])) >> 4), (((int) floor($pos[2])) >> 4))] = false;

		parent::__construct($this->level, $this->namedtag);
		$ev = new PlayerLoginEvent($this, "Plugin reason");
		$ev->call();
		if($ev->isCancelled()){
			$this->close($this->getLeaveMessage(), $ev->getKickMessage());

			return;
		}

		if(!$this->hasValidSpawnPosition()){
			if(($level = $this->server->getLevelByName($this->namedtag->getString("SpawnLevel", ""))) instanceof Level){
				$this->spawnPosition = new Position($this->namedtag->getInt("SpawnX"), $this->namedtag->getInt("SpawnY"), $this->namedtag->getInt("SpawnZ"), $level);
			}else{
				$this->spawnPosition = $this->level->getSafeSpawn();
			}
		}

		$spawnPosition = $this->getSpawn();

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			$this->sendDataPacket(new JigsawStructureDataPacket());
			$this->sendDataPacket(new VoxelShapesPacket());
		}

		$pk = new StartGamePacket();
		$pk->entityUniqueId = $this->id;
		$pk->entityRuntimeId = $this->id;
		$pk->playerGamemode = Player::gamemodeToNetworkId($this->gamemode, $this->getProtocol());

		$pk->playerPosition = $this->getOffsetPosition($this);

		$pk->pitch = $this->pitch;
		$pk->yaw = $this->yaw;
		$pk->seed = -1;
		$pk->spawnSettings = new SpawnSettings(SpawnSettings::BIOME_TYPE_DEFAULT, "", $this->getClientFriendlyDimension($this->level->getDimensionId())); 
		$pk->worldGamemode = Player::gamemodeToNetworkId($this->server->getGamemode(), $this->getProtocol());
		$pk->difficulty = $this->level->getDifficulty();
		$pk->spawnX = $spawnPosition->getFloorX();
		$pk->spawnY = $spawnPosition->getFloorY();
		$pk->spawnZ = $spawnPosition->getFloorZ();
		$pk->hasAchievementsDisabled = true;
		$pk->time = $this->level->getTime();
		$pk->eduEditionOffer = 0;
		$pk->eduMode = false;
		$pk->rainLevel = 0; 
		$pk->lightningLevel = 0;
		$pk->commandsEnabled = true;
		$pk->levelId = "";
		$pk->worldName = $this->server->getMotd();
		$pk->experiments = new Experiments([], false);
		$pk->playerMovementSettings = new PlayerMovementSettings(
			ServerAuthMovementMode::SERVER_AUTHORITATIVE_V3,
			0,
			$this->getProtocol() >= ProtocolInfo::PROTOCOL_428
		);
		$pk->isMovementServerAuthoritative = true;
		$pk->serverSoftwareVersion = sprintf("%s %s", NAME, VERSION);
		$pk->playerActorProperties = new CompoundTag("");
		$pk->blockPaletteChecksum = 0; 
		$pk->worldTemplateId = UUID::fromBinary(str_repeat("\x00", 16), 0);
		$pk->networkPermissions = new NetworkPermissions(disableClientSounds: true);
		$pk->vanillaVersion = $this->vanillaVersion !== "" ? $this->vanillaVersion : ProtocolInfo::MINECRAFT_VERSION_NETWORK;
		$this->dataPacket($pk);

		if($this->getProtocol() < ProtocolInfo::PROTOCOL_110){
			$this->sendGamemode();
		}

        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_331){
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_776){
				$palette = ItemPalette::getPalette($this->getProtocol());
				$this->sendDataPacket(ItemRegistryPacket::create($palette::getEntries()));
			}
	    	$this->sendDataPacket(new AvailableActorIdentifiersPacket());
	    	$this->sendDataPacket(BiomeDefinitionPalette::getBiomeDefinitionListPacket($this->getProtocol()));
        }

		$this->level->sendTime($this);

		$this->sendAttributes(true);
		$this->setNameTagVisible();
		$this->setNameTagAlwaysVisible();
		$this->setCanClimb();
		$this->setImmobile(); 

		$this->server->getLogger()->info($this->getServer()->getLanguage()->translateString("pocketmine.player.logIn", [
			TextFormat::GREEN . $this->username . TextFormat::WHITE,
			$this->ip,
			$this->port,
			$this->id,
			$this->level->getName(),
			round($this->x, 4),
			round($this->y, 4),
			round($this->z, 4),
			TextFormat::RED . $this->vanillaVersion . TextFormat::WHITE,
			TextFormat::AQUA . $this->deviceModel . TextFormat::WHITE,
			$this->deviceOS,
			$this->getProtocol(),
			$this->getOriginalProtocol(),
			TextFormat::AQUA . $this->getClientId() . TextFormat::WHITE
		]));

		if($this->isOp()){
			$this->setRemoveFormat(false);
		}

		$this->sendCommandData();
		$this->syncAbilitiesAndAdventureSettings();
		$this->sendPotionEffects($this);
		$this->sendData($this);

		$this->sendAllInventories();
		$this->inventory->sendCreativeContents();
		$this->inventory->sendHeldItem($this);
        $this->server->getCraftingManager()->requestCraftingDataPacket($this);

		$this->level->getWeather()->sendWeather($this);

		$this->server->addOnlinePlayer($this);
		$this->server->sendFullPlayerListData($this);
		if(!$this->javaClient){
			\Axiom\Java\Skin\JavaSkinHelper::requestBedrockPlayerJavaSkin($this);
		}
    }

	public function chat(string $message) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return false;
		}

		$this->doCloseInventory(false);

		
		$maxTotalLength = $this->messageCounter * (self::MAX_CHAT_BYTE_LENGTH + 1);
		if(strlen($message) > $maxTotalLength){
			return false;
		}

		$message = TextFormat::clean($message, $this->removeFormat);
		foreach(explode("\n", $message, $this->messageCounter + 1) as $messagePart){
		    if(trim($messagePart) !== "" && strlen($messagePart) <= self::MAX_CHAT_BYTE_LENGTH && mb_strlen($messagePart, 'UTF-8') <= self::MAX_CHAT_CHAR_LENGTH && $this->messageCounter-- > 0){
				if(strpos($messagePart, './') === 0){
					$messagePart = substr($messagePart, 1);
				}

				$ev = new PlayerCommandPreprocessEvent($this, $messagePart);
				$ev->call();

				if($ev->isCancelled()){
					break;
				}

				if(strpos($ev->getMessage(), "/") === 0){
					Timings::$playerCommandTimer->startTiming();
					$this->server->dispatchCommand($ev->getPlayer(), substr($ev->getMessage(), 1));
					Timings::$playerCommandTimer->stopTiming();
				}else{
					$ev = new PlayerChatEvent($this, $ev->getMessage());
					$ev->call();
					if(!$ev->isCancelled()){
						$this->server->broadcastMessage($this->getServer()->getLanguage()->translateString($ev->getFormat(), [$ev->getPlayer()->getDisplayName(), $ev->getMessage()]), $ev->getRecipients());
					}
				}
			}
		}

		return true;
	}

  public function removeBlock(Vector3 $blockVector) : bool{
        if($this->isSpectator()){
            return true;
        }
		// Flush pending transactions & close external container windows before breaking a block
		// so delayed container packets cannot race with container break drops.
		$this->doCloseInventory(true);
		$this->removeAllWindows(false);

		$item = $this->inventory->getItemInHand();
		$oldItem = clone $item;
		$target = $this->level->getBlock($blockVector);

		if(\Axiom\Security\AntiCheatManager::checkBreakBlock($this, $blockVector, $target, $item) and $this->canInteract($blockVector->add(0.5, 0.5, 0.5), $this->isCreative() ? 13 : 7) and $this->level->useBreakOn($blockVector, $item, $this, true)){
			if($this->isSurvival()){
				if(!$item->equalsExact($oldItem)){
					$this->inventory->setItemInHand($item);
					$this->inventory->sendHeldItem($this->hasSpawned);
				}

				$this->exhaust(0.025, PlayerExhaustEvent::CAUSE_MINING);
			}
			return true;
		}

		$this->inventory->sendContents($this);
		$this->inventory->sendHeldItem($this);

		$target = $this->level->getBlock($blockVector);
		$blocks = $target->getAllSides();
		$blocks[] = $target;

		$this->level->sendBlocks([$this], $blocks, UpdateBlockPacket::FLAG_ALL_PRIORITY);

		foreach($blocks as $b){
			$tile = $this->level->getTile($b);
			if($tile instanceof Spawnable){
				$tile->spawnTo($this);
			}
		}

		return true;
    }

	public function attackBlock(Vector3 $pos, int $face) : bool{
		if($pos->distanceSquared($this) > 10000){
			return false;
		}
		\Axiom\Security\AntiCheatManager::recordStartBreak($this, $pos);

		$target = $this->level->getBlock($pos);

		$ev = new PlayerInteractEvent($this, $this->inventory->getItemInHand(), $target, null, $face, PlayerInteractEvent::LEFT_CLICK_BLOCK);
		if($this->level->checkSpawnProtection($this, $target)){
			$ev->setCancelled();
		}

		$ev->call();

        if(!$this->isConnected()){
            return true;
        }

		if($ev->isCancelled()){
			$this->inventory->sendHeldItem($this);
			return false;
		}

		if($target->onAttack($this->inventory->getItemInHand(), $face, $this)){
			return true;
		}

		$block = $target->getSide($face);
		if($block->getId() === Block::FIRE){
			$this->level->setBlock($block, BlockFactory::get(Block::AIR));
			return true;
		}

		if(!$this->isCreative()){
			
			$breakTime = ceil($target->getBreakTime($this->inventory->getItemInHand()) * 20);
			if($breakTime > 0){
				$this->level->broadcastLevelEvent($pos, LevelEventPacket::EVENT_BLOCK_START_BREAK, (int) (65535 / $breakTime));
			}
		}

		return true;
    }

    private function emitLegacyEndGatewayParticles() : void{
		$level = $this->getLevelNonNull();
		if($level->getDimensionId() !== 2 && strtolower($level->getFolderName()) !== "ender"){
			return;
		}
		// Classic 0.14 - 0.15.10 swirling portal particles on Exit Portal (0, y, 0)
		if((($this->x * $this->x) + ($this->z * $this->z)) <= (34.0 * 34.0)){
			for($y = 55; $y <= 82; ++$y){
				if($level->getBlockIdAt(1, $y, 0) === Block::END_PORTAL){
					for($k = 0; $k < 6; ++$k){
						$px = mt_rand(-20, 20) / 10.0;
						$pz = mt_rand(-20, 20) / 10.0;
						if(($px * $px + $pz * $pz) <= 4.2 && ($px * $px + $pz * $pz) >= 0.7){
							$level->addParticle(new PortalParticle(new Vector3($px + 0.5, $y + 0.45, $pz + 0.5)), [$this]);
						}
					}
					break;
				}
			}
		}

		foreach([[72, 0], [1024, 0]] as [$gx, $gz]){
			$dx = $this->x - ($gx + 0.5);
			$dz = $this->z - ($gz + 0.5);
			if(($dx * $dx + $dz * $dz) > (44.0 * 44.0)){
				continue;
			}
			for($y = 55; $y <= 82; ++$y){
				if($level->getBlockIdAt($gx, $y, $gz) === Block::END_GATEWAY){
					$cx = $gx + 0.5;
					$cy = $y + 0.5;
					$cz = $gz + 0.5;
					// Dense 1x1x1 glowing star-void cube inside the gateway block
					for($sx = -1; $sx <= 1; $sx += 2){
						for($sy = -1; $sy <= 1; $sy += 2){
							for($sz = -1; $sz <= 1; $sz += 2){
								$level->addParticle(new DustParticle(new Vector3($cx + $sx * 0.42, $cy + $sy * 0.42, $cz + $sz * 0.42), 95, 20, 175), [$this]);
							}
						}
					}
					for($i = 0; $i < 6; ++$i){
						$ox = mt_rand(-40, 40) / 100.0;
						$oy = mt_rand(-40, 40) / 100.0;
						$oz = mt_rand(-40, 40) / 100.0;
						$level->addParticle(new DustParticle(new Vector3($cx + $ox, $cy + $oy, $cz + $oz), 140, 40, 225), [$this]);
						if(($i & 1) === 0){
							$level->addParticle(new PortalParticle(new Vector3($cx + $ox, $cy + $oy, $cz + $oz)), [$this]);
						}
					}
					// Tall vertical magenta/violet beacon beam upward & downward from the 1x1x1 gateway for classic 0.14 - 0.15
					$phase = ($this->server->getTick() >> 2) % 3;
					$maxUp = min(130.0, max(24.0, 254.0 - $cy));
					for($by = 1.2 + ($phase * 0.4); $by <= $maxUp; $by += ($by < 24.0 ? 1.2 : 2.8)){
						$bright = ((int) $by % 2 === 0);
						$r = $bright ? 225 : 175;
						$g = $bright ? 120 : 50;
						$b = 255;
						$level->addParticle(new DustParticle(new Vector3($cx, $cy + $by, $cz), $r, $g, $b), [$this]);
					}
					for($by = 1.2; $by <= 4.0; $by += 1.4){
						$level->addParticle(new DustParticle(new Vector3($cx, $cy - $by, $cz), 185, 65, 245), [$this]);
					}
					break;
				}
			}
		}
	}

    private function isSlapperEntity(Entity $target) : bool{
		if($target instanceof self){
			return false;
		}
		$class = get_class($target);
		if(stripos($class, "slapper\\") === 0 || stripos($class, "npc\\entitys\\") === 0 || stripos($class, "npc\\") === 0){
			return true;
		}
		return $target instanceof Human && $target->namedtag->hasTag("Commands");
	}

	private function triggerSlapperClick(Entity $target, bool $clearClientHurtState = false) : bool{
		if(!$this->canInteractEntity($target, 8)){
			return true;
		}
		$this->lastSlapperClickTick = $this->server->getTick();
		$this->lastCancelledAttackTick = $this->lastSlapperClickTick;
		$ev = new EntityDamageByEntityEvent($this, $target, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 0.0, [], 0.0);
		$target->attack($ev);
		if($clearClientHurtState && !$target->isClosed() && $target->isAlive()){
			$target->despawnFrom($this);
			$target->spawnTo($this);
		}
		return true;
	}

    public function attackEntity(Entity $target) : bool{
		if($target->isClosed() || !$target->isAlive()){
			return true;
		}

		if(!$this->javaClient && $this->getProtocol() < ProtocolInfo::PROTOCOL_90 && $this->isSlapperEntity($target)){
			return $this->triggerSlapperClick($target, true);
		}

		if($target instanceof ItemEntity or $target instanceof Arrow){
			$this->kick("Attempting to attack an invalid entity");
			$this->server->getLogger()->warning($this->getServer()->getLanguage()->translateString("pocketmine.player.invalidEntity", [$this->getName()]));
			return false;
		}

		$cancelled = false;

		$maxCps = $this->server->combatMaxCps ?? 20;
		if($maxCps > 0){
			$now = microtime(true);
			$this->combatClickWindow[] = $now;
			while(!empty($this->combatClickWindow) && ($now - $this->combatClickWindow[0]) > 1.0){
				array_shift($this->combatClickWindow);
			}
			if(count($this->combatClickWindow) > $maxCps){
				$cancelled = true;
			}
		}

		$heldItem = $this->inventory->getItemInHand();

		$baseReach = $this->server->combatMaxReach ?? 4.5;
		$pingAllowance = min(1.5, max(0, $this->getPing()) / 160.0);
		$effectiveReach = $baseReach + ($this->isCreative() ? 2.5 : $pingAllowance);

		if($this->isSpectator()){
			$cancelled = true;
		}elseif(!$this->canInteractEntity($target, $effectiveReach) || !\Axiom\Security\AntiCheatManager::checkCombat($this, $target, $effectiveReach)){
			$cancelled = true;
		}elseif($target instanceof Player){
			if(!$this->server->getConfigBool("pvp") || $target->isCreative()){
				$cancelled = true;
			}
		}

		$knockBack = 0.40;
		if($this->isSprinting()){
			$knockBack = 0.44;
		}

		$ev = new EntityDamageByEntityEvent($this, $target, EntityDamageEvent::CAUSE_ENTITY_ATTACK, $heldItem->getAttackPoints(), [], $knockBack);
		$ev->setAttackCooldown($this->server->combatCooldownTicks ?? 8);

		$meleeEnchantmentDamage = 0;
		$meleeEnchantments = [];
		foreach($heldItem->getEnchantments() as $enchantment){
			$type = $enchantment->getType();
			if($type instanceof MeleeWeaponEnchantment and $type->isApplicableTo($target)){
				$meleeEnchantmentDamage += $type->getDamageBonus($enchantment->getLevel());
				$meleeEnchantments[] = $enchantment;
			}
		}
		$ev->setModifier($meleeEnchantmentDamage, EntityDamageEvent::MODIFIER_WEAPON_ENCHANTMENTS);

		if($cancelled){
			$ev->setCancelled();
		}

		if(!$this->isSprinting() and !$this->isFlying() and $this->fallDistance > 0 and !$this->hasEffect(Effect::BLINDNESS) and !$this->isUnderwater()){
			$ev->setModifier($ev->getFinalDamage() / 2, EntityDamageEvent::MODIFIER_CRITICAL);
		}

		$target->attack($ev);

		if(\pocketmine\network\NetworkDebugger::isEnabled()){
			$targetName = $target instanceof Living ? $target->getName() : basename(str_replace("\\", "/", get_class($target)));
			\pocketmine\network\NetworkDebugger::log("GAMEPLAY-COMBAT", sprintf(
				"ATTACK %s@%d -> %s#%d dmg=%.2f final=%.2f cancelled=%s preCancel=%s",
				$this->getName(),
				$this->getProtocol(),
				$targetName,
				$target->getId(),
				$ev->getBaseDamage(),
				$ev->getFinalDamage(),
				$ev->isCancelled() ? "true" : "false",
				$cancelled ? "true" : "false"
			));
		}

		if($ev->isCancelled()){
			$this->lastCancelledAttackTick = $this->server->getTick();
			if($heldItem instanceof Durable and $this->isSurvival()){
				$this->inventory->sendContents($this);
			}
			$this->level->broadcastLevelSoundEvent($target, LevelSoundEventPacket::SOUND_ATTACK_NODAMAGE);
			return true;
		}

		$armSwing = new AnimatePacket();
		$armSwing->action = AnimatePacket::ACTION_SWING_ARM;
		$armSwing->entityRuntimeId = $this->getId();
		$this->server->broadcastPacket($this->getViewers(), $armSwing);

		$soundPos = $target->add(0, $target->height / 2, 0);

		if($ev->getModifier(EntityDamageEvent::MODIFIER_CRITICAL) > 0){
			$this->level->broadcastLevelSoundEvent($soundPos, LevelSoundEventPacket::SOUND_ATTACK_STRONG);

			$pk = new AnimatePacket();
			$pk->action = AnimatePacket::ACTION_CRITICAL_HIT;
			$pk->entityRuntimeId = $target->getId();
			$this->server->broadcastPacket($target->getViewers(), $pk);
			if($target instanceof Player){
				$target->dataPacket($pk);
			}
			$this->dataPacket($pk);
		}else{
			$this->level->broadcastLevelSoundEvent($soundPos, LevelSoundEventPacket::SOUND_ATTACK);
		}

		if($ev->getModifier(EntityDamageEvent::MODIFIER_WEAPON_ENCHANTMENTS) > 0){
			$pk2 = new AnimatePacket();
			$pk2->action = AnimatePacket::ACTION_MAGICAL_CRITICAL_HIT;
			$pk2->entityRuntimeId = $target->getId();
			$this->server->broadcastPacket($target->getViewers(), $pk2);
			if($target instanceof Player){
				$target->dataPacket($pk2);
			}
			$this->dataPacket($pk2);
		}

		foreach($meleeEnchantments as $enchantment){
			$type = $enchantment->getType();
			assert($type instanceof MeleeWeaponEnchantment);
			$type->onPostAttack($this, $target, $enchantment->getLevel());
		}

		if($this->isAlive()){
			
			
			if($heldItem->onAttackEntity($target) and $this->isSurvival()){ 
				$this->inventory->setItemInHand($heldItem);
			}

			$this->exhaust(0.3, PlayerExhaustEvent::CAUSE_ATTACK);
		}

		return true;
    }

	public function handleCommandStep(CommandStepPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

		$commandText = $packet->command;
		if($packet->inputJson !== null){
			if(is_countable($packet->inputJson)){
				if(count($packet->inputJson) > self::MAX_INPUT_JSON){
					throw new InvalidArgumentException("Too many inputJson in CommandStepPacket");
				}
			}
			foreach($packet->inputJson as $arg){ 
				if(!is_object($arg)) 
			    	$commandText .= " " . $arg;
			}
		}

        $this->chat("/" . $commandText);

		return true;
	}

	public function handleMovePlayer(MovePlayerPacket $packet) : bool{
		return $this->updateNextPosition($packet->position, $packet->yaw, $packet->headYaw, $packet->pitch);
	}

    public function handlePlayerAuthInput(PlayerAuthInputPacket $packet) : bool{
        $rawPos = $packet->getPosition();
        $rawYaw = $packet->getYaw();
        $rawPitch = $packet->getPitch();
        $this->setMoveStrafing($packet->getMoveVecX());
        $this->setMoveForward($packet->getMoveVecZ());

        $hasMoved =
            $this->lastPlayerAuthInputPosition === null ||
            !$this->lastPlayerAuthInputPosition->equals($rawPos) ||
            $rawYaw !== $this->lastPlayerAuthInputYaw ||
            $rawPitch !== $this->lastPlayerAuthInputPitch;

        if($hasMoved){
            $this->lastPlayerAuthInputPosition = $rawPos;
            $this->lastPlayerAuthInputYaw = $rawYaw;
            $this->lastPlayerAuthInputPitch = $rawPitch;

            $this->updateNextPosition($rawPos, $rawYaw, $rawYaw, $rawPitch);

            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_649 && $this->isRiding()){
                $entity = $this->getRidingEntity();
                if($entity instanceof \pocketmine\entity\passive\AbstractHorse){
                    if($entity->isTamed() && $entity->isSaddled()){
                        $vehicle = $packet->getVehicleInfo();
                        if($vehicle !== null && $vehicle->getPredictedVehicleActorUniqueId() === $entity->getId()){
                            $yaw = $this->getProtocol() >= ProtocolInfo::PROTOCOL_662 ? $vehicle->getVehicleRotationZ() : $rawYaw;
                            $entity->applyClientPredictedRiderPos($rawPos, (float) $yaw);
                        }
                    }
                }elseif($entity !== null){
                    $vehicle = $packet->getVehicleInfo();
                    if($vehicle !== null && $vehicle->getPredictedVehicleActorUniqueId() === $entity->getId()){
                        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_662){
                            $yaw = fmod($vehicle->getVehicleRotationZ(), 360);
                        }else{
                            $yaw = fmod($rawYaw, 360);
                        }

                        $entity->setClientPositionAndRotation($rawPos, $yaw, 0, 3, true);
                    }
                }
            }
        }

        $inputFlags = $packet->getInputFlags();
        if($inputFlags !== $this->lastPlayerAuthInputFlags){
            $this->lastPlayerAuthInputFlags = $inputFlags;

            $sneaking = $this->resolveOnOffInputFlags($inputFlags, PlayerAuthInputFlags::START_SNEAKING, PlayerAuthInputFlags::STOP_SNEAKING);
            $sprinting = $this->resolveOnOffInputFlags($inputFlags, PlayerAuthInputFlags::START_SPRINTING, PlayerAuthInputFlags::STOP_SPRINTING);
            if($sprinting === null && !$this->isSprinting() && $packet->hasFlag(PlayerAuthInputFlags::SPRINT_DOWN) && $packet->hasFlag(PlayerAuthInputFlags::UP)){
                $sprinting = true;
            }
            $swimming = $this->resolveOnOffInputFlags($inputFlags, PlayerAuthInputFlags::START_SWIMMING, PlayerAuthInputFlags::STOP_SWIMMING);
            $crawling = $this->resolveOnOffInputFlags($inputFlags, PlayerAuthInputFlags::START_CRAWLING, PlayerAuthInputFlags::STOP_CRAWLING);
            $gliding = $this->resolveOnOffInputFlags($inputFlags, PlayerAuthInputFlags::START_GLIDING, PlayerAuthInputFlags::STOP_GLIDING);
            $flying = $this->resolveOnOffInputFlags($inputFlags, PlayerAuthInputFlags::START_FLYING, PlayerAuthInputFlags::STOP_FLYING);
            $mismatch =
                ($sneaking !== null && !$this->toggleSneak($sneaking)) |
                ($sprinting !== null && !$this->toggleSprint($sprinting)) |
                ($swimming === true) |
                ($crawling === true) |
                ($gliding !== null && !$this->toggleGlide($gliding)) |
                ($flying !== null && !$this->toggleFlight($flying));
            if($swimming !== null){
                $this->setSwimming(false);
            }
            if((bool) $mismatch){
                $this->sendData([$this]);
            }

            $riding = $this->getRidingEntity();
            if($riding instanceof \pocketmine\entity\passive\AbstractHorse && $riding->isSaddled()){
                $jumpHeld = $packet->hasFlag(PlayerAuthInputFlags::START_JUMPING) || $packet->hasFlag(PlayerAuthInputFlags::JUMP_PRESSED_RAW) || $packet->hasFlag(PlayerAuthInputFlags::JUMP_DOWN) || $packet->hasFlag(PlayerAuthInputFlags::JUMP_CURRENT_RAW);
                if($jumpHeld && !$packet->hasFlag(PlayerAuthInputFlags::JUMP_RELEASED_RAW)){
                    if(!$riding->isChargingJump()){
                        $riding->beginJumpCharge();
                    }
                }elseif($riding->isChargingJump()){
                    $riding->tickJumpCharge(false);
                }
            }elseif($packet->hasFlag(PlayerAuthInputFlags::START_JUMPING)){
                $this->jump();
            }
            if($packet->hasFlag(PlayerAuthInputFlags::MISSED_SWING)){
                $this->missSwing();
            }
        }

        $packetHandled = true;

        $blockActions = $packet->getBlockActions();
        if($blockActions !== null){
            if(count($blockActions) > 50){
                $this->server->getLogger()->debug("Too many block actions in PlayerAuthInputPacket from " . $this->getName());
                return false;
            }
            foreach($blockActions as $k => $blockAction){
                $actionHandled = false;
                if($blockAction instanceof PlayerBlockActionStopBreak){
                    $actionHandled = $this->handlePlayerActionFromData($blockAction->getActionType(), new Vector3(0, 0, 0), Vector3::SIDE_DOWN);
                }elseif($blockAction instanceof PlayerBlockActionWithBlockInfo){
                    $actionHandled = $this->handlePlayerActionFromData($blockAction->getActionType(), new Vector3($blockAction->getX(), $blockAction->getY(), $blockAction->getZ()), $blockAction->getFace());
                }

                if(!$actionHandled){
                    $packetHandled = false;
                    $this->server->getLogger()->debug("Unhandled player block action at offset $k in PlayerAuthInputPacket from " . $this->getName());
                }
            }
        }

        $useItemTransaction = $packet->getItemInteractionData();
        if($useItemTransaction !== null){
            if(count($useItemTransaction->getTransactionData()->getActions()) > 50){
                $this->server->getLogger()->debug("Too many actions in item use transaction from " . $this->getName());
                return false;
            }

            $this->setCurrentItemStackRequestId($useItemTransaction->getRequestId());
            if(!$this->handleUseItemTransaction($useItemTransaction->getTransactionData())){
                $packetHandled = false;
                $this->server->getLogger()->debug("Unhandled transaction in PlayerAuthInputPacket (type " . $useItemTransaction->getTransactionData()->getActionType() . ") from " . $this->getName());
            }

            $this->setCurrentItemStackRequestId(null);
        }

        

        if(!$packetHandled && $this->isConnected() && !$this->closed && $this->inventory !== null){
            $this->getInventory()->sendContents($this);
        }

        return $packetHandled;
	}

	public function updateNextPosition(Vector3 $position, float $yaw, float $headYaw, float $pitch) : bool{
		foreach([$position->x, $position->y, $position->z, $yaw, $headYaw, $pitch] as $float){
			if(is_infinite($float) || is_nan($float)){
				$this->server->getLogger()->debug("Invalid movement from " . $this->getName() . ", contains NAN/INF components");
				return false;
			}
		}

		$newPos = $position->round(4)->subtract(0, $this->baseOffset, 0);
		if($this->forceMoveSync !== null and $newPos->distanceSquared($this->forceMoveSync) > 1){  
			$this->sendPosition($this, null, null, MovePlayerPacket::MODE_RESET);
			$this->server->getLogger()->debug("Got outdated pre-teleport movement from " . $this->getName() . ", received " . $newPos . ", expected " . $this->asVector3());
			
		}elseif((!$this->isAlive() or !$this->spawned) and $newPos->distanceSquared($this) > ($this->javaClient ? 4.0 : 0.01)){
			$this->sendPosition($this, null, null, MovePlayerPacket::MODE_RESET);
			$this->server->getLogger()->debug("Reverted movement of " . $this->getName() . " due to not alive or not spawned, received " . $newPos . ", locked at " . $this->asVector3());
		}elseif($this->javaClient and $this->isAlive() and !$this->spawned){
			$yaw = fmod($yaw, 360);
			$pitch = fmod($pitch, 360);
			if($yaw < 0){
				$yaw += 360;
			}
			$this->setRotation($yaw, $pitch);
		}else{
			
			$this->forceMoveSync = null;

			$yaw = fmod($yaw, 360);
			$pitch = fmod($pitch, 360);

			if($yaw < 0){
				$yaw += 360;
			}

			$this->setRotation($yaw, $pitch);
			$this->handleMovement($newPos);
		}

		return true;
	}

    private function resolveOnOffInputFlags(int $inputFlags, int $startFlag, int $stopFlag) : ?bool{
        $enabled = ($inputFlags & (1 << $startFlag)) !== 0;
        $disabled = ($inputFlags & (1 << $stopFlag)) !== 0;
        if($enabled !== $disabled){
            return $enabled;
        }
        
        return null;
    }

    public function missSwing() : void{
        $ev = new PlayerMissSwingEvent($this);
        $ev->call();
        if(!$ev->isCancelled()){
            $pk = new LevelSoundEventPacket();
            $pk->sound = LevelSoundEventPacket::SOUND_ATTACK_NODAMAGE;
            $pk->position = $this;
            $pk->entityType = "minecraft:player";
            $pk->extraData = -1;
            $pk->isBabyMob = false;
            $pk->disableRelativeVolume = false;
            $this->server->broadcastPacket($this->getViewers(), $pk);

            $pk = new ActorEventPacket();
            $pk->entityRuntimeId = $this->id;
            $pk->event = ActorEventPacket::ARM_SWING;
            $pk->data = 0;
            $this->server->broadcastImmediatePacket($this->getViewers(), $pk);
        }
    }

	public function handleLevelSoundEvent(LevelSoundEventPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

		if(
			$packet->sound === LevelSoundEventPacket::SOUND_UNDEFINED or
			$packet->sound === LevelSoundEventPacket::SOUND_NOTE
		){
			return false;
		}

		
		$this->getLevelNonNull()->broadcastPacketToViewers($this, $packet);
		return true;
	}

	public function handleEntityEvent(ActorEventPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

		$this->doCloseInventory(false);

		switch($packet->event){
			case ActorEventPacket::PLAYER_ADD_XP_LEVELS:
				if($this->currentWindowType === WindowTypes::ENCHANTMENT){
					$inventory = $this->findEnchantInventory();
					$inventory?->onResolve($this, abs($packet->data));
				}elseif($this->currentWindowType === WindowTypes::ANVIL){
					$inventory = $this->findAnvilInventory();
					$inventory?->onResolve($this, abs($packet->data));
				}

				break;
			case ActorEventPacket::USE_ITEM: 
				if($this->getProtocol() < ProtocolInfo::PROTOCOL_130){
					if($this->consumeHeldConsumable(true)){
						return true;
					}
				}

				break;
			case ActorEventPacket::EATING_ITEM: 
				if($packet->data === 0){
					return false;
				}

				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
					$id = $packet->data >> 16;
					$palette = ItemPalette::getPalette($this->getProtocol());
					[$id, ] = $palette::getLegacyFromRuntimeId($id, 0);
				}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_386){
					$id = $packet->data >> 16;
				}else{
					$id = $packet->data;
				}

				$item = $this->inventory->getItemInHand();
				if($item->getId() !== $id){
					return ($item->getItemProtocol($this->getProtocol()) ?? $item)->getId() === $id;
				}

				$viewers = $this->getViewers();
				foreach($viewers as $viewer){
					$id = ($item->getItemProtocol($viewer->getProtocol()) ?? $item)->getId();

					$pk = new ActorEventPacket();
					$pk->entityRuntimeId = $this->getId();
					$pk->event = ActorEventPacket::EATING_ITEM;

					if($viewer->getProtocol() >= ProtocolInfo::PROTOCOL_419){
						$palette = ItemPalette::getPalette($viewer->getProtocol());
						$idMeta = $palette::getRuntimeFromLegacyIdQuiet($id, 0);
						if($idMeta === null){
							continue;
						}

						[$netId, ] = $idMeta;
						$pk->data = $netId << 16;
					}elseif($viewer->getProtocol() >= ProtocolInfo::PROTOCOL_386){
						$pk->data = $id << 16;
					}else{
						$pk->data = $id;
					}

					$viewer->dataPacket($pk);
				}

				$this->dataPacket($packet);

				break;
			default:
				return false;
		}

		return true;
	}

	public function handleInventoryTransaction(InventoryTransactionPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return false;
		}

		if(count($packet->trData->getActions()) > 50){
		    throw new UnexpectedValueException("Too many actions in inventory transaction");
		}

		$this->setCurrentItemStackRequestId($packet->requestId);

		$result = false;
		if($packet->trData instanceof NormalTransactionData){
			$result = $this->handleNormalTransaction($packet->trData, $packet->requestId ?? 0);
		}elseif($packet->trData instanceof MismatchTransactionData){
			$result = $this->handleMismatchTransaction($packet->trData);
		}elseif($packet->trData instanceof UseItemTransactionData){
			$result = $this->handleUseItemTransaction($packet->trData);
		}elseif($packet->trData instanceof UseItemOnEntityTransactionData){
			$result = $this->handleUseItemOnEntityTransaction($packet->trData);
		}elseif($packet->trData instanceof ReleaseItemTransactionData){
			$result = $this->handleReleaseItemTransaction($packet->trData);
		}

		$this->setCurrentItemStackRequestId(null);

		if(!$result){
			$this->inventory->sendContents($this);
		}

		return $result;
	}

	public function handleNormalTransaction(NormalTransactionData $data, int $requestId = 0) : bool{
		$actions = [];
		$isCraftingPart = false;
		$isFinalCraftingPart = false;
		foreach($data->getActions() as $networkInventoryAction){
            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_385){
                if($this->getProtocol() < ProtocolInfo::PROTOCOL_401){
		        	if(
			        	$networkInventoryAction->sourceType === NetworkInventoryAction::SOURCE_CONTAINER and
			        	$networkInventoryAction->windowId === ContainerIds::UI and
			        	$networkInventoryAction->inventorySlot === 50 and
			        	!$networkInventoryAction->oldItem->equalsExact($networkInventoryAction->newItem)
		        	){
			        	$isCraftingPart = true;
			        	if(!$networkInventoryAction->oldItem->isNull() and $networkInventoryAction->newItem->isNull()){
				        	$isFinalCraftingPart = true;
			        	}
		        	}elseif(
			        	$networkInventoryAction->sourceType === NetworkInventoryAction::SOURCE_TODO and (
				        	$networkInventoryAction->windowId === NetworkInventoryAction::SOURCE_TYPE_CRAFTING_RESULT or
				        	$networkInventoryAction->windowId === NetworkInventoryAction::SOURCE_TYPE_CRAFTING_USE_INGREDIENT
			        	)
		        	){
			        	$isCraftingPart = true;
		        	}
                }else{
                    if(
			        	$networkInventoryAction->sourceType === NetworkInventoryAction::SOURCE_TODO and (
				        	$networkInventoryAction->windowId === NetworkInventoryAction::SOURCE_TYPE_CRAFTING_RESULT or
				        	$networkInventoryAction->windowId === NetworkInventoryAction::SOURCE_TYPE_CRAFTING_USE_INGREDIENT
			        	)
		        	){
			        	$isCraftingPart = true;
			        	if($networkInventoryAction->windowId === NetworkInventoryAction::SOURCE_TYPE_CRAFTING_RESULT){
				        	$isFinalCraftingPart = true;
			        	}
			    	}
                }
	    	}else{
                if((
                    $networkInventoryAction->sourceType === NetworkInventoryAction::SOURCE_TODO ||
                    $networkInventoryAction->sourceType === NetworkInventoryAction::SOURCE_UNTRACKED_INTERACTION_UI
                ) && (
                    $networkInventoryAction->windowId === NetworkInventoryAction::SOURCE_TYPE_CRAFTING_RESULT ||
                    $networkInventoryAction->windowId === NetworkInventoryAction::SOURCE_TYPE_CRAFTING_USE_INGREDIENT
                )){
                    $isCraftingPart = true;
                    if($networkInventoryAction->windowId === NetworkInventoryAction::SOURCE_TYPE_CRAFTING_RESULT){
                        $isFinalCraftingPart = true;
                    }
                }
            }

			if(!$networkInventoryAction->newItem->isNull() && !ItemFactory::isAllowedItemIn015($networkInventoryAction->newItem)){
				if(\pocketmine\network\NetworkDebugger::isEnabled()){
					\pocketmine\network\NetworkDebugger::log("GAMEPLAY-ITEM", sprintf(
						"BLOCKED illegal item %d:%d in tx from %s@%d",
						$networkInventoryAction->newItem->getId(),
						$networkInventoryAction->newItem->getDamage(),
						$this->getName(),
						$this->getProtocol()
					));
				}
				$this->sendAllInventories();
				return false;
			}

			try{
				$action = $networkInventoryAction->createInventoryAction($this);
				if($action !== null){
					$actions[] = $action;
				}
			}catch(UnexpectedValueException $e){
				$this->server->getLogger()->debug("Unhandled inventory action from " . $this->getName() . ": " . $e->getMessage());
				$this->sendAllInventories();
				return false;
			}
		}

		if($isCraftingPart){
			if($this->craftingTransaction === null){
				$this->craftingTransaction = new CraftingTransaction($this, $actions);
			}else{
				foreach($actions as $action){
					$this->craftingTransaction->addAction($action);
				}
			}

			if($isFinalCraftingPart){
				
				

				$ret = true;
				try{
					$this->craftingTransaction->execute();
				}catch(TransactionValidationException $e){
					$this->server->getLogger()->debug("Failed to execute crafting transaction for " . $this->getName() . ": " . $e->getMessage());
					$ret = false;
				}

				$this->craftingTransaction = null;
				return $ret;
			}

			return true;
		}elseif($this->craftingTransaction !== null){
			$this->server->getLogger()->debug("Got unexpected normal inventory action with incomplete crafting transaction from " . $this->getName() . ", refusing to execute crafting");
			$this->craftingTransaction = null;
		}

		$this->setUsingItem(false);
		$this->setCurrentItemStackRequestId($requestId);

		$transaction = new InventoryTransaction($this, $actions);

		try{
			$transaction->execute();
		}catch(TransactionValidationException $e){
			$this->server->getLogger()->debug("Failed to execute inventory transaction from " . $this->getName() . ": " . $e->getMessage());
			$this->server->getLogger()->debug("Actions: " . json_encode($data->getActions()));

			return false;
		}finally{
			$this->setCurrentItemStackRequestId(null);
		}

		

		return true;
	}

	public function handleMismatchTransaction(MismatchTransactionData $data) : bool{
		if(count($data->getActions()) > 0){
			$this->server->getLogger()->debug("Expected 0 actions for mismatch, got " . count($data->getActions()) . ", " . json_encode($data->getActions()));
		}
		$this->setUsingItem(false);
		$this->sendAllInventories();

		return true;
	}

	public function handleUseItemTransaction(UseItemTransactionData $data) : bool{
		$blockVector = $data->getBlockPos();
		$face = $data->getFace();

		switch($data->getActionType()){
            case UseItemTransactionData::ACTION_CLICK_BLOCK:
                
                $spamBug = ($this->lastRightClickData !== null and
                    microtime(true) - $this->lastRightClickTime < 0.1 and 
                    $this->lastRightClickData->getPlayerPos()->distanceSquared($data->getPlayerPos()) < 0.00001 and
                    $this->lastRightClickData->getBlockPos()->equals($data->getBlockPos()) and
				    $this->lastRightClickData->getClickPos()->distanceSquared($data->getClickPos()) < 0.00001 
                );
                
                $this->lastRightClickData = $data;
                $this->lastRightClickTime = microtime(true);
                if ($spamBug) {
                    return true;
                }
                

                $this->setUsingItem(false);

                if (!$this->canInteract($blockVector->add(0.5, 0.5, 0.5), 13) or $this->isSpectator()) {
                } elseif ($this->isCreative()) {
                    $item = $this->inventory->getItemInHand();
                    if ($this->level->useItemOn($blockVector, $item, $face, $data->getClickPos(), $this, true)) {
                        return true;
                    }
                } elseif (!$this->inventory->getItemInHand()->equals($data->getItemInHand())) {
                    $this->inventory->sendHeldItem($this);
                } else {
                    $item = $this->inventory->getItemInHand();
                    $oldItem = clone $item;
                    if ($this->level->useItemOn($blockVector, $item, $face, $data->getClickPos(), $this, true)) {
                        if (!$item->equalsExact($oldItem)) {
                            $this->inventory->setItemInHand($item);
                            $this->inventory->sendHeldItem($this->hasSpawned);
                        }

                        return true;
                    }
                }

                if(!$this->isConnected()){
                    return true;
                }

                $this->inventory->sendHeldItem($this);

				if($blockVector->distanceSquared($this) > 10000){
					return true;
				}

				$target = $this->level->getBlock($blockVector);
				$block = $target->getSide($face);

				$blocks = array_merge($target->getAllSides(), $block->getAllSides()); 

				$this->level->sendBlocks([$this], $blocks, UpdateBlockPacket::FLAG_ALL_PRIORITY);

				return true;
			case UseItemTransactionData::ACTION_BREAK_BLOCK:
				return $this->removeBlock($blockVector);
			case UseItemTransactionData::ACTION_CLICK_AIR:
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_386 && $this->isUsingItem() && $this->getItemUseDuration() >= 15){
					$slot = $this->inventory->getItemInHand();
					if($slot instanceof Consumable){
						if($this->consumeHeldConsumable()){
							return true;
						}
					}
				}

				$directionVector = $this->getDirectionVector();

				if($this->isCreative()){
					$item = $this->inventory->getItemInHand();
				}elseif(!$this->inventory->getItemInHand()->equals($data->getItemInHand())){
					$this->inventory->sendHeldItem($this);
					return true;
				}else{
					$item = $this->inventory->getItemInHand();
				}

				$ev = new PlayerInteractEvent($this, $item, null, $directionVector, $face, PlayerInteractEvent::RIGHT_CLICK_AIR);
				if($this->hasItemCooldown($item)){
					$ev->setCancelled();
				}

				$ev->call();
				if($ev->isCancelled()){
					$this->inventory->sendHeldItem($this);
					return true;
				}

				if($item->onClickAir($this, $directionVector)){
					$this->resetItemCooldown($item);
					if($this->isSurvival()){
						$this->inventory->setItemInHand($item);
					}
				}

				$this->setUsingItem($item instanceof Consumable || $item instanceof \pocketmine\item\Bow);

				return true;
			case UseItemTransactionData::ACTION_USE_AS_ATTACK:
				
				return true;
			default:
				
				break;
		}

		return false;
	}

	public function handleUseItemOnEntityTransaction(UseItemOnEntityTransactionData $data) : bool{
		$target = $this->level->getEntity($data->getEntityRuntimeId());
		if($target === null){
			return false;
		}

		switch($data->getActionType()){
			case UseItemOnEntityTransactionData::ACTION_INTERACT:
	            if($this->isSpectator()){
	                return true;
	            }
				if(!$target->isAlive()){
					return true;
				}
				$ev = new PlayerInteractEntityEvent($this, $target, $item = $this->inventory->getItemInHand(), $data->getClickPos());
				$ev->call();

				if(!$ev->isCancelled()){
					$oldItem = clone $item;
					if(!$target->onFirstInteract($this, $ev->getItem(), $ev->getClickPosition())){
						if($target instanceof Living){
							if($this->isCreative()){
								$item = $oldItem;
							}

							if($item->onInteractWithEntity($this, $target)){
								if(!$item->equalsExact($oldItem) and !$this->isCreative()){
									$this->inventory->setItemInHand($item);
								}
							}
						}
					}elseif(!$item->equalsExact($oldItem) and !$this->isCreative()){
						$this->inventory->setItemInHand($ev->getItem());
					}elseif(!$item->equalsExact($oldItem)){
						$this->inventory->setItemInHand($ev->getItem());
					}
				}
				return true;
			case UseItemOnEntityTransactionData::ACTION_ITEM_INTERACT:
				return true;
			case UseItemOnEntityTransactionData::ACTION_ATTACK:
				return $this->attackEntity($target);
			default:
				break; 
		}

		return false;
	}

	private function consumeHeldConsumable(bool $broadcastHeld = false) : bool{
		$slot = $this->inventory->getItemInHand();
		if(!($slot instanceof Consumable)){
			return false;
		}

		$ev = new PlayerItemConsumeEvent($this, $slot);
		if($this->hasItemCooldown($slot) || !\Axiom\Security\AntiCheatManager::checkFastConsume($this, $slot)){
			$ev->setCancelled();
		}
		$ev->call();

		if($ev->isCancelled() or !$this->consumeObject($slot)){
			$this->inventory->sendContents($this);
			$this->setUsingItem(false);
			return true;
		}

		$this->resetItemCooldown($slot);

		if($this->isSurvival()){
			$slot->pop();
			$this->inventory->setItemInHand($slot);
			$this->inventory->addItem($slot->getResidue());
			if($broadcastHeld){
				$this->inventory->sendHeldItem($this);
				$this->inventory->sendHeldItem($this->hasSpawned);
			}
		}

		if($this->javaClient){
			$finishPk = new ActorEventPacket();
			$finishPk->entityRuntimeId = $this->id;
			$finishPk->event = ActorEventPacket::USE_ITEM;
			$this->dataPacket($finishPk);
			$this->sendAttributes();
		}

		$this->setUsingItem(false);
		return true;
	}

	public function handleReleaseItemTransaction(ReleaseItemTransactionData $data) : bool{
	    if($this->isSpectator()){
	        return true;
	    }

		try{
			switch($data->getActionType()){
				case ReleaseItemTransactionData::ACTION_RELEASE:
					if($this->isUsingItem()){
						$item = $this->inventory->getItemInHand();
						if($this->hasItemCooldown($item)){
							$this->inventory->sendContents($this);
							return false;
						}
						if($item->onReleaseUsing($this)){
							$this->resetItemCooldown($item);
							$this->inventory->setItemInHand($item);
						}
					}else{
						break;
					}

					return true;
				case ReleaseItemTransactionData::ACTION_CONSUME:
					$slot = $this->inventory->getItemInHand();
					if($slot instanceof Consumable){
						$this->consumeHeldConsumable();
						return true;
					}

					break;
				default:
					break;
			}
		}finally{
			$this->setUsingItem(false);
		}

		return false;
	}

	public function handleUseItem(UseItemPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

		$blockVector = new Vector3($packet->x, $packet->y, $packet->z);

		if($packet->face >= 0 and $packet->face <= 5){ 
			$this->setUsingItem(false);

			if(!$this->canInteract($blockVector->add(0.5, 0.5, 0.5), 13) or $this->isSpectator()){
			}elseif($this->isCreative()){
				$item = $this->inventory->getItemInHand();
				if($this->level->useItemOn($blockVector, $item, $packet->face, $packet->clickPos, $this, true)){
					return true;
				}
			}elseif(!$this->inventory->getItemInHand()->equals($packet->item)){
				$this->inventory->sendHeldItem($this);
			}else{
				$item = $this->inventory->getItemInHand();
				$oldItem = clone $item;
				if($this->level->useItemOn($blockVector, $item, $packet->face, $packet->clickPos, $this, true)){
					if(!$item->equalsExact($oldItem)){
						$this->inventory->setItemInHand($item);
						$this->inventory->sendHeldItem($this->hasSpawned);
					}
					return true;
				}
			}

			if(!$this->isConnected()){
				return true;
			}

			$this->inventory->sendHeldItem($this);

			if($blockVector->distanceSquared($this) > 10000){
				return true;
			}
			$target = $this->level->getBlock($blockVector);
			$block = $target->getSide($packet->face);

			$this->level->sendBlocks([$this], [$target, $block], UpdateBlockPacket::FLAG_ALL_PRIORITY);
			return true;
		}elseif($packet->face === -1 or ($this->getProtocol() < ProtocolInfo::PROTOCOL_90 && $packet->face === 0xff)){
			$directionVector = $this->getDirectionVector();

			if($this->isCreative()){
				$item = $this->inventory->getItemInHand();
			}elseif(!$this->inventory->getItemInHand()->equals($packet->item)){
				$this->inventory->sendHeldItem($this);
				return true;
			}else{
				$item = $this->inventory->getItemInHand();
			}

			$ev = new PlayerInteractEvent($this, $item, null, $directionVector, $packet->face, PlayerInteractEvent::RIGHT_CLICK_AIR);
			if($this->hasItemCooldown($item)){
				$ev->setCancelled();
			}

			$this->server->getPluginManager()->callEvent($ev);
			if($ev->isCancelled()){
				$this->inventory->sendHeldItem($this);
				return true;
			}

			if($item->onClickAir($this, $directionVector)){
			    $this->resetItemCooldown($item);
			    if($this->isSurvival()){
			    	$this->inventory->setItemInHand($item);
			    }
			}

			$this->setUsingItem($item instanceof Consumable || $item instanceof \pocketmine\item\Bow);
		}

		return true;
	}

	public function handleCraftingEvent(CraftingEventPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

        $recipes = $this->server->getCraftingManager()->matchRecipeByOutputs($packet->output, $this->getCraftingProtocol());
        $this->transactionQueue->execute();
        $inventory = $this->transactionQueue->getInventory();
        if(count($packet->input) > 0){
            foreach($packet->input as $item){
                if($item->isNull()){
                    continue;
                }elseif($item->getDamage() === 0x7fff){
                    $item = ItemFactory::get($item->getId(), -1, $item->getCount(), $item->getNamedTag());
                }

                if($this->getInventory()->contains($item)){
                    $inventory->addItem($item);
                    $this->getInventory()->removeItem($item);
                }else{
					$this->inventory->sendContents($this);
                    return false;
                }
            }
        }

        $actions = [];
        $currentRecipe = null;
        foreach($recipes as $recipe){
            $contents = $inventory->getContents();
            $actions  = [];
            $canCraft = true;

            foreach($recipe->getIngredientList() as $ingredient){
                $count = max(1, $ingredient->getCount());
                $damage = !$ingredient->hasAnyDamageValue();
                $namedtag = $ingredient->hasNamedTag();

                foreach($contents as $slot => $item){
                    if($ingredient->equals($item, $damage, $namedtag)){
                        $reduce = min($count, $item->getCount());
                        $count -= $reduce;
                        $newItem = (clone $item)->setCount($item->getCount() - $reduce);

                        if($newItem->getCount() === 0){
                            $newItem = ItemFactory::get(Item::AIR, 0);
                        }

                        $actions[] = new SlotChangeAction($inventory, $slot, $item, $newItem);
                        $contents[$slot] = $newItem;
                        if($count === 0){
                            break;
                        }elseif($count < 0){
                            throw new InvalidArgumentException("Wait... this is illegally $count $reduce");
                        }
                    }
                }

                if($count > 0){
                    $canCraft = false;
                    break;
                }
            }

            if($canCraft === true){
                $currentRecipe = $recipe;
                break;
            }
        }

        if($currentRecipe === null){
            $this->inventory->sendContents($this);
            return true;
        }

        $baseInventory = new class([], 36) extends BaseInventory{
        	public function getName() : string{
	        	return "null";
        	}

        	public function getDefaultSize() : int{
	        	return 36;
        	}
        };
        foreach($packet->output as $slot => $item){
            $actions[] = new SlotChangeAction($baseInventory, $slot, $baseInventory->getItem($slot), $item);
        }

        $this->setCraftingGrid($inventory);
        if($this->craftingTransaction === null){
            $this->craftingTransaction = new CraftingTransaction($this, $actions);
        }

        try{
            $this->craftingTransaction->execute();
        }catch(TransactionValidationException $exception){
            $this->server->getLogger()->debug("Failed to execute crafting transaction: " . $exception->getMessage());
            return false;
        }finally{
            $this->craftingTransaction = null;
        }

        if(count($packet->input) === 0){
            $items = $inventory->addItem(...$baseInventory->getContents());
        }else{
            $items = $this->getInventory()->addItem(...$baseInventory->getContents());
        }

        if(count($items) > 0){
            foreach($items as $item){
                $this->dropItem($item);
            }
        }

        return true;
	}

	public function handleMobEquipment(MobEquipmentPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

        if($packet->windowId === ContainerIds::OFFHAND){
            if($this->getProtocol() < ProtocolInfo::PROTOCOL_130){
                $this->transactionQueue->addTransaction(new Transaction($this->getOffHandInventory(), 0, $packet->item));
            }
            return true;
        }

        $previousSlot = $this->inventory->getHeldItemIndex();
        if($this->getProtocol() < ProtocolInfo::PROTOCOL_130){
            //Get the index of the slot in the actual inventory
            $packet->inventorySlot -= $this->inventory->getHotbarSize();
            if($packet->inventorySlot < 0 || $packet->inventorySlot >= $this->inventory->getSize()){
				
				//This happens if the client selected a blank slot (sends 255)
                $packet->inventorySlot = -1;
            }

            $this->inventory->equipItem($packet->hotbarSlot, $packet->inventorySlot);
        }else{
            $this->inventory->equipItem($packet->hotbarSlot);
        }

        if($previousSlot !== $this->inventory->getHeldItemIndex()){
            $this->setUsingItem(false);
        }

        return true;
	}

	public function handleInteract(InteractPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}
		if($packet->action === InteractPacket::ACTION_MOUSEOVER and $packet->target === 0){
			
			
			
			
			return true;
		}

		$this->doCloseInventory(false);

		if($packet->action === InteractPacket::ACTION_OPEN_INVENTORY){
			$riding = $this->getRidingEntity();
			if($riding instanceof \pocketmine\entity\passive\AbstractHorse && $riding->isTamed() && $riding instanceof InventoryHolder){
				if($packet->target === 0 || $packet->target === $this->getId() || $packet->target === $riding->getId()){
					$this->setCurrentWindowType(WindowTypes::HORSE);
					$this->addWindow($riding->getInventory());
					return true;
				}
			}
		}

		$target = $this->level->getEntity($packet->target);
		if($target === null || $target->isClosed()){
			return $target === null ? false : true;
		}

		switch($packet->action){
			case InteractPacket::ACTION_LEAVE_VEHICLE:
				if($this->ridingEid === $packet->target){
					$this->dismountEntity();
				}
				break;
		    case InteractPacket::ACTION_OPEN_INVENTORY:
				$riding = $this->getRidingEntity();
				if(($target === $this || $target === $riding) && $riding instanceof \pocketmine\entity\passive\AbstractHorse && $riding->isTamed() && $riding instanceof InventoryHolder){
					$this->setCurrentWindowType(WindowTypes::HORSE);
					$this->addWindow($riding->getInventory());
					return true;
				}
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392 && $target === $this && !array_key_exists($windowId = self::HARDCODED_INVENTORY_WINDOW_ID, $this->openHardcodedWindows)){
					
					
					
					$this->openHardcodedWindows[$windowId] = true;
				    $pk = new ContainerOpenPacket();
				    $pk->windowId = self::HARDCODED_INVENTORY_WINDOW_ID;
				    $pk->type = WindowTypes::INVENTORY;
				    $pk->x = $pk->y = $pk->z = 0;
				    $pk->entityUniqueId = $this->getId();
					$this->setCurrentWindowType($pk->type);
				    $this->sendDataPacket($pk);
				    break;
				}elseif($target instanceof InventoryHolder){
					if(!($target instanceof AbstractHorse and !$target->isTamed())){
						$this->setCurrentWindowType(WindowTypes::HORSE);
						$this->addWindow($target->getInventory());
						return true;
					}
				}
				return false;
			case InteractPacket::ACTION_RIGHT_CLICK:
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
					return true;
				}
	            if($this->isSpectator()){
	                return true;
	            }
				if(!$target->isAlive()){
					return true;
				}
				if(!$this->javaClient && $this->isSlapperEntity($target)){
					return $this->triggerSlapperClick($target, false);
				}
				$ev = new PlayerInteractEntityEvent($this, $target, $item = $this->inventory->getItemInHand(), $target->asVector3());
				$ev->call();

				if(!$ev->isCancelled()){
					$oldItem = clone $item;
					if(!$target->onFirstInteract($this, $ev->getItem(), $ev->getClickPosition())){
						if($target instanceof Living){
							if($this->isCreative()){
								$item = $oldItem;
							}

							if($item->onInteractWithEntity($this, $target)){
								if(!$item->equalsExact($oldItem) and !$this->isCreative()){
									$this->inventory->setItemInHand($item);
								}
							}
						}
					}elseif(!$item->equalsExact($oldItem) and !$this->isCreative()){
						$this->inventory->setItemInHand($ev->getItem());
					}elseif(!$item->equalsExact($oldItem)){
						$this->inventory->setItemInHand($ev->getItem());
					}
				}
				break;
		    case InteractPacket::ACTION_LEFT_CLICK:
		        return $this->attackEntity($target);
			case InteractPacket::ACTION_MOUSEOVER:
	            if($this->isSpectator()){
	                return true;
	            }

				if(!$target->isAlive()){
					return true;
				}

                if($target->distance($this) <= 4){
                    $item = $this->inventory->getItemInHand();
                    $isSneaking = $this->isSneaking();

                    match(true){
                        $item->getId() === Item::NAMETAG && $target instanceof Entity && !$target instanceof Human && $item->hasCustomName() =>
							$this->setInteractiveTag(new TextContainer("action.interact.name")),

                        $target instanceof AbstractHorse => match(true){
                            
                            $isSneaking && $target->isTamed() => $this->setInteractiveTag(new TextContainer("action.interact.opencontainer")),
                            !$isSneaking => $this->setInteractiveTag(new TextContainer("action.interact.ride.horse")),
                            default => $this->removeInteractiveTag()
                        },

                        $target instanceof Creeper && $item->getId() === Item::FLINT_AND_STEEL && !$isSneaking =>
						    $this->setInteractiveTag(new TextContainer("action.interact.creeper")),

                        $target instanceof Cow && !$target->hasMilkingCooldown() && $item->getId() === Item::BUCKET && $item->getDamage() === 0 =>
                            $this->setInteractiveTag(new TextContainer("action.interact.milk")),

                        $target instanceof Sheep && !$target->isSheared() && $item->getId() === Item::SHEARS =>
						    $this->setInteractiveTag(new TextContainer("action.interact.shear")),

                        default => $this->removeInteractiveTag()
                    };
                }else{
                    $this->removeInteractiveTag();
                }

				break;
			default:
				$this->server->getLogger()->debug("Unhandled/unknown interaction type " . $packet->action . "received from " . $this->getName());

				return false;
		}

		return true;
	}

	public function handleEmote(EmotePacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

		if($packet->entityRuntimeId !== $this->id){
			return false;
		}

		$pk = new EmotePacket();
		$pk->entityRuntimeId = $this->id;
		$pk->emoteId = $packet->emoteId;
		$pk->emoteLengthTicks = $packet->emoteLengthTicks;
		$pk->xboxUserId = "";
		$pk->platformChatId = "";
		$pk->flags = EmotePacket::FLAG_SERVER | EmotePacket::FLAG_MUTE_ANNOUNCEMENT;

        $bedrockPlayers = [];
        foreach($this->hasSpawned as $player){
            if($player->getProtocol() >= ProtocolInfo::PROTOCOL_385){
                $bedrockPlayers[] = $player;
            }
        }

		$this->server->broadcastPacket($bedrockPlayers, $pk);

		return true;
	}

	public function handleBlockPickRequest(BlockPickRequestPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

		$block = $this->level->getBlockAt($packet->blockX, $packet->blockY, $packet->blockZ);
		if($block instanceof UnknownBlock){
			return true;
		}

		$item = $block->getPickedItem();
		if($packet->addUserData){
			$tile = $this->getLevelNonNull()->getTile($block);
			if($tile instanceof Tile){
				$nbt = $tile->getCleanedNBT();
				if($nbt instanceof CompoundTag){
					$item->setCustomBlockData($nbt);
					$item->setLore(["+(DATA)"]);
				}
			}
		}

		$ev = new PlayerBlockPickEvent($this, $block, $item);
		if(!$this->isCreative(true)){
			$this->server->getLogger()->debug("Got block-pick request from " . $this->getName() . " when not in creative mode (gamemode " . $this->getGamemode() . ")");
			$ev->setCancelled();
		}

		$ev->call();
		if(!$ev->isCancelled()){
			$this->inventory->setItemInHand($ev->getResultItem());
		}

		return true;

	}

	public function handlePlayerAction(PlayerActionPacket $packet) : bool{
		return $this->handlePlayerActionFromData($packet->action, new Vector3($packet->x, $packet->y, $packet->z), $packet->face);
	}

	public function handlePlayerActionFromData(int $action, Vector3 $pos, int $face) : bool{
        if(!$this->spawned or (!$this->isAlive() && $action !== PlayerActionPacket::ACTION_DIMENSION_CHANGE_REQUEST && $action !== PlayerActionPacket::ACTION_RESPAWN)){
            return false;
        }

		switch($action){
		    case PlayerActionPacket::ACTION_RELEASE_ITEM:
	            if($this->isSpectator()){
	                return true;
	            }

		        if($this->getProtocol() < ProtocolInfo::PROTOCOL_130){
		            try{
				    	if($this->isUsingItem()){
					    	$item = $this->inventory->getItemInHand();
					    	if($this->hasItemCooldown($item)){
						    	$this->inventory->sendContents($this);
						    	return false;
					    	}
					    	if($item->onReleaseUsing($this)){
						    	$this->resetItemCooldown($item);
						    	$this->inventory->setItemInHand($item);
					    	}
				    	}else{
					    	break;
				    	}
					}finally{
					    $this->setUsingItem(false);
					}
		        }

		        break;
			case PlayerActionPacket::ACTION_START_BREAK:
				$this->breakingBlockPos = $pos->asVector3();
			    $this->attackBlock($pos, $face);
				break;
			case PlayerActionPacket::ACTION_ABORT_BREAK:
				$abortPos = ($pos->equals(new Vector3(0, 0, 0)) && $this->breakingBlockPos !== null) ? $this->breakingBlockPos : $pos;
				$this->breakingBlockPos = null;
				$this->level->broadcastLevelEvent($abortPos, LevelEventPacket::EVENT_BLOCK_STOP_BREAK);
				break;
			case PlayerActionPacket::ACTION_STOP_BREAK:
				$targetPos = $pos;
				if($targetPos->equals(new Vector3(0, 0, 0))){
					if($this->breakingBlockPos === null){
						break;
					}
					$targetPos = $this->breakingBlockPos;
				}
				$this->breakingBlockPos = null;
				$this->level->broadcastLevelEvent($targetPos, LevelEventPacket::EVENT_BLOCK_STOP_BREAK);
				$target = $this->level->getBlock($targetPos);
				if($target->getId() !== Block::AIR){
					return $this->removeBlock($targetPos);
				}
				break;
			case PlayerActionPacket::ACTION_PREDICT_DESTROY_BLOCK:
			case PlayerActionPacket::ACTION_CREATIVE_PLAYER_DESTROY_BLOCK:
				$this->breakingBlockPos = null;
				return $this->removeBlock($pos);
			case PlayerActionPacket::ACTION_CONTINUE_BREAK:
			case PlayerActionPacket::ACTION_CONTINUE_DESTROY_BLOCK:
				if($this->breakingBlockPos === null || !$this->breakingBlockPos->equals($pos)){
					$this->breakingBlockPos = $pos->asVector3();
					\Axiom\Security\AntiCheatManager::recordStartBreak($this, $pos);
				}
				if($action === PlayerActionPacket::ACTION_CONTINUE_BREAK && ($this->fxTicker++ % $this->fxTickInterval) === 0){
					$block = $this->level->getBlock($pos);
					$this->level->broadcastLevelSoundEvent($pos, LevelSoundEventPacket::SOUND_HIT, $block->getId());
				}
				return true;
			case PlayerActionPacket::ACTION_START_SLEEPING:
				
				break;
			case PlayerActionPacket::ACTION_STOP_SLEEPING:
				$this->stopSleep();
				break;
			case PlayerActionPacket::ACTION_DIMENSION_CHANGE_REQUEST:
			case PlayerActionPacket::ACTION_RESPAWN:
				if($this->isAlive()){
					break;
				}

				$this->respawn();
				break;
			case PlayerActionPacket::ACTION_JUMP:
				$this->jump();
				return true;
			case PlayerActionPacket::ACTION_START_SPRINT:
				$this->toggleSprint(true);
				return true;
			case PlayerActionPacket::ACTION_STOP_SPRINT:
				$this->toggleSprint(false);
				return true;
			case PlayerActionPacket::ACTION_START_SNEAK:
				$this->toggleSneak(true);
				return true;
			case PlayerActionPacket::ACTION_STOP_SNEAK:
				$this->toggleSneak(false);
				return true;
			case PlayerActionPacket::ACTION_START_GLIDE:
				if(!($this->armorInventory->getChestplate() instanceof Elytra)){
					$this->server->getLogger()->debug("Player " . $this->username . " tried to start glide without elytra");
					$this->sendData($this);
					$this->armorInventory->sendContents($this);
					return false;
				}
				$this->toggleGlide(true);
				break;
			case PlayerActionPacket::ACTION_STOP_GLIDE:
				$this->toggleGlide(false);
				break;
			case PlayerActionPacket::ACTION_START_SWIMMING:
			case PlayerActionPacket::ACTION_STOP_SWIMMING:
				$this->setSwimming(false);
				if($action === PlayerActionPacket::ACTION_START_SWIMMING){
					$this->sendData([$this]);
					$this->sendData($this->hasSpawned);
				}
				break;
			case PlayerActionPacket::ACTION_INTERACT_BLOCK: 
				break;
			case PlayerActionPacket::ACTION_CREATIVE_PLAYER_DESTROY_BLOCK:
				
				break;
			case PlayerActionPacket::ACTION_START_ITEM_USE_ON:
			case PlayerActionPacket::ACTION_STOP_ITEM_USE_ON:
				
				break;
			case PlayerActionPacket::ACTION_START_USING_ITEM:
				return true;
			case PlayerActionPacket::ACTION_HANDLED_TELEPORT:
        	case PlayerActionPacket::ACTION_MISSED_SWING:
        	case PlayerActionPacket::ACTION_START_CRAWLING:
        	case PlayerActionPacket::ACTION_STOP_CRAWLING:
				$this->setSwimming(false);
				if($action === PlayerActionPacket::ACTION_START_CRAWLING){
					$this->sendData([$this]);
				}
				break;
        	case PlayerActionPacket::ACTION_START_FLYING:
        	case PlayerActionPacket::ACTION_STOP_FLYING:
        	case PlayerActionPacket::ACTION_ACK_ACTOR_DATA:
			    break;
			default:
				$this->server->getLogger()->debug("Unhandled/unknown player action type " . $action . " from " . $this->getName());
				return false;
		}

		$this->setUsingItem(false);

		return true;
	}

	public function toggleSprint(bool $sprint) : void{
		$ev = new PlayerToggleSprintEvent($this, $sprint);
		$ev->call();
		if($ev->isCancelled()){
			$this->sendData($this);
		}else{
			$this->setSprinting($sprint);
		}
	}

	public function toggleSneak(bool $sneak) : void{
		if($sneak && $this->isRiding()){
			$this->dismountEntity();
		}
		$ev = new PlayerToggleSneakEvent($this, $sneak);
		$ev->call();
		if($ev->isCancelled()){
			$this->sendData($this);
		}else{
			$this->setSneaking($sneak);
		}
	}

	public function toggleGlide(bool $glide) : void{
		$ev = new PlayerToggleGlideEvent($this, $glide);
		$ev->call();
		if($ev->isCancelled()){
			$this->sendData($this);
		}else{
			$this->setGliding($glide);
		}
	}

	public function toggleSwim(bool $swimming) : void{
		// Suppress modern swim posture so 0.15.10 and newer clients see consistent upright classic movement.
		$this->setSwimming(false);
		if($swimming){
			$this->sendData([$this]);
		}
	}

	public function toggleFlight(bool $flying) : void{
	    $ev = new PlayerToggleFlightEvent($this, $flying);
		$ev->call();
    	if($ev->isCancelled()){
	    	$this->syncAbilities();
		}else{ 
		 	$this->flying = $ev->isFlying();
		    $this->resetFallDistance();
	    }
	}

	public function handleAnimate(AnimatePacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

		$allowedActions = [
			AnimatePacket::ACTION_SWING_ARM => true,
			AnimatePacket::ACTION_STOP_SLEEP => true,
			AnimatePacket::ACTION_CRITICAL_HIT => true,
			AnimatePacket::ACTION_MAGICAL_CRITICAL_HIT => true,
			AnimatePacket::ACTION_ROW_RIGHT => true,
			AnimatePacket::ACTION_ROW_LEFT => true,
		];
		if(!isset($allowedActions[$packet->action])){
			return false;
		}

		if(($packet->action === AnimatePacket::ACTION_CRITICAL_HIT || $packet->action === AnimatePacket::ACTION_MAGICAL_CRITICAL_HIT) && !$this->javaClient && $this->getProtocol() < ProtocolInfo::PROTOCOL_90 && (($this->server->getTick() - $this->lastSlapperClickTick) <= 5 || ($this->server->getTick() - $this->lastCancelledAttackTick) <= 5)){
			return true;
		}

		$ev = new PlayerAnimationEvent($this, $packet->action);
		$ev->call();
		if($ev->isCancelled()){
			return true;
		}

		$animationType = $ev->getAnimationType();
		$isRowing = $animationType === AnimatePacket::ACTION_ROW_RIGHT || $animationType === AnimatePacket::ACTION_ROW_LEFT;
		$riding = $this->getRidingEntity();
		if($riding instanceof Boat){
			if($animationType === AnimatePacket::ACTION_ROW_RIGHT){
				$riding->setPaddleTimeRight($packet->rowingTime);
			}elseif($animationType === AnimatePacket::ACTION_ROW_LEFT){
				$riding->setPaddleTimeLeft($packet->rowingTime);
			}
		}

		$viewers = $this->getViewers();
		if($isRowing){
			
			$viewers = array_filter($viewers, static function(Player $viewer) : bool{
				return $viewer->getProtocol() < ProtocolInfo::PROTOCOL_419;
			});
			if(empty($viewers)){
				return true;
			}
		}

		$pk = new AnimatePacket();
		$pk->entityRuntimeId = $this->getId();
		$pk->action = $animationType;
		$pk->rowingTime = $packet->rowingTime;
		$this->server->broadcastPacket($viewers, $pk);

		return true;
	}

	public function handleAnvilDamage(AnvilDamagePacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

		$pos = new Vector3($packet->getX(), $packet->getY(), $packet->getZ());
		$block = $this->level->getBlock($pos);
		if($block instanceof Anvil){
			$variant = $block->getVariant();
			if($variant === Anvil::TYPE_NORMAL){
				$newVariant = Anvil::TYPE_SLIGHTLY_DAMAGED;
			}elseif($variant === Anvil::TYPE_SLIGHTLY_DAMAGED){
				$newVariant = Anvil::TYPE_VERY_DAMAGED;
			}else{
				$newVariant = null;
			}
			if($newVariant !== null){
				$block->setDamage($newVariant | ($block->getDamage() & 0x03));
				$this->level->setBlock($pos, $block, true, true);
				$this->level->broadcastLevelSoundEvent($pos, LevelSoundEventPacket::SOUND_RANDOM_ANVIL_USE);
			}else{
				$this->level->setBlock($pos, BlockFactory::get(Block::AIR), true, true);
				$this->level->broadcastLevelEvent($pos, LevelEventPacket::EVENT_SOUND_ANVIL_BREAK);
			}
		}

		return true;
	}

	public function handleRespawn(RespawnPacket $packet) : bool{
		if(!$this->isAlive() && $packet->respawnState === RespawnPacket::CLIENT_READY_TO_SPAWN){
			$this->sendRespawnPacket($this, RespawnPacket::READY_TO_SPAWN);
			return true;
		}

		return false;
	}

	public function handleDropItem(DropItemPacket $packet) : bool{
		if($this->spawned === false or !$this->isAlive() or $this->isSpectator()){
			return true;
		}

		if($packet->item->getId() === Item::AIR){
			
			return true;
		}

        $this->transactionQueue->addTransaction(new DropItemTransaction($packet->item));

		return true;
	}

	public function dropItem(Item $item) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return false;
		}

		if($item->isNull()){
			$this->server->getLogger()->debug($this->getName() . " attempted to drop a null item (" . $item . ")");
			return true;
		}

		$motion = $this->getDirectionVector()->multiply(0.4);

		$this->level->dropItem($this->add(0, 1.3, 0), $item, $motion, 40);

		return true;
	}

	private $closingWindowId = null;

	public function getClosingWindowId() : ?int{ return $this->closingWindowId; }

	private $currentWindowType = WindowTypes::CONTAINER;

	public function getCurrentWindowType() : ?int{ return $this->currentWindowType; }

	public function setCurrentWindowType(int $windowType) : void{ $this->currentWindowType = $windowType; }

	public function handleContainerClose(ContainerClosePacket $packet) : bool{
		if(!$this->spawned or ($this->getProtocol() < ProtocolInfo::PROTOCOL_392 && $packet->windowId === 0)){
			return true;
		}

        if($this->isCreative(true) && $this->getProtocol() < ProtocolInfo::PROTOCOL_130){
            $this->transactionQueue->getInventory()->clearAll();
        }
		$this->doCloseInventory();

        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392){
			if(array_key_exists($packet->windowId, $this->openHardcodedWindows)){
				unset($this->openHardcodedWindows[$packet->windowId]);
		        $pk = new ContainerClosePacket();
		        $pk->windowId = $packet->windowId;
				$pk->windowType = $this->getCurrentWindowType();
		        $this->sendDataPacket($pk);
		        return true;
	    	}
		}
		if(isset($this->windowIndex[$packet->windowId])){
		    $this->closingWindowId = $packet->windowId;
			$this->removeWindow($this->windowIndex[$packet->windowId]);
			$this->closingWindowId = null;
			return true;
		}else{
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_392){
		    	
		    	$pk = new ContainerClosePacket();
		    	$pk->windowId = $packet->windowId;
				$pk->windowType = $this->getCurrentWindowType();
		    	$pk->server = false;
		    	$this->sendDataPacket($pk);
		    	return true;
			}else{
				if($packet->windowId === 255){
		        	
		        	return true;
				}
			}
		}

		return false;
	}

	public function handleContainerSetSlot(ContainerSetSlotPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

        if($packet->slot < 0){
            return false;
        }

        switch($packet->windowid){
            case ContainerIds::INVENTORY:
                if($packet->slot >= $this->inventory->getSize()){
                    return false;
                }

                $transaction = new Transaction($this->inventory, $packet->slot, $packet->item);
                break;
            case ContainerIds::ARMOR:
                if($packet->slot >= 4){
                    return false;
                }

                $transaction = new Transaction($this->armorInventory, $packet->slot, $packet->item);
                break;
            case ContainerIds::HOTBAR:
                
				//hotbarSlot 0-8, slot 9-44
				$this->inventory->setHotbarSlotIndex($packet->hotbarSlot, $packet->slot - 9);
                return true;
            default:
                $inventory = $this->getWindow($packet->windowid);
                if(!($inventory instanceof Inventory)){
                    return false;
                }
                if($inventory instanceof ContainerInventory && !$inventory->isAccessibleBy($this)){
                    return false;
                }

                if($packet->slot >= $inventory->getSize()){
                    return false;
                }

                $transaction = new Transaction($inventory, $packet->slot, $packet->item);
                break;
        }

        $this->transactionQueue->addTransaction($transaction);

		if($this->currentWindowType === WindowTypes::ANVIL){
			$inventory = $this->findAnvilInventory();
			$inventory?->handleChange($this, $this->getInventory()->getItem($packet->slot), $packet->item, $packet->slot);
		}elseif($this->currentWindowType === WindowTypes::ENCHANTMENT){
			$inventory = $this->findEnchantInventory();
			$inventory?->handleChange($this, $this->getInventory()->getItem($packet->slot), $packet->item, $packet->slot);
		}

		return true;
	}

	public function handleAdventureSettings(AdventureSettingsPacket $packet) : bool{
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_526){
	        return true; 
	    }

	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130 && $packet->entityUniqueId !== $this->getId()){
		    return false; 
	    }

	    $handled = false;

		$isFlying = $packet->getFlag(AdventureSettingsPacket::FLYING);
		if($isFlying and !$this->allowFlight){
			$this->kick($this->server->getLanguage()->translateString("kick.reason.cheat", ["%ability.flight"]));
			return true;
		}elseif($isFlying !== $this->isFlying()){
			$this->toggleFlight($isFlying);
			$handled = true;
		}

		if($packet->getFlag(AdventureSettingsPacket::NO_CLIP) and !$this->allowMovementCheats and !$this->isSpectator()){
			$this->kick($this->server->getLanguage()->translateString("kick.reason.cheat", ["%ability.noclip"]));
			return true;
		}

		

		return $handled;
	}

	public function handleRequestAbility(RequestAbilityPacket $packet) : bool{
		if(!$this->spawned){
			return true;
		}

		if($packet->getAbilityId() === RequestAbilityPacket::ABILITY_FLYING){
			$isFlying = $packet->getAbilityValue();
			if(!is_bool($isFlying)){
				throw new InvalidArgumentException("Flying ability should always have a bool value");
			}
			if($isFlying !== $this->isFlying()){
				$this->toggleFlight($isFlying);
			}

			return true;
		}

		return false;
	}

	public function handleBlockEntityData(BlockActorDataPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

		$this->doCloseInventory(false);

		$pos = new Vector3($packet->x, $packet->y, $packet->z);
		if($pos->distanceSquared($this) > 10000 or $this->level->checkSpawnProtection($this, $pos)){
			return true;
		}

		$t = $this->level->getTile($pos);
		if($t instanceof Spawnable){
			$nbt = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? new NetworkLittleEndianNBTStream() : new LittleEndianNBTStream();
			$_ = 0;
			$compound = $nbt->read($packet->namedtag, false, $_, 512);

			if(!($compound instanceof CompoundTag)){
				throw new InvalidArgumentException("Expected " . CompoundTag::class . " in block entity NBT, got " . (is_object($compound) ? get_class($compound) : gettype($compound)));
			}
			if(!$t->updateCompoundTag($compound, $this)){
				$t->spawnTo($this);
			}
		}

		return true;
	}

	public function handleSetPlayerGameType(SetPlayerGameTypePacket $packet) : bool{
		$gamemode = self::protocolGameModeToCore($packet->gamemode);
		if($gamemode !== $this->gamemode){
			
			$this->sendGamemode();
			$this->syncAbilitiesAndAdventureSettings(); 
		}
		return true;
	}

	public function handleItemFrameDropItem(ItemFrameDropItemPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

		$tile = $this->level->getTileAt($packet->x, $packet->y, $packet->z);
		if($tile instanceof ItemFrame){
			$ev = new PlayerInteractEvent($this, $this->inventory->getItemInHand(), $tile->getBlock(), null, 5 - $tile->getBlock()->getDamage(), PlayerInteractEvent::LEFT_CLICK_BLOCK);
			if($this->isSpectator() or $this->level->checkSpawnProtection($this, $tile)){
				$ev->setCancelled();
			}

			$ev->call();
			if($ev->isCancelled()){
				$tile->spawnTo($this);
				return true;
			}

			$ev = new ItemFrameDropItemEvent($this, $tile->getBlock(), $tile, $tile->getItem());
			$ev->call();
			if($ev->isCancelled()){
				$tile->spawnTo($this);
				return true;
			}

			$item = $tile->getItem();
			$item->setOnItemFrame(false);
			if(lcg_value() <= $tile->getItemDropChance()){
				$this->level->dropItem($tile->getBlock(), $item);
			}
			$tile->setItem(null);
			$tile->setItemRotation(0);
		}

		return true;
	}

	public function handleResourcePackChunkRequest(ResourcePackChunkRequestPacket $packet) : bool{
		if($this->resourcePacksDone || !$this->server->areResourcePacksEnabled()){
			return false;
		}
		$manager = $this->server->getResourcePackManager($this->getOriginalProtocol());
		$packId = $packet->packId;
		$splitPos = strpos($packId, "_");
		if($splitPos !== false){
			$packId = substr($packId, 0, $splitPos);
		}
		$pack = $manager->getPackById($packId);
		if(!($pack instanceof ResourcePack)){
			$this->close("", "disconnectionScreen.resourcePack", true);
			$this->server->getLogger()->debug("Got a resource pack chunk request for unknown pack with UUID " . $packet->packId . ", available packs: " . implode(", ", $manager->getPackIdList()));

			return false;
		}

		$chunkSize = $this->server->getResourcePackChunkSize();
		$offset = $chunkSize * $packet->chunkIndex;

		$pk = new ResourcePackChunkDataPacket();
		$pk->packId = $pack->getPackId();
		$pk->chunkIndex = $packet->chunkIndex;
		$pk->data = $pack->getPackChunk($offset, $chunkSize);
		$pk->progress = $offset;
		$this->dataPacket($pk);
		return true;
	}

	public function handleBookEdit(BookEditPacket $packet) : bool{
		if(!$this->spawned or !$this->isAlive()){
			return true;
		}

		if($this->getProtocol() === ProtocolInfo::PROTOCOL_201 || $this->getProtocol() < ProtocolInfo::PROTOCOL_200){
		    $packet->inventorySlot -= $this->inventory->getHotbarSize();
		}

		$oldBook = $this->inventory->getItem($packet->inventorySlot);
		if($oldBook->getId() !== Item::WRITABLE_BOOK){
			return false;
		}

		$newBook = clone $oldBook;
		$modifiedPages = [];

		switch($packet->type){
			case BookEditPacket::TYPE_REPLACE_PAGE:
				$newBook->setPageText($packet->pageNumber, $packet->text);
				$modifiedPages[] = $packet->pageNumber;
				break;
			case BookEditPacket::TYPE_ADD_PAGE:
				if(!$newBook->pageExists($packet->pageNumber)){
					
					
					return false;
				}
				$newBook->insertPage($packet->pageNumber, $packet->text);
				$modifiedPages[] = $packet->pageNumber;
				break;
			case BookEditPacket::TYPE_DELETE_PAGE:
				if(!$newBook->pageExists($packet->pageNumber)){
					return false;
				}
				$newBook->deletePage($packet->pageNumber);
				$modifiedPages[] = $packet->pageNumber;
				break;
			case BookEditPacket::TYPE_SWAP_PAGES:
				if(!$newBook->pageExists($packet->pageNumber) or !$newBook->pageExists($packet->secondaryPageNumber)){
					
					$newBook->addPage(max($packet->pageNumber, $packet->secondaryPageNumber));
				}
				$newBook->swapPages($packet->pageNumber, $packet->secondaryPageNumber);
				$modifiedPages = [$packet->pageNumber, $packet->secondaryPageNumber];
				break;
			case BookEditPacket::TYPE_SIGN_BOOK:
				$newBook = Item::get(Item::WRITTEN_BOOK, 0, 1, $newBook->getNamedTag());
				$newBook->setAuthor($packet->author);
				$newBook->setTitle($packet->title);
				$newBook->setGeneration(WrittenBook::GENERATION_ORIGINAL);
				break;
			default:
				return false;
		}

		$event = new PlayerEditBookEvent($this, $oldBook, $newBook, $packet->type, $modifiedPages);
		$event->call();
		if($event->isCancelled()){
			return true;
		}

		$this->getInventory()->setItem($packet->inventorySlot, $event->getNewBook());

		return true;
	}

	public function handleDataPacket(DataPacket $packet){
		if($this->sessionAdapter !== null){
			$this->sessionAdapter->handleDataPacket($packet);
		}
	}

	public function batchDataPacket(DataPacket $packet) : bool{
		if(!$this->isConnected()){
			return false;
		}

		$timings = Timings::getSendDataPacketTimings($packet);
		$timings->startTiming();
		$ev = new DataPacketSendEvent($this, $packet);
		$ev->call();
		if($ev->isCancelled()){
			$timings->stopTiming();
			return false;
		}

		$this->batchedPackets[] = clone $packet;
		$timings->stopTiming();
		return true;
	}

	public function sendDataPacket(DataPacket $packet, bool $needACK = false, bool $immediate = false){
		if(!$this->isConnected()){
			return false;
		}

		
		if(!$this->loggedIn and !$packet->canBeSentBeforeLogin()){
			throw new InvalidArgumentException("Attempted to send " . get_class($packet) . " to " . $this->getName() . " too early");
		}

		$timings = Timings::getSendDataPacketTimings($packet);
		$timings->startTiming();
		try{
			$packet = clone $packet;
		    $packet->setProtocol($this->protocol);

			if(method_exists($packet, "prepareLegacyCompat")){
				$packet->prepareLegacyCompat();
			}
			if($packet instanceof AddPlayerPacket || $packet instanceof SetActorDataPacket){
				$ent = $this->level?->getEntity((int) $packet->entityRuntimeId);
				if($ent !== null){
					$entClass = get_class($ent);
					if(stripos($entClass, "npc\\entitys\\NPCText") === 0 || stripos($entClass, "npc\\entitys\\NPCLines") === 0){
						$flags = ((int) ($packet->metadata[self::DATA_FLAGS][1] ?? 0))
							| (1 << self::DATA_FLAG_INVISIBLE)
							| (1 << self::DATA_FLAG_CAN_SHOW_NAMETAG)
							| (1 << self::DATA_FLAG_ALWAYS_SHOW_NAMETAG);
						$packet->metadata[self::DATA_FLAGS] = [self::DATA_TYPE_LONG, $flags];
						$packet->metadata[self::DATA_ALWAYS_SHOW_NAMETAG] = [self::DATA_TYPE_BYTE, 1];
						$nameTag = $ent->getNameTag();
						if($nameTag !== "" && (!isset($packet->metadata[self::DATA_NAMETAG]) || $packet->metadata[self::DATA_NAMETAG][1] === "")){
							$packet->metadata[self::DATA_NAMETAG] = [self::DATA_TYPE_STRING, $nameTag];
						}
					}
				}
			}
			if($packet instanceof SetActorLinkPacket && $packet->link !== null && $packet->link->toEntityUniqueId === 0 && $packet->link->type !== EntityLink::TYPE_REMOVE && ($this->isJavaClient() || $this->protocol >= ProtocolInfo::PROTOCOL_90)){
				$packet->link = new EntityLink(
					$packet->link->fromEntityUniqueId,
					$this->getId(),
					$packet->link->type,
					$packet->link->immediate
				);
			}
			if(!$this->isJavaClient() && $this->protocol >= ProtocolInfo::PROTOCOL_90){
				if($packet instanceof PlayerListPacket){
					foreach($packet->entries as $entry){
						if($entry instanceof PlayerListEntry && $entry->uuid instanceof UUID){
							$uuidRaw = $entry->uuid->toBinary();
							if($packet->type === PlayerListPacket::TYPE_ADD){
								$this->sentPlayerListUuids[$uuidRaw] = true;
							}else{
								unset($this->sentPlayerListUuids[$uuidRaw]);
							}
						}
					}
				}elseif($packet instanceof \pocketmine\network\protocol\AddPlayerPacket && $packet->uuid instanceof UUID){
					$uuidRaw = $packet->uuid->toBinary();
					if(!isset($this->sentPlayerListUuids[$uuidRaw]) && $this->server->getPlayerByRawUUID($uuidRaw) === null){
						$flags = isset($packet->metadata[self::DATA_FLAGS][1]) ? (int) $packet->metadata[self::DATA_FLAGS][1] : 0;
						if(($flags & (1 << self::DATA_FLAG_INVISIBLE)) === 0){
							$npcEntity = $this->level?->getEntity((int) $packet->entityRuntimeId);
							if($npcEntity instanceof Human && !($npcEntity instanceof Player)){
								$listPk = new PlayerListPacket();
								$listPk->type = PlayerListPacket::TYPE_ADD;
								$npcName = $packet->username !== "" ? $packet->username : $npcEntity->getName();
								$listPk->entries = [PlayerListEntry::createAdditionEntry($packet->uuid, (int) $packet->entityRuntimeId, $npcName, $npcEntity->getSkin())];
								$this->sendDataPacket($listPk, false, $immediate);
							}
						}
					}
				}
			}

			if(!$this->isJavaClient() && !($packet instanceof BatchPacket) && !($packet instanceof OldBatchPacket) && $packet->getPacketIdToSend() === null && $packet->pid() !== ProtocolInfo::LOGIN_PACKET && PacketPool::getPacketIdByMagic($packet->pid(), $this->protocol) === 0){
				return false;
			}

			if(\pocketmine\network\NetworkDebugger::isEnabled()){
				$pidHex = sprintf("0x%02x", $packet->pid());
				\pocketmine\network\NetworkDebugger::log("MCPE-SEND", "To " . $this->getName() . " (" . $this->ip . ":" . $this->port . ") | " . $packet->getName() . " (PID: $pidHex, Protocol: {$this->protocol})");
				if(\pocketmine\network\NetworkDebugger::isHexEnabled()){
					if(!$packet->isEncoded){
						$packet->encode();
					}
					\pocketmine\network\NetworkDebugger::logHex("HEX-MCPE-S2C", "To " . $this->getName() . " proto={$this->protocol} " . $packet->getName() . " ($pidHex)", $packet->getBuffer());
				}
			}

			$ev = new DataPacketSendEvent($this, $packet);
			$ev->call();
			if($ev->isCancelled()){
				return false;
			}

			$identifier = $this->interface->putPacket($this, $packet, $needACK, $immediate);

			if($needACK and $identifier !== null){
				$this->needACK[$identifier] = false;
				return $identifier;
			}

			return true;
		}finally{
			$timings->stopTiming();
		}
	}

	public function dataPacket(DataPacket $packet, bool $needACK = false){
		return $this->sendDataPacket($packet, $needACK, false);
	}

	public function directDataPacket(DataPacket $packet, bool $needACK = false){
		return $this->sendDataPacket($packet, $needACK, true);
	}

	public function transfer(string $address, int $port = 19132, string $message = "transfer") : bool{
		if(!$this->javaClient && $this->getProtocol() < ProtocolInfo::PROTOCOL_100){
			$this->sendMessage(TextFormat::RED . "Server transfer is not supported by your Minecraft PE version.");
			return false;
		}
		$ev = new PlayerTransferEvent($this, $address, $port, $message);
		$ev->call();
		if(!$ev->isCancelled()){
			$pk = new TransferPacket();
			$pk->address = $ev->getAddress();
			$pk->port = $ev->getPort();
			$this->directDataPacket($pk);
			$this->close("", $ev->getMessage(), false);

			return true;
		}

		return false;
	}

	/**
	 * Transfers a player to another cross-edition target using native Bedrock TransferPacket
	 * or Java Edition clientbound/transfer (1.20.5+ / 1.21.4 - 26.3).
	 */
	public function transferCrossEdition(string $host, int $bedrockPort = 19132, int $javaPort = 25565, string $message = "transfer") : bool{
		$port = $this->javaClient ? $javaPort : $bedrockPort;
		return $this->transfer($host, $port, $message);
	}

	public function kick(string $reason = "", bool $isAdmin = true, $quitMessage = null) : bool{
		$ev = new PlayerKickEvent($this, $reason, $quitMessage ?? $this->getLeaveMessage());
		$ev->call();
		if(!$ev->isCancelled()){
			$reason = $ev->getReason();
			$message = $reason;
			if($isAdmin){
				if(!$this->isBanned()){
					$message = "Kicked by admin." . ($reason !== "" ? " Reason: " . $reason : "");
				}
			}else{
				if($reason === ""){
					$message = "disconnectionScreen.noReason";
				}
			}
			$this->close($ev->getQuitMessage(), $message);

			return true;
		}

		return false;
	}

	public function addTitle(string $title, string $subtitle = "", int $fadeIn = -1, int $stay = -1, int $fadeOut = -1){
		$this->setTitleDuration($fadeIn, $stay, $fadeOut);
		if($subtitle !== ""){
			$this->addSubTitle($subtitle);
		}
		$this->sendTitleText($title, SetTitlePacket::TYPE_SET_TITLE);
	}

	public function addSubTitle(string $subtitle){
		$this->sendTitleText($subtitle, SetTitlePacket::TYPE_SET_SUBTITLE);
	}

	public function addActionBarMessage(string $message){
		if(!$this->supportsActionBar()){
			return;
		}
		$this->sendTitleText($message, SetTitlePacket::TYPE_SET_ACTIONBAR_MESSAGE);
	}

	public function sendBossBar(string $title, float $healthPercent = 1.0, int $color = 5, int $overlay = 0) : bool{
		if(!$this->supportsBossBar()){
			return false;
		}
		$healthPercent = max(0.0, min(1.0, $healthPercent));
		$needSpawn = ($this->axiomBossEid === null);
		if($needSpawn){
			$this->axiomBossEid = Entity::$entityCount++;
			if(!$this->javaClient){
				$add = new AddActorPacket();
				$add->entityUniqueId = $this->axiomBossEid;
				$add->entityRuntimeId = $this->axiomBossEid;
				$add->type = AddActorPacket::LEGACY_ID_MAP_BC[EntityIds::PIG] ?? "minecraft:pig";
				$add->position = new Vector3((float) $this->x, max(-60.0, (float) $this->y - 10.0), (float) $this->z);
				$add->motion = new Vector3(0.0, 0.0, 0.0);
				$flags = (1 << Entity::DATA_FLAG_INVISIBLE) | (1 << Entity::DATA_FLAG_IMMOBILE);
				$add->metadata = [
					Entity::DATA_FLAGS => [Entity::DATA_TYPE_LONG, $flags],
					Entity::DATA_NAMETAG => [Entity::DATA_TYPE_STRING, $title],
					Entity::DATA_SCALE => [Entity::DATA_TYPE_FLOAT, 0.0],
					Entity::DATA_BOUNDING_BOX_WIDTH => [Entity::DATA_TYPE_FLOAT, 0.0],
					Entity::DATA_BOUNDING_BOX_HEIGHT => [Entity::DATA_TYPE_FLOAT, 0.0],
				];
				$add->syncedProperties = new PropertySyncData([], []);
				$this->dataPacket($add);
			}
		}

		$pk = new BossEventPacket();
		$pk->bossEid = $this->axiomBossEid;
		$pk->playerEid = $this->getId();
		$pk->eventType = BossEventPacket::TYPE_SHOW;
		$pk->title = $title;
		$pk->healthPercent = $healthPercent;
		$pk->unknownShort = 0;
		$pk->color = max(0, min(6, $color));
		$pk->overlay = max(0, min(4, $overlay));
		$this->dataPacket($pk);
		return true;
	}

	public function updateBossBar(?string $title = null, ?float $healthPercent = null, ?int $color = null, ?int $overlay = null) : bool{
		if(!$this->supportsBossBar() || $this->axiomBossEid === null){
			return false;
		}
		if($title !== null){
			$pk = new BossEventPacket();
			$pk->bossEid = $this->axiomBossEid;
			$pk->eventType = BossEventPacket::TYPE_TITLE;
			$pk->title = $title;
			$this->dataPacket($pk);
		}
		if($healthPercent !== null){
			$pk = new BossEventPacket();
			$pk->bossEid = $this->axiomBossEid;
			$pk->eventType = BossEventPacket::TYPE_HEALTH_PERCENT;
			$pk->healthPercent = max(0.0, min(1.0, $healthPercent));
			$this->dataPacket($pk);
		}
		if($color !== null || $overlay !== null){
			$pk = new BossEventPacket();
			$pk->bossEid = $this->axiomBossEid;
			$pk->eventType = BossEventPacket::TYPE_TEXTURE;
			$pk->color = max(0, min(6, $color ?? 5));
			$pk->overlay = max(0, min(4, $overlay ?? 0));
			$this->dataPacket($pk);
		}
		return true;
	}

	public function removeBossBar() : void{
		if($this->axiomBossEid === null){
			return;
		}
		$eid = $this->axiomBossEid;
		$this->axiomBossEid = null;

		$pk = new BossEventPacket();
		$pk->bossEid = $eid;
		$pk->eventType = BossEventPacket::TYPE_HIDE;
		$this->dataPacket($pk);

		if(!$this->javaClient && $this->supportsBossBar()){
			$rm = new RemoveActorPacket();
			$rm->entityUniqueId = $eid;
			$this->dataPacket($rm);
		}
	}

	public function removeTitles(){
		if(!$this->supportsTitle()){
			return;
		}
		$pk = new SetTitlePacket();
		$pk->type = SetTitlePacket::TYPE_CLEAR_TITLE;
		$this->dataPacket($pk);
	}

	public function resetTitles(){
		if(!$this->supportsTitle()){
			return;
		}
		$pk = new SetTitlePacket();
		$pk->type = SetTitlePacket::TYPE_RESET_TITLE;
		$this->dataPacket($pk);
	}

	public function setTitleDuration(int $fadeIn, int $stay, int $fadeOut){
		if(!$this->supportsTitle()){
			return;
		}
		if($fadeIn >= 0 and $stay >= 0 and $fadeOut >= 0){
			$pk = new SetTitlePacket();
			$pk->type = SetTitlePacket::TYPE_SET_ANIMATION_TIMES;
			$pk->fadeInTime = $fadeIn;
			$pk->stayTime = $stay;
			$pk->fadeOutTime = $fadeOut;
			$this->dataPacket($pk);
		}
	}

	protected function sendTitleText(string $title, int $type){
		if(!$this->supportsTitle()){
			return;
		}
		$pk = new SetTitlePacket();
		$pk->type = $type;
		$pk->text = $title;
		$this->dataPacket($pk);
	}

	public function sendMessage($message){
		if($message instanceof TextContainer){
			if($message instanceof TranslationContainer){
				$this->sendTranslation($message->getText(), $message->getParameters());
				return;
			}
			$message = $message->getText();
		}

		$pk = new TextPacket();
		$pk->type = TextPacket::TYPE_RAW;
		$pk->message = $this->server->getLanguage()->translateString($message);
		$this->dataPacket($pk);
	}

	public function sendTranslation(string $message, array $parameters = []){
		$pk = new TextPacket();
		if(!$this->server->isLanguageForced()){
			$pk->type = TextPacket::TYPE_TRANSLATION;
			$pk->needsTranslation = true;
			$pk->message = $this->server->getLanguage()->translateString($message, $parameters, "pocketmine.");
			foreach($parameters as $i => $p){
				$parameters[$i] = $this->server->getLanguage()->translateString($p, [], "pocketmine.");
			}
			$pk->parameters = $parameters;
		}else{
			$pk->type = TextPacket::TYPE_RAW;
			$pk->message = $this->server->getLanguage()->translateString($message, $parameters);
		}
		$this->dataPacket($pk);
	}

	public function sendPopup(string $message, string $subtitle = ""){
		$pk = new TextPacket();
		$pk->type = TextPacket::TYPE_POPUP;
	    if($this->getProtocol() < ProtocolInfo::PROTOCOL_134){
	        $pk->message = $subtitle;
	        $pk->sourceName = $message;
	    }else{
	    	$pk->message = $message;
	    }
		$this->dataPacket($pk);
	}

	public function sendTip(string $message){
		$pk = new TextPacket();
		$pk->type = TextPacket::TYPE_TIP;
		$pk->message = $message;
		$pk->sourceName = "";
		$this->dataPacket($pk);
	}

	public function sendWhisper(string $sender, string $message){
		$pk = new TextPacket();
		$pk->type = TextPacket::TYPE_WHISPER;
		$pk->sourceName = $sender;
		$pk->message = $message;
		$this->dataPacket($pk);
	}

	public function sendForm(Form $form) : void{
		if(!$this->supportsForm()){
			return;
		}
		$id = $this->formIdCounter++;
		$pk = new ModalFormRequestPacket();
		$pk->formId = $id;
		$pk->formData = json_encode($form);
		if($pk->formData === false){
			throw new InvalidArgumentException("Failed to encode form JSON: " . json_last_error_msg());
		}
		if($this->dataPacket($pk)){
			$this->forms[$id] = $form;
		}
	}

	public function onFormSubmit(int $formId, $responseData) : bool{
		if(!isset($this->forms[$formId])){
			$this->server->getLogger()->debug("Got unexpected response for form $formId");
			return false;
		}

		try{
			$this->forms[$formId]->handleResponse($this, $responseData);
		}catch(FormValidationException $e){
			$this->server->getLogger()->critical("Failed to validate form " . get_class($this->forms[$formId]) . ": " . $e->getMessage());
			$this->server->getLogger()->logException($e);
		}finally{
			unset($this->forms[$formId]);
		}

		return true;
	}

	final public function close($message = "", string $reason = "generic reason", bool $notify = true) : void{
		if($this->isConnected() and !$this->closed){
			if($notify and strlen($reason) > 0){
				$pk = new DisconnectPacket();
				$pk->reason = 0;
				$pk->message = $reason;
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_553 && !$this->isCompressionEnabled()){
				    $pk->setProtocol($this->protocol);

	            	$packet = new BatchPacket();
	            	$packet->setProtocol($this->protocol);
	            	$packet->addPacket($pk);
	            	$packet->compressionEnabled = false;

	            	$this->directDataPacket($packet);
				}else{
				    $this->directDataPacket($pk);
				}
			}
			if(\pocketmine\network\NetworkDebugger::isEnabled()){
				\pocketmine\network\NetworkDebugger::log("PLAYER-DISCONNECT", "Player " . $this->getName() . " (" . $this->ip . ":" . $this->port . ") disconnected. Reason: " . $reason);
			}
			if(!$this->javaClient){
				$age = $this->creationTime > 0 ? (microtime(true) - $this->creationTime) : 0.0;
				\Axiom\Security\ShieldManager::getInstance()?->onPlayerDisconnect($this->ip, $age, $this->spawned);
			}
			if($this->id !== null){
				\Axiom\Security\AntiCheatManager::removePlayer($this);
			}
			$this->interface->close($this, $notify ? $reason : "");
			$this->sessionAdapter = null;
			$this->axiomBossEid = null;
			if($this->id !== null){
				\Axiom\World\WorldBorder::forgetPlayer($this->id);
			}

			PermissionManager::getInstance()->unsubscribeFromPermission(Server::BROADCAST_CHANNEL_USERS, $this);
			PermissionManager::getInstance()->unsubscribeFromPermission(Server::BROADCAST_CHANNEL_ADMINISTRATIVE, $this);

			$this->stopSleep();

			if($this->spawned){
				$ev = new PlayerQuitEvent($this, $message, $reason);
				$ev->call();
				if($ev->getQuitMessage() != ""){
					$this->server->broadcastMessage($ev->getQuitMessage());
				}

				if($this->isAlive()){
					$this->doCloseInventory(true);
				}
				$this->removeAllWindows(true);
				$this->save();
			}

			if($this->isValid()) {
                foreach ($this->usedChunks as $index => $d) {
                    Level::getXZ($index, $chunkX, $chunkZ);
                    $this->level->unregisterChunkLoader($this, $chunkX, $chunkZ);
                    foreach ($this->level->getChunkEntities($chunkX, $chunkZ) as $entity) {
                        $entity->despawnFrom($this);
                    }
                    unset($this->usedChunks[$index]);
                }
            }
			$this->usedChunks = [];
			$this->loadQueue = [];

			if($this->loggedIn){
				$this->server->onPlayerLogout($this);
				foreach($this->server->getOnlinePlayers() as $player){
					if(!$player->canSee($this)){
						$player->showPlayer($this);
					}
				}
				$this->hiddenPlayers = [];
			}

			$this->removeAllWindows(true);
			$this->windows = [];
			$this->windowIndex = [];
			$this->cursorInventory = null;
			$this->craftingGrid = null;

			if($this->constructed){
				parent::close();
			}
			$this->spawned = false;

			if($this->loggedIn){
				$this->loggedIn = false;
				$this->server->removeOnlinePlayer($this);
			}

			$this->server->removePlayer($this);

			$this->server->getLogger()->info($this->getServer()->getLanguage()->translateString("pocketmine.player.logOut", [
				TextFormat::GREEN . $this->getName() . TextFormat::WHITE,
				$this->ip,
				$this->port,
				$this->getServer()->getLanguage()->translateString($reason)
			]));

			$this->spawnPosition = null;

			if($this->perm !== null){
				$this->perm->clearPermissions();
				$this->perm = null;
			}
		}
	}

	public function __debugInfo(){
		return [];
	}

	public function canSaveWithChunk() : bool{
		return false;
	}

	public function setCanSaveWithChunk(bool $value) : void{
		throw new BadMethodCallException("Players can't be saved with chunks");
	}

	public function save(){
		if($this->closed){
			throw new InvalidStateException("Tried to save closed player");
		}

		parent::saveNBT();

		if($this->isValid()){
			$this->namedtag->setString("Level", $this->level->getFolderName());
		}

		if($this->hasValidSpawnPosition()){
			$this->namedtag->setString("SpawnLevel", $this->spawnPosition->getLevel()->getFolderName());
			$this->namedtag->setInt("SpawnX", $this->spawnPosition->getFloorX());
			$this->namedtag->setInt("SpawnY", $this->spawnPosition->getFloorY());
			$this->namedtag->setInt("SpawnZ", $this->spawnPosition->getFloorZ());

			if(!$this->isAlive()){
				
				$this->namedtag->setTag(new ListTag("Pos", [
					new DoubleTag("", $this->spawnPosition->x),
					new DoubleTag("", $this->spawnPosition->y),
					new DoubleTag("", $this->spawnPosition->z)
				]));
			}
		}

		$achievements = new CompoundTag("Achievements");
		foreach($this->achievements as $achievement => $status){
			$achievements->setByte($achievement, $status ? 1 : 0);
		}
		$this->namedtag->setTag($achievements);

		$this->namedtag->setInt("playerGameType", $this->gamemode);
		$this->namedtag->setLong("lastPlayed", (int) floor(microtime(true) * 1000));

		if($this->username != "" and $this->namedtag instanceof CompoundTag){
			$this->server->saveOfflinePlayerData($this->username, $this->namedtag);
		}
	}

	public function kill() : void{
		if(!$this->spawned){
			return;
		}

		parent::kill();

		$this->sendRespawnPacket($this->getSpawn());
	}

	protected function onDeath() : void{
		
		
		$this->doCloseInventory();

		$ev = new PlayerDeathEvent($this, $this->getDrops());
		$ev->call();

		if(!$ev->getKeepInventory()){
			foreach($ev->getDrops() as $item){
				$this->level->dropItem($this, $item);
			}

			if($this->inventory !== null){
			    $this->inventory->setHeldItemIndex(0);
				$this->inventory->clearAll();
			}
			if($this->armorInventory !== null){
				$this->armorInventory->clearAll();
			}
			if($this->offHandInventory !== null){
				$this->offHandInventory->clearAll();
			}
		}

		
		if($this->level !== null && !$this->level->isClosed()){
			$this->level->dropExperience($this, $this->getXpDropAmount());
		}
		$this->setXpAndProgress(0, 0);

		$deathMsg = $ev->getDeathMessage();
		if($deathMsg instanceof TextContainer){
			$deathMsg = $this->server->getLanguage()->translate($deathMsg);
		}
		$cleanDeathMsg = TextFormat::clean((string) $deathMsg, false);
		$this->lastJavaDeathMessage = $cleanDeathMsg !== "" ? $cleanDeathMsg : "You died";

		if($ev->getDeathMessage() != ""){
			$this->server->broadcastMessage($ev->getDeathMessage());
		}
	}

	public function getLastJavaDeathMessage() : string{
		return $this->lastJavaDeathMessage;
	}

	public function resetJavaChunksForRespawn() : void{
		foreach($this->usedChunks as $hash => $_sent){
			$this->usedChunks[$hash] = false;
		}
		$this->javaPendingChunks = [];
		$this->nextChunkOrderRun = 0;
	}

	protected function onDeathUpdate(int $tickDiff) : bool{
		parent::onDeathUpdate($tickDiff);
		return false; 
	}

	public function triggerJavaRespawn() : void{
		if($this->javaClient && !$this->isAlive()){
			$this->respawn();
		}
	}

	public function handleJavaUseBlock(Vector3 $blockVector, int $face, Vector3 $clickPos) : bool{
		if(!$this->javaClient || !$this->spawned || !$this->isAlive()){
			return false;
		}
		$item = $this->inventory->getItemInHand();
		$oldItem = clone $item;
		$canPlace = $item->canBePlaced();
		if($canPlace){
			$this->setUsingItem(false);
		}
		if(!$this->canInteract($blockVector->add(0.5, 0.5, 0.5), 13) || $this->isSpectator()){
			return false;
		}
		if($this->level->useItemOn($blockVector, $item, $face, $clickPos, $this, true)){
			$this->setUsingItem(false);
			if(!$this->isCreative() && !$item->equalsExact($oldItem)){
				$this->inventory->setItemInHand($item);
				$this->inventory->sendHeldItem($this->hasSpawned);
			}
			return true;
		}
		if(!$this->isConnected()){
			return true;
		}
		if($canPlace){
			$this->inventory->sendHeldItem($this);
			if($blockVector->distanceSquared($this) <= 10000){
				$target = $this->level->getBlock($blockVector);
				$side = $target->getSide($face);
				$this->level->sendBlocks([$this], array_merge($target->getAllSides(), $side->getAllSides()), UpdateBlockPacket::FLAG_ALL_PRIORITY);
			}
		}
		return false;
	}

	public function handleJavaUseItemInAir(?float $yaw = null, ?float $pitch = null) : bool{
		if(!$this->javaClient || !$this->spawned || !$this->isAlive() || $this->isSpectator()){
			return false;
		}
		if($yaw !== null && $pitch !== null && is_finite($yaw) && is_finite($pitch)){
			$this->setRotation($yaw, $pitch);
		}
		$directionVector = $this->getDirectionVector();
		$item = $this->inventory->getItemInHand();
		$ev = new PlayerInteractEvent($this, $item, null, $directionVector, 0, PlayerInteractEvent::RIGHT_CLICK_AIR);
		if($this->hasItemCooldown($item)){
			$ev->setCancelled();
		}
		$ev->call();
		if($ev->isCancelled()){
			$this->inventory->sendHeldItem($this);
			return true;
		}
		if($item->onClickAir($this, $directionVector)){
			$this->resetItemCooldown($item);
			if($this->isSurvival()){
				$this->inventory->setItemInHand($item);
			}
		}
		$this->setUsingItem($item instanceof Consumable || $item instanceof \pocketmine\item\Bow);
		return true;
	}

	public function handleJavaReleaseItem() : bool{
		if(!$this->javaClient || $this->isSpectator()){
			return true;
		}
		try{
			if(!$this->isUsingItem()){
				return false;
			}
			$item = $this->inventory->getItemInHand();
			if($item instanceof Consumable){
				if($this->getItemUseDuration() >= 24){
					return $this->consumeHeldConsumable(true);
				}
				return false;
			}
			if($this->hasItemCooldown($item)){
				$this->inventory->sendContents($this);
				return false;
			}
			if($item->onReleaseUsing($this)){
				$this->resetItemCooldown($item);
				$this->inventory->setItemInHand($item);
				return true;
			}
		}finally{
			$this->setUsingItem(false);
		}
		return false;
	}

	public function handleJavaInteractEntity(Entity $target, Vector3 $clickPos) : bool{
		if(!$this->javaClient || $this->isSpectator() || $target->isClosed() || !$target->isAlive()){
			return true;
		}
		$item = $this->inventory->getItemInHand();
		$ev = new PlayerInteractEntityEvent($this, $target, $item, $clickPos);
		$ev->call();
		if(!$ev->isCancelled()){
			$oldItem = clone $item;
			if(!$target->onFirstInteract($this, $ev->getItem(), $ev->getClickPosition())){
				if($target instanceof Living){
					if($this->isCreative()){
						$item = $oldItem;
					}
					if($item->onInteractWithEntity($this, $target) && !$item->equalsExact($oldItem) && !$this->isCreative()){
						$this->inventory->setItemInHand($item);
					}
				}
			}elseif(!$item->equalsExact($oldItem)){
				$this->inventory->setItemInHand($ev->getItem());
			}
		}
		return true;
	}

	protected function respawn() : void{
		if($this->server->isHardcore()){
			$this->setBanned(true);
			return;
		}

		$ev = new PlayerRespawnEvent($this, $this->getSpawn());
		$ev->call();

		$realSpawn = Position::fromObject($ev->getRespawnPosition()->add(0.5, 0, 0.5), $ev->getRespawnPosition()->getLevel());
		if($this->javaClient){
			$this->resetJavaChunksForRespawn();
			\Axiom\Java\JavaInterface::prepareJavaRespawn($this, $realSpawn);
		}
		$this->teleport($realSpawn);

		$this->setSprinting(false);
		$this->setSneaking(false);

		$this->extinguish();
		$this->setAirSupplyTicks($this->getMaxAirSupplyTicks());
		$this->deadTicks = 0;
		$this->noDamageTicks = 60;

		$this->removeAllEffects();
		$this->setHealth($this->getMaxHealth());

		foreach($this->attributeMap->getAll() as $attr){
			$attr->resetToDefault();
		}

		$this->sendData($this);
		$this->sendData($this->getViewers());

		$this->syncAbilities();
		$this->sendAllInventories();

		$this->spawnToAll();
		$this->scheduleUpdate();
	}

	protected function applyPostDamageEffects(EntityDamageEvent $source) : void{
		parent::applyPostDamageEffects($source);

		$this->exhaust(0.3, PlayerExhaustEvent::CAUSE_DAMAGE);
	}

	public function attack(EntityDamageEvent $source) : void{
		if(!$this->isAlive()){
			return;
		}

		if($this->isCreative()
			and $source->getCause() !== EntityDamageEvent::CAUSE_SUICIDE
			and $source->getCause() !== EntityDamageEvent::CAUSE_VOID
		){
			$source->setCancelled();
		}elseif($this->allowFlight and $source->getCause() === EntityDamageEvent::CAUSE_FALL){
			$source->setCancelled();
		}

		parent::attack($source);
		if(!$source->isCancelled() && $this->spawned){
			\Axiom\Security\AntiCheatManager::grantGrace($this, 1.5);
			$this->sendAttributes();
		}
	}

	public function heal(\pocketmine\event\entity\EntityRegainHealthEvent $source) : void{
		parent::heal($source);
		if(!$source->isCancelled() && $this->spawned){
			$this->sendAttributes();
		}
	}

	public function broadcastEntityEvent(int $eventId, ?int $eventData = null, ?array $players = null) : void{
		if($this->spawned and $players === null){
			$players = $this->getViewers();
			$players[] = $this;
		}
		parent::broadcastEntityEvent($eventId, $eventData, $players);
	}

	public function getOffsetPosition(Vector3 $vector3) : Vector3{
		$result = parent::getOffsetPosition($vector3);
		$result->y += 0.001; 
		return $result;
	}

	public function sendPosition(Vector3 $pos, float $yaw = null, float $pitch = null, int $mode = MovePlayerPacket::MODE_NORMAL, array $targets = null){
		$yaw = $yaw ?? $this->yaw;
		$pitch = $pitch ?? $this->pitch;

		$pk = new MovePlayerPacket();
		$pk->entityRuntimeId = $this->getId();
		$pk->position = $this->getOffsetPosition($pos);
		$pk->pitch = $pitch;
		$pk->headYaw = $yaw;
		$pk->yaw = $yaw;
		$pk->mode = $mode;
		$pk->ridingEid = intval($this->ridingEid);

		if($targets !== null){
			if(in_array($this, $targets, true)){
				$this->ySize = 0;
			}
			$this->server->broadcastPacket($targets, $pk);
		}else{
			$this->ySize = 0;
			$this->dataPacket($pk);
		}
	}

	public function teleport(Vector3 $pos, float $yaw = null, float $pitch = null) : bool{
		$oldDimension = $this->level !== null ? $this->level->getDimensionId() : 0;
		$oldDistSq = $this->distanceSquared($pos);
		if(parent::teleport($pos, $yaw, $pitch)){

			$this->removeAllWindows();

			$newLevel = $this->level;
			if($this->javaClient && $newLevel !== null){
				if($newLevel->getDimensionId() !== $oldDimension){
					\Axiom\Java\JavaInterface::prepareJavaRespawn($this, Position::fromObject($pos, $newLevel));
				}elseif($oldDistSq > 1024){
					\Axiom\Java\JavaInterface::prepareJavaChunkFocus($this, Position::fromObject($pos, $newLevel));
				}
			}

			$this->sendPosition($this, $this->yaw, $this->pitch, MovePlayerPacket::MODE_TELEPORT, null);
			$this->sendPosition($this, $this->yaw, $this->pitch, MovePlayerPacket::MODE_TELEPORT, $this->getViewers());

			$this->spawnToAll();

			$this->resetFallDistance();
			$this->nextChunkOrderRun = 0;
			if($this->spawnChunkLoadCount !== -1){
				$this->spawnChunkLoadCount = 0;
			}
			$this->chunkHackDone = false;
			$this->stopSleep();

			$this->forceMoveSync = $pos->asVector3();
			\Axiom\Security\AntiCheatManager::grantGrace($this, 2.5);

			
			
			$this->resetLastMovements();

			return true;
		}

		return false;
	}

	protected function addDefaultWindows(){
		$this->addWindow($this->getInventory(), ContainerIds::INVENTORY, true);

        $this->addWindow($this->getOffHandInventory(), ContainerIds::OFFHAND, true);

		$this->addWindow($this->getArmorInventory(), ContainerIds::ARMOR, true);

		$this->cursorInventory = new PlayerCursorInventory($this);
		$this->addWindow($this->cursorInventory, ContainerIds::UI, true);

		$this->craftingGrid = new CraftingGrid($this, CraftingGrid::SIZE_SMALL);
		
	}

	public function getCursorInventory() : PlayerCursorInventory{
		return $this->cursorInventory;
	}

	public function getCraftingGrid() : CraftingGrid{
		return $this->craftingGrid;
	}

	public function setCraftingGrid(CraftingGrid $grid) : void{
		$this->craftingGrid = $grid;
	}

	public function doCloseInventory(bool $closeTransactionQueue = true) : void{
		if($closeTransactionQueue){
            if($this->transactionQueue instanceof TransactionQueue){
                $this->transactionQueue->onCloseWindow();
		    }
        }

		$inventories = [$this->craftingGrid, $this->cursorInventory];
		foreach($inventories as $inventory){
			if($inventory === null){
				continue;
			}
			$contents = $inventory->getContents();
			if(count($contents) > 0){
				$drops = $this->inventory !== null ? $this->inventory->addItem(...$contents) : $contents;
				foreach($drops as $drop){
					$this->dropItem($drop);
				}

				$inventory->clearAll();
			}
		}

		if($this->craftingGrid !== null && $this->craftingGrid->getGridWidth() > CraftingGrid::SIZE_SMALL){
			$this->craftingGrid = new CraftingGrid($this, CraftingGrid::SIZE_SMALL);
		}
	}

	public function openSignEditor(Vector3 $position) : void{
		$tile = $this->getLevelNonNull()->getTile($position);
		if($tile instanceof TileSign){
			$tile->setEditorEntityRuntimeId($this->getId());
			$this->onOpenSignEditor($position, true);
		}else{
			throw new \InvalidArgumentException("Tile at this position is not a sign");
		}
	}

	public function onOpenSignEditor(Vector3 $signPosition, bool $frontSide) : void{
		$this->sendDataPacket(OpenSignPacket::create($signPosition->x, $signPosition->y, $signPosition->z, $frontSide));
	}

	public function getWindowId(Inventory $inventory) : int{
		return $this->windows[spl_object_hash($inventory)] ?? ContainerIds::NONE;
	}

	public function getWindow(int $windowId){
		return $this->windowIndex[$windowId] ?? null;
	}

	public function addWindow(Inventory $inventory, int $forceId = null, bool $isPermanent = false) : int{
		if(($id = $this->getWindowId($inventory)) !== ContainerIds::NONE){
			return $id;
		}

		if($forceId === null){
			$cnt = $this->windowCnt;
			do{
				$cnt = max(ContainerIds::FIRST, ($cnt + 1) % self::RESERVED_WINDOW_ID_RANGE_START);
				if($cnt === $this->windowCnt){ //wraparound, no free slots
					throw new InvalidStateException("No free window IDs found");
				}
			}while(isset($this->windowIndex[$cnt]));
			$this->windowCnt = $cnt;
		}else{
			$cnt = $forceId;
			if(isset($this->windowIndex[$cnt]) or ($cnt >= self::RESERVED_WINDOW_ID_RANGE_START && $cnt <= self::RESERVED_WINDOW_ID_RANGE_END)){
				throw new InvalidArgumentException("Requested force ID $forceId already in use");
			}
		}

		$this->windowIndex[$cnt] = $inventory;
		$this->windows[spl_object_hash($inventory)] = $cnt;
		if($inventory->open($this)){
			if($isPermanent){
				$this->permanentWindows[$cnt] = true;
			}
			return $cnt;
		}else{
			$this->removeWindow($inventory);

			return -1;
		}
	}

	public function removeWindow(Inventory $inventory, bool $force = false){
		$id = $this->windows[$hash = spl_object_hash($inventory)] ?? null;

		if($id !== null and !$force and isset($this->permanentWindows[$id])){
			throw new InvalidArgumentException("Cannot remove fixed window $id (" . get_class($inventory) . ") from " . $this->getName());
		}

		if($id !== null){
			if($this->transactionQueue instanceof TransactionQueue){
				$this->transactionQueue->purgeInventory($inventory);
			}
		    (new InventoryCloseEvent($inventory, $this))->call();
			$inventory->close($this);
			unset($this->windows[$hash], $this->windowIndex[$id], $this->permanentWindows[$id]);
		}
	}

	public function removeAllWindows(bool $removePermanentWindows = false){
		foreach($this->windowIndex as $id => $window){
			if(!$removePermanentWindows and isset($this->permanentWindows[$id])){
				continue;
			}

			$this->removeWindow($window, $removePermanentWindows);
		}
	}

	protected function sendAllInventories(){
		foreach($this->windowIndex as $id => $inventory){
			$inventory->sendContents($this);
		}
	}

	public function setMetadata(string $metadataKey, MetadataValue $newMetadataValue){
		$this->server->getPlayerMetadata()->setMetadata($this, $metadataKey, $newMetadataValue);
	}

	public function getMetadata(string $metadataKey){
		return $this->server->getPlayerMetadata()->getMetadata($this, $metadataKey);
	}

	public function hasMetadata(string $metadataKey) : bool{
		return $this->server->getPlayerMetadata()->hasMetadata($this, $metadataKey);
	}

	public function removeMetadata(string $metadataKey, Plugin $owningPlugin){
		$this->server->getPlayerMetadata()->removeMetadata($this, $metadataKey, $owningPlugin);
	}

	public function onChunkChanged(Chunk $chunk){
		$hasSent = $this->usedChunks[$hash = Level::chunkHash($chunk->getX(), $chunk->getZ())] ?? false;
		if($hasSent){
			$this->usedChunks[$hash] = false;
			$this->nextChunkOrderRun = 0;
		}
	}

	public function onChunkLoaded(Chunk $chunk){

	}

	public function onChunkPopulated(Chunk $chunk){

	}

	public function onChunkUnloaded(Chunk $chunk){

	}

	public function onBlockChanged(Vector3 $block){

	}

	public function getLoaderId() : int{
		return $this->loaderId;
	}

	public function isLoaderActive() : bool{
		return $this->isConnected();
	}

    public function getOriginalProtocol() : int{
        return $this->originalProtocol;
    }

    public function getProtocol() : int{
	    return $this->protocol;
	}

    public function setProtocol(int $protocol) : void{
        $this->protocol = $protocol;
        $this->originalProtocol = $protocol;
    }

    public function getChunkProtocol() : int{
        return $this->chunkProtocol;
    }

    public function getCraftingProtocol() : int{
        return $this->craftingProtocol;
    }

    public function getVanillaVersion() : string{
        return $this->vanillaVersion;
    }

    public function isBedrock() : bool{
        return $this->getProtocol() >= ProtocolInfo::PROTOCOL_130;
    }

	public function findEnchantInventory() : ?EnchantInventory{
		$inventory = null;
		foreach($this->windowIndex as $window){
			if($window instanceof EnchantInventory){
				$inventory = $window;
				break;
			}
		}

		return $inventory;
	}

	public function findAnvilInventory() : ?AnvilInventory{
		$inventory = null;
		foreach($this->windowIndex as $window){
			if($window instanceof AnvilInventory){
				$inventory = $window;
				break;
			}
		}

		return $inventory;
	}

	public function getInteractiveTag() : ?string{
		return $this->propertyManager->getString(self::DATA_INTERACTIVE_TAG);
	}

	public function setInteractiveTag(TextContainer|string $tag) : void{
		if($tag instanceof TextContainer){
			$tag = $tag->getText();
		}

		$translate = $this->server->getLanguage()->translateString($tag);
		$this->propertyManager->setString(self::DATA_INTERACTIVE_TAG, $translate);
	}

	public function removeInteractiveTag() : void{
		if($this->getInteractiveTag() !== null){
			$this->propertyManager->setString(self::DATA_INTERACTIVE_TAG, "");
		}
	}

	public function setCurrentItemStackRequestId(?int $id) : void{
        $this->currentItemStackRequestId = $id;
    }

	public function getCurrentItemStackRequestId() : ?int{
		return $this->currentItemStackRequestId;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
