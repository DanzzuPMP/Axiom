<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Security;

use pocketmine\network\Network;
use pocketmine\Server;
use pocketmine\utils\Config;
use pocketmine\utils\TextFormat;
use function array_keys;
use function array_shift;
use function count;
use function date;
use function fclose;
use function fopen;
use function fwrite;
use function implode;
use function in_array;
use function is_array;
use function is_dir;
use function max;
use function microtime;
use function min;
use function mkdir;
use function preg_match;
use function round;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function strtolower;
use function substr;
use function time;
use function trim;

/**
 * Adaptive multi-vector Anti-DDoS, Anti-McBot, and rate-protection manager for Axiom.
 * Coordinates RakNet UDP, NetherNet HTTP/WebRTC, Java Edition TCP, Query UDP, and Login checks
 * while maintaining verified-player fast-passes and progressive strikes to prevent false positives.
 */
final class ShieldManager{

	public const LEVEL_OFF = "off";
	public const LEVEL_LOW = "low";
	public const LEVEL_MEDIUM = "medium";
	public const LEVEL_HIGH = "high";
	public const LEVEL_STRICT = "strict";

	public const CONTROL_BOTH = "both";
	public const CONTROL_CONFIG = "config";
	public const CONTROL_COMMAND = "command";

	private const MAX_TRACKED_IPS = 8192;
	private const TRUSTED_TTL_SECONDS = 86400; // 24 hours
	private const STRIKE_DECAY_SECONDS = 45.0;
	private const SURGE_HOLD_SECONDS = 12.0;
	private const LOG_AGGREGATE_WINDOW = 4.0;

	/** @var array<string, array<string, int|float>> */
	private const PRESETS = [
		self::LEVEL_OFF => [
			"udpPacketLimit" => 999999,
			"udpPingPer5s" => 999999,
			"udpOpenPer10s" => 999999,
			"udpMaxSessionsPerIp" => 999999,
			"javaConnPerIp" => 999999,
			"javaConnPer10s" => 999999,
			"javaHandshakeTimeout" => 60.0,
			"javaPacketsPerSec" => 999999,
			"httpConnPerIp" => 999999,
			"httpReqPer10s" => 999999,
			"loginPerIpPer30s" => 999999,
			"shortDropThreshold" => 999999,
			"globalSurgePer5s" => 999999,
			"queryPer5s" => 999999,
			"strikeBanThreshold" => 999999,
		],
		self::LEVEL_LOW => [
			"udpPacketLimit" => 450,
			"udpPingPer5s" => 80,
			"udpOpenPer10s" => 40,
			"udpMaxSessionsPerIp" => 16,
			"javaConnPerIp" => 16,
			"javaConnPer10s" => 40,
			"javaHandshakeTimeout" => 20.0,
			"javaPacketsPerSec" => 350,
			"httpConnPerIp" => 24,
			"httpReqPer10s" => 60,
			"loginPerIpPer30s" => 20,
			"shortDropThreshold" => 8,
			"globalSurgePer5s" => 60,
			"queryPer5s" => 40,
			"strikeBanThreshold" => 5,
		],
		self::LEVEL_MEDIUM => [
			"udpPacketLimit" => 280,
			"udpPingPer5s" => 50,
			"udpOpenPer10s" => 24,
			"udpMaxSessionsPerIp" => 10,
			"javaConnPerIp" => 10,
			"javaConnPer10s" => 24,
			"javaHandshakeTimeout" => 12.0,
			"javaPacketsPerSec" => 240,
			"httpConnPerIp" => 16,
			"httpReqPer10s" => 40,
			"loginPerIpPer30s" => 12,
			"shortDropThreshold" => 5,
			"globalSurgePer5s" => 35,
			"queryPer5s" => 25,
			"strikeBanThreshold" => 3,
		],
		self::LEVEL_HIGH => [
			"udpPacketLimit" => 200,
			"udpPingPer5s" => 35,
			"udpOpenPer10s" => 14,
			"udpMaxSessionsPerIp" => 6,
			"javaConnPerIp" => 6,
			"javaConnPer10s" => 14,
			"javaHandshakeTimeout" => 8.0,
			"javaPacketsPerSec" => 170,
			"httpConnPerIp" => 10,
			"httpReqPer10s" => 25,
			"loginPerIpPer30s" => 7,
			"shortDropThreshold" => 4,
			"globalSurgePer5s" => 20,
			"queryPer5s" => 16,
			"strikeBanThreshold" => 2,
		],
		self::LEVEL_STRICT => [
			"udpPacketLimit" => 150,
			"udpPingPer5s" => 20,
			"udpOpenPer10s" => 8,
			"udpMaxSessionsPerIp" => 4,
			"javaConnPerIp" => 4,
			"javaConnPer10s" => 8,
			"javaHandshakeTimeout" => 5.0,
			"javaPacketsPerSec" => 130,
			"httpConnPerIp" => 6,
			"httpReqPer10s" => 15,
			"loginPerIpPer30s" => 4,
			"shortDropThreshold" => 3,
			"globalSurgePer5s" => 12,
			"queryPer5s" => 10,
			"strikeBanThreshold" => 2,
		],
	];

	private static ?self $instance = null;

	private Server $server;
	private string $controlMode = self::CONTROL_BOTH;
	private bool $enabled = true;
	private bool $ddosEnabled = true;
	private bool $mcbotEnabled = true;
	private string $level = self::LEVEL_MEDIUM;
	private bool $attackLogEnabled = true;
	private int $blockSeconds = 120;
	private bool $allowSameIpJoins = true;
	private bool $mcbotPatternFilter = true;
	private int $overrideMaxConnsPerIp = -1;
	private int $overrideMaxLoginsPerSec = -1;
	private int $overrideMaxLoginsPerIp30s = -1;
	private int $overrideGlobalSurgePer5s = -1;
	private int $overrideShortDropThreshold = -1;
	private int $overrideMaxPacketsPerSec = -1;
	private float $overrideHandshakeTimeout = -1.0;

