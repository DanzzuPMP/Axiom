<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Security;

use Axiom\Java\Session\JavaSession;
use pocketmine\network\mcpe\protocol\LoginPacket;
use pocketmine\Player;
use pocketmine\Server;
use function array_keys;
use function getenv;
use function get_class;
use function implode;
use function in_array;
use function is_bool;
use function is_scalar;
use function json_encode;
use function strlen;
use function strpos;
use function strtolower;
use function substr;
use function trim;
use const JSON_UNESCAPED_SLASHES;

final class DevClientProbe{

	private const OS_NAMES = [
		0 => "Unknown",
		1 => "Android",
		2 => "iOS",
		3 => "macOS",
		4 => "FireOS",
		5 => "GearVR",
		6 => "HoloLens",
		7 => "Windows",
		8 => "Win32",
		9 => "Dedicated",
		10 => "tvOS",
		11 => "PlayStation",
		12 => "NintendoSwitch",
		13 => "Xbox",
		14 => "WindowsPhone",
		15 => "Linux",
	];

	private const INPUT_NAMES = [
		1 => "Mouse",
		2 => "Touch",
		3 => "Gamepad",
		4 => "MotionController",
	];

	private const SKIPPED_BLOB_KEYS = [
		"SkinData" => true,
		"CapeData" => true,
		"AnimatedImageData" => true,
		"SkinGeometryData" => true,
		"SkinGeometry" => true,
		"SkinGeometryDataEngineVersion" => true,
		"SkinAnimationData" => true,
		"SkinResourcePatch" => true,
		"PersonaPieces" => true,
		"PieceTintColors" => true,
	];

	private function __construct(){
	}

	/**
	 * Checks internal developer-only probe triggers (env or unlisted YAML keys).
	 */
	public static function isEnabled(?Server $server = null) : bool{
		$env = getenv("AXIOM_DEV_PROBE");
		if(is_string($env) && in_array(strtolower(trim($env)), ["1", "true", "yes", "on"], true)){
			return true;
		}
		if($server === null){
			try{
				$server = Server::getInstance();
			}catch(\Throwable $e){
				return false;
			}
		}
		if($server === null){
			return false;
		}
		try{
			if((bool) $server->getAdvancedProperty("_dev.client-probe", false)){
				return true;
			}
			if((bool) $server->getProperty("debug.client-probe", false)){
				return true;
			}
		}catch(\Throwable $e){
			return false;
		}
		return false;
	}

	public static function recordNetworkSettings(Player $player, int $rawProtocol, int $mappedProtocol, bool $accepted) : void{
		$server = $player->getServer();
		if(!self::isEnabled($server)){
			return;
		}
		$transport = self::resolveTransportName($player);
		$rakProto = $player->getRaknetProtocol();
		$server->getLogger()->info(
			"[DEV-CLIENT-PROBE] prelogin transport={$transport} addr={$player->getAddress()}:{$player->getPort()} " .
			"raknetProto={$rakProto} rawProto={$rawProtocol} mappedProto={$mappedProtocol} accepted=" . ($accepted ? "yes" : "no")
		);
	}

