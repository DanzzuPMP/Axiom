<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\nethernet;

use pocketmine\event\player\PlayerCreationEvent;
use pocketmine\network\AdvancedSourceInterface;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\Network;
use pocketmine\network\NetworkDebugger;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\nethernet\identity\AssertionIdentityVerifier;
use pocketmine\nethernet\identity\PeerIdentity;
use pocketmine\nethernet\identity\SelfSignedIdentityProvider;
use pocketmine\nethernet\identity\ServerIdentity;
use pocketmine\nethernet\info\GameType;
use pocketmine\nethernet\info\ServerInfo;
use pocketmine\nethernet\info\ServerInfoProvider;
use pocketmine\nethernet\negotiation\CandidateMode;
use pocketmine\nethernet\negotiation\Negotiation;
use pocketmine\nethernet\negotiation\NegotiationException;
use pocketmine\nethernet\negotiation\Negotiator;
use pocketmine\nethernet\protocol\DisconnectReason;
use pocketmine\nethernet\protocol\ErrorCode;
use pocketmine\nethernet\protocol\Reliability;
use pocketmine\nethernet\server\NetherNetServer;
use pocketmine\nethernet\server\ServerConfiguration;
use pocketmine\nethernet\server\ServerEventListener;
use pocketmine\nethernet\signaling\http\HttpSignaling;
use pocketmine\nethernet\signaling\SignalingContext;
use pocketmine\nethernet\transport\webrtc\WebRtcTransportFactory;
use pocketmine\nethernet\utils\AddressBlockTracker;
use pocketmine\nethernet\utils\InternetAddress;
use function bin2hex;
use function count;
use function end;
use function explode;
use function extension_loaded;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function is_numeric;
use function microtime;
use function random_bytes;
use function spl_object_hash;
use function sprintf;
use function strlen;
use function strpos;
use function substr;

final class FallbackNetherNetNegotiator implements Negotiator{

	public function __construct(private Server $server){}

	public function beginNegotiation(string $offerSdp, string $networkId, CandidateMode $candidateMode = CandidateMode::BUNDLED, ?string $peerAddress = null) : Negotiation{
		$ip = $peerAddress ?? "unknown";
		$this->server->getLogger()->warning("§e[NetherNet] Client ($ip) attempted to join via Bedrock 1.26.x (NetherNet), but ext-webrtc is not loaded!§r");
		$this->server->getLogger()->warning("§e[NetherNet] To enable Bedrock 1.26.x WebRTC gameplay, run with an Axiom PHP binary (bin/php7/bin/php) that includes ext-webrtc.§r");
		NetworkDebugger::log("NETHERNET-REJECT", "Client from $ip attempted to connect, but ext-webrtc is not loaded.");
		throw new NegotiationException("WebRTC extension (ext-webrtc) not loaded on server.", ErrorCode::FAILED_TO_CREATE_PEER_CONNECTION);
	}

	public function tick(float $now) : void{}

	public function takeEstablished() : array{
		return [];
	}

	public function takeFloodingAddresses() : array{
		return [];
	}

	public function shutdown() : void{}
}

class NetherNetInterface implements AdvancedSourceInterface, ServerEventListener, ServerInfoProvider{

	private const MCPE_RAKNET_PACKET_ID = "\xfe";

	private Server $server;
	private ?Network $network = null;
	private ?NetherNetServer $netherNetServer = null;
	private ?HttpSignaling $httpSignaling = null;

	private array $players = [];

	private array $playerSessionIds = [];

	private string $nonce;

	public function __construct(Server $server){
		$this->server = $server;
		$this->nonce = bin2hex(random_bytes(8));
	}

	public function start() : void{
		$port = $this->server->getPort();
		$ip = $this->server->getIp();
		$bindIp = ($ip === "" || $ip === "0.0.0.0") ? "0.0.0.0" : $ip;

		$signalingAddress = new InternetAddress($bindIp, $port, 4);

		if(extension_loaded("webrtc")){
			$this->startFullWebRtc($bindIp, $port, $signalingAddress);
		}else{
			$this->startFallbackSignaling($bindIp, $port, $signalingAddress);
		}
	}

