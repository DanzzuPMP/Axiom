<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Session;

use Axiom\Java\Auth\JavaAuthVerifyTask;
use Axiom\Java\JavaInterface;
use Axiom\Java\JavaResourcePackManager;
use Axiom\Java\JavaServerIcon;
use Axiom\Java\Network\JavaBinaryStream;
use Axiom\Java\Network\JavaCipher;
use Axiom\Java\Protocol\JavaProtocol;
use Axiom\Java\Protocol\Protocol1214;
use Axiom\Java\Registry\JavaRegistry;
use Axiom\Java\Skin\JavaSkinHelper;
use Axiom\Java\Translator\InboundTranslator;
use Axiom\Security\ShieldManager;
use pocketmine\entity\Skin;
use pocketmine\level\Level;
use pocketmine\level\Position;
use pocketmine\network\NetworkDebugger;
use pocketmine\Player;
use pocketmine\utils\UUID;
use Throwable;
use function array_keys;
use function chr;
use function count;
use function hash;
use function hash_equals;
use function hex2bin;
use function in_array;
use function is_array;
use function json_encode;
use function max;
use function microtime;
use function min;
use function ord;
use function pack;
use function preg_replace;
use function random_bytes;
use function random_int;
use function strlen;
use function strtolower;

final class JavaSession{

	private int $sessionId;
	private string $ip;
	private int $port;
	private JavaInterface $interface;

	private int $state = Protocol1214::STATE_HANDSHAKING;
	private int $protocolVersion = 0;
	private string $username = "";
	private string $rawUsername = "";
	private string $rawUuid = "";
	/** @var array<int, array{name: string, value: string, signature: ?string}> */
	private array $properties = [];
	private ?Skin $bedrockSkin = null;

	private string $verifyToken = "";
	private string $handshakeHost = "";
	private int $handshakePort = 25565;
	private bool $awaitingEncryption = false;
	private bool $awaitingLoginAck = false;
	private bool $awaitingResourcePack = false;
	private bool $pendingPackForced = false;
	private bool $awaitingKnownPacks = false;
	private bool $awaitingConfigFinish = false;
	private bool $playStarted = false;
	private bool $closed = false;
	/** @var array{windowId: int, type: int, slots: array<int, true>}|null */
	private ?array $activeDrag = null;

	private int $viewDistance = 8;
	private string $clientBrand = "";
	private string $clientLocale = "";
	private float $createdAt = 0.0;
	private float $lastKeepAliveSent = 0.0;
	private float $lastKeepAliveAck = 0.0;
	private int $pendingKeepAliveId = 0;

	private int $windowStateId = 1;
	private int $teleportSeqId = 1;
	private int $pendingTeleportId = 0;
	private float $pendingTeleportAt = 0.0;
	private int $moveTraceCount = 0;
	private float $lastTraceY = 0.0;
	private float $lastTraceAt = 0.0;
	private int $posSyncTraceCount = 0;
	private float $lastPosSyncTraceAt = 0.0;

	/** @var list<array{int, string}> */
	private array $prePlayQueue = [];

	/** @var array<int, array{x: float, y: float, z: float, yaw: float, pitch: float, isPlayer: bool, uuid: string}> */
	private array $spawnedEntities = [];

	/** @var array<int, array{type: int, size: int}> */
	private array $openWindows = [];

	/** @var array<string, float> */
	private array $brokenBlocks = [];

	/** @var array<int, list<int>> */
	private array $vehiclePassengers = [];

	/** @var array<int, list<int>> */
	private array $npcHologramEids = [];

	/** @var array<int, array{x: float, baseY: float, z: float, lines: list<string>}> */
	private array $npcHologramState = [];

	private int $nextSyntheticEid = 2000000000;
	private bool $hiddenTeamSent = false;

	/** @var list<string> */
	private array $pendingChunkBatch = [];

	private ?Player $player = null;

	public function __construct(int $sessionId, string $ip, int $port, JavaInterface $interface){
		$this->sessionId = $sessionId;
		$this->ip = $ip;
		$this->port = $port;
		$this->interface = $interface;
		$now = microtime(true);
		$this->createdAt = $now;
		$this->lastKeepAliveSent = $now;
		$this->lastKeepAliveAck = $now;
	}

	public function getSessionId() : int{
		return $this->sessionId;
	}

	public function getIp() : string{
		return $this->ip;
	}

	public function getPort() : int{
		return $this->port;
	}

	public function getState() : int{
		return $this->state;
	}

	public function getProtocolVersion() : int{
		return $this->protocolVersion;
	}

	public function getViewDistance() : int{
		return $this->viewDistance;
	}

	public function getClientBrand() : string{
		return $this->clientBrand;
	}

	public function getClientLocale() : string{
		return $this->clientLocale;
	}

	public function getPlayer() : ?Player{
		return $this->player;
	}

	public function isClosed() : bool{
		return $this->closed;
	}

	public function getRawUuid() : string{
		return $this->rawUuid;
	}

	/**
	 * @return array<int, array{name: string, value: string, signature: ?string}>
	 */
	public function getProperties() : array{
		return $this->properties;
	}

	public function getBedrockSkin() : ?Skin{
		return $this->bedrockSkin;
	}

	public function nextWindowStateId() : int{
		$this->windowStateId = ($this->windowStateId + 1) & 0x7fffffff;
		return $this->windowStateId;
	}

	public function nextTeleportId() : int{
		$this->teleportSeqId = ($this->teleportSeqId + 1) & 0x7fffffff;
		return $this->teleportSeqId;
	}

	public function setPendingTeleport(int $teleportId) : void{
		$this->pendingTeleportId = $teleportId;
		$this->pendingTeleportAt = microtime(true);
	}

	public function traceServerPosition(int $tid, string $mode, float $x, float $y, float $z, float $yaw, float $pitch, int $flags) : void{
		if(!NetworkDebugger::isEnabled()){
			return;
		}
		$now = microtime(true);
		if($this->posSyncTraceCount < 5 || ($now - $this->lastPosSyncTraceAt) >= 0.5){
			$this->posSyncTraceCount++;
			$this->lastPosSyncTraceAt = $now;
			NetworkDebugger::log("JAVA-POS", sprintf(
				"%s s2c mode=%s tid=%d pos=(%.3f, %.4f, %.3f) rot=(%.1f, %.1f) flags=0x%x spawned=%s",
				$this->username,
				$mode,
				$tid,
				$x,
				$y,
				$z,
				$yaw,
				$pitch,
				$flags,
				($this->player !== null && $this->player->spawned) ? "1" : "0"
			));
		}
	}