	/** @var array<string, true> */
	private array $whitelist = [
		"127.0.0.1" => true,
		"::1" => true,
		"0.0.0.0" => true,
	];

	/** @var array<string, float> ip => expiry timestamp */
	private array $blockedIps = [];

	/** @var array<string, float> ip => expiry timestamp for verified real players */
	private array $trustedIps = [];

	/** @var array<string, int> ip => active authenticated player session count */
	private array $activePlayersByIp = [];

	/** @var array<string, array{strikes: int, lastStrikeAt: float}> */
	private array $ipStrikes = [];

	/** @var array<string, array{start: float, count: int, usernames: array<string, int>, shortDrops: int, dropStart: float}> */
	private array $loginWindows = [];

	/** @var array<string, array{start: float, count: int}> */
	private array $httpWindows = [];

	/** @var array<string, array{start: float, count: int}> */
	private array $queryWindows = [];

	/** @var list<float> timestamps of recent unverified global logins */
	private array $globalUnverifiedJoins = [];
	/** @var array<string, int> recent unverified username prefixes during surge */
	private array $recentSurgeNames = [];
	private bool $surgeActive = false;
	private float $surgeUntil = 0.0;
	private int $lastGlobalLoginSec = 0;
	private int $globalLoginsInSec = 0;

	/** @var array<string, int> */
	private array $metrics = [
		"mitigated_udp" => 0,
		"mitigated_java" => 0,
		"mitigated_http" => 0,
		"mitigated_query" => 0,
		"mitigated_mcbot" => 0,
		"auto_blocks" => 0,
	];

	/** @var array<string, array{vector: string, ip: string, action: string, count: int, firstAt: float}> */
	private array $pendingLogBuckets = [];
	private float $lastPruneAt = 0.0;
	private float $lastLogFlushAt = 0.0;

	private string $logPath = "";
	private string $latestPath = "";
	/** @var resource|null */
	private $logHandle = null;
	/** @var resource|null */
	private $latestHandle = null;

	public function __construct(Server $server){
		$this->server = $server;
		self::$instance = $this;
		$this->reloadFromConfig();
	}

	public static function getInstance() : ?self{
		return self::$instance;
	}

	public static function normalizeControlMode(string $mode) : string{
		return match(strtolower(trim($mode))){
			"config", "cfg", "yaml", "yml", "file", "axiom.yml" => self::CONTROL_CONFIG,
			"command", "cmd", "commands", "anti" => self::CONTROL_COMMAND,
			default => self::CONTROL_BOTH,
		};
	}

	public static function normalizeLevel(string $level) : string{
		return match(strtolower(trim($level))){
			"off", "0", "false", "disabled", "none" => self::LEVEL_OFF,
			"low", "1", "relaxed" => self::LEVEL_LOW,
			"high", "3" => self::LEVEL_HIGH,
			"strict", "4", "max", "maximum", "lockdown" => self::LEVEL_STRICT,
			default => self::LEVEL_MEDIUM,
		};
	}

	public function reloadFromConfig() : void{
		$this->controlMode = self::normalizeControlMode((string) $this->server->getAdvancedProperty("anti-ddos.control-mode", self::CONTROL_BOTH));
		$enabled = (bool) $this->server->getAdvancedProperty("anti-ddos.enabled", true);
		$rawLevel = (string) $this->server->getAdvancedProperty("anti-ddos.level", self::LEVEL_MEDIUM);
		$normalized = self::normalizeLevel($rawLevel);

		$this->enabled = $enabled && $normalized !== self::LEVEL_OFF;
		$this->ddosEnabled = (bool) $this->server->getAdvancedProperty("anti-ddos.ddos-enabled", true);
		$mcbotProp = $this->server->getAdvancedProperty("anti-mcbot.enabled", null);
		if($mcbotProp === null){
			$mcbotProp = $this->server->getAdvancedProperty("anti-ddos.mcbot.enabled", true);
		}
		$this->mcbotEnabled = (bool) $mcbotProp;

		$this->level = $this->enabled ? ($normalized === self::LEVEL_OFF ? self::LEVEL_MEDIUM : $normalized) : self::LEVEL_OFF;
		$this->attackLogEnabled = (bool) $this->server->getAdvancedProperty("anti-ddos.attack-log", true);
		$this->blockSeconds = max(0, (int) $this->server->getAdvancedProperty("anti-ddos.block-seconds", 120));
		$this->allowSameIpJoins = (bool) $this->server->getAdvancedProperty("anti-ddos.allow-same-ip-joins", true);
		$this->overrideMaxConnsPerIp = (int) $this->server->getAdvancedProperty("anti-ddos.max-connections-per-ip", -1);
		$this->overrideMaxPacketsPerSec = (int) $this->server->getAdvancedProperty("anti-ddos.max-packets-per-second", -1);
		$this->overrideHandshakeTimeout = (float) $this->server->getAdvancedProperty("anti-ddos.handshake-timeout", -1);

		$maxLoginsPerSec = $this->server->getAdvancedProperty("anti-mcbot.max-logins-per-second", null);
		if($maxLoginsPerSec === null){
			$maxLoginsPerSec = $this->server->getAdvancedProperty("anti-ddos.mcbot.max-logins-per-second", null);
		}
		if($maxLoginsPerSec === null){
			$maxLoginsPerSec = $this->server->getAdvancedProperty("anti-ddos.max-logins-per-second", -1);
		}
		$this->overrideMaxLoginsPerSec = (int) $maxLoginsPerSec;

		$maxLogins30s = $this->server->getAdvancedProperty("anti-mcbot.max-logins-per-ip-30s", null);
		if($maxLogins30s === null){
			$maxLogins30s = $this->server->getAdvancedProperty("anti-ddos.mcbot.max-logins-per-ip-30s", -1);
		}
		$this->overrideMaxLoginsPerIp30s = (int) $maxLogins30s;

		$globalSurge = $this->server->getAdvancedProperty("anti-mcbot.global-surge-per-5s", null);
		if($globalSurge === null){
			$globalSurge = $this->server->getAdvancedProperty("anti-ddos.mcbot.global-surge-per-5s", -1);
		}
		$this->overrideGlobalSurgePer5s = (int) $globalSurge;

		$shortDrop = $this->server->getAdvancedProperty("anti-mcbot.short-drop-threshold", null);
		if($shortDrop === null){
			$shortDrop = $this->server->getAdvancedProperty("anti-ddos.mcbot.short-drop-threshold", -1);
		}
		$this->overrideShortDropThreshold = (int) $shortDrop;

		$patternFilter = $this->server->getAdvancedProperty("anti-mcbot.surge-pattern-filter", null);
		if($patternFilter === null){
			$patternFilter = $this->server->getAdvancedProperty("anti-ddos.mcbot.surge-pattern-filter", true);
		}
		$this->mcbotPatternFilter = (bool) $patternFilter;

		$this->whitelist = [
			"127.0.0.1" => true,
			"::1" => true,
			"0.0.0.0" => true,
		];
		$cfgWhitelist = $this->server->getAdvancedProperty("anti-ddos.whitelist", []);
		if(is_array($cfgWhitelist)){
			foreach($cfgWhitelist as $entry){
				$clean = trim((string) $entry);
				if($clean !== ""){
					$this->whitelist[$clean] = true;
				}
			}
		}

		if($this->attackLogEnabled){
			$this->ensureLogHandles();
		}
		$this->syncInterfaces();
	}