	private function startFullWebRtc(string $bindIp, int $port, InternetAddress $signalingAddress) : void{
		$keyFile = $this->server->getDataPath() . "nethernet.key";
		$pem = file_exists($keyFile) ? file_get_contents($keyFile) : false;
		if($pem !== false){
			try{
				$identity = ServerIdentity::fromPrivateKeyPem($pem);
			}catch(\Throwable $e){
				$identity = ServerIdentity::generate();
				@file_put_contents($keyFile, $identity->exportPrivateKeyPem());
			}
		}else{
			$identity = ServerIdentity::generate();
			@file_put_contents($keyFile, $identity->exportPrivateKeyPem());
		}

		$iceServers = [
			\pmmp\webrtc\IceServer::stun("stun.l.google.com", 19302),
			\pmmp\webrtc\IceServer::stun("stun.cloudflare.com", 3478)
		];

		
		
		
		
		
		
		$cfgUdpPorts = trim($this->server->getConfigString("server-udp-ports", ""));
		$udpPorts = $cfgUdpPorts !== "" ? $cfgUdpPorts : trim((string) $this->server->getProperty("server-udp-ports", ""));
		$portBegin = null;
		$portEnd = null;
		$advertisedAddresses = [];

		if($udpPorts !== ""){
			if(strpos($udpPorts, ":") !== false){
				$parts = explode(":", $udpPorts);
				$firstPart = $parts[0];
				if(filter_var($firstPart, FILTER_VALIDATE_IP)){
					$advertisedAddresses[] = $firstPart;
				}else{
					$resolved = @gethostbyname($firstPart);
					if(filter_var($resolved, FILTER_VALIDATE_IP)){
						$advertisedAddresses[] = $resolved;
					}
				}
				$rangePart = end($parts);
			}else{
				$rangePart = $udpPorts;
			}
			if(strpos($rangePart, "-") !== false){
				[$begin, $end] = explode("-", $rangePart, 2);
				if(is_numeric($begin) && is_numeric($end)){
					$portBegin = (int) $begin;
					$portEnd = (int) $end;
				}
			}elseif(is_numeric($rangePart)){
				$portBegin = (int) $rangePart;
				$portEnd = (int) $rangePart;
			}
		}

		$cfgTransport = trim($this->server->getConfigString("transport", ""));
		$transport = strtolower($cfgTransport !== "" ? $cfgTransport : (string) $this->server->getProperty("transport", "both"));
		if($portBegin === null){
			if($transport === "webrtc"){
				$portBegin = $port;
				$portEnd = $port;
			}else{
				
				
				$v6Port = (int) $this->server->getConfigInt("server-portv6", (int) $this->server->getProperty("server-portv6", 0));
				$fallbackPort = ($v6Port > 0 && $v6Port !== $port && $v6Port !== 19133) ? $v6Port : ($port === 19132 ? 19133 : $port + 1);
				$portBegin = $fallbackPort;
				$portEnd = $fallbackPort;
			}
		}

		$cfgServerIp = trim($this->server->getConfigString("server-ip", ""));
		$serverIp = $cfgServerIp !== "" ? $cfgServerIp : trim((string) $this->server->getProperty("server-ip", ""));
		if($serverIp !== "" && $serverIp !== "0.0.0.0"){
			if(filter_var($serverIp, FILTER_VALIDATE_IP)){
				$advertisedAddresses[] = $serverIp;
			}else{
				$resolved = @gethostbyname($serverIp);
				if(filter_var($resolved, FILTER_VALIDATE_IP)){
					$advertisedAddresses[] = $resolved;
				}
			}
		}
		$cfgAdvIp = trim($this->server->getConfigString("advertised-ip", ""));
		$advIp = $cfgAdvIp !== "" ? $cfgAdvIp : trim((string) $this->server->getProperty("advertised-ip", ""));
		if($advIp !== ""){
			if(filter_var($advIp, FILTER_VALIDATE_IP)){
				$advertisedAddresses[] = $advIp;
			}else{
				$resolved = @gethostbyname($advIp);
				if(filter_var($resolved, FILTER_VALIDATE_IP)){
					$advertisedAddresses[] = $resolved;
				}
			}
		}
		if($bindIp !== "0.0.0.0" && filter_var($bindIp, FILTER_VALIDATE_IP)){
			$advertisedAddresses[] = $bindIp;
		}

		$advertisedAddresses = array_values(array_unique($advertisedAddresses));

		
		
		
		
		if(count($advertisedAddresses) > 0){
			$iceServers = [];
		}else{
			$iceServers = [
				\pmmp\webrtc\IceServer::stun("stun.l.google.com", 19302),
				\pmmp\webrtc\IceServer::stun("stun.cloudflare.com", 3478)
			];
		}

		$transportFactory = new WebRtcTransportFactory(
			iceServers: $iceServers,
			bindAddress: null,
			portRangeBegin: $portBegin,
			portRangeEnd: $portEnd,
			iceUdpMuxEnabled: true
		);

		$channelTimeout = (float) $this->server->getProperty("nethernet-channel-timeout", ServerConfiguration::DEFAULT_CHANNEL_TIMEOUT);
		if($channelTimeout <= 0.0){
			$channelTimeout = ServerConfiguration::DEFAULT_CHANNEL_TIMEOUT;
		}

		$config = new ServerConfiguration(
			identityProvider: new SelfSignedIdentityProvider($identity),
			identityVerifier: new AssertionIdentityVerifier(allowAnonymous: true),
			transportFactory: $transportFactory,
			channelTimeout: $channelTimeout,
			advertisedAddresses: count($advertisedAddresses) > 0 ? $advertisedAddresses : null,
			logger: $this->server->getLogger()
		);

		$this->netherNetServer = NetherNetServer::create($config, $this);

		$this->httpSignaling = new HttpSignaling(
			bindAddress: $signalingAddress,
			infoProvider: $this
		);
		$this->netherNetServer->addSignaling($this->httpSignaling);

		try{
			$this->netherNetServer->start();
			$this->server->getLogger()->info("§a[NetherNet]§r WebRTC DataChannel (UDP $portBegin) & HTTP signaling (TCP $port) started on $bindIp");
			if(count($advertisedAddresses) > 0){
				$this->server->getLogger()->info("§a[NetherNet]§r Advertised WebRTC endpoint: " . implode(", ", $advertisedAddresses) . ":$portBegin");
			}
			NetworkDebugger::log("NETHERNET-START", "Full NetherNet started on $bindIp (TCP $port / UDP $portBegin)");
		}catch(\Throwable $e){
			$this->server->getLogger()->error("§c[NetherNet] Failed to start Full NetherNet: " . $e->getMessage() . ", falling back to HTTP Signaling§r");
			NetworkDebugger::log("NETHERNET-ERROR", "Full start failed: " . $e->getMessage());
			$this->startFallbackSignaling($bindIp, $port, $signalingAddress);
		}
	}

