<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe;

use Exception;
use pocketmine\event\player\PlayerCreationEvent;
use pocketmine\network\AdvancedSourceInterface;
use pocketmine\network\mcpe\encryption\DecryptionException;
use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\mcpe\protocol\PacketPool;
use pocketmine\network\mcpe\protocol\PacketsIds\PacketsIds70;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\utils\BinaryDataException;
use pocketmine\network\Network;
use pmmp\thread\Thread as NativeThread;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\snooze\SleeperNotifier;
use raklib\protocol\EncapsulatedPacket;
use raklib\protocol\PacketReliability;
use raklib\RakLib;
use raklib\server\RakLibServer;
use raklib\server\ServerHandler;
use raklib\server\ServerInstance;
use raklib\utils\InternetAddress;
use Throwable;
use function addcslashes;
use function base64_encode;
use function chr;
use function get_class;
use function implode;
use function ord;
use function rtrim;
use function spl_object_hash;
use function strlen;
use function unserialize;
use const pocketmine\COMPOSER_AUTOLOADER_PATH;

class RakLibInterface implements ServerInstance, AdvancedSourceInterface{
	private const MCBE_RAKNET_PROTOCOL_VERSION_WITHOUT_ZLIB_COMPRESSION = 11;
	private const MCBE_RAKNET_PROTOCOL_VERSION_WITH_RAW_ZLIB_ENCODING = 10;
	private const MCBE_RAKNET_PROTOCOL_VERSION = 9;
	private const MCPE_RAKNET_PROTOCOL_VERSION = 8;
	private const V_0_15_0_MCPE_RAKNET_PROTOCOL_VERSION = 7;
	private const V_0_14_0_MCPE_RAKNET_PROTOCOL_VERSION = 6;

	private const MCPE_RAKNET_PACKET_ID = "\xfe";
	private const MCPE_014_RAKNET_PACKET_ID = "\x8e";

	private $server;

	private $network;

	private $rakLib;

	private $players = [];

	private $identifiers = [];

	private $identifiersACK = [];

	private $interface;

	private $sleeper;

	private $rakNetPort = 19132;

	public function __construct(Server $server){
		$this->server = $server;

		$port = $this->server->getPort();
		$cfgTransport = trim($this->server->getConfigString("transport", ""));
		$transport = strtolower($cfgTransport !== "" ? $cfgTransport : (string) $this->server->getProperty("transport", "both"));

		
		
		
		// 2. Legacy clients (0.15.10 - 1.21.x) connect directly to the primary port.
		$configuredRakNetPort = (int) $this->server->getProperty("raknet-port", 0);
		if($configuredRakNetPort > 0 && $configuredRakNetPort !== 19133){
			$rakNetPort = $configuredRakNetPort;
		}elseif($configuredRakNetPort === 19133 && $port === 19132){
			$rakNetPort = 19133;
		}else{
			$rakNetPort = $port;
		}
		$this->rakNetPort = $rakNetPort;

		$this->sleeper = new SleeperNotifier();
		$this->rakLib = new RakLibServer(
			$this->server->getLogger(),
			$this->server->getLoader(),
			new InternetAddress($this->server->getIp(), $rakNetPort, 4),
			(int) $this->server->getProperty("network.max-mtu-size", 1492),
			[
			    self::MCBE_RAKNET_PROTOCOL_VERSION_WITHOUT_ZLIB_COMPRESSION,
			    self::MCBE_RAKNET_PROTOCOL_VERSION_WITH_RAW_ZLIB_ENCODING,
			    self::MCBE_RAKNET_PROTOCOL_VERSION,
			    self::MCPE_RAKNET_PROTOCOL_VERSION,
			    self::V_0_15_0_MCPE_RAKNET_PROTOCOL_VERSION,
			    self::V_0_14_0_MCPE_RAKNET_PROTOCOL_VERSION
			],
			$this->sleeper
		);
		$this->interface = new ServerHandler($this->rakLib, $this);
	}