	public function saveToConfig() : void{
		$cfg = new Config($this->server->getDataPath() . "axiom.yml", Config::YAML, []);
		$cfg->setNested("anti-ddos.control-mode", $this->controlMode);
		$cfg->setNested("anti-ddos.enabled", $this->enabled);
		$cfg->setNested("anti-ddos.ddos-enabled", $this->ddosEnabled);
		$cfg->setNested("anti-ddos.level", $this->enabled ? $this->level : self::LEVEL_MEDIUM);
		$cfg->setNested("anti-ddos.attack-log", $this->attackLogEnabled);
		$cfg->setNested("anti-ddos.block-seconds", $this->blockSeconds);
		$cfg->setNested("anti-ddos.allow-same-ip-joins", $this->allowSameIpJoins);
		$cfg->setNested("anti-ddos.whitelist", array_keys($this->whitelist));
		$cfg->setNested("anti-mcbot.enabled", $this->mcbotEnabled);
		$cfg->save();
	}

	public function getControlMode() : string{
		return $this->controlMode;
	}

	public function allowsCommandControl() : bool{
		return $this->controlMode !== self::CONTROL_CONFIG;
	}

	public function isEnabled() : bool{
		return $this->enabled && ($this->ddosEnabled || $this->mcbotEnabled);
	}

	public function isDdosEnabled() : bool{
		return $this->enabled && $this->ddosEnabled;
	}

	public function isMcbotEnabled() : bool{
		return $this->enabled && $this->mcbotEnabled;
	}

	public function getLevel() : string{
		return $this->enabled ? $this->level : self::LEVEL_OFF;
	}

	public function setEnabled(bool $enabled, bool $persist = true) : void{
		$this->enabled = $enabled;
		if($enabled){
			if(!$this->ddosEnabled && !$this->mcbotEnabled){
				$this->ddosEnabled = true;
				$this->mcbotEnabled = true;
			}
			if($this->level === self::LEVEL_OFF){
				$this->level = self::LEVEL_MEDIUM;
			}
		}else{
			$this->surgeActive = false;
		}
		if($persist){
			$this->saveToConfig();
		}
		$this->syncInterfaces();
	}

	public function setDdosEnabled(bool $enabled, bool $persist = true) : void{
		$this->ddosEnabled = $enabled;
		if($enabled && !$this->enabled){
			$this->enabled = true;
			if($this->level === self::LEVEL_OFF){
				$this->level = self::LEVEL_MEDIUM;
			}
		}
		if($persist){
			$this->saveToConfig();
		}
		$this->syncInterfaces();
	}

	public function setMcbotEnabled(bool $enabled, bool $persist = true) : void{
		$this->mcbotEnabled = $enabled;
		if($enabled && !$this->enabled){
			$this->enabled = true;
			if($this->level === self::LEVEL_OFF){
				$this->level = self::LEVEL_MEDIUM;
			}
		}elseif(!$enabled){
			$this->surgeActive = false;
		}
		if($persist){
			$this->saveToConfig();
		}
	}

	public function setLevel(string $level, bool $persist = true) : void{
		$norm = self::normalizeLevel($level);
		if($norm === self::LEVEL_OFF){
			$this->setEnabled(false, $persist);
			return;
		}
		$this->enabled = true;
		$this->level = $norm;
		if($persist){
			$this->saveToConfig();
		}
		$this->syncInterfaces();
	}

