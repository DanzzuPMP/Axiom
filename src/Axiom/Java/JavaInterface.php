<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java;

use Axiom\Java\Network\JavaCipher;
use Axiom\Java\Network\JavaFrameCodec;
use Axiom\Java\Network\JavaSocketThread;
use Axiom\Java\Protocol\JavaProtocol;
use Axiom\Java\Session\JavaSession;
use Axiom\Java\Translator\OutboundTranslator;
use Axiom\Java\World\JavaChunkEncoder;
use Axiom\Java\World\JavaChunkTask;
use Axiom\Security\ShieldManager;
use pocketmine\event\player\PlayerCreationEvent;
use pocketmine\level\Position;
use pocketmine\network\AdvancedSourceInterface;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\Network;
use pocketmine\network\SourceInterface;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\snooze\SleeperNotifier;
use pocketmine\utils\UUID;
use pmmp\thread\Thread as NativeThread;
use Throwable;
use function array_shift;
use function count;
use function fclose;
use function feof;
use function fread;
use function fwrite;
use function is_resource;
use function max;
use function microtime;
use function ord;
use function spl_object_hash;
use function stream_select;
use function stream_set_blocking;
use function strlen;
use function strtolower;
use function substr;
use function trim;
use function unpack;

final class JavaInterface implements AdvancedSourceInterface{

	private static ?self $instance = null;
	private ?Network $network = null;

	private Server $server;
	private int $port;
	private string $bindIp;
	private bool $onlineMode;
	private int $compressionThreshold;
	private string $usernamePrefix = ".";
	private bool $sharedPortEnabled = false;
	private bool $dedicatedRunning = false;
	private bool $dedicatedStartFailed = false;

	private SleeperNotifier $sleeper;
	private ?JavaSocketThread $socketThread = null;

	private string $rsaPrivatePem = "";
	private string $rsaPublicDer = "";

	/** @var array<int, JavaSession> */
	private array $sessions = [];

	/** @var array<string, JavaSession> */
	private array $playerToSession = [];

	/** @var array<int, array{sock: mixed, ip: string, port: int, rx: string, tx: string, compress: int, cipher: ?JavaCipher, seenBytes: bool, closingAfterFlush: bool, closeReason: string, acceptedAt: float, pktWindowStart: int, pktCount: int}> */
	private array $sharedClients = [];

	/** @var array<string, float> */
	private array $sharedBlockedIps = [];
	/** @var array<string, array{float, int}> */
	private array $sharedConnWindows = [];

	private int $nextSharedSessionId = -1;
	private string $serverName = "Axiom";

	/** @var array<string, string> cacheKey ("levelId:cx:cz:bucket") => encoded MapChunk payload */
	private array $javaChunkCache = [];
	private const MAX_JAVA_CHUNK_CACHE = 1536;

	public function __construct(Server $server){
		self::$instance = $this;
		$this->server = $server;
		$ip = $server->getIp();
		$this->bindIp = ($ip === "" || $ip === "0.0.0.0") ? "0.0.0.0" : $ip;

		$cfgPort = trim($server->getConfigString("java-port", ""));
		if($cfgPort !== ""){
			$this->port = (int) $cfgPort;
		}else{
			$propPort = $server->getProperty("java-port", null);
			$this->port = $propPort !== null ? (int) $propPort : 25565;
		}

		$this->onlineMode = $server->getConfigBool("java-online-mode", (bool) $server->getProperty("java-online-mode", false));
		$this->compressionThreshold = $server->getConfigInt("java-compression-threshold", (int) $server->getProperty("java-compression-threshold", 256));
		$this->usernamePrefix = $server->getJavaUsernamePrefix();

		$cfgTransport = trim($server->getConfigString("transport", ""));
		$transport = strtolower($cfgTransport !== "" ? $cfgTransport : (string) $server->getProperty("transport", "both"));
		$this->sharedPortEnabled = $transport !== "raknet";

		$this->sleeper = new SleeperNotifier();
		if($this->port > 0 && (!$this->sharedPortEnabled || $this->port !== $server->getPort())){
			$this->socketThread = new JavaSocketThread(
				$this->bindIp,
				$this->port,
				$this->server->getLogger(),
				$this->sleeper
			);
		}
	}

	public static function isSharedPortActive() : bool{
		return self::$instance !== null && self::$instance->sharedPortEnabled;
	}