	private function startFallbackSignaling(string $bindIp, int $port, InternetAddress $signalingAddress) : void{
		$this->server->getLogger()->notice("§6[NetherNet] ext-webrtc not loaded; started HTTP Signaling & MOTD listener on {$bindIp}:{$port}§r");
		$this->server->getLogger()->notice("§6[NetherNet] Bedrock 1.26.x MOTD will display, but gameplay requires an Axiom PHP binary (bin/php7/bin/php) with ext-webrtc enabled.§r");
		NetworkDebugger::log("NETHERNET-START", "HTTP Signaling (MOTD mode) started on {$bindIp}:{$port}");

		$this->httpSignaling = new HttpSignaling(
			bindAddress: $signalingAddress,
			infoProvider: $this
		);

		$context = new SignalingContext(
			negotiator: new FallbackNetherNetNegotiator($this->server),
			blockList: new AddressBlockTracker(),
			logger: $this->server->getLogger()
		);

		try{
			$this->httpSignaling->start($context);
		}catch(\Throwable $e){
			$this->server->getLogger()->error("§c[NetherNet] Failed to start HTTP signaling: " . $e->getMessage() . "§r");
			NetworkDebugger::log("NETHERNET-ERROR", "Fallback signaling start failed: " . $e->getMessage());
		}
	}

