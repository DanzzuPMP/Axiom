<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java\Skin;

use Axiom\Java\Session\JavaSession;
use Axiom\Java\Translator\OutboundTranslator;
use pocketmine\entity\Human;
use pocketmine\entity\Skin;
use pocketmine\Player;
use pocketmine\Server;
use function base64_decode;
use function chr;
use function count;
use function file_get_contents;
use function file_put_contents;
use function hash;
use function imagecolorallocatealpha;
use function imagecolorat;
use function imagecopyresampled;
use function imagecreatefromstring;
use function imagecreatetruecolor;
use function imagedestroy;
use function imagefill;
use function imagepng;
use function imagesavealpha;
use function imagesetpixel;
use function imagesx;
use function imagesy;
use function intdiv;
use function is_array;
use function is_dir;
use function is_file;
use function json_decode;
use function json_encode;
use function ltrim;
use function max;
use function min;
use function mkdir;
use function ob_get_clean;
use function ob_start;
use function ord;
use function preg_match;
use function strlen;
use function strtolower;
use function time;
use const pocketmine\RESOURCE_PATH;

final class JavaSkinHelper{

	/** @var array<string, list<array{name: string, value: string, signature: ?string}>> */
	private static array $playerPropertiesByUuid = [];

	/** @var array<string, list<array{name: string, value: string, signature: ?string}>> */
	private static array $skinHashProperties = [];

	/** @var array<string, bool> */
	private static array $inFlightHashes = [];

	/** @var array<string, array{properties: list<array{name: string, value: string, signature: ?string}>, skinData: ?string, capeData: string, slim: bool, fetchedAt: int}> */
	private static array $mojangMemoryCache = [];

	private static function cacheDir() : string{
		try{
			$dir = Server::getInstance()->getDataPath() . "skin_cache/";
		}catch(\Throwable $e){
			$dir = "";
		}
		if($dir !== "" && !is_dir($dir)){
			@mkdir($dir, 0777, true);
		}
		return $dir;
	}

	/**
	 * @param list<array{name: string, value: string, signature: ?string}> $properties
	 */
	public static function setPlayerProperties(string $rawUuid, array $properties) : void{
		if(count($properties) > 0){
			self::$playerPropertiesByUuid[$rawUuid] = $properties;
		}
	}

	public static function clearPlayer(string $rawUuid) : void{
		unset(self::$playerPropertiesByUuid[$rawUuid]);
	}

	/**
	 * @return list<array{name: string, value: string, signature: ?string}>
	 */
	public static function getPropertiesForUuid(string $rawUuid, ?Player $player = null) : array{
		if(isset(self::$playerPropertiesByUuid[$rawUuid])){
			return self::$playerPropertiesByUuid[$rawUuid];
		}
		if($player !== null){
			$uuidBin = $player->getUniqueId()->toBinary();
			if(isset(self::$playerPropertiesByUuid[$uuidBin])){
				return self::$playerPropertiesByUuid[$uuidBin];
			}
			$skin = $player->getSkin();
			$hash = self::skinHash($skin);
			if(isset(self::$skinHashProperties[$hash])){
				self::$playerPropertiesByUuid[$uuidBin] = self::$skinHashProperties[$hash];
				return self::$skinHashProperties[$hash];
			}
		}
		return [];
	}

	public static function skinHash(Skin $skin) : string{
		$slim = $skin->getGeometryName() === "geometry.humanoid.customSlim" ? "slim" : "wide";
		return hash("sha256", $skin->getSkinData() . "|" . $slim);
	}

	public static function cacheSignedSkinHash(string $skinHash, array $properties) : void{
		if(count($properties) === 0){
			return;
		}
		self::$skinHashProperties[$skinHash] = $properties;
		$dir = self::cacheDir();
		if($dir !== "" && preg_match('/^[a-f0-9]{64}$/', $skinHash) === 1){
			@file_put_contents($dir . "bed_" . $skinHash . ".json", json_encode($properties));
		}
	}

	/**
	 * @return list<array{name: string, value: string, signature: ?string}>|null
	 */
	public static function loadCachedSignedSkinHash(string $skinHash) : ?array{
		if(isset(self::$skinHashProperties[$skinHash])){
			return self::$skinHashProperties[$skinHash];
		}
		$dir = self::cacheDir();
		if($dir !== "" && preg_match('/^[a-f0-9]{64}$/', $skinHash) === 1){
			$path = $dir . "bed_" . $skinHash . ".json";
			if(is_file($path)){
				$decoded = json_decode((string) @file_get_contents($path), true);
				if(is_array($decoded) && count($decoded) > 0){
					self::$skinHashProperties[$skinHash] = $decoded;
					return $decoded;
				}
			}
		}
		return null;
	}