	public static function acceptSharedTcpStream(mixed $stream, string $ip, int $port, string $initialBytes) : void{
		if(self::$instance === null){
			if(is_resource($stream)){
				@fclose($stream);
			}
			return;
		}
		self::$instance->adoptSharedStream($stream, $ip, $port, $initialBytes);
	}

	public static function requestJavaChunkForPlayer(Player $player, int $chunkX, int $chunkZ) : void{
		if(self::$instance === null){
			return;
		}
		self::$instance->requestJavaChunk($player, $chunkX, $chunkZ);
	}

	public static function unloadJavaChunkForPlayer(Player $player, int $chunkX, int $chunkZ) : void{
		if(self::$instance === null){
			return;
		}
		$session = self::$instance->playerToSession[spl_object_hash($player)] ?? null;
		if($session !== null){
			$session->sendUnloadChunk($chunkX, $chunkZ);
		}
	}

	public static function prepareJavaRespawn(Player $player, Position $spawnPos) : void{
		if(self::$instance === null){
			return;
		}
		$session = self::$instance->playerToSession[spl_object_hash($player)] ?? null;
		if($session !== null && !$session->isClosed()){
			$session->beginRespawnSequence($player, $spawnPos, 0x00);
		}
	}

	public static function prepareJavaChunkFocus(Player $player, Position $pos) : void{
		if(self::$instance === null){
			return;
		}
		$session = self::$instance->playerToSession[spl_object_hash($player)] ?? null;
		if($session === null || $session->isClosed()){
			return;
		}
		$cx = $pos->getFloorX() >> 4;
		$cz = $pos->getFloorZ() >> 4;
		$viewPos = new \Axiom\Java\Network\JavaBinaryStream();
		$viewPos->writeVarInt($cx);
		$viewPos->writeVarInt($cz);
		$session->sendPlayPacket("set_chunk_cache_center", $viewPos->getBuffer());
		self::$instance->sendImmediateSpawnChunk($session, $player, $cx, $cz);
	}

	public static function invalidateJavaChunk(int $levelId, int $chunkX, int $chunkZ) : void{
		if(self::$instance === null){
			return;
		}
		foreach([0, 1, 2] as $bucket){
			unset(self::$instance->javaChunkCache[$levelId . ":" . $chunkX . ":" . $chunkZ . ":" . $bucket]);
		}
	}

	private static function chunkProtocolBucket(int $protocolVersion) : int{
		if($protocolVersion >= JavaProtocol::PROTOCOL_26_3){
			return 2;
		}
		if($protocolVersion >= JavaProtocol::PROTOCOL_26_1){
			return 1;
		}
		return 0;
	}

	public static function enableTcpNoDelay(mixed $stream) : void{
		if(is_resource($stream) && function_exists("socket_import_stream") && defined("SOL_TCP") && defined("TCP_NODELAY")){
			$sock = @socket_import_stream($stream);
			if($sock !== false){
				@socket_set_option($sock, SOL_TCP, TCP_NODELAY, 1);
			}
		}
	}

	public function adoptSharedStream(mixed $stream, string $ip, int $port, string $initialBytes) : void{
		if(!is_resource($stream)){
			return;
		}
		$now = microtime(true);
		$shield = ShieldManager::getInstance();
		if($shield !== null && $shield->isEnabled()){
			if($shield->isIpBlocked($ip) || (isset($this->sharedBlockedIps[$ip]) && $this->sharedBlockedIps[$ip] > $now)){
				@fclose($stream);
				return;
			}
			$policy = $shield->getJavaPolicy();
			if(!$shield->isWhitelisted($ip)){
				$sameIp = 0;
				foreach($this->sharedClients as $sc){
					if($sc["ip"] === $ip){
						++$sameIp;
					}
				}
				if($sameIp >= (int) $policy["maxConnsPerIp"]){
					$shield->recordTransportMitigation("java", "JAVA_SHARED_CONN_CAP", $ip, 1, true);
					@fclose($stream);
					return;
				}
				$cw = $this->sharedConnWindows[$ip] ?? [$now, 0];
				if(($now - $cw[0]) > 10.0){
					$cw = [$now, 0];
				}
				++$cw[1];
				$this->sharedConnWindows[$ip] = $cw;
				if($cw[1] > (int) $policy["maxConnsPer10s"]){
					$shield->recordTransportMitigation("java", "JAVA_SHARED_CONN_FLOOD", $ip, 1, true);
					@fclose($stream);
					return;
				}
			}
		}

		@stream_set_blocking($stream, false);
		self::enableTcpNoDelay($stream);
		$sessionId = $this->nextSharedSessionId--;
		$this->sharedClients[$sessionId] = [
			"sock" => $stream,
			"ip" => $ip,
			"port" => $port,
			"rx" => "",
			"tx" => "",
			"compress" => -1,
			"cipher" => null,
			"seenBytes" => false,
			"closingAfterFlush" => false,
			"closeReason" => "",
			"acceptedAt" => $now,
			"pktWindowStart" => (int) $now,
			"pktCount" => 0
		];
		$this->sessions[$sessionId] = new JavaSession($sessionId, $ip, $port, $this);

		if($initialBytes !== ""){
			$this->consumeSharedBytes($sessionId, $initialBytes);
			$this->flushSharedTx($sessionId);
		}
	}