	public function isAttackLogEnabled() : bool{
		return $this->attackLogEnabled;
	}

	public function setAttackLogEnabled(bool $enabled, bool $persist = true) : void{
		$this->attackLogEnabled = $enabled;
		if($enabled){
			$this->ensureLogHandles();
		}
		if($persist){
			$this->saveToConfig();
		}
	}

	public function getLogPath() : string{
		return $this->logPath;
	}

	public function isSurgeActive() : bool{
		return $this->enabled && $this->surgeActive;
	}

	public function getBlockSeconds() : int{
		return $this->blockSeconds;
	}

	/**
	 * Returns effective limits for the active level + manual overrides.
	 *
	 * @return array<string, int|float|bool>
	 */
	public function getEffectivePolicy() : array{
		$key = $this->enabled ? $this->level : self::LEVEL_OFF;
		$preset = self::PRESETS[$key] ?? self::PRESETS[self::LEVEL_MEDIUM];

		if($this->enabled){
			if($this->overrideMaxConnsPerIp > 0){
				$preset["udpMaxSessionsPerIp"] = $this->overrideMaxConnsPerIp;
				$preset["javaConnPerIp"] = $this->overrideMaxConnsPerIp;
				$preset["httpConnPerIp"] = max($this->overrideMaxConnsPerIp, (int) $preset["httpConnPerIp"]);
			}
			if($this->overrideMaxPacketsPerSec > 0){
				$preset["udpPacketLimit"] = $this->overrideMaxPacketsPerSec;
				$preset["javaPacketsPerSec"] = $this->overrideMaxPacketsPerSec;
			}
			if($this->overrideHandshakeTimeout > 0.0){
				$preset["javaHandshakeTimeout"] = $this->overrideHandshakeTimeout;
			}
			if($this->overrideMaxLoginsPerIp30s > 0){
				$preset["loginPerIpPer30s"] = $this->overrideMaxLoginsPerIp30s;
			}
			if($this->overrideGlobalSurgePer5s > 0){
				$preset["globalSurgePer5s"] = $this->overrideGlobalSurgePer5s;
			}elseif($this->overrideMaxLoginsPerSec > 0){
				$preset["globalSurgePer5s"] = $this->overrideMaxLoginsPerSec * 5;
			}
			if($this->overrideShortDropThreshold > 0){
				$preset["shortDropThreshold"] = $this->overrideShortDropThreshold;
			}
		}

		$preset["enabled"] = $this->enabled;
		$preset["ddosEnabled"] = $this->isDdosEnabled();
		$preset["mcbotEnabled"] = $this->isMcbotEnabled();
		$preset["level"] = $key;
		$preset["allowSameIpJoins"] = $this->allowSameIpJoins;
		return $preset;
	}

	/**
	 * Serialized compact RakLib shield option payload.
	 */
	public function getRakLibOptionString() : string{
		$p = $this->getEffectivePolicy();
		return implode(",", [
			$this->isDdosEnabled() ? "1" : "0",
			(int) $p["udpPacketLimit"],
			(int) $p["udpPingPer5s"],
			(int) $p["udpOpenPer10s"],
			(int) $p["udpMaxSessionsPerIp"],
			$this->blockSeconds,
			$this->allowSameIpJoins ? "1" : "0",
		]);
	}

	/**
	 * Returns live configuration array for JavaSocketThread / JavaInterface.
	 *
	 * @return array<string, int|float|bool>
	 */
	public function getJavaPolicy() : array{
		$p = $this->getEffectivePolicy();
		$ddos = $this->isDdosEnabled();
		return [
			"enabled" => $ddos,
			"maxConnsPerIp" => (int) $p["javaConnPerIp"],
			"maxConnsPer10s" => (int) $p["javaConnPer10s"],
			"handshakeTimeout" => $ddos ? (float) $p["javaHandshakeTimeout"] : 60.0,
			"maxPacketsPerSec" => (int) $p["javaPacketsPerSec"],
			"blockSeconds" => $this->blockSeconds,
		];
	}

	public function syncInterfaces() : void{
		$network = $this->server->getNetwork();
		if(!$network instanceof Network){
			return;
		}
		foreach($network->getInterfaces() as $interface){
			if(method_exists($interface, "applyShieldPolicy")){
				$interface->applyShieldPolicy($this);
			}
		}
	}

	public function isWhitelisted(string $ip) : bool{
		$ip = self::normalizeIp($ip);
		if($ip === "" || isset($this->whitelist[$ip])){
			return true;
		}
		if(str_starts_with($ip, "127.")){
			return true;
		}
		foreach($this->whitelist as $pattern => $_){
			if(str_contains($pattern, "*") && str_starts_with($ip, substr($pattern, 0, strpos($pattern, "*")))){
				return true;
			}
		}
		return false;
	}

	public function addWhitelist(string $ip, bool $persist = true) : void{
		$ip = self::normalizeIp($ip);
		if($ip === ""){
			return;
		}
		$this->whitelist[$ip] = true;
		$this->unblockIp($ip);
		if($persist){
			$this->saveToConfig();
		}
	}

	public function removeWhitelist(string $ip, bool $persist = true) : bool{
		$ip = self::normalizeIp($ip);
		if(!isset($this->whitelist[$ip])){
			return false;
		}
		unset($this->whitelist[$ip]);
		if($persist){
			$this->saveToConfig();
		}
		return true;
	}

	/**
	 * @return list<string>
	 */
	public function getWhitelist() : array{
		return array_keys($this->whitelist);
	}