	/**
	 * @param callable(list<array{name: string, value: string, signature: ?string}>, ?Skin): void $onComplete
	 */
	public static function fetchMojangSkinForJavaSession(JavaSession $session, string $rawUsername, array $existingProperties, callable $onComplete) : void{
		$key = strtolower($rawUsername);
		if(count($existingProperties) === 0 && isset(self::$mojangMemoryCache[$key]) && (time() - self::$mojangMemoryCache[$key]["fetchedAt"]) < 1800){
			$cached = self::$mojangMemoryCache[$key];
			$skin = self::skinFromRawRgba($cached["skinData"], $cached["capeData"], $cached["slim"]);
			self::setPlayerProperties($session->getRawUuid(), $cached["properties"]);
			$onComplete($cached["properties"], $skin);
			return;
		}

		$cacheDir = self::cacheDir();
		$diskCachePath = ($cacheDir !== "" && count($existingProperties) === 0 && preg_match('/^[a-zA-Z0-9_]{1,16}$/', $rawUsername) === 1)
			? $cacheDir . "mojang_" . $key . ".json"
			: "";

		$task = new MojangSkinFetchTask(
			$session->getSessionId(),
			$rawUsername,
			$existingProperties,
			$diskCachePath,
			function(array $result) use ($session, $key, $onComplete) : void{
				if($session->isClosed()){
					return;
				}
				$props = is_array($result["properties"] ?? null) ? $result["properties"] : [];
				$rgba = is_string($result["skinRgba"] ?? null) ? $result["skinRgba"] : null;
				$cape = is_string($result["capeRgba"] ?? null) ? $result["capeRgba"] : "";
				$slim = (bool) ($result["slim"] ?? false);
				if(count($props) > 0){
					self::$mojangMemoryCache[$key] = [
						"properties" => $props,
						"skinData" => $rgba,
						"capeData" => $cape,
						"slim" => $slim,
						"fetchedAt" => time(),
					];
					self::setPlayerProperties($session->getRawUuid(), $props);
				}
				$skin = self::skinFromRawRgba($rgba, $cape, $slim);
				if($skin !== null && count($props) > 0){
					self::cacheSignedSkinHash(self::skinHash($skin), $props);
				}
				$onComplete($props, $skin);
			}
		);
		Server::getInstance()->getAsyncPool()->submitTask($task);
	}

	public static function requestBedrockPlayerJavaSkin(Player $player) : void{
		if($player->isJavaClient() || $player->isClosed()){
			return;
		}
		self::requestHumanJavaSkin($player, ltrim($player->getName(), "."), true);
	}