	public function requestJavaChunk(Player $player, int $chunkX, int $chunkZ) : void{
		$session = $this->playerToSession[spl_object_hash($player)] ?? null;
		if($session === null || $session->isClosed()){
			return;
		}
		$level = $player->getLevel();
		if($level === null){
			return;
		}
		$proto = $session->getProtocolVersion();
		$bucket = self::chunkProtocolBucket($proto);
		$cacheKey = $level->getId() . ":" . $chunkX . ":" . $chunkZ . ":" . $bucket;
		if(isset($this->javaChunkCache[$cacheKey])){
			if($player->onJavaChunkEncoded($chunkX, $chunkZ)){
				$session->sendEncodedChunk($this->javaChunkCache[$cacheKey]);
			}
			return;
		}

		$chunk = $level->getChunk($chunkX, $chunkZ, false);
		if($chunk === null){
			return;
		}
		$snapshot = JavaChunkEncoder::snapshotChunk($chunk, $level);
		$levelId = $level->getId();
		$task = new JavaChunkTask(
			$snapshot,
			function(int $cx, int $cz, string $payload) use ($player, $session, $cacheKey, $levelId) : void{
				if($this->server->getMemoryManager()->canUseChunkCache()){
					if(count($this->javaChunkCache) >= self::MAX_JAVA_CHUNK_CACHE){
						array_shift($this->javaChunkCache);
					}
					$this->javaChunkCache[$cacheKey] = $payload;
				}
				if(!$player->isConnected() || $player->isClosed() || $session->isClosed()){
					return;
				}
				$currentLevel = $player->getLevel();
				if($currentLevel === null || $currentLevel->getId() !== $levelId){
					return;
				}
				if($player->onJavaChunkEncoded($cx, $cz)){
					$session->sendEncodedChunk($payload);
				}
			},
			$proto
		);
		$this->server->getAsyncPool()->submitTask($task);
	}

	public function sendImmediateSpawnChunk(JavaSession $session, Player $player, int $chunkX, int $chunkZ) : bool{
		$level = $player->getLevel();
		if($level === null || !$player->isConnected() || $player->isClosed() || $session->isClosed()){
			return false;
		}
		$proto = $session->getProtocolVersion();
		$bucket = self::chunkProtocolBucket($proto);
		$sentCenter = false;

		// Pre-warm and flush the immediate 3x3 chunk arena together in one smooth Java chunk batch
		for($dx = -1; $dx <= 1; ++$dx){
			for($dz = -1; $dz <= 1; ++$dz){
				$tx = $chunkX + $dx;
				$tz = $chunkZ + $dz;
				$cacheKey = $level->getId() . ":" . $tx . ":" . $tz . ":" . $bucket;
				$payload = $this->javaChunkCache[$cacheKey] ?? null;
				if($payload === null){
					if(!$level->populateChunk($tx, $tz)){
						continue;
					}
					$chunk = $level->getChunk($tx, $tz, false);
					if($chunk === null){
						continue;
					}
					$payload = JavaChunkEncoder::encodeMapChunkPayload(JavaChunkEncoder::snapshotChunk($chunk, $level), $proto);
					if($this->server->getMemoryManager()->canUseChunkCache()){
						if(count($this->javaChunkCache) >= self::MAX_JAVA_CHUNK_CACHE){
							array_shift($this->javaChunkCache);
						}
						$this->javaChunkCache[$cacheKey] = $payload;
					}
				}
				$player->markJavaSpawnChunkSent($tx, $tz);
				$session->sendEncodedChunk($payload);
				if($dx === 0 && $dz === 0){
					$sentCenter = true;
				}
			}
		}
		$session->flushChunkBatch();
		return $sentCenter;
	}