	public function isIpBlocked(string $ip) : bool{
		if(!$this->enabled){
			return false;
		}
		$ip = self::normalizeIp($ip);
		if($this->isWhitelisted($ip)){
			return false;
		}
		$exp = $this->blockedIps[$ip] ?? null;
		if($exp === null){
			return false;
		}
		if($exp <= microtime(true)){
			unset($this->blockedIps[$ip]);
			return false;
		}
		return true;
	}

	public function isTrustedIp(string $ip) : bool{
		$ip = self::normalizeIp($ip);
		if($this->isWhitelisted($ip) || ($this->activePlayersByIp[$ip] ?? 0) > 0){
			return true;
		}
		$exp = $this->trustedIps[$ip] ?? null;
		if($exp === null){
			return false;
		}
		if($exp <= microtime(true)){
			unset($this->trustedIps[$ip]);
			return false;
		}
		return true;
	}

	/**
	 * Called when a player finishes authentication and spawns into the world.
	 * Grants trust headroom so genuine players and shared household/LAN joins never get blocked.
	 */
	public function markPlayerVerified(string $ip, string $username = "") : void{
		$ip = self::normalizeIp($ip);
		if($ip === ""){
			return;
		}
		$this->evictIfOverCap($this->trustedIps, self::MAX_TRACKED_IPS);
		$this->trustedIps[$ip] = microtime(true) + self::TRUSTED_TTL_SECONDS;
		$this->activePlayersByIp[$ip] = ($this->activePlayersByIp[$ip] ?? 0) + 1;
		unset($this->ipStrikes[$ip]);
		if($username !== ""){
			$low = strtolower($username);
			unset($this->recentSurgeNames[$low]);
		}
	}

	public function onPlayerDisconnect(string $ip, float $sessionAgeSec, bool $everSpawned) : void{
		$ip = self::normalizeIp($ip);
		if($ip === ""){
			return;
		}
		if($everSpawned && isset($this->activePlayersByIp[$ip])){
			$this->activePlayersByIp[$ip] = max(0, $this->activePlayersByIp[$ip] - 1);
			if($this->activePlayersByIp[$ip] === 0){
				unset($this->activePlayersByIp[$ip]);
			}
			return;
		}

		// Record repeated instant-disconnect churn (classic join-and-drop bot attack)
		if(!$this->isMcbotEnabled() || $this->isWhitelisted($ip) || $this->isTrustedIp($ip)){
			return;
		}
		if($sessionAgeSec < 4.0){
			$now = microtime(true);
			$entry = $this->loginWindows[$ip] ?? ["start" => $now, "count" => 0, "usernames" => [], "shortDrops" => 0, "dropStart" => $now];
			if(($now - $entry["dropStart"]) > 20.0){
				$entry["shortDrops"] = 0;
				$entry["dropStart"] = $now;
			}
			$entry["shortDrops"]++;
			$this->evictIfOverCap($this->loginWindows, self::MAX_TRACKED_IPS);
			$this->loginWindows[$ip] = $entry;

			$policy = $this->getEffectivePolicy();
			if($entry["shortDrops"] >= (int) $policy["shortDropThreshold"]){
				$this->metrics["mitigated_mcbot"]++;
				$this->addStrike($ip, "MCBOT_JOIN_DROP", 1);
			}
		}
	}

	/**
	 * Evaluates an incoming Java or Bedrock login attempt against Anti-McBot heuristics,
	 * per-IP caps, and Global Surge pacing without harming normal player logins.
	 *
	 * @return array{allowed: bool, reason: string}
	 */
	public function checkPreLogin(string $ip, string $username, string $edition = "bedrock", string $clientMeta = "", bool $isOnlineAuth = false) : array{
		if(!$this->enabled){
			return ["allowed" => true, "reason" => ""];
		}

		$ip = self::normalizeIp($ip);
		if($this->isWhitelisted($ip)){
			return ["allowed" => true, "reason" => ""];
		}
		if($this->isIpBlocked($ip)){
			$this->metrics["mitigated_mcbot"]++;
			return ["allowed" => false, "reason" => "Temporarily blocked by Axiom Shield."];
		}

		if(!$this->isMcbotEnabled()){
			return ["allowed" => true, "reason" => ""];
		}

		$now = microtime(true);
		$policy = $this->getEffectivePolicy();
		$trusted = $this->isTrustedIp($ip);

		// Trusted active/returning players bypass McBot surge throttling and get 2x per-IP grace
		if($trusted && ($this->allowSameIpJoins || ($this->activePlayersByIp[$ip] ?? 0) < 2)){
			return ["allowed" => true, "reason" => ""];
		}

		// Track global unverified join surge
		$this->recordGlobalUnverifiedJoin($now, $policy);

		// Optional manual max-logins-per-second ceiling during heavy storms
		if($this->overrideMaxLoginsPerSec > 0 && !$trusted){
			$sec = (int) $now;
			if($sec !== $this->lastGlobalLoginSec){
				$this->lastGlobalLoginSec = $sec;
				$this->globalLoginsInSec = 0;
			}
			if(++$this->globalLoginsInSec > $this->overrideMaxLoginsPerSec){
				$this->metrics["mitigated_mcbot"]++;
				$this->queueSecurityLog("MCBOT_GLOBAL_CAP", $ip, "RATE_REJECT", "username=$username edition=$edition");
				return ["allowed" => false, "reason" => "Server is busy, please reconnect in a few seconds."];
			}
		}

		// Per-IP 30s unverified login window (generous when allow-same-ip-joins is true)
		$w = $this->loginWindows[$ip] ?? ["start" => $now, "count" => 0, "usernames" => [], "shortDrops" => 0, "dropStart" => $now];
		if(($now - $w["start"]) > 30.0){
			$w["start"] = $now;
			$w["count"] = 0;
			$w["usernames"] = [];
		}
		$w["count"]++;
		$w["usernames"][strtolower($username)] = 1;
		$this->evictIfOverCap($this->loginWindows, self::MAX_TRACKED_IPS);
		$this->loginWindows[$ip] = $w;

		$ipLimit = (int) $policy["loginPerIpPer30s"];
		if(!$this->allowSameIpJoins && !$trusted && ($this->activePlayersByIp[$ip] ?? 0) >= 1 && $w["count"] > 2){
			$this->metrics["mitigated_mcbot"]++;
			$this->queueSecurityLog("SAME_IP_JOIN", $ip, "REJECT", "username=$username");
			return ["allowed" => false, "reason" => "Too many connections from this IP address."];
		}

		if($w["count"] > $ipLimit || count($w["usernames"]) >= max(4, (int) ($ipLimit * 0.75))){
			$this->metrics["mitigated_mcbot"]++;
			$this->addStrike($ip, "MCBOT_IP_FLOOD", 1, "names=" . count($w["usernames"]));
			return ["allowed" => false, "reason" => "Too many login attempts, please wait before reconnecting."];
		}

		// Anti-McBot clustering heuristics ONLY activate during an actual global join surge
		// (so legitimate players with numbers/underscores in names are NEVER blocked normally)
		if($this->surgeActive && $this->mcbotPatternFilter && !$isOnlineAuth){
			if($this->isLikelyBotWaveUsername($username)){
				$this->metrics["mitigated_mcbot"]++;
				$this->addStrike($ip, "MCBOT_PATTERN_SURGE", 1, "username=$username edition=$edition");
				return ["allowed" => false, "reason" => "Anti-Bot protection active during high traffic. Please try again shortly."];
			}

			// Detect empty/generic randomized headless clients during active surge
			if($edition === "bedrock" && $clientMeta === "" && $w["count"] >= 2){
				$this->metrics["mitigated_mcbot"]++;
				$this->addStrike($ip, "MCBOT_EMPTY_DEVICE", 1, "username=$username");
				return ["allowed" => false, "reason" => "Anti-Bot protection active. Please reconnect."];
			}
		}

		return ["allowed" => true, "reason" => ""];
	}