	public function start(){
		$this->server->getTickSleeper()->addNotifier($this->sleeper, function() : void{
			$this->process();
		});
		$this->rakLib->start(NativeThread::INHERIT_CONSTANTS); 
		$this->server->getLogger()->info("§a[RakLib]§r RakNet interface running on UDP {$this->rakNetPort} (0.14.0 - 1.26.x)");
		$this->interface->sendOption("networkDebug", \pocketmine\network\NetworkDebugger::isEnabled() ? "1" : "0");
		$shield = \Axiom\Security\ShieldManager::getInstance();
		if($shield !== null){
			$this->applyShieldPolicy($shield);
		}
	}

	public function applyShieldPolicy(\Axiom\Security\ShieldManager $shield) : void{
		$this->interface->sendOption("shield", $shield->getRakLibOptionString());
	}

	public function setNetwork(Network $network){
		$this->network = $network;
	}

	public function process() : void{
		while($this->interface->handlePacket()){}

		if(!$this->rakLib->isRunning() and !$this->rakLib->isShutdown()){
			throw new Exception("RakLib Thread crashed");
		}
	}

	public function closeSession(string $identifier, string $reason) : void{
		if(isset($this->players[$identifier])){
			$player = $this->players[$identifier];
			if(\pocketmine\network\NetworkDebugger::isEnabled()){
				\pocketmine\network\NetworkDebugger::log("RAKNET-CLOSE", "Session closed for $identifier (" . $player->getName() . "), Reason: $reason");
			}
			unset($this->identifiers[spl_object_hash($player)]);
			unset($this->players[$identifier]);
			unset($this->identifiersACK[$identifier]);
			$player->close($player->getLeaveMessage(), $reason);
		}
	}

	public function close(Player $player, string $reason = "unknown reason"){
		if(isset($this->identifiers[$h = spl_object_hash($player)])){
			if(\pocketmine\network\NetworkDebugger::isEnabled()){
				\pocketmine\network\NetworkDebugger::log("RAKNET-CLOSE", "Closing player " . $player->getName() . " (" . $this->identifiers[$h] . "), Reason: $reason");
			}
			unset($this->players[$this->identifiers[$h]]);
			unset($this->identifiersACK[$this->identifiers[$h]]);
			$this->interface->closeSession($this->identifiers[$h], $reason);
			unset($this->identifiers[$h]);
		}
	}

	public function shutdown(){
		$this->server->getTickSleeper()->removeNotifier($this->sleeper);
		$this->interface->shutdown();
	}

	public function emergencyShutdown(){
		$this->server->getTickSleeper()->removeNotifier($this->sleeper);
		$this->interface->emergencyShutdown();
	}

	public function openSession(string $identifier, string $address, int $port, int $clientID, int $protocolVersion) : void{
		if(\pocketmine\network\NetworkDebugger::isEnabled()){
			\pocketmine\network\NetworkDebugger::log("RAKNET-OPEN", "New RakNet session opened from $address:$port (clientID: $clientID, raknetProtocol: $protocolVersion)");
		}
		$ev = new PlayerCreationEvent($this, Player::class, Player::class, $address, $port);
		$ev->call();
		$class = $ev->getPlayerClass();

		$player = new $class($this, $ev->getAddress(), $ev->getPort(), $protocolVersion);
		$this->players[$identifier] = $player;
		$this->identifiersACK[$identifier] = 0;
		$this->identifiers[spl_object_hash($player)] = $identifier;
		$this->server->addPlayer($player);
	}