	public function getServer() : Server{
		return $this->server;
	}

	public function isOnlineMode() : bool{
		return $this->onlineMode;
	}

	public function getCompressionThreshold() : int{
		return $this->compressionThreshold;
	}

	public function getUsernamePrefix() : string{
		return $this->usernamePrefix;
	}

	public function formatJavaUsername(string $rawUsername) : string{
		if($this->usernamePrefix === ""){
			return $rawUsername;
		}
		$maxRawLen = max(1, 16 - strlen($this->usernamePrefix));
		return $this->usernamePrefix . substr($rawUsername, 0, $maxRawLen);
	}

	public function getRsaPrivatePem() : string{
		return $this->rsaPrivatePem;
	}

	public function getRsaPublicDer() : string{
		return $this->rsaPublicDer;
	}

	public function start() : void{
		if($this->onlineMode){
			$keys = JavaCipher::generateRsaKeyPair();
			$this->rsaPrivatePem = $keys["privatePem"];
			$this->rsaPublicDer = $keys["publicDer"];
		}

		$modeLabel = $this->onlineMode ? "online" : "offline";
		if($this->socketThread !== null){
			$this->server->getTickSleeper()->addNotifier($this->sleeper, function() : void{
				$this->drainSocketEvents();
			});
			$this->socketThread->start(NativeThread::INHERIT_CONSTANTS);
			$this->dedicatedRunning = true;
			$this->server->getLogger()->info("[Java] Listening on TCP {$this->bindIp}:{$this->port} (Java Edition " . JavaProtocol::VERSION_RANGE_LABEL . ", $modeLabel)");
			$shield = ShieldManager::getInstance();
			if($shield !== null){
				$this->applyShieldPolicy($shield);
			}
		}
		if($this->sharedPortEnabled){
			$sharedPort = $this->server->getPort();
			$this->server->getLogger()->info("[Java] Also accepting Java Edition " . JavaProtocol::VERSION_RANGE_LABEL . " connections on shared server port TCP {$this->bindIp}:{$sharedPort} ($modeLabel)");
		}
	}

	public function process() : void{
		$this->drainSocketEvents();
		$this->tickSharedStreams();

		$now = microtime(true);
		foreach($this->sessions as $session){
			$session->tick($now);
		}

		if($this->socketThread !== null && $this->dedicatedRunning && !$this->socketThread->isRunning() && !$this->socketThread->isShutdownRequested()){
			$this->dedicatedRunning = false;
			$err = $this->socketThread->getStartupError();
			if(!$this->dedicatedStartFailed){
				$this->dedicatedStartFailed = true;
				if($this->sharedPortEnabled){
					$reason = $err !== "" ? $err : "thread stopped";
					$this->server->getLogger()->warning("[Java] Dedicated port {$this->port} listener inactive ($reason); Java connections continue on shared server port {$this->server->getPort()}.");
				}elseif($err !== ""){
					throw new \Exception($err);
				}else{
					throw new \Exception("Java socket thread crashed unexpectedly");
				}
			}
		}
	}

	private function tickSharedStreams() : void{
		if($this->sharedClients === []){
			return;
		}
		$read = [];
		$write = [];
		$except = null;
		$sockToId = [];

		foreach($this->sharedClients as $id => $client){
			$sock = $client["sock"];
			if(!is_resource($sock)){
				$this->dropSharedClient($id, "Socket closed");
				continue;
			}
			$sockToId[(int) $sock] = $id;
			if(!$client["closingAfterFlush"]){
				$read[] = $sock;
			}
			if($client["tx"] !== ""){
				$write[] = $sock;
			}
		}

		if($read === [] && $write === []){
			return;
		}

		$ready = @stream_select($read, $write, $except, 0, 0);
		if($ready === false || $ready === 0){
			return;
		}

		foreach($read as $sock){
			$id = $sockToId[(int) $sock] ?? null;
			if($id === null || !isset($this->sharedClients[$id])){
				continue;
			}
			$chunk = @fread($sock, 65536);
			if($chunk === "" || $chunk === false){
				if(@feof($sock)){
					$this->dropSharedClient($id, "Connection reset by peer");
				}
				continue;
			}
			$this->consumeSharedBytes($id, $chunk);
		}

		foreach($write as $sock){
			$id = $sockToId[(int) $sock] ?? null;
			if($id !== null && isset($this->sharedClients[$id])){
				$this->flushSharedTx($id);
			}
		}
	}