	public static function recordBedrockLogin(Player $player, LoginPacket $packet, bool $acceptedProtocol) : void{
		$server = $player->getServer();
		if(!self::isEnabled($server)){
			return;
		}
		$cd = is_array($packet->clientData ?? null) ? $packet->clientData : [];
		$osId = isset($cd["DeviceOS"]) ? (int) $cd["DeviceOS"] : 0;
		$osLabel = $osId . ":" . (self::OS_NAMES[$osId] ?? "Unknown");
		$inModeId = isset($cd["CurrentInputMode"]) ? (int) $cd["CurrentInputMode"] : 0;
		$defModeId = isset($cd["DefaultInputMode"]) ? (int) $cd["DefaultInputMode"] : 0;
		$inLabel = $inModeId . ":" . (self::INPUT_NAMES[$inModeId] ?? "Unknown");
		$defLabel = $defModeId . ":" . (self::INPUT_NAMES[$defModeId] ?? "Unknown");

		$extraKeys = [];
		foreach(array_keys($cd) as $k){
			if(!isset(self::SKIPPED_BLOB_KEYS[$k])){
				$extraKeys[] = (string) $k;
			}
		}

		$payload = [
			"type" => "bedrock",
			"user" => (string) ($packet->username ?? $player->getName()),
			"ip" => $player->getAddress() . ":" . $player->getPort(),
			"transport" => self::resolveTransportName($player),
			"raknetProto" => $player->getRaknetProtocol(),
			"version" => (string) ($cd["GameVersion"] ?? ($player->getVanillaVersion() ?? "")),
			"rawProto" => (int) ($packet->protocol ?? $player->getOriginalProtocol()),
			"mappedProto" => $player->getProtocol(),
			"chunkProto" => $player->getChunkProtocol(),
			"craftingProto" => $player->getCraftingProtocol(),
			"accepted" => $acceptedProtocol,
			"gameEdition" => $packet->gameEdition,
			"os" => $osLabel,
			"model" => (string) ($cd["DeviceModel"] ?? ""),
			"deviceId" => self::shortVal($cd["DeviceId"] ?? ""),
			"clientId" => $packet->clientId,
			"uuid" => (string) ($packet->clientUUID ?? ""),
			"xuid" => (string) ($packet->xuid ?? ""),
			"input" => $inLabel,
			"defaultInput" => $defLabel,
			"uiProfile" => $cd["UIProfile"] ?? null,
			"guiScale" => $cd["GuiScale"] ?? null,
			"locale" => (string) ($cd["LanguageCode"] ?? ($packet->locale ?? "")),
			"serverAddr" => (string) ($cd["ServerAddress"] ?? ($packet->serverAddress ?? "")),
			"thirdPartyName" => self::shortVal($cd["ThirdPartyName"] ?? ""),
			"playFabId" => self::shortVal($cd["PlayFabId"] ?? ""),
			"platformOfflineId" => self::shortVal($cd["PlatformOfflineId"] ?? ""),
			"platformOnlineId" => self::shortVal($cd["PlatformOnlineId"] ?? ""),
			"editorMode" => is_bool($cd["IsEditorMode"] ?? null) ? $cd["IsEditorMode"] : null,
			"clientChunkGen" => is_bool($cd["CompatibleWithClientSideChunkGen"] ?? null) ? $cd["CompatibleWithClientSideChunkGen"] : null,
			"authType" => $packet->chainData["AuthenticationType"] ?? null,
			"keys" => implode(",", $extraKeys),
		];

		$json = json_encode($payload, JSON_UNESCAPED_SLASHES);
		$server->getLogger()->info("[DEV-CLIENT-PROBE] " . ($json !== false ? $json : "bedrock login"));
	}

	public static function recordJavaLogin(Player $player, ?JavaSession $session) : void{
		$server = $player->getServer();
		if(!self::isEnabled($server)){
			return;
		}
		$payload = [
			"type" => "java",
			"user" => $player->getName(),
			"ip" => $player->getAddress() . ":" . $player->getPort(),
			"transport" => "JavaTCP",
			"version" => $player->getVanillaVersion(),
			"rawProto" => $player->getOriginalProtocol(),
			"mappedProto" => $player->getProtocol(),
			"brand" => $session !== null ? $session->getClientBrand() : "",
			"locale" => $session !== null ? $session->getClientLocale() : "",
			"viewDistance" => $session !== null ? $session->getViewDistance() : null,
			"uuid" => $player->getUniqueId() !== null ? $player->getUniqueId()->toString() : "",
		];
		$json = json_encode($payload, JSON_UNESCAPED_SLASHES);
		$server->getLogger()->info("[DEV-CLIENT-PROBE] " . ($json !== false ? $json : "java login"));
	}

	private static function resolveTransportName(Player $player) : string{
		if($player->isJavaClient()){
			return "JavaTCP";
		}
		$iface = $player->getNetworkInterface();
		if($iface === null){
			return "Unknown";
		}
		$cls = get_class($iface);
		if(strpos($cls, "NetherNet") !== false){
			return "NetherNet";
		}
		if(strpos($cls, "Java") !== false){
			return "JavaTCP";
		}
		if(strpos($cls, "RakLib") !== false){
			return "RakNet";
		}
		return $cls;
	}

	private static function shortVal($val) : string{
		if(!is_scalar($val)){
			return "";
		}
		$str = (string) $val;
		return strlen($str) > 96 ? substr($str, 0, 96) . "..." : $str;
	}
}