	public function traceClientMove(string $tag, float $x, float $y, float $z, float $yaw, float $pitch, bool $onGround) : void{
		if(!NetworkDebugger::isEnabled()){
			return;
		}
		$now = microtime(true);
		$dy = abs($y - $this->lastTraceY);
		if($this->moveTraceCount < 5 || ($dy >= 1.5 && ($now - $this->lastTraceAt) >= 1.0)){
			$this->moveTraceCount++;
			$this->lastTraceY = $y;
			$this->lastTraceAt = $now;
			NetworkDebugger::log("JAVA-MOVE", sprintf(
				"%s %s pos=(%.3f, %.4f, %.3f) rot=(%.1f, %.1f) ground=%d spawned=%s srvY=%.4f",
				$this->username,
				$tag,
				$x,
				$y,
				$z,
				$yaw,
				$pitch,
				$onGround ? 1 : 0,
				($this->player !== null && $this->player->spawned) ? "1" : "0",
				$this->player !== null ? (float) $this->player->y : 0.0
			));
		}
	}

	public function registerOpenWindow(int $windowId, int $type, int $size) : void{
		$this->openWindows[$windowId] = ["type" => $type, "size" => $size];
	}

	/**
	 * @return array{type: int, size: int}|null
	 */
	public function getOpenWindowInfo(int $windowId) : ?array{
		return $this->openWindows[$windowId] ?? null;
	}

	public function forgetOpenWindow(int $windowId) : void{
		unset($this->openWindows[$windowId]);
		if($this->activeDrag !== null && $this->activeDrag["windowId"] === $windowId){
			$this->activeDrag = null;
		}
	}

	public function startWindowDrag(int $windowId, int $dragType) : void{
		$this->activeDrag = [
			"windowId" => $windowId,
			"type" => $dragType,
			"slots" => [],
		];
	}

	public function addWindowDragSlot(int $windowId, int $slot) : void{
		if($this->activeDrag === null || $this->activeDrag["windowId"] !== $windowId){
			return;
		}
		if($slot >= 0){
			$this->activeDrag["slots"][$slot] = true;
		}
	}

	/**
	 * @return array{type: int, slots: int[]}|null
	 */
	public function finishWindowDrag(int $windowId) : ?array{
		$drag = $this->activeDrag;
		$this->activeDrag = null;
		if($drag === null || $drag["windowId"] !== $windowId){
			return null;
		}
		return [
			"type" => $drag["type"],
			"slots" => array_keys($drag["slots"]),
		];
	}

	public function trackEntity(int $eid, float $x, float $y, float $z, float $yaw, float $pitch, bool $isPlayer, string $uuidBin) : void{
		$this->spawnedEntities[$eid] = [
			"x" => $x,
			"y" => $y,
			"z" => $z,
			"yaw" => $yaw,
			"pitch" => $pitch,
			"isPlayer" => $isPlayer,
			"uuid" => $uuidBin
		];
	}

	/**
	 * @return array{x: float, y: float, z: float, yaw: float, pitch: float, isPlayer: bool, uuid: string}|null
	 */
	public function getTrackedEntity(int $eid) : ?array{
		return $this->spawnedEntities[$eid] ?? null;
	}

	public function updateTrackedEntityPos(int $eid, float $x, float $y, float $z, float $yaw, float $pitch) : void{
		if(isset($this->spawnedEntities[$eid])){
			$this->spawnedEntities[$eid]["x"] = $x;
			$this->spawnedEntities[$eid]["y"] = $y;
			$this->spawnedEntities[$eid]["z"] = $z;
			$this->spawnedEntities[$eid]["yaw"] = $yaw;
			$this->spawnedEntities[$eid]["pitch"] = $pitch;
		}
	}

	/**
	 * @return array{x: float, y: float, z: float, yaw: float, pitch: float, isPlayer: bool, uuid: string}|null
	 */
	public function untrackEntity(int $eid) : ?array{
		$info = $this->spawnedEntities[$eid] ?? null;
		unset($this->spawnedEntities[$eid], $this->vehiclePassengers[$eid]);
		foreach($this->vehiclePassengers as $vehId => $riders){
			$filtered = [];
			foreach($riders as $r){
				if($r !== $eid){
					$filtered[] = $r;
				}
			}
			if($filtered === []){
				unset($this->vehiclePassengers[$vehId]);
			}else{
				$this->vehiclePassengers[$vehId] = $filtered;
			}
		}
		return $info;
	}

	public function markBrokenBlock(int $x, int $y, int $z) : void{
		if(count($this->brokenBlocks) >= 32){
			$now = microtime(true);
			foreach($this->brokenBlocks as $k => $ts){
				if(($now - $ts) >= 0.75){
					unset($this->brokenBlocks[$k]);
				}
			}
			if(count($this->brokenBlocks) >= 32){
				$this->brokenBlocks = [];
			}
		}
		$this->brokenBlocks[$x . ":" . $y . ":" . $z] = microtime(true);
	}

	public function consumeBrokenBlock(int $x, int $y, int $z) : bool{
		$key = $x . ":" . $y . ":" . $z;
		if(!isset($this->brokenBlocks[$key])){
			return false;
		}
		$ts = $this->brokenBlocks[$key];
		unset($this->brokenBlocks[$key]);
		return (microtime(true) - $ts) < 0.75;
	}

	/**
	 * @return list<int>
	 */
	public function updateVehiclePassenger(int $vehicleEid, int $passengerEid, bool $mount) : array{
		foreach($this->vehiclePassengers as $vehId => $riders){
			$filtered = [];
			foreach($riders as $r){
				if($r !== $passengerEid){
					$filtered[] = $r;
				}
			}
			if($filtered === []){
				unset($this->vehiclePassengers[$vehId]);
			}else{
				$this->vehiclePassengers[$vehId] = $filtered;
			}
		}
		if($mount && $vehicleEid > 0){
			$list = $this->vehiclePassengers[$vehicleEid] ?? [];
			$list[] = $passengerEid;
			$this->vehiclePassengers[$vehicleEid] = $list;
		}
		return $this->vehiclePassengers[$vehicleEid] ?? [];
	}

	public function nextSyntheticEid() : int{
		return $this->nextSyntheticEid--;
	}