	public function handleEncapsulated(string $identifier, EncapsulatedPacket $packet, int $flags) : void{
		if(isset($this->players[$identifier])){
			
			$player = $this->players[$identifier];
			$address = $player->getAddress();
			try{
				if($packet->buffer !== ""){
					if(\pocketmine\network\NetworkDebugger::isEnabled()){
						$firstByte = ord($packet->buffer[0]);
						\pocketmine\network\NetworkDebugger::log("RAKNET-ENCAPSULATED", "From $identifier (" . $player->getName() . ") | Len: " . strlen($packet->buffer) . " | 1st Byte: " . sprintf("0x%02x", $firstByte));
						if(\pocketmine\network\NetworkDebugger::isHexEnabled()){
							\pocketmine\network\NetworkDebugger::logHex("HEX-RAKNET-C2S", "From $identifier (" . $player->getName() . ")", $packet->buffer);
						}
					}
					$player->getPacketBatchLimiter()->decrement();

					$firstByte = $packet->buffer[0];
					$is014 = $firstByte === self::MCPE_014_RAKNET_PACKET_ID || $player->getProtocol() <= ProtocolInfo::PROTOCOL_70;
					$buffer = substr($packet->buffer, 1);

					if($is014){
						if($buffer === ""){
							return;
						}
						if($player->getProtocol() > ProtocolInfo::PROTOCOL_70){
							$player->setProtocol(ProtocolInfo::PROTOCOL_70);
						}
						$pid = ord($buffer[0]);
						if($pid === PacketsIds70::BATCH_PACKET){
							$pk = new BatchPacket(self::MCPE_RAKNET_PACKET_ID . $buffer);
							$pk->setProtocol($player->getProtocol());
							$player->handleDataPacket($pk);
						}else{
							$pk = PacketPool::getPacket($buffer, $player->getProtocol());
							$pk->setProtocol($player->getProtocol());
							$player->handleDataPacket($pk);
						}
					}else{
						$cipher = $player->getCipher();
						if($cipher !== null){
							try{
						    	$buffer = $cipher->decrypt($buffer);
							}catch(DecryptionException $e){
								throw new BinaryDataException("Packet decryption error");
							}
						}

					    $buffer = self::MCPE_RAKNET_PACKET_ID . $buffer;

					    $pk = new BatchPacket($buffer);
					    $pk->setProtocol($player->getProtocol());
						$player->handleDataPacket($pk);
					}
				}
			}catch(Throwable $e){
				$logger = $this->server->getLogger();
				$logger->debug("Packet " . (isset($pk) ? get_class($pk) : "unknown") . ": " . base64_encode($packet->buffer));
				$logger->logException($e);

				$player->close($player->getLeaveMessage(), "Internal server error");
				$this->interface->blockAddress($address, 5);
			}
		}
	}

	public function blockAddress(string $address, int $timeout = 300){
		$this->interface->blockAddress($address, $timeout);
	}

	public function unblockAddress(string $address){
		$this->interface->unblockAddress($address);
	}

	public function handleRaw(string $address, int $port, string $payload) : void{
		$this->server->handlePacket($this, $address, $port, $payload);
	}

	public function sendRawPacket(string $address, int $port, string $payload){
		$this->interface->sendRaw($address, $port, $payload);
	}

	public function notifyACK(string $identifier, int $identifierACK) : void{

	}

	public function setName(string $name){
		$info = $this->server->getQueryInformation();
		$port = method_exists($this->server, "getAdvertisedPort") ? $this->server->getAdvertisedPort() : $this->server->getPort();
		$isOnline = $this->server->getOnlineMode();

		$this->interface->sendOption("name", implode(";",
			[
				"MCPE",
				rtrim(addcslashes($name, ";"), '\\'),
				ProtocolInfo::PROTOCOL_2225,
				ProtocolInfo::MINECRAFT_VERSION_NETWORK,
				$info->getPlayerCount(),
				$info->getMaxPlayerCount(),
				$this->rakLib->getServerId(),
				$this->server->getName(),
				Server::getGamemodeName(Player::getClientFriendlyGamemode($this->server->getGamemode())),
				"1",
				(string) $port,
				(string) ($port + 1),
				"0", 
				$isOnline ? "1" : "0", 
				!$isOnline ? "1" : "0" 
			]) . ";"
		);
	}

	public function setPortCheck($name){
		$this->interface->sendOption("portChecking", (bool) $name);
	}