	private function consumeSharedBytes(int $sessionId, string $chunk) : void{
		if(!isset($this->sharedClients[$sessionId])){
			return;
		}
		$shield = ShieldManager::getInstance();
		$ip = $this->sharedClients[$sessionId]["ip"];
		$policy = $shield !== null ? $shield->getJavaPolicy() : ["enabled" => false, "maxPacketsPerSec" => 240];
		$droppedForFlood = false;
		JavaFrameCodec::consumeIncoming(
			$this->sharedClients[$sessionId],
			$chunk,
			function(int $packetId, string $payload) use ($sessionId, $shield, $ip, $policy, &$droppedForFlood) : void{
				if($droppedForFlood || !isset($this->sharedClients[$sessionId])){
					return;
				}
				if(($policy["enabled"] ?? false) && $shield !== null && !$shield->isWhitelisted($ip)){
					$sec = (int) microtime(true);
					if($sec !== $this->sharedClients[$sessionId]["pktWindowStart"]){
						$this->sharedClients[$sessionId]["pktWindowStart"] = $sec;
						$this->sharedClients[$sessionId]["pktCount"] = 0;
					}
					if(++$this->sharedClients[$sessionId]["pktCount"] > (int) $policy["maxPacketsPerSec"]){
						$droppedForFlood = true;
						$shield->recordTransportMitigation("java", "JAVA_SHARED_PPS_FLOOD", $ip, 1, true);
						$this->dropSharedClient($sessionId, "Packet rate limit exceeded");
						return;
					}
				}
				if(isset($this->sessions[$sessionId])){
					$this->sessions[$sessionId]->handlePacket($packetId, $payload);
				}
			},
			function() use ($sessionId) : void{
				$this->respondLegacyPing($sessionId);
			},
			function(string $reason) use ($sessionId, $shield, $ip) : void{
				if($shield !== null && $shield->isEnabled() && !$shield->isWhitelisted($ip)){
					$shield->recordTransportMitigation("java", "JAVA_MALFORMED_FRAME", $ip, 1, true);
				}
				$this->dropSharedClient($sessionId, $reason);
			}
		);
	}

	private function flushSharedTx(int $sessionId) : void{
		if(!isset($this->sharedClients[$sessionId])){
			return;
		}
		$sock = $this->sharedClients[$sessionId]["sock"];
		$tx = $this->sharedClients[$sessionId]["tx"];
		if($tx === "" || !is_resource($sock)){
			return;
		}
		$written = @fwrite($sock, $tx);
		if($written === false){
			$this->dropSharedClient($sessionId, "Socket write error");
			return;
		}
		$this->sharedClients[$sessionId]["tx"] = substr($tx, $written);
		if($this->sharedClients[$sessionId]["tx"] === "" && $this->sharedClients[$sessionId]["closingAfterFlush"]){
			$reason = $this->sharedClients[$sessionId]["closeReason"];
			$this->dropSharedClient($sessionId, $reason);
		}
	}

	private function dropSharedClient(int $sessionId, string $reason) : void{
		if(isset($this->sharedClients[$sessionId])){
			if(is_resource($this->sharedClients[$sessionId]["sock"])){
				@fclose($this->sharedClients[$sessionId]["sock"]);
			}
			unset($this->sharedClients[$sessionId]);
		}
		$this->handleSessionClosed($sessionId, $reason);
	}