	/**
	 * @param list<int> $holoEids
	 */
	public function setNpcHologramEids(int $parentEid, array $holoEids) : void{
		if($holoEids === []){
			unset($this->npcHologramEids[$parentEid], $this->npcHologramState[$parentEid]);
		}else{
			$this->npcHologramEids[$parentEid] = $holoEids;
		}
	}

	/**
	 * @param array{x: float, baseY: float, z: float, lines: list<string>} $state
	 */
	public function setNpcHologramState(int $parentEid, array $state) : void{
		$this->npcHologramState[$parentEid] = $state;
	}

	/**
	 * @return array{x: float, baseY: float, z: float, lines: list<string>}|null
	 */
	public function getNpcHologramState(int $parentEid) : ?array{
		return $this->npcHologramState[$parentEid] ?? null;
	}

	/**
	 * @return list<int>
	 */
	public function getNpcHologramEids(int $parentEid) : array{
		return $this->npcHologramEids[$parentEid] ?? [];
	}

	/**
	 * @return list<int>
	 */
	public function popNpcHologramEids(int $parentEid) : array{
		$eids = $this->npcHologramEids[$parentEid] ?? [];
		unset($this->npcHologramEids[$parentEid], $this->npcHologramState[$parentEid]);
		return $eids;
	}

	public function ensureHiddenNametagTeam() : void{
		if($this->hiddenTeamSent || $this->closed || !$this->playStarted){
			return;
		}
		$this->hiddenTeamSent = true;
		$team = new JavaBinaryStream();
		$team->writeString("axiom_npc_hid");
		$team->writeByte(0);
		if($this->protocolVersion >= JavaProtocol::PROTOCOL_26_2){
			$team->writeTextComponentNbt("");
			$team->writeTextComponentNbt("");
			$team->writeTextComponentNbt("");
			$team->writeVarInt(1); // nametagVisibility: never
			$team->writeVarInt(1); // collisionRule: never
			$team->writeBool(false);
			$team->writeByte(0x00);
		}elseif($this->protocolVersion >= JavaProtocol::PROTOCOL_26_1){
			$team->writeTextComponentNbt("");
			$team->writeByte(0x00);
			$team->writeVarInt(1);
			$team->writeVarInt(1);
			$team->writeVarInt(21);
			$team->writeTextComponentNbt("");
			$team->writeTextComponentNbt("");
		}else{
			$team->writeTextComponentNbt("");
			$team->writeByte(0x00);
			$team->writeString("never");
			$team->writeString("never");
			$team->writeVarInt(21);
			$team->writeTextComponentNbt("");
			$team->writeTextComponentNbt("");
		}
		$team->writeVarInt(0);
		$this->sendPlayPacket("set_player_team", $team->getBuffer());
	}

	public function sendEncodedChunk(string $mapChunkPayload) : void{
		if($this->closed || !$this->playStarted){
			return;
		}
		$this->pendingChunkBatch[] = $mapChunkPayload;
		if(count($this->pendingChunkBatch) >= 12){
			$this->flushChunkBatch();
		}
	}

	public function sendImmediateChunk(string $mapChunkPayload) : void{
		if($this->closed || !$this->playStarted){
			return;
		}
		$this->pendingChunkBatch[] = $mapChunkPayload;
		$this->flushChunkBatch();
	}

	public function flushChunkBatch() : void{
		$count = count($this->pendingChunkBatch);
		if($count === 0 || $this->closed || !$this->playStarted){
			$this->pendingChunkBatch = [];
			return;
		}
		$this->sendPlayPacket("chunk_batch_start", "");
		foreach($this->pendingChunkBatch as $payload){
			$this->sendPlayPacket("level_chunk_with_light", $payload);
		}
		$this->pendingChunkBatch = [];
		$fin = new JavaBinaryStream();
		$fin->writeVarInt($count);
		$this->sendPlayPacket("chunk_batch_finished", $fin->getBuffer());
	}

	public function sendUnloadChunk(int $chunkX, int $chunkZ) : void{
		if($this->closed || !$this->playStarted){
			return;
		}
		$out = new JavaBinaryStream();
		$out->writeInt($chunkZ);
		$out->writeInt($chunkX);
		$this->sendPlayPacket("forget_level_chunk", $out->getBuffer());
	}

	public function onChunkBatchAck(float $chunksPerTick) : void{
		// Acknowledged for client pacing telemetry.
	}

	public function tick(float $now) : void{
		if($this->closed){
			return;
		}
		if($this->state === Protocol1214::STATE_HANDSHAKING || $this->state === Protocol1214::STATE_STATUS || $this->state === Protocol1214::STATE_LOGIN){
			$shield = ShieldManager::getInstance();
			$timeout = $shield !== null && $shield->isEnabled() ? (float) $shield->getJavaPolicy()["handshakeTimeout"] : 20.0;
			if(($now - $this->createdAt) > $timeout){
				$if = $shield !== null && $shield->isEnabled() && !$shield->isWhitelisted($this->ip);
				if($if && $this->state !== Protocol1214::STATE_STATUS){
					$shield->recordTransportMitigation("java", "JAVA_HANDSHAKE_TIMEOUT", $this->ip, 1, true);
				}
				$this->disconnect("Handshake timed out");
				return;
			}
		}
		if($this->state === Protocol1214::STATE_CONFIGURATION || $this->state === Protocol1214::STATE_PLAY){
			if($this->state === Protocol1214::STATE_PLAY){
				$this->flushChunkBatch();
			}
			if(($now - $this->lastKeepAliveAck) > 30.0){
				$this->disconnect("Timed out");
				return;
			}
			if(($now - $this->lastKeepAliveSent) >= 10.0){
				$this->pendingKeepAliveId = random_int(1, 0x7fffffff);
				$this->lastKeepAliveSent = $now;
				$stream = new JavaBinaryStream();
				$stream->writeLong($this->pendingKeepAliveId);
				if($this->state === Protocol1214::STATE_CONFIGURATION){
					$this->sendPacket(JavaProtocol::CONFIG_S2C_KEEP_ALIVE, $stream->getBuffer());
				}else{
					$this->sendPlayPacket("keep_alive", $stream->getBuffer());
				}
			}
		}
	}