	/**
	 * Rate-checks an incoming NetherNet HTTP signaling connection / request.
	 */
	public function allowHttpSignaling(string $ip, int $activeConnsFromIp) : bool{
		if(!$this->isDdosEnabled()){
			return true;
		}
		$ip = self::normalizeIp($ip);
		if($this->isWhitelisted($ip)){
			return true;
		}
		if($this->isIpBlocked($ip)){
			$this->metrics["mitigated_http"]++;
			return false;
		}

		$policy = $this->getEffectivePolicy();
		$cap = (int) $policy["httpConnPerIp"] + ($this->isTrustedIp($ip) ? 6 : 0);
		if($activeConnsFromIp >= $cap){
			$this->metrics["mitigated_http"]++;
			$this->addStrike($ip, "HTTP_CONN_FLOOD", 1, "active=$activeConnsFromIp");
			return false;
		}

		$now = microtime(true);
		$w = $this->httpWindows[$ip] ?? ["start" => $now, "count" => 0];
		if(($now - $w["start"]) > 10.0){
			$w["start"] = $now;
			$w["count"] = 0;
		}
		$w["count"]++;
		$this->evictIfOverCap($this->httpWindows, self::MAX_TRACKED_IPS);
		$this->httpWindows[$ip] = $w;

		$reqLimit = (int) $policy["httpReqPer10s"] * ($this->isTrustedIp($ip) ? 2 : 1);
		if($w["count"] > $reqLimit){
			$this->metrics["mitigated_http"]++;
			$this->addStrike($ip, "HTTP_REQ_FLOOD", 1, "req10s=" . $w["count"]);
			return false;
		}

		return true;
	}

	/**
	 * Rate-checks incoming UDP Query packets (\xfe\xfd) to stop query reflection/amplification.
	 */
	public function allowQueryPacket(string $ip) : bool{
		if(!$this->isDdosEnabled()){
			return true;
		}
		$ip = self::normalizeIp($ip);
		if($this->isWhitelisted($ip)){
			return true;
		}
		if($this->isIpBlocked($ip)){
			$this->metrics["mitigated_query"]++;
			return false;
		}

		$now = microtime(true);
		$w = $this->queryWindows[$ip] ?? ["start" => $now, "count" => 0];
		if(($now - $w["start"]) > 5.0){
			$w["start"] = $now;
			$w["count"] = 0;
		}
		$w["count"]++;
		$this->evictIfOverCap($this->queryWindows, self::MAX_TRACKED_IPS);
		$this->queryWindows[$ip] = $w;

		$limit = (int) ($this->getEffectivePolicy()["queryPer5s"]);
		if($w["count"] > $limit){
			$this->metrics["mitigated_query"]++;
			$this->addStrike($ip, "QUERY_UDP_FLOOD", 1, "pkts5s=" . $w["count"]);
			return false;
		}

		return true;
	}

	/**
	 * Records mitigation reports emitted from transport worker threads (RakLib UDP / Java TCP).
	 */
	public function recordTransportMitigation(string $transport, string $vector, string $ip, int $count = 1, bool $addStrike = false, string $detail = "") : void{
		if(!$this->isDdosEnabled()){
			return;
		}
		$ip = self::normalizeIp($ip);
		$count = max(1, $count);
		if($transport === "udp"){
			$this->metrics["mitigated_udp"] += $count;
		}elseif($transport === "java"){
			$this->metrics["mitigated_java"] += $count;
		}elseif($transport === "http"){
			$this->metrics["mitigated_http"] += $count;
		}

		if($addStrike && $ip !== "" && !$this->isWhitelisted($ip) && !$this->isTrustedIp($ip)){
			$this->addStrike($ip, $vector, 1, $detail);
		}else{
			$this->queueSecurityLog($vector, $ip !== "" ? $ip : "unknown", "DROP", $detail, $count);
		}
	}