	public function getServerInfo() : ?ServerInfo{
		$info = $this->server->getQueryInformation();
		$isOnline = $this->server->getOnlineMode();
		return new ServerInfo(
			serverName: $this->server->getMotd(),
			protocol: ProtocolInfo::PROTOCOL_2259,
			gameVersion: ProtocolInfo::MINECRAFT_VERSION_NETWORK,
			levelName: $this->server->getName(),
			gameType: GameType::SURVIVAL,
			playerCount: $info->getPlayerCount(),
			maxPlayerCount: $info->getMaxPlayerCount(),
			hardcore: $this->server->isHardcore(),
			acceptsOnlineAuth: $isOnline,
			acceptsSelfSignedAuth: !$isOnline,
			nonce: $this->nonce
		);
	}

	public function process() : void{
		if($this->netherNetServer !== null && $this->netherNetServer->isRunning()){
			$this->netherNetServer->tick();
		}elseif($this->httpSignaling !== null){
			$this->httpSignaling->tick(microtime(true));
		}
	}

	public function onSessionOpen(int $sessionId, string $networkId, InternetAddress $address, ?string $clientAddress, ?PeerIdentity $identity) : void{
		$ip = $clientAddress ?? $address->ip;
		$port = $address->port;
		NetworkDebugger::log("NETHERNET-OPEN", "New NetherNet session $sessionId opened from $ip:$port (networkId: $networkId)");

		$ev = new PlayerCreationEvent($this, Player::class, Player::class, $ip, $port);
		$ev->call();
		$class = $ev->getPlayerClass();

		$player = new $class($this, $ev->getAddress(), $ev->getPort(), 11);
		$player->setProtocol(ProtocolInfo::PROTOCOL_2225);

		$this->players[$sessionId] = $player;
		$this->playerSessionIds[spl_object_hash($player)] = $sessionId;

		$this->server->addPlayer($player);
	}

	public function onSessionClose(int $sessionId, DisconnectReason $reason) : void{
		$player = $this->players[$sessionId] ?? null;
		if($player !== null){
			NetworkDebugger::log("NETHERNET-CLOSE", "Session $sessionId (" . $player->getName() . ") closed: " . $reason->getMessage());
			unset($this->players[$sessionId]);
			unset($this->playerSessionIds[spl_object_hash($player)]);
			$player->close($player->getLeaveMessage(), $reason->getMessage());
		}
	}

	public function canAcceptPackets() : bool{
		return true;
	}

	public function onPacketReceive(int $sessionId, string $payload, Reliability $reliability) : void{
		$player = $this->players[$sessionId] ?? null;
		if($player === null){
			return;
		}

		if(NetworkDebugger::isEnabled()){
			$firstByte = strlen($payload) > 0 ? ord($payload[0]) : 0;
			NetworkDebugger::log("NETHERNET-RECV", "From " . $player->getName() . " (" . $player->getAddress() . ") | Len: " . strlen($payload) . " | 1st Byte: " . sprintf("0x%02x", $firstByte) . " | Channel: " . $reliability->name);
			if(NetworkDebugger::isHexEnabled()){
				NetworkDebugger::logHex("HEX-NETHERNET-C2S", "From " . $player->getName() . " channel=" . $reliability->name, $payload);
			}
		}

		$player->getPacketBatchLimiter()->decrement();

		
		$firstByte = strlen($payload) > 0 ? $payload[0] : "";
		if($firstByte === self::MCPE_RAKNET_PACKET_ID){
			$raw = substr($payload, 1);
		}else{
			$raw = $payload;
		}

		$cipher = $player->getCipher();
		if($cipher !== null){
			try{
				$raw = $cipher->decrypt($raw);
			}catch(\Throwable $e){
				NetworkDebugger::log("NETHERNET-ERROR", "Decryption error for session $sessionId: " . $e->getMessage());
				return;
			}
		}

		$buffer = self::MCPE_RAKNET_PACKET_ID . $raw;
		$pk = new BatchPacket($buffer);
		$pk->setProtocol($player->getProtocol());
		$player->handleDataPacket($pk);
	}