	public function handlePacket(int $packetId, string $payload) : void{
		if($this->closed){
			return;
		}
		if(NetworkDebugger::isDeepEnabled()){
			$pname = ($this->state === Protocol1214::STATE_PLAY)
				? (JavaProtocol::playC2sName($this->protocolVersion, $packetId) ?? sprintf("0x%02x", $packetId))
				: sprintf("state%d:0x%02x", $this->state, $packetId);
			NetworkDebugger::log("JAVA-RECV", $this->username . " state=" . $this->state . " proto=" . $this->protocolVersion . " pkt=" . $pname . " (" . sprintf("0x%02x", $packetId) . ") len=" . strlen($payload));
			if(NetworkDebugger::isHexEnabled()){
				NetworkDebugger::logHex("HEX-JAVA-C2S", $this->username . " $pname (" . sprintf("0x%02x", $packetId) . ")", $payload);
			}
		}
		try{
			$stream = new JavaBinaryStream($payload);
			match($this->state){
				Protocol1214::STATE_HANDSHAKING => $this->handleHandshaking($packetId, $stream),
				Protocol1214::STATE_STATUS => $this->handleStatus($packetId, $stream),
				Protocol1214::STATE_LOGIN => $this->handleLogin($packetId, $stream),
				Protocol1214::STATE_CONFIGURATION => $this->handleConfiguration($packetId, $stream),
				Protocol1214::STATE_PLAY => $this->handlePlay($packetId, $stream),
				default => $this->disconnect("Invalid connection state")
			};
		}catch(Throwable $e){
			NetworkDebugger::logHex("HEX-JAVA-ERR", $this->username . " error handling state=" . $this->state . " id=" . sprintf("0x%02x", $packetId) . ": " . $e->getMessage(), $payload, true);
			$this->disconnect("Protocol error: " . $e->getMessage());
		}
	}

	public function handleSocketClosed(string $reason) : void{
		if($this->closed){
			return;
		}
		$this->closed = true;
		ShieldManager::getInstance()?->onPlayerDisconnect($this->ip, microtime(true) - $this->createdAt, $this->playStarted);
		if($this->rawUuid !== ""){
			JavaSkinHelper::clearPlayer($this->rawUuid);
		}
		if($this->player !== null){
			$player = $this->player;
			$this->player = null;
			$player->close($player->getLeaveMessage(), $reason);
		}
	}

	public function disconnect(string $reason) : void{
		if($this->closed){
			return;
		}
		$stream = new JavaBinaryStream();
		if($this->state === Protocol1214::STATE_LOGIN){
			$stream->writeString((string) json_encode(["text" => $reason]));
			$this->interface->sendRawJavaPacket($this->sessionId, JavaProtocol::LOGIN_S2C_DISCONNECT, $stream->getBuffer());
		}elseif($this->state === Protocol1214::STATE_CONFIGURATION){
			$stream->writeTextComponentNbt($reason);
			$this->interface->sendRawJavaPacket($this->sessionId, JavaProtocol::CONFIG_S2C_DISCONNECT, $stream->getBuffer());
		}elseif($this->state === Protocol1214::STATE_PLAY){
			$kickId = JavaProtocol::playS2cId($this->protocolVersion, "disconnect");
			if($kickId !== null){
				$stream->writeTextComponentNbt($reason);
				$this->interface->sendRawJavaPacket($this->sessionId, $kickId, $stream->getBuffer());
			}
		}
		$this->closed = true;
		ShieldManager::getInstance()?->onPlayerDisconnect($this->ip, microtime(true) - $this->createdAt, $this->playStarted);
		if($this->rawUuid !== ""){
			JavaSkinHelper::clearPlayer($this->rawUuid);
		}
		$player = $this->player;
		$this->player = null;
		if($player !== null && !$player->isClosed()){
			$player->close($player->getLeaveMessage(), $reason);
		}
		$this->interface->closeSession($this->sessionId, $reason);
	}

	private function handleHandshaking(int $packetId, JavaBinaryStream $stream) : void{
		if($packetId !== Protocol1214::HANDSHAKE_SET_PROTOCOL){
			$this->disconnect("Unexpected handshake packet");
			return;
		}
		$this->protocolVersion = $stream->readVarInt();
		$rawHost = $stream->readString(255);
		$nulPos = strpos($rawHost, "\0");
		$this->handshakeHost = $nulPos !== false ? substr($rawHost, 0, $nulPos) : $rawHost;
		$this->handshakePort = $stream->readUShort();
		$nextState = $stream->readVarInt();

		if($nextState === 1){
			$this->state = Protocol1214::STATE_STATUS;
			return;
		}
		if($nextState === 2 || $nextState === 3){
			$this->state = Protocol1214::STATE_LOGIN;
			if(!JavaProtocol::isSupported($this->protocolVersion)){
				$this->disconnect("Unsupported Java Edition version. Supported: " . JavaProtocol::VERSION_RANGE_LABEL . ".");
			}
			return;
		}
		$this->disconnect("Invalid handshake target state");
	}