	private function drainSocketEvents() : void{
		if($this->socketThread === null){
			return;
		}
		while(($msg = $this->socketThread->popToMain()) !== null){
			$op = ord($msg[0]);
			$sessionId = unpack("N", substr($msg, 1, 4))[1];

			if($op === JavaSocketThread::IPC_TO_MAIN_OPEN){
				$port = unpack("n", substr($msg, 5, 2))[1];
				$ip = substr($msg, 7);
				$this->sessions[$sessionId] = new JavaSession($sessionId, $ip, $port, $this);
			}elseif($op === JavaSocketThread::IPC_TO_MAIN_PACKET){
				if(!isset($this->sessions[$sessionId])){
					continue;
				}
				$packetId = unpack("N", substr($msg, 5, 4))[1];
				$payload = substr($msg, 9);
				$this->sessions[$sessionId]->handlePacket($packetId, $payload);
			}elseif($op === JavaSocketThread::IPC_TO_MAIN_LEGACY_PING){
				$this->respondLegacyPing($sessionId);
			}elseif($op === JavaSocketThread::IPC_TO_MAIN_CLOSE){
				$reason = substr($msg, 5);
				$this->handleSessionClosed($sessionId, $reason);
			}elseif($op === JavaSocketThread::IPC_TO_MAIN_SHIELD){
				$parts = \explode("|", substr($msg, 5), 3);
				if(\count($parts) === 3){
					ShieldManager::getInstance()?->recordTransportMitigation(
						"java",
						$parts[0],
						$parts[1],
						$sessionId,
						$parts[2] === "1"
					);
				}
			}
		}
	}

	public function applyShieldPolicy(ShieldManager $shield) : void{
		$p = $shield->getJavaPolicy();
		$this->socketThread?->pushShieldConfig(
			(bool) $p["enabled"],
			(int) $p["maxConnsPerIp"],
			(int) $p["maxConnsPer10s"],
			(float) $p["handshakeTimeout"],
			(int) $p["maxPacketsPerSec"]
		);
	}

	public function blockAddress(string $address, int $timeout = 300) : void{
		$ttl = $timeout < 0 ? 86400 * 365 : $timeout;
		$this->sharedBlockedIps[$address] = microtime(true) + $ttl;
		foreach($this->sharedClients as $id => $client){
			if($client["ip"] === $address){
				$this->dropSharedClient($id, "Blocked by Axiom Shield");
			}
		}
		$this->socketThread?->pushBlockIp($address, $ttl);
	}

	public function unblockAddress(string $address) : void{
		unset($this->sharedBlockedIps[$address]);
		$this->socketThread?->pushUnblockIp($address);
	}

	public function setNetwork(Network $network) : void{
		$this->network = $network;
	}

	public function sendRawPacket(string $address, int $port, string $payload) : void{}

	private function handleSessionClosed(int $sessionId, string $reason) : void{
		if(isset($this->sessions[$sessionId])){
			$session = $this->sessions[$sessionId];
			unset($this->sessions[$sessionId]);
			$player = $session->getPlayer();
			if($player !== null){
				unset($this->playerToSession[spl_object_hash($player)]);
			}
			$session->handleSocketClosed($reason);
		}
	}

	private function respondLegacyPing(int $sessionId) : void{
		$raw = JavaFrameCodec::encodeLegacyPingKick(
			$this->server->getMotd(),
			count($this->server->getOnlinePlayers()),
			$this->server->getMaxPlayers(),
			JavaProtocol::LATEST_PROTOCOL,
			JavaProtocol::versionName(JavaProtocol::LATEST_PROTOCOL)
		);
		if($sessionId < 0){
			if(isset($this->sharedClients[$sessionId])){
				$this->sharedClients[$sessionId]["tx"] .= $raw;
				$this->sharedClients[$sessionId]["closingAfterFlush"] = true;
				$this->sharedClients[$sessionId]["closeReason"] = "Legacy ping";
				$this->flushSharedTx($sessionId);
			}
			return;
		}
		if($this->socketThread !== null){
			$this->socketThread->pushRawAndClose($sessionId, $raw, "Legacy ping");
		}
	}

	public function spawnJavaPlayer(JavaSession $session, string $username, UUID $uuid, string $rawUsername = "") : ?Player{
		$ev = new PlayerCreationEvent($this, Player::class, Player::class, $session->getIp(), $session->getPort());
		$ev->call();
		$class = $ev->getPlayerClass();

		/** @var Player $player */
		$player = new $class($this, $ev->getAddress(), $ev->getPort(), $session->getProtocolVersion());
		$this->playerToSession[spl_object_hash($player)] = $session;
		$this->server->addPlayer($player);

		if(!$player->initializeJavaSession($username, $uuid, $rawUsername) || $player->isClosed()){
			unset($this->playerToSession[spl_object_hash($player)]);
			return null;
		}
		return $player;
	}