	public function blockIp(string $ip, ?int $seconds = null, string $reason = "MANUAL") : bool{
		$ip = self::normalizeIp($ip);
		if($ip === "" || $this->isWhitelisted($ip)){
			return false;
		}
		$ttl = $seconds ?? $this->blockSeconds;
		if($ttl <= 0){
			return false;
		}
		$expiry = microtime(true) + $ttl;
		$this->evictIfOverCap($this->blockedIps, self::MAX_TRACKED_IPS);
		$this->blockedIps[$ip] = $expiry;
		$this->metrics["auto_blocks"]++;

		$network = $this->server->getNetwork();
		if($network instanceof Network){
			$network->blockAddress($ip, $ttl);
		}

		$this->queueSecurityLog($reason, $ip, "BLOCK_{$ttl}s", "");
		return true;
	}

	public function unblockIp(string $ip) : bool{
		$ip = self::normalizeIp($ip);
		$had = isset($this->blockedIps[$ip]) || isset($this->ipStrikes[$ip]);
		unset($this->blockedIps[$ip], $this->ipStrikes[$ip], $this->loginWindows[$ip], $this->httpWindows[$ip], $this->queryWindows[$ip]);
		$network = $this->server->getNetwork();
		if($network instanceof Network){
			$network->unblockAddress($ip);
		}
		return $had;
	}