	private function handleStatus(int $packetId, JavaBinaryStream $stream) : void{
		if($packetId === Protocol1214::STATUS_C2S_PING_START){
			$server = $this->interface->getServer();
			$respProtocol = JavaProtocol::isSupported($this->protocolVersion)
				? $this->protocolVersion
				: JavaProtocol::LATEST_PROTOCOL;
			$status = [
				"version" => [
					"name" => JavaProtocol::versionName($respProtocol),
					"protocol" => $respProtocol
				],
				"players" => [
					"max" => $server->getMaxPlayers(),
					"online" => count($server->getOnlinePlayers()),
					"sample" => []
				],
				"description" => [
					"text" => $server->getMotd()
				],
				"enforcesSecureChat" => false
			];
			$favicon = JavaServerIcon::getFavicon($server);
			if($favicon !== null){
				$status["favicon"] = $favicon;
			}
			$out = new JavaBinaryStream();
			$out->writeString((string) json_encode($status, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
			$this->sendPacket(Protocol1214::STATUS_S2C_SERVER_INFO, $out->getBuffer());
			return;
		}
		if($packetId === Protocol1214::STATUS_C2S_PING){
			$time = $stream->readLong();
			$out = new JavaBinaryStream();
			$out->writeLong($time);
			$this->sendPacket(Protocol1214::STATUS_S2C_PING, $out->getBuffer());
			$this->closed = true;
			$this->interface->closeSession($this->sessionId, "Status ping complete");
		}
	}

	private function handleLogin(int $packetId, JavaBinaryStream $stream) : void{
		if($packetId === Protocol1214::LOGIN_C2S_START){
			$rawUsername = $stream->readString(16);
			$stream->readUuidBinary();
			if(!Player::isValidRawUserName($rawUsername)){
				$this->disconnect("Invalid username");
				return;
			}
			$this->rawUsername = $rawUsername;
			$this->username = $this->interface->formatJavaUsername($rawUsername);

			$shield = ShieldManager::getInstance();
			if($shield !== null){
				$check = $shield->checkPreLogin($this->ip, $this->rawUsername, "java", "", $this->interface->isOnlineMode());
				if(!$check["allowed"]){
					$this->disconnect($check["reason"]);
					return;
				}
			}

			if($this->interface->isOnlineMode()){
				$this->verifyToken = random_bytes(4);
				$this->awaitingEncryption = true;
				$out = new JavaBinaryStream();
				$out->writeString("");
				$publicDer = $this->interface->getRsaPublicDer();
				$out->writeVarInt(strlen($publicDer));
				$out->writeBytes($publicDer);
				$out->writeVarInt(strlen($this->verifyToken));
				$out->writeBytes($this->verifyToken);
				$out->writeBool(true);
				$this->sendPacket(Protocol1214::LOGIN_S2C_ENCRYPTION_BEGIN, $out->getBuffer());
				return;
			}

			$this->rawUuid = self::offlineUuidBinary($this->rawUsername);
			JavaSkinHelper::fetchMojangSkinForJavaSession(
				$this,
				$this->rawUsername,
				[],
				function(array $props, ?Skin $bedrockSkin) : void{
					if($this->closed){
						return;
					}
					$this->properties = $props;
					$this->bedrockSkin = $bedrockSkin;
					$this->finishLoginSuccess();
				}
			);
			return;
		}

		if($packetId === Protocol1214::LOGIN_C2S_ENCRYPTION_BEGIN && $this->awaitingEncryption){
			$this->awaitingEncryption = false;
			$secretLen = $stream->readVarInt();
			$encryptedSecret = $stream->readBytes($secretLen);
			$tokenLen = $stream->readVarInt();
			$encryptedToken = $stream->readBytes($tokenLen);

			$privatePem = $this->interface->getRsaPrivatePem();
			$sharedSecret = JavaCipher::rsaDecrypt($encryptedSecret, $privatePem);
			$token = JavaCipher::rsaDecrypt($encryptedToken, $privatePem);

			if(strlen($sharedSecret) !== 16 || !hash_equals($this->verifyToken, $token)){
				$this->disconnect("Encryption verification failed");
				return;
			}

			$this->interface->enableEncryption($this->sessionId, $sharedSecret);
			$serverHash = JavaCipher::computeServerIdHash("", $sharedSecret, $this->interface->getRsaPublicDer());
			$task = new JavaAuthVerifyTask(
				$this->sessionId,
				$this->rawUsername,
				$serverHash,
				function(int $sessionId, array $result) : void{
					$this->onAuthVerified($result);
				}
			);
			$this->interface->getServer()->getAsyncPool()->submitTask($task);
			return;
		}

		if($packetId === Protocol1214::LOGIN_C2S_ACKNOWLEDGED && $this->awaitingLoginAck){
			$this->awaitingLoginAck = false;
			$this->state = Protocol1214::STATE_CONFIGURATION;
			$this->beginConfiguration();
		}
	}

	private function onAuthVerified(array $result) : void{
		if($this->closed){
			return;
		}
		if(!($result["ok"] ?? false)){
			$this->disconnect("Authentication failed: " . ($result["error"] ?? "Mojang session invalid"));
			return;
		}
		$hexUuid = preg_replace('/[^0-9a-fA-F]/', '', (string) $result["id"]);
		$bin = is_string($hexUuid) && strlen($hexUuid) === 32 ? hex2bin($hexUuid) : false;
		if($bin === false || strlen($bin) !== 16){
			$this->disconnect("Invalid UUID returned by session server");
			return;
		}
		$this->rawUuid = $bin;
		$this->rawUsername = (string) $result["name"];
		$this->username = $this->interface->formatJavaUsername($this->rawUsername);
		$this->properties = [];
		foreach($result["properties"] ?? [] as $prop){
			if(is_array($prop) && isset($prop["name"], $prop["value"])){
				$this->properties[] = [
					"name" => (string) $prop["name"],
					"value" => (string) $prop["value"],
					"signature" => isset($prop["signature"]) ? (string) $prop["signature"] : null
				];
			}
		}
		JavaSkinHelper::setPlayerProperties($this->rawUuid, $this->properties);
		JavaSkinHelper::fetchMojangSkinForJavaSession(
			$this,
			$this->rawUsername,
			$this->properties,
			function(array $props, ?Skin $bedrockSkin) : void{
				if($this->closed){
					return;
				}
				if(count($props) > 0){
					$this->properties = $props;
					JavaSkinHelper::setPlayerProperties($this->rawUuid, $this->properties);
				}
				$this->bedrockSkin = $bedrockSkin;
				$this->finishLoginSuccess();
			}
		);
	}

	private function finishLoginSuccess() : void{
		$threshold = $this->interface->getCompressionThreshold();
		if($threshold >= 0){
			$compress = new JavaBinaryStream();
			$compress->writeVarInt($threshold);
			$this->sendPacket(Protocol1214::LOGIN_S2C_COMPRESS, $compress->getBuffer());
			$this->interface->enableCompression($this->sessionId, $threshold);
		}

		$success = new JavaBinaryStream();
		$success->writeUuidBinary($this->rawUuid);
		$success->writeString($this->username);
		$success->writeVarInt(count($this->properties));
		foreach($this->properties as $prop){
			$success->writeString($prop["name"]);
			$success->writeString($prop["value"]);
			if($prop["signature"] !== null){
				$success->writeBool(true);
				$success->writeString($prop["signature"]);
			}else{
				$success->writeBool(false);
			}
		}
		if($this->protocolVersion >= JavaProtocol::PROTOCOL_26_2){
			$success->writeUuidBinary(self::entityUuidBinary($this->sessionId));
		}
		$this->awaitingLoginAck = true;
		$this->sendPacket(JavaProtocol::LOGIN_S2C_SUCCESS, $success->getBuffer());
	}

	private function beginConfiguration() : void{
		$this->sendPacket(JavaProtocol::CONFIG_S2C_CUSTOM_PAYLOAD, JavaRegistry::buildBrandCustomPayload($this->protocolVersion));

		$pack = JavaResourcePackManager::resolveForSession($this->interface->getServer(), $this->handshakeHost, $this->handshakePort);
		if($pack !== null){
			$this->awaitingResourcePack = true;
			$this->pendingPackForced = $pack["forced"];
			$rp = new JavaBinaryStream();
			$rp->writeUuidBinary($pack["uuidBin"]);
			$rp->writeString($pack["url"]);
			$rp->writeString($pack["sha1"]);
			$rp->writeBool($pack["forced"]);
			if($pack["prompt"] !== ""){
				$rp->writeBool(true);
				$rp->writeTextComponentNbt($pack["prompt"]);
			}else{
				$rp->writeBool(false);
			}
			$this->sendPacket(JavaProtocol::configS2cId($this->protocolVersion, "add_resource_pack"), $rp->getBuffer());
			return;
		}

		$this->sendKnownPacksPhase();
	}

	private function sendKnownPacksPhase() : void{
		$this->awaitingKnownPacks = true;
		$this->sendPacket(JavaProtocol::configS2cId($this->protocolVersion, "known_packs"), JavaRegistry::buildKnownPacksPayload($this->protocolVersion));
	}

	private function handleConfiguration(int $packetId, JavaBinaryStream $stream) : void{
		if($packetId === JavaProtocol::CONFIG_C2S_SETTINGS){
			$this->clientLocale = $stream->readString(16);
			$this->viewDistance = min(8, max(2, $stream->readByte()));
			return;
		}
		if($packetId === JavaProtocol::CONFIG_C2S_CUSTOM_PAYLOAD){
			try{
				$channel = $stream->readString(255);
				if($channel === "minecraft:brand" || $channel === "brand"){
					$this->clientBrand = $stream->readString(128);
				}
			}catch(\Throwable $e){
			}
			return;
		}
		if($packetId === JavaProtocol::CONFIG_C2S_RESOURCE_PACK && $this->awaitingResourcePack){
			$stream->readUuidBinary();
			$status = $stream->readVarInt();
			// 3 = accepted, 4 = downloaded (client is still applying/reloading)
			if($status === 3 || $status === 4){
				return;
			}
			$this->awaitingResourcePack = false;
			if($status === 1 && $this->pendingPackForced){
				$this->disconnect("You must accept the required server resource pack.");
				return;
			}
			$this->sendKnownPacksPhase();
			return;
		}
		if($packetId === JavaProtocol::CONFIG_C2S_KEEP_ALIVE){
			$id = $stream->readLong();
			if($id === $this->pendingKeepAliveId){
				$this->lastKeepAliveAck = microtime(true);
			}
			return;
		}
		if($packetId === JavaProtocol::CONFIG_C2S_SELECT_KNOWN_PACKS && $this->awaitingKnownPacks){
			$this->awaitingKnownPacks = false;
			$count = $stream->readVarInt();
			$knowsCore = false;
			$expectedVer = JavaProtocol::versionName($this->protocolVersion);
			for($i = 0; $i < $count; $i++){
				$ns = $stream->readString(255);
				$id = $stream->readString(255);
				$ver = $stream->readString(255);
				if($ns === "minecraft" && $id === "core" && $ver === $expectedVer){
					$knowsCore = true;
				}
			}
			$this->sendPacket(JavaProtocol::configS2cId($this->protocolVersion, "feature_flags"), JavaRegistry::buildFeatureFlagsPayload($this->protocolVersion));
			foreach(JavaRegistry::buildRegistryPayloads($this->protocolVersion, $knowsCore) as $registryPayload){
				$this->sendPacket(JavaProtocol::CONFIG_S2C_REGISTRY_DATA, $registryPayload);
			}
			$this->sendPacket(JavaProtocol::configS2cId($this->protocolVersion, "tags"), JavaRegistry::buildTagsPayload($this->protocolVersion));
			$this->awaitingConfigFinish = true;
			$this->sendPacket(JavaProtocol::CONFIG_S2C_FINISH, "");
			return;
		}
		if($packetId === JavaProtocol::CONFIG_C2S_FINISH && $this->awaitingConfigFinish){
			$this->awaitingConfigFinish = false;
			$this->state = Protocol1214::STATE_PLAY;
			$this->enterPlayState();
		}
	}

	private function enterPlayState() : void{
		$player = $this->interface->spawnJavaPlayer($this, $this->username, UUID::fromBinary($this->rawUuid), $this->rawUsername);
		if($player === null){
			$this->disconnect("Failed to initialize player session");
			return;
		}
		$this->player = $player;
		if(count($this->properties) > 0){
			JavaSkinHelper::setPlayerProperties($this->rawUuid, $this->properties);
		}
		if($this->bedrockSkin !== null){
			$player->setSkin($this->bedrockSkin);
		}
		$server = $this->interface->getServer();
		$level = $player->getLevelNonNull();
		$spawn = $player->getSpawn();

		// Send Play Login packet strictly first before any queued Play packets.
		$login = new JavaBinaryStream();
		$login->writeInt($player->getId());
		$login->writeBool($server->isHardcore());
		$login->writeVarInt(3);
		$login->writeString("minecraft:overworld");
		$login->writeString("minecraft:the_nether");
		$login->writeString("minecraft:the_end");
		$login->writeVarInt($server->getMaxPlayers());
		$login->writeVarInt($this->viewDistance);
		$login->writeVarInt($this->viewDistance);
		$login->writeBool(false);
		$login->writeBool(true);
		$login->writeBool(false);
		$this->writeSpawnInfo($login, $level, $player->getGamemode() & 0x03, -1);
		if($this->protocolVersion >= JavaProtocol::PROTOCOL_26_2){
			$login->writeBool($this->interface->isOnlineMode());
		}
		$login->writeBool(false);
		$loginPacketId = JavaProtocol::playS2cId($this->protocolVersion, "login");
		if($loginPacketId !== null){
			$this->interface->sendRawJavaPacket($this->sessionId, $loginPacketId, $login->getBuffer());
		}

		$this->playStarted = true;
		ShieldManager::getInstance()?->markPlayerVerified($this->ip, $this->rawUsername);

		$diff = new JavaBinaryStream();
		$diff->writeByte($level->getDifficulty() & 0x03);
		$diff->writeBool(false);
		$this->sendPlayPacket("change_difficulty", $diff->getBuffer());

		$info = new JavaBinaryStream();
		$info->writeByte(0x1d);
		$info->writeVarInt(1);
		$info->writeUuidBinary($this->rawUuid);
		$info->writeString($this->username);
		$info->writeVarInt(count($this->properties));
		foreach($this->properties as $prop){
			$info->writeString($prop["name"]);
			$info->writeString($prop["value"]);
			if($prop["signature"] !== null){
				$info->writeBool(true);
				$info->writeString($prop["signature"]);
			}else{
				$info->writeBool(false);
			}
		}
		$info->writeVarInt($player->getGamemode() & 0x03);
		$info->writeVarInt(1);
		$info->writeVarInt(0);
		$this->sendPlayPacket("player_info_update", $info->getBuffer());

		$this->sendNoCollideTeamInit();

		$this->sendDefaultSpawnPositionPacket($level, $spawn->getFloorX(), $spawn->getFloorY(), $spawn->getFloorZ());

		$viewPos = new JavaBinaryStream();
		$viewPos->writeVarInt($player->getFloorX() >> 4);
		$viewPos->writeVarInt($player->getFloorZ() >> 4);
		$this->sendPlayPacket("set_chunk_cache_center", $viewPos->getBuffer());

		$loadStart = new JavaBinaryStream();
		$loadStart->writeByte(13);
		$loadStart->writeFloat(0.0);
		$this->sendPlayPacket("game_event", $loadStart->getBuffer());

		$health = new JavaBinaryStream();
		$health->writeFloat((float) $player->getHealth());
		$health->writeVarInt((int) $player->getFood());
		$health->writeFloat((float) $player->getSaturation());
		$this->sendPlayPacket("set_health", $health->getBuffer());

		$selfMeta = new JavaBinaryStream();
		$selfMeta->writeVarInt($player->getId());
		$selfMeta->writeByte(JavaProtocol::playerSkinPartsMetaIndex($this->protocolVersion));
		$selfMeta->writeVarInt(0);
		$selfMeta->writeByte(0x7f);
		$selfMeta->writeByte(0xff);
		$this->sendPlayPacket("set_entity_data", $selfMeta->getBuffer());

		// Flush packets emitted during completeLoginSequence() in strict Play order.
		foreach($this->prePlayQueue as [$queuedId, $queuedPayload]){
			$this->interface->sendRawJavaPacket($this->sessionId, $queuedId, $queuedPayload);
		}
		$this->prePlayQueue = [];

		// Emit fallback initial position sync only when completeLoginSequence() did not already send one.
		if($this->pendingTeleportId === 0){
			$tid = $this->nextTeleportId();
			$this->setPendingTeleport($tid);
			$pos = new JavaBinaryStream();
			$pos->writeVarInt($tid);
			$pos->writeDouble((float) $player->x);
			$pos->writeDouble((float) $player->y);
			$pos->writeDouble((float) $player->z);
			$pos->writeDouble(0.0);
			$pos->writeDouble(0.0);
			$pos->writeDouble(0.0);
			$pos->writeFloat((float) $player->yaw);
			$pos->writeFloat((float) $player->pitch);
			$pos->writeInt(0);
			$this->traceServerPosition($tid, "INIT", (float) $player->x, (float) $player->y, (float) $player->z, (float) $player->yaw, (float) $player->pitch, 0);
			$this->sendPlayPacket("player_position", $pos->getBuffer());
		}

		// Populate loadQueue and immediately deliver the player's center chunk if ready.
		$player->setViewDistance($this->viewDistance);
		$this->interface->sendImmediateSpawnChunk($this, $player, $player->getFloorX() >> 4, $player->getFloorZ() >> 4);
	}

	private function sendDefaultSpawnPositionPacket(Level $level, int $x, int $y, int $z) : void{
		$spawnPkt = new JavaBinaryStream();
		if($this->protocolVersion >= JavaProtocol::PROTOCOL_26_1){
			$spawnPkt->writeString($this->dimensionNameForLevel($level));
			$spawnPkt->writePosition($x, $y, $z);
			$spawnPkt->writeFloat(0.0);
			$spawnPkt->writeFloat(0.0);
		}else{
			$spawnPkt->writePosition($x, $y, $z);
			$spawnPkt->writeFloat(0.0);
		}
		$this->sendPlayPacket("set_default_spawn_position", $spawnPkt->getBuffer());
	}

	private function sendNoCollideTeamInit() : void{
		$team = new JavaBinaryStream();
		$team->writeString("axiom_nocollide");
		$team->writeByte(0);
		if($this->protocolVersion >= JavaProtocol::PROTOCOL_26_2){
			$team->writeTextComponentNbt("");
			$team->writeTextComponentNbt("");
			$team->writeTextComponentNbt("");
			$team->writeVarInt(0);
			$team->writeVarInt(1);
			$team->writeBool(false);
			$team->writeByte(0x01);
		}elseif($this->protocolVersion >= JavaProtocol::PROTOCOL_26_1){
			$team->writeTextComponentNbt("");
			$team->writeByte(0x01);
			$team->writeVarInt(0);
			$team->writeVarInt(1);
			$team->writeVarInt(21);
			$team->writeTextComponentNbt("");
			$team->writeTextComponentNbt("");
		}else{
			$team->writeTextComponentNbt("");
			$team->writeByte(0x01);
			$team->writeString("always");
			$team->writeString("never");
			$team->writeVarInt(21);
			$team->writeTextComponentNbt("");
			$team->writeTextComponentNbt("");
		}
		$team->writeVarInt(1);
		$team->writeString($this->username);
		$this->sendPlayPacket("set_player_team", $team->getBuffer());
	}

	public function beginRespawnSequence(Player $player, Position $spawnPos, int $copyMetadata = 0x00) : void{
		if($this->closed || !$this->playStarted){
			return;
		}
		$targetLevel = $spawnPos->getLevel() ?? $player->getLevelNonNull();
		$this->sendRespawnPacket($player, $targetLevel, $copyMetadata);

		$this->sendDefaultSpawnPositionPacket($targetLevel, $spawnPos->getFloorX(), $spawnPos->getFloorY(), $spawnPos->getFloorZ());

		$viewPos = new JavaBinaryStream();
		$viewPos->writeVarInt($spawnPos->getFloorX() >> 4);
		$viewPos->writeVarInt($spawnPos->getFloorZ() >> 4);
		$this->sendPlayPacket("set_chunk_cache_center", $viewPos->getBuffer());

		$loadStart = new JavaBinaryStream();
		$loadStart->writeByte(13);
		$loadStart->writeFloat(0.0);
		$this->sendPlayPacket("game_event", $loadStart->getBuffer());

		$this->pendingTeleportId = 0;
		$this->moveTraceCount = 0;
		$this->lastTraceY = (float) $spawnPos->y;
		$this->interface->sendImmediateSpawnChunk($this, $player, $spawnPos->getFloorX() >> 4, $spawnPos->getFloorZ() >> 4);
	}

	public function sendRespawnPacket(Player $player, Level $level, int $copyMetadata = 0x00) : void{
		if($this->closed || !$this->playStarted){
			return;
		}
		$out = new JavaBinaryStream();
		$this->writeSpawnInfo($out, $level, $player->getGamemode() & 0x03, -1);
		$out->writeByte($copyMetadata & 0xff);
		$this->sendPlayPacket("respawn", $out->getBuffer());
	}

	public function dimensionNameForLevel(Level $level) : string{
		$server = $this->interface->getServer();
		$levelName = $level->getFolderName();
		$lowerName = strtolower($levelName);
		if($levelName === $server->netherName || $lowerName === "nether"){
			return "minecraft:the_nether";
		}
		if($lowerName === "ender" || $lowerName === "the_end"){
			return "minecraft:the_end";
		}
		return "minecraft:overworld";
	}

	private function writeSpawnInfo(JavaBinaryStream $out, Level $level, int $gamemode, int $previousGamemode) : void{
		$server = $this->interface->getServer();
		$levelName = $level->getFolderName();
		$lowerName = strtolower($levelName);
		if($levelName === $server->netherName || $lowerName === "nether"){
			$dimTypeId = 3;
			$dimName = "minecraft:the_nether";
		}elseif($lowerName === "ender" || $lowerName === "the_end"){
			$dimTypeId = 2;
			$dimName = "minecraft:the_end";
		}else{
			$dimTypeId = 0;
			$dimName = "minecraft:overworld";
		}

		$out->writeVarInt($dimTypeId);
		$out->writeString($dimName);
		$out->writeLong(0);
		if($this->protocolVersion >= JavaProtocol::PROTOCOL_26_3){
			$out->writeVarInt($gamemode & 0x03);
			$out->writeOptionalVarInt($previousGamemode >= 0 ? ($previousGamemode & 0x03) : null);
		}else{
			$out->writeByte($gamemode & 0x03);
			$out->writeByte($previousGamemode >= 0 ? ($previousGamemode & 0x03) : 255);
		}
		$out->writeBool(false);
		$out->writeBool(false);
		$out->writeBool(false);
		$out->writeVarInt(0);
		$out->writeVarInt(63);
	}

	private function handlePlay(int $packetId, JavaBinaryStream $stream) : void{
		$name = JavaProtocol::playC2sName($this->protocolVersion, $packetId);
		if($name === "keep_alive"){
			$id = $stream->readLong();
			if($id === $this->pendingKeepAliveId){
				$this->lastKeepAliveAck = microtime(true);
			}
			return;
		}
		if($name === "accept_teleportation"){
			$tid = $stream->readVarInt();
			if($this->pendingTeleportId !== 0 && $tid === $this->pendingTeleportId){
				$this->pendingTeleportId = 0;
			}
			return;
		}
		if($this->pendingTeleportId !== 0 && in_array($name, [
			"move_player_pos",
			"move_player_pos_rot",
			"move_player_rot",
			"move_player_status_only"
		], true)){
			if((microtime(true) - $this->pendingTeleportAt) < 1.0){
				return;
			}
			$this->pendingTeleportId = 0;
		}
		if($name === "client_information"){
			$stream->readString(16);
			$this->viewDistance = min(8, max(2, $stream->readByte()));
			if($this->player !== null){
				$this->player->setViewDistance($this->viewDistance);
			}
			return;
		}
		if($this->player !== null && !$this->player->isClosed()){
			InboundTranslator::handle($this, $this->player, $packetId, $stream);
		}
	}

	public function transferClient(string $host, int $port) : bool{
		if($this->closed){
			return false;
		}
		$out = new JavaBinaryStream();
		$out->writeString($host);
		$out->writeVarInt($port);
		if($this->state === Protocol1214::STATE_CONFIGURATION){
			$this->sendPacket(JavaProtocol::configS2cId($this->protocolVersion, "transfer"), $out->getBuffer());
			return true;
		}
		if($this->state === Protocol1214::STATE_PLAY){
			$this->sendPlayPacket("transfer", $out->getBuffer());
			return true;
		}
		return false;
	}

	public function sendPlayPacket(string $name, string $payload) : void{
		$packetId = JavaProtocol::playS2cId($this->protocolVersion, $name);
		if($packetId !== null){
			if(NetworkDebugger::isDeepEnabled()){
				NetworkDebugger::log("JAVA-SEND", $this->username . " proto=" . $this->protocolVersion . " pkt=$name (" . sprintf("0x%02x", $packetId) . ") len=" . strlen($payload));
				if(NetworkDebugger::isHexEnabled()){
					NetworkDebugger::logHex("HEX-JAVA-S2C", $this->username . " $name (" . sprintf("0x%02x", $packetId) . ")", $payload);
				}
			}
			$this->sendPacket($packetId, $payload);
		}
	}

	public function sendPacket(int $packetId, string $payload) : void{
		if($this->closed){
			return;
		}
		if($this->state === Protocol1214::STATE_PLAY && !$this->playStarted){
			$this->prePlayQueue[] = [$packetId, $payload];
			return;
		}
		$this->interface->sendRawJavaPacket($this->sessionId, $packetId, $payload);
	}

	public static function offlineUuidBinary(string $username) : string{
		$hash = hash("md5", "OfflinePlayer:" . $username, true);
		$hash[6] = chr((ord($hash[6]) & 0x0f) | 0x30);
		$hash[8] = chr((ord($hash[8]) & 0x3f) | 0x80);
		return $hash;
	}

	public static function entityUuidBinary(int $entityId) : string{
		$hash = hash("md5", "AxiomEntity:" . pack("J", $entityId), true);
		$hash[6] = chr((ord($hash[6]) & 0x0f) | 0x30);
		$hash[8] = chr((ord($hash[8]) & 0x3f) | 0x80);
		return $hash;
	}
}