	public function sendRawJavaPacket(int $sessionId, int $packetId, string $payload) : void{
		if($sessionId < 0){
			if(!isset($this->sharedClients[$sessionId])){
				return;
			}
			try{
				$this->sharedClients[$sessionId]["tx"] .= JavaFrameCodec::encodeFrame(
					$packetId,
					$payload,
					$this->sharedClients[$sessionId]["compress"],
					$this->sharedClients[$sessionId]["cipher"]
				);
				$this->flushSharedTx($sessionId);
			}catch(Throwable $e){
				$this->dropSharedClient($sessionId, $e->getMessage());
			}
			return;
		}
		if($this->socketThread !== null){
			$this->socketThread->pushSend($sessionId, $packetId, $payload);
		}
	}

	public function enableCompression(int $sessionId, int $threshold) : void{
		if($sessionId < 0){
			if(isset($this->sharedClients[$sessionId])){
				$this->sharedClients[$sessionId]["compress"] = $threshold;
			}
			return;
		}
		if($this->socketThread !== null){
			$this->socketThread->pushCompress($sessionId, $threshold);
		}
	}

	public function enableEncryption(int $sessionId, string $sharedSecret) : void{
		if($sessionId < 0){
			if(isset($this->sharedClients[$sessionId])){
				$this->sharedClients[$sessionId]["cipher"] = new JavaCipher($sharedSecret);
			}
			return;
		}
		if($this->socketThread !== null){
			$this->socketThread->pushEncrypt($sessionId, $sharedSecret);
		}
	}

	public function closeSession(int $sessionId, string $reason) : void{
		if(isset($this->sessions[$sessionId])){
			$player = $this->sessions[$sessionId]->getPlayer();
			if($player !== null){
				unset($this->playerToSession[spl_object_hash($player)]);
			}
			unset($this->sessions[$sessionId]);
		}
		if($sessionId < 0){
			if(isset($this->sharedClients[$sessionId])){
				if($this->sharedClients[$sessionId]["tx"] !== ""){
					$this->sharedClients[$sessionId]["closingAfterFlush"] = true;
					$this->sharedClients[$sessionId]["closeReason"] = $reason;
					$this->flushSharedTx($sessionId);
				}else{
					$this->dropSharedClient($sessionId, $reason);
				}
			}
			return;
		}
		if($this->socketThread !== null){
			$this->socketThread->pushClose($sessionId, $reason);
		}
	}

	public static function getSessionForPlayer(Player $player) : ?JavaSession{
		if(self::$instance === null){
			return null;
		}
		return self::$instance->playerToSession[spl_object_hash($player)] ?? null;
	}

	public function putPacket(Player $player, DataPacket $packet, bool $needACK = false, bool $immediate = true){
		$hash = spl_object_hash($player);
		$session = $this->playerToSession[$hash] ?? null;
		if($session === null){
			return null;
		}
		OutboundTranslator::translate($session, $player, $packet);
		return null;
	}

	public function close(Player $player, string $reason = "unknown reason"){
		$hash = spl_object_hash($player);
		$session = $this->playerToSession[$hash] ?? null;
		if($session !== null){
			unset($this->playerToSession[$hash]);
			if(!$session->isClosed()){
				$session->disconnect($reason);
			}else{
				$this->closeSession($session->getSessionId(), $reason);
			}
		}
	}

	public function setName(string $name){
		$this->serverName = $name;
	}

	public function getName() : string{
		return $this->serverName;
	}

	public function shutdown(){
		if($this->socketThread !== null){
			$this->server->getTickSleeper()->removeNotifier($this->sleeper);
		}
		foreach($this->sessions as $session){
			$session->disconnect("Server closed");
		}
		foreach($this->sharedClients as $id => $client){
			if(is_resource($client["sock"])){
				@fclose($client["sock"]);
			}
			unset($this->sharedClients[$id]);
		}
		if($this->socketThread !== null){
			$this->socketThread->shutdown();
			$this->socketThread->quit();
		}
	}

	public function emergencyShutdown(){
		if($this->socketThread !== null){
			$this->server->getTickSleeper()->removeNotifier($this->sleeper);
			$this->socketThread->shutdown();
			$this->socketThread->quit();
		}
		foreach($this->sharedClients as $id => $client){
			if(is_resource($client["sock"])){
				@fclose($client["sock"]);
			}
			unset($this->sharedClients[$id]);
		}
	}
}
