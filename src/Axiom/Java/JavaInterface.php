<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java;

use Axiom\Java\Network\JavaCipher;
use Axiom\Java\Network\JavaSocketThread;
use Axiom\Java\Protocol\Protocol1214;
use Axiom\Java\Session\JavaSession;
use Axiom\Java\Translator\OutboundTranslator;
use Axiom\Java\World\JavaChunkEncoder;
use Axiom\Java\World\JavaChunkTask;
use Exception;
use pocketmine\event\player\PlayerCreationEvent;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\SourceInterface;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\snooze\SleeperNotifier;
use pocketmine\utils\UUID;
use pmmp\thread\Thread as NativeThread;
use function microtime;
use function ord;
use function spl_object_hash;
use function strlen;
use function substr;
use function unpack;

final class JavaInterface implements SourceInterface{

	private static ?self $instance = null;

	private Server $server;
	private int $port;
	private string $bindIp;
	private bool $onlineMode;
	private int $compressionThreshold;

	private SleeperNotifier $sleeper;
	private JavaSocketThread $socketThread;

	private string $rsaPrivatePem = "";
	private string $rsaPublicDer = "";

	/** @var array<int, JavaSession> */
	private array $sessions = [];

	/** @var array<string, JavaSession> */
	private array $playerToSession = [];

	private string $serverName = "Axiom";

	public function __construct(Server $server){
		self::$instance = $this;
		$this->server = $server;
		$ip = $server->getIp();
		$this->bindIp = ($ip === "" || $ip === "0.0.0.0") ? "0.0.0.0" : $ip;
		$this->port = (int) $server->getProperty("java-port", 25565);
		$this->onlineMode = (bool) $server->getProperty("java-online-mode", false);
		$this->compressionThreshold = (int) $server->getProperty("java-compression-threshold", 256);

		$this->sleeper = new SleeperNotifier();
		$this->socketThread = new JavaSocketThread(
			$this->bindIp,
			$this->port,
			$this->server->getLogger(),
			$this->sleeper
		);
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

	public function requestJavaChunk(Player $player, int $chunkX, int $chunkZ) : void{
		$session = $this->playerToSession[spl_object_hash($player)] ?? null;
		if($session === null || $session->isClosed()){
			return;
		}
		$level = $player->getLevel();
		if($level === null){
			return;
		}
		$chunk = $level->getChunk($chunkX, $chunkZ, false);
		if($chunk === null){
			return;
		}
		$snapshot = JavaChunkEncoder::snapshotChunk($chunk);
		$task = new JavaChunkTask(
			$snapshot,
			function(int $cx, int $cz, string $payload) use ($player, $session) : void{
				if(!$player->isConnected() || $player->isClosed() || $session->isClosed()){
					return;
				}
				if($player->onJavaChunkEncoded($cx, $cz)){
					$session->sendEncodedChunk($payload);
				}
			}
		);
		$this->server->getAsyncPool()->submitTask($task);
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

		$this->server->getTickSleeper()->addNotifier($this->sleeper, function() : void{
			$this->drainSocketEvents();
		});

		$this->socketThread->start(NativeThread::INHERIT_CONSTANTS);
		$modeLabel = $this->onlineMode ? "online" : "offline";
		$this->server->getLogger()->info("[Java] Listening on TCP {$this->bindIp}:{$this->port} (Java Edition " . Protocol1214::MINECRAFT_VERSION . ", $modeLabel)");
	}

	public function process() : void{
		$this->drainSocketEvents();

		$now = microtime(true);
		foreach($this->sessions as $session){
			$session->tick($now);
		}

		if(!$this->socketThread->isRunning() && !$this->socketThread->isShutdown()){
			$err = $this->socketThread->getStartupError();
			if($err !== ""){
				throw new Exception($err);
			}
			throw new Exception("Java socket thread crashed unexpectedly");
		}
	}

	private function drainSocketEvents() : void{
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
			}elseif($op === JavaSocketThread::IPC_TO_MAIN_CLOSE){
				$reason = substr($msg, 5);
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
		}
	}

	public function spawnJavaPlayer(JavaSession $session, string $username, UUID $uuid) : ?Player{
		$ev = new PlayerCreationEvent($this, Player::class, Player::class, $session->getIp(), $session->getPort());
		$ev->call();
		$class = $ev->getPlayerClass();

		/** @var Player $player */
		$player = new $class($this, $ev->getAddress(), $ev->getPort(), Protocol1214::PROTOCOL_VERSION);
		$this->playerToSession[spl_object_hash($player)] = $session;
		$this->server->addPlayer($player);

		if(!$player->initializeJavaSession($username, $uuid) || $player->isClosed()){
			unset($this->playerToSession[spl_object_hash($player)]);
			return null;
		}
		return $player;
	}

	public function sendRawJavaPacket(int $sessionId, int $packetId, string $payload) : void{
		$this->socketThread->pushSend($sessionId, $packetId, $payload);
	}

	public function enableCompression(int $sessionId, int $threshold) : void{
		$this->socketThread->pushCompress($sessionId, $threshold);
	}

	public function enableEncryption(int $sessionId, string $sharedSecret) : void{
		$this->socketThread->pushEncrypt($sessionId, $sharedSecret);
	}

	public function closeSession(int $sessionId, string $reason) : void{
		if(isset($this->sessions[$sessionId])){
			$player = $this->sessions[$sessionId]->getPlayer();
			if($player !== null){
				unset($this->playerToSession[spl_object_hash($player)]);
			}
			unset($this->sessions[$sessionId]);
		}
		$this->socketThread->pushClose($sessionId, $reason);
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
		$this->server->getTickSleeper()->removeNotifier($this->sleeper);
		foreach($this->sessions as $session){
			$session->disconnect("Server closed");
		}
		$this->socketThread->shutdown();
		$this->socketThread->quit();
	}

	public function emergencyShutdown(){
		$this->server->getTickSleeper()->removeNotifier($this->sleeper);
		$this->socketThread->shutdown();
		$this->socketThread->quit();
	}
}