	public function onPacketAck(int $sessionId, int $receiptId) : void{}

	public function onBandwidthStatsUpdate(int $bytesSentDiff, int $bytesReceivedDiff) : void{
		if($this->network !== null){
			$this->network->addStatistics($bytesSentDiff, $bytesReceivedDiff);
		}
	}

	public function onPingMeasure(int $sessionId, int $pingMs) : void{
		$player = $this->players[$sessionId] ?? null;
		if($player !== null){
			$player->updatePing($pingMs);
		}
	}

	public function putPacket(Player $player, DataPacket $packet, bool $needACK = false, bool $immediate = true){
		$h = spl_object_hash($player);
		$sessionId = $this->playerSessionIds[$h] ?? null;
		if($sessionId === null || $this->netherNetServer === null){
			return null;
		}

		if(!$packet->isEncoded){
			$packet->encode();
		}

		if($packet instanceof BatchPacket){
			$rawBuffer = substr($packet->buffer, 1);
			$cipher = $player->getCipher();
			$payload = ($cipher !== null) ? $cipher->encrypt($rawBuffer) : $rawBuffer;
			if(NetworkDebugger::isEnabled()){
				$firstByte = strlen($payload) > 0 ? ord($payload[0]) : 0;
				NetworkDebugger::log("NETHERNET-SEND", "To " . $player->getName() . " (" . $player->getAddress() . ") | Len: " . strlen($payload) . " | 1st Byte: " . sprintf("0x%02x", $firstByte));
				if(NetworkDebugger::isHexEnabled()){
					NetworkDebugger::logHex("HEX-NETHERNET-S2C", "To " . $player->getName() . " proto=" . $player->getProtocol(), $payload);
				}
			}
			$this->netherNetServer->sendPacket($sessionId, $payload, Reliability::RELIABLE);
			return null;
		}

		$this->server->batchPackets([$player], [$packet], true, $immediate);
		return null;
	}

	public function close(Player $player, string $reason = "unknown reason") : void{
		$h = spl_object_hash($player);
		$sessionId = $this->playerSessionIds[$h] ?? null;
		if($sessionId !== null){
			NetworkDebugger::log("NETHERNET-CLOSE", "Closing player " . $player->getName() . " (session $sessionId), Reason: $reason");
			unset($this->players[$sessionId]);
			unset($this->playerSessionIds[$h]);
			$this->netherNetServer?->closeSession($sessionId, DisconnectReason::SERVER_DISCONNECT);
		}
	}

	public function setName(string $name) : void{}

	public function shutdown() : void{
		$this->netherNetServer?->shutdown();
		$this->httpSignaling?->shutdown();
	}

	public function emergencyShutdown() : void{
		$this->netherNetServer?->shutdown();
		$this->httpSignaling?->shutdown();
	}

	public function blockAddress(string $address, int $timeout = 300) : void{
		$this->netherNetServer?->blockAddress($address, $timeout);
	}

	public function unblockAddress(string $address) : void{
		$this->netherNetServer?->unblockAddress($address);
	}

	public function setNetwork(Network $network) : void{
		$this->network = $network;
	}

	public function sendRawPacket(string $address, int $port, string $payload) : void{}
}