	public static function requestHumanNpcJavaSkin(Human $npc) : void{
		if($npc instanceof Player || $npc->isClosed()){
			return;
		}
		$fallback = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $npc->getName());
		if(!is_string($fallback) || $fallback === "" || strlen($fallback) > 16){
			$fallback = "AxiomNPC";
		}
		self::requestHumanJavaSkin($npc, $fallback, false);
	}

	/**
	 * @return list<array{name: string, value: string, signature: ?string}>
	 */
	public static function resolveHumanPropertiesSync(Human $human, string $uuidBin) : array{
		$existing = self::getPropertiesForUuid($uuidBin, $human instanceof Player ? $human : null);
		if(count($existing) > 0){
			return $existing;
		}
		$hash = self::skinHash($human->getSkin());
		$cached = self::loadCachedSignedSkinHash($hash);
		if($cached !== null){
			self::setPlayerProperties($uuidBin, $cached);
			return $cached;
		}
		foreach(Server::getInstance()->getOnlinePlayers() as $online){
			if(!$online->isClosed() && self::skinHash($online->getSkin()) === $hash){
				$onlineProps = self::getPropertiesForUuid($online->getUniqueId()->toBinary(), $online);
				if(count($onlineProps) > 0){
					self::cacheSignedSkinHash($hash, $onlineProps);
					self::setPlayerProperties($uuidBin, $onlineProps);
					return $onlineProps;
				}
			}
		}
		return [];
	}

	private static function requestHumanJavaSkin(Human $human, string $fallbackName, bool $isPlayer) : void{
		$uuid = $human->getUniqueId();
		if($uuid === null){
			return;
		}
		$skin = $human->getSkin();
		$hash = self::skinHash($skin);
		$uuidBin = $uuid->toBinary();

		$cached = self::loadCachedSignedSkinHash($hash);
		if($cached !== null){
			self::setPlayerProperties($uuidBin, $cached);
			if($isPlayer && $human instanceof Player){
				OutboundTranslator::broadcastJavaPlayerSkin($human);
			}else{
				OutboundTranslator::broadcastJavaHumanSkin($human);
			}
			return;
		}

		if(isset(self::$inFlightHashes[$hash])){
			return;
		}
		self::$inFlightHashes[$hash] = true;

		$skinData = $skin->getSkinData();
		$slim = $skin->getGeometryName() === "geometry.humanoid.customSlim";
		$isPersonaBlank = $skin->getSerializedSkin()->isPersonaSkin() && self::isSkinBlankOrTransparent($skinData);
		$pngBytes = $isPersonaBlank ? null : self::rgbaToPng($skinData);
		$cacheDir = self::cacheDir();

		$task = new BedrockSkinUploadTask(
			$hash,
			$pngBytes,
			$slim,
			$fallbackName,
			$uuidBin,
			$cacheDir,
			function(string $resolvedHash, string $targetUuidBin, array $props) use ($human, $isPlayer) : void{
				unset(self::$inFlightHashes[$resolvedHash]);
				if(count($props) === 0){
					return;
				}
				self::cacheSignedSkinHash($resolvedHash, $props);
				self::setPlayerProperties($targetUuidBin, $props);
				if($isPlayer){
					foreach(Server::getInstance()->getOnlinePlayers() as $online){
						if(!$online->isClosed() && $online->getUniqueId()->toBinary() === $targetUuidBin){
							OutboundTranslator::broadcastJavaPlayerSkin($online);
							break;
						}
					}
				}elseif(!$human->isClosed()){
					OutboundTranslator::broadcastJavaHumanSkin($human);
				}
			}
		);
		Server::getInstance()->getAsyncPool()->submitTask($task);
	}

	public static function isSkinBlankOrTransparent(string $rgbaData) : bool{
		$len = strlen($rgbaData);
		if($len !== 64 * 32 * 4 && $len !== 64 * 64 * 4 && $len !== 128 * 128 * 4){
			return true;
		}
		$w = ($len === 128 * 128 * 4) ? 128 : 64;
		$scale = $w === 128 ? 2 : 1;
		$opaqueCount = 0;
		for($y = 8 * $scale; $y < 16 * $scale; $y++){
			for($x = 8 * $scale; $x < 16 * $scale; $x++){
				$pos = ($y * $w + $x) * 4 + 3;
				if($pos < $len && ord($rgbaData[$pos]) >= 200){
					$opaqueCount++;
				}
			}
		}
		return $opaqueCount < 8;
	}

	public static function defaultSteveBytes() : string{
		static $bytes = null;
		if($bytes === null){
			$path = RESOURCE_PATH . "vanilla/skins/steve.skindata";
			$raw = is_file($path) ? @file_get_contents($path) : false;
			$bytes = (is_string($raw) && strlen($raw) === 16384) ? $raw : str_repeat("\xff", 16384);
		}
		return $bytes;
	}

	public static function skinFromRawRgba(?string $rgba, string $capeRgba = "", bool $slim = false) : ?Skin{
		if($rgba === null || (strlen($rgba) !== 16384 && strlen($rgba) !== 8192)){
			return null;
		}
		if(strlen($capeRgba) !== 8192){
			$capeRgba = "";
		}
		$geom = $slim ? "geometry.humanoid.customSlim" : "geometry.humanoid.custom";
		$skin = new Skin($slim ? "Standard_CustomSlim" : "Standard_Custom", $rgba, $capeRgba, $geom);
		return $skin->isValid() ? $skin : null;
	}

	public static function rgbaToPng(string $rgbaData) : ?string{
		if(!function_exists("imagecreatetruecolor")){
			return null;
		}
		$len = strlen($rgbaData);
		if($len === 64 * 32 * 4){
			$w = 64;
			$h = 32;
		}elseif($len === 64 * 64 * 4){
			$w = 64;
			$h = 64;
		}elseif($len === 128 * 128 * 4){
			$w = 128;
			$h = 128;
		}else{
			return null;
		}

		$src = imagecreatetruecolor($w, $h);
		imagesavealpha($src, true);
		$trans = imagecolorallocatealpha($src, 0, 0, 0, 127);
		imagefill($src, 0, 0, $trans);

		$pos = 0;
		for($y = 0; $y < $h; $y++){
			for($x = 0; $x < $w; $x++){
				$r = ord($rgbaData[$pos]);
				$g = ord($rgbaData[$pos + 1]);
				$b = ord($rgbaData[$pos + 2]);
				$a = ord($rgbaData[$pos + 3]);
				$gdAlpha = ($a >= 254) ? 0 : (127 - intdiv($a, 2));
				$col = imagecolorallocatealpha($src, $r, $g, $b, $gdAlpha);
				imagesetpixel($src, $x, $y, $col);
				$pos += 4;
			}
		}

		if($w !== 64 || $h !== 64){
			$dst = imagecreatetruecolor(64, 64);
			imagesavealpha($dst, true);
			$dstTrans = imagecolorallocatealpha($dst, 0, 0, 0, 127);
			imagefill($dst, 0, 0, $dstTrans);
			imagecopyresampled($dst, $src, 0, 0, 0, 0, 64, 64, $w, $h);
			imagedestroy($src);
			$src = $dst;
		}

		ob_start();
		imagepng($src);
		$png = ob_get_clean();
		imagedestroy($src);
		return is_string($png) && $png !== "" ? $png : null;
	}

	public static function pngToRgba(string $pngBytes, int $targetW = 64, int $targetH = 64) : ?string{
		if(!function_exists("imagecreatefromstring")){
			return null;
		}
		$img = @imagecreatefromstring($pngBytes);
		if($img === false){
			return null;
		}
		$w = imagesx($img);
		$h = imagesy($img);
		if($w <= 0 || $h <= 0){
			imagedestroy($img);
			return null;
		}
		if($w !== $targetW || $h !== $targetH){
			$dst = imagecreatetruecolor($targetW, $targetH);
			imagesavealpha($dst, true);
			$trans = imagecolorallocatealpha($dst, 0, 0, 0, 127);
			imagefill($dst, 0, 0, $trans);
			if($w === 64 && $h === 32 && $targetW === 64 && $targetH === 64){
				imagecopyresampled($dst, $img, 0, 0, 0, 0, 64, 32, 64, 32);
			}else{
				imagecopyresampled($dst, $img, 0, 0, 0, 0, $targetW, $targetH, $w, $h);
			}
			imagedestroy($img);
			$img = $dst;
		}
		$out = "";
		for($y = 0; $y < $targetH; $y++){
			for($x = 0; $x < $targetW; $x++){
				$c = @imagecolorat($img, $x, $y);
				$gdAlpha = ($c >> 24) & 0x7F;
				$a = ($gdAlpha === 0) ? 255 : max(0, min(255, (127 - $gdAlpha) * 2));
				$r = ($c >> 16) & 0xFF;
				$g = ($c >> 8) & 0xFF;
				$b = $c & 0xFF;
				$out .= chr($r) . chr($g) . chr($b) . chr($a);
			}
		}
		imagedestroy($img);
		return $out;
	}

	/**
	 * @param list<array{name: string, value: string, signature: ?string}> $properties
	 * @return array{skinUrl: ?string, capeUrl: ?string, slim: bool}
	 */
	public static function extractTextureUrls(array $properties) : array{
		foreach($properties as $prop){
			if(($prop["name"] ?? "") !== "textures"){
				continue;
			}
			$jsonStr = @base64_decode((string) ($prop["value"] ?? ""), true);
			if(!is_string($jsonStr) || $jsonStr === ""){
				continue;
			}
			$data = json_decode($jsonStr, true);
			if(!is_array($data)){
				continue;
			}
			$skinUrl = $data["textures"]["SKIN"]["url"] ?? null;
			$capeUrl = $data["textures"]["CAPE"]["url"] ?? null;
			$slim = (($data["textures"]["SKIN"]["metadata"]["model"] ?? "") === "slim");
			return [
				"skinUrl" => is_string($skinUrl) ? $skinUrl : null,
				"capeUrl" => is_string($capeUrl) ? $capeUrl : null,
				"slim" => $slim,
			];
		}
		return ["skinUrl" => null, "capeUrl" => null, "slim" => false];
	}
}