	public function handleOption(string $option, string $value) : void{
		if($option === "bandwidth"){
			$v = unserialize($value);
			$this->network->addStatistics($v["up"], $v["down"]);
		}elseif($option === "shield"){
			$parts = \explode("|", $value, 4);
			if(\count($parts) === 4){
				\Axiom\Security\ShieldManager::getInstance()?->recordTransportMitigation(
					"udp",
					$parts[0],
					$parts[1],
					(int) $parts[3],
					$parts[2] === "1"
				);
			}
		}
	}

	public function putPacket(Player $player, DataPacket $packet, bool $needACK = false, bool $immediate = true){
		if(isset($this->identifiers[$h = spl_object_hash($player)])){
			$identifier = $this->identifiers[$h];
			if(!$packet->isEncoded){
				$packet->encode();
			}

			$is014 = $player->getProtocol() <= ProtocolInfo::PROTOCOL_70;

			if($packet instanceof BatchPacket){
			    $buffer = $packet->buffer;
		    	$cipher = $player->getCipher();
		    	$rawBuffer = substr($buffer, 1);
		    	if($is014){
		    		$buffer = self::MCPE_014_RAKNET_PACKET_ID . chr(PacketsIds70::BATCH_PACKET) . $rawBuffer;
		    	}else{
		    		if($player->getProtocol() < ProtocolInfo::PROTOCOL_110){
		    	    	$rawBuffer = chr(0x6) . $rawBuffer;
		    		}
		    		$buffer = self::MCPE_RAKNET_PACKET_ID . ($cipher !== null ? $cipher->encrypt($rawBuffer) : $rawBuffer);
		    	}

		    	$pk = new EncapsulatedPacket();
				$pk->identifierACK = $needACK ? $this->identifiersACK[$identifier]++ : null;
				$pk->buffer = $buffer;
				$pk->reliability = PacketReliability::RELIABLE_ORDERED;
				$pk->orderChannel = 0;

				$this->interface->sendEncapsulated($identifier, $pk, ($needACK ? RakLib::FLAG_NEED_ACK : 0) | ($immediate ? RakLib::PRIORITY_IMMEDIATE : RakLib::PRIORITY_NORMAL));
				if(\pocketmine\network\NetworkDebugger::isHexEnabled()){
					\pocketmine\network\NetworkDebugger::logHex("HEX-RAKNET-S2C", "To $identifier (" . $player->getName() . ") proto=" . $player->getProtocol(), $buffer);
				}
				return $pk->identifierACK;
			}elseif($is014 && ($immediate || strlen($packet->buffer) < 512)){
				// 0.14 sends small/immediate packets directly wrapped with 0x8e without 0x92 BatchPacket overhead
				$buffer = self::MCPE_014_RAKNET_PACKET_ID . $packet->buffer;
				$pk = new EncapsulatedPacket();
				$pk->identifierACK = $needACK ? $this->identifiersACK[$identifier]++ : null;
				$pk->buffer = $buffer;
				$pk->reliability = PacketReliability::RELIABLE_ORDERED;
				$pk->orderChannel = 0;

				$this->interface->sendEncapsulated($identifier, $pk, ($needACK ? RakLib::FLAG_NEED_ACK : 0) | ($immediate ? RakLib::PRIORITY_IMMEDIATE : RakLib::PRIORITY_NORMAL));
				if(\pocketmine\network\NetworkDebugger::isHexEnabled()){
					\pocketmine\network\NetworkDebugger::logHex("HEX-RAKNET-S2C", "To $identifier (" . $player->getName() . ") proto=" . $player->getProtocol(), $buffer);
				}
				return $pk->identifierACK;
			}else{
				$this->server->batchPackets([$player], [$packet], true, $immediate);
				return null;
			}
		}

		return null;
	}

	public function updatePing(string $identifier, int $pingMS) : void{
		if(isset($this->players[$identifier])){
			$this->players[$identifier]->updatePing($pingMS);
		}
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