	public function clearBlocks() : int{
		$count = count($this->blockedIps);
		foreach(array_keys($this->blockedIps) as $ip){
			$this->unblockIp($ip);
		}
		$this->blockedIps = [];
		$this->ipStrikes = [];
		return $count;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function getStatusSnapshot() : array{
		$this->pruneExpired(microtime(true));
		return [
			"controlMode" => $this->controlMode,
			"enabled" => $this->isEnabled(),
			"ddosEnabled" => $this->isDdosEnabled(),
			"mcbotEnabled" => $this->isMcbotEnabled(),
			"level" => $this->getLevel(),
			"attackLog" => $this->attackLogEnabled,
			"logPath" => $this->logPath,
			"surgeActive" => $this->isSurgeActive(),
			"blockedCount" => count($this->blockedIps),
			"trustedCount" => count($this->trustedIps),
			"whitelistCount" => count($this->whitelist),
			"blockSeconds" => $this->blockSeconds,
			"metrics" => $this->metrics,
			"policy" => $this->getEffectivePolicy(),
		];
	}

	public function tick(float $now) : void{
		if($this->surgeActive && $now > $this->surgeUntil){
			$this->surgeActive = false;
			$this->recentSurgeNames = [];
			$this->writeSecurityLine("[SHIELD] Global Anti-McBot Surge Mode DISENGAGED (traffic normalized).", true);
		}
		if(($now - $this->lastLogFlushAt) >= self::LOG_AGGREGATE_WINDOW){
			$this->flushLogBuckets($now);
		}
		if(($now - $this->lastPruneAt) >= 15.0){
			$this->pruneExpired($now);
		}
	}

	public function shutdown() : void{
		$this->flushLogBuckets(microtime(true));
		if($this->logHandle !== null){
			@fclose($this->logHandle);
			$this->logHandle = null;
		}
		if($this->latestHandle !== null){
			@fclose($this->latestHandle);
			$this->latestHandle = null;
		}
	}

	private function addStrike(string $ip, string $vector, int $weight, string $detail = "") : void{
		if($ip === "" || $this->isWhitelisted($ip)){
			return;
		}
		$now = microtime(true);
		$entry = $this->ipStrikes[$ip] ?? ["strikes" => 0, "lastStrikeAt" => $now];
		if(($now - $entry["lastStrikeAt"]) >= self::STRIKE_DECAY_SECONDS){
			$decayed = (int) (($now - $entry["lastStrikeAt"]) / self::STRIKE_DECAY_SECONDS);
			$entry["strikes"] = max(0, $entry["strikes"] - $decayed);
		}
		$entry["strikes"] += $weight;
		$entry["lastStrikeAt"] = $now;
		$this->evictIfOverCap($this->ipStrikes, self::MAX_TRACKED_IPS);
		$this->ipStrikes[$ip] = $entry;

		$threshold = (int) ($this->getEffectivePolicy()["strikeBanThreshold"]);
		if($entry["strikes"] >= $threshold && $this->blockSeconds > 0){
			$this->blockIp($ip, $this->blockSeconds, $vector);
			unset($this->ipStrikes[$ip]);
		}else{
			$this->queueSecurityLog($vector, $ip, "STRIKE_" . $entry["strikes"] . "/" . $threshold, $detail);
		}
	}

	private function recordGlobalUnverifiedJoin(float $now, array $policy) : void{
		$this->globalUnverifiedJoins[] = $now;
		$cutoff = $now - 5.0;
		while(isset($this->globalUnverifiedJoins[0]) && $this->globalUnverifiedJoins[0] < $cutoff){
			array_shift($this->globalUnverifiedJoins);
		}
		if(count($this->globalUnverifiedJoins) >= (int) $policy["globalSurgePer5s"]){
			if(!$this->surgeActive){
				$this->surgeActive = true;
				$this->writeSecurityLine(
					"[SHIELD] Global Anti-McBot Surge Mode ENGAGED (" . count($this->globalUnverifiedJoins) . " unverified joins in 5s, level=" . $this->level . ").",
					true
				);
			}
			$this->surgeUntil = $now + self::SURGE_HOLD_SECONDS;
		}
	}

	private function isLikelyBotWaveUsername(string $username) : bool{
		$low = strtolower($username);
		$prefix = preg_replace('/[0-9_]+$/', '', $low) ?? $low;
		if(strlen($prefix) >= 3){
			$this->recentSurgeNames[$prefix] = ($this->recentSurgeNames[$prefix] ?? 0) + 1;
			if(count($this->recentSurgeNames) > 512){
				array_shift($this->recentSurgeNames);
			}
			// Many distinct usernames sharing the same stem in one 12s surge window (e.g. McBot_1..50)
			if($this->recentSurgeNames[$prefix] >= 4 && preg_match('/\d{2,}$/', $low) === 1){
				return true;
			}
		}
		// Classic bot tool patterns during active storm (e.g. Bot_84920, Client123456)
		if(preg_match('/^(mcbot|bot|spam|flood|stress|proxy|ddos|drop|hack)[_-]?\d{2,}$/', $low) === 1){
			return true;
		}
		// Extreme random alphanumeric tail during surge
		if(strlen($low) >= 14 && preg_match('/^[a-z0-9]{4,}_?\d{5,}$/', $low) === 1){
			return true;
		}
		return false;
	}

	private function queueSecurityLog(string $vector, string $ip, string $action, string $detail, int $count = 1) : void{
		$now = microtime(true);
		$key = $vector . "|" . $ip . "|" . $action;
		if(isset($this->pendingLogBuckets[$key])){
			$this->pendingLogBuckets[$key]["count"] += $count;
		}else{
			if(count($this->pendingLogBuckets) >= 256){
				$this->flushLogBuckets($now);
			}
			$this->pendingLogBuckets[$key] = [
				"vector" => $vector,
				"ip" => $ip,
				"action" => $action,
				"detail" => $detail,
				"count" => $count,
				"firstAt" => $now,
			];
		}
	}

	private function flushLogBuckets(float $now) : void{
		$this->lastLogFlushAt = $now;
		if($this->pendingLogBuckets === []){
			return;
		}
		foreach($this->pendingLogBuckets as $bucket){
			$extra = $bucket["detail"] !== "" ? " (" . $bucket["detail"] . ")" : "";
			$line = sprintf(
				"[SHIELD][%s] Mitigated %s x%d from %s | action=%s%s",
				strtoupper($this->getLevel()),
				$bucket["vector"],
				$bucket["count"],
				$bucket["ip"],
				$bucket["action"],
				$extra
			);
			$announceConsole = str_starts_with($bucket["action"], "BLOCK_") || $bucket["count"] >= 20;
			$this->writeSecurityLine($line, $announceConsole);
		}
		$this->pendingLogBuckets = [];
	}

	private function writeSecurityLine(string $line, bool $toConsole = false) : void{
		if($toConsole){
			$this->server->getLogger()->warning(TextFormat::YELLOW . $line . TextFormat::RESET);
		}
		if(!$this->attackLogEnabled){
			return;
		}
		$this->ensureLogHandles();
		$formatted = "[" . date("Y-m-d H:i:s") . "] " . $line . "\n";
		if($this->logHandle !== null){
			@fwrite($this->logHandle, $formatted);
		}
		if($this->latestHandle !== null){
			@fwrite($this->latestHandle, $formatted);
		}
	}

	private function ensureLogHandles() : void{
		if($this->logHandle !== null){
			return;
		}
		$dir = $this->server->getDataPath() . "logs/security/";
		if(!is_dir($dir)){
			@mkdir($dir, 0777, true);
		}
		$this->logPath = $dir . "shield_" . date("Y-m-d") . ".log";
		$this->latestPath = $dir . "latest_shield.log";
		$this->logHandle = @fopen($this->logPath, "a");
		$this->latestHandle = @fopen($this->latestPath, "w");
	}

	private function pruneExpired(float $now) : void{
		$this->lastPruneAt = $now;
		foreach($this->blockedIps as $ip => $exp){
			if($exp <= $now){
				unset($this->blockedIps[$ip]);
			}
		}
		foreach($this->trustedIps as $ip => $exp){
			if($exp <= $now){
				unset($this->trustedIps[$ip]);
			}
		}
		foreach($this->ipStrikes as $ip => $entry){
			if(($now - $entry["lastStrikeAt"]) > (self::STRIKE_DECAY_SECONDS * 4)){
				unset($this->ipStrikes[$ip]);
			}
		}
		foreach($this->loginWindows as $ip => $w){
			if(($now - $w["start"]) > 60.0 && ($now - $w["dropStart"]) > 60.0){
				unset($this->loginWindows[$ip]);
			}
		}
		foreach($this->httpWindows as $ip => $w){
			if(($now - $w["start"]) > 20.0){
				unset($this->httpWindows[$ip]);
			}
		}
		foreach($this->queryWindows as $ip => $w){
			if(($now - $w["start"]) > 15.0){
				unset($this->queryWindows[$ip]);
			}
		}
	}

	private function evictIfOverCap(array &$table, int $cap) : void{
		if(count($table) >= $cap){
			array_shift($table);
		}
	}

	private static function normalizeIp(string $ip) : string{
		$ip = trim($ip);
		if(str_starts_with($ip, "::ffff:")){
			return substr($ip, 7);
		}
		return $ip;
	}
}
