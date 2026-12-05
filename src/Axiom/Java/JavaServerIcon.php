<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Java;

use pocketmine\Server;
use function base64_encode;
use function file_get_contents;
use function filemtime;
use function filesize;
use function function_exists;
use function imagealphablending;
use function imagecolorallocatealpha;
use function imagecopyresampled;
use function imagecreatefromstring;
use function imagecreatetruecolor;
use function imagedestroy;
use function imagefill;
use function imagepng;
use function imagesavealpha;
use function imagesx;
use function imagesy;
use function is_file;
use function is_string;
use function ob_get_clean;
use function ob_start;
use function str_starts_with;
use function strlen;
use function substr;
use function trim;
use function unpack;

/**
 * Loads, optionally resizes to 64x64 PNG, and caches the Java Edition server list favicon.
 */
final class JavaServerIcon{

	private const MAX_FILE_BYTES = 8 * 1024 * 1024;

	private static string $cachedPath = "";
	private static int $cachedMtime = -1;
	private static int $cachedSize = -1;
	private static ?string $cachedFavicon = null;

	public static function getFavicon(Server $server) : ?string{
		$configured = trim((string) $server->getAdvancedProperty("java.server-icon", "server-icon.png"));
		if($configured === ""){
			return null;
		}
		$path = str_starts_with($configured, "/")
			? $configured
			: $server->getDataPath() . $configured;

		if(!is_file($path)){
			if(self::$cachedPath === $path){
				self::$cachedMtime = -1;
				self::$cachedSize = -1;
				self::$cachedFavicon = null;
			}
			return null;
		}

		$mtime = (int) (@filemtime($path) ?: 0);
		$size = (int) (@filesize($path) ?: 0);
		if(self::$cachedPath === $path && self::$cachedMtime === $mtime && self::$cachedSize === $size){
			return self::$cachedFavicon;
		}

		self::$cachedPath = $path;
		self::$cachedMtime = $mtime;
		self::$cachedSize = $size;
		self::$cachedFavicon = self::encodeIcon($path, $size);
		return self::$cachedFavicon;
	}

	private static function encodeIcon(string $path, int $size) : ?string{
		if($size <= 0 || $size > self::MAX_FILE_BYTES){
			return null;
		}
		$raw = @file_get_contents($path);
		if(!is_string($raw) || $raw === ""){
			return null;
		}

		// Fast-path exact 64x64 PNG without re-encoding
		if(strlen($raw) >= 24 && str_starts_with($raw, "\x89PNG\r\n\x1a\n") && substr($raw, 12, 4) === "IHDR"){
			$dims = @unpack("Nwidth/Nheight", substr($raw, 16, 8));
			if(is_array($dims) && ($dims["width"] ?? 0) === 64 && ($dims["height"] ?? 0) === 64){
				return "data:image/png;base64," . base64_encode($raw);
			}
		}

		if(!function_exists("imagecreatefromstring") || !function_exists("imagepng")){
			return null;
		}

		$src = @imagecreatefromstring($raw);
		if($src === false){
			return null;
		}

		$srcW = imagesx($src);
		$srcH = imagesy($src);
		if($srcW <= 0 || $srcH <= 0){
			imagedestroy($src);
			return null;
		}

		$dst = imagecreatetruecolor(64, 64);
		if($dst === false){
			imagedestroy($src);
			return null;
		}
		imagealphablending($dst, false);
		imagesavealpha($dst, true);
		$transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
		imagefill($dst, 0, 0, $transparent);
		imagealphablending($dst, true);
		imagecopyresampled($dst, $src, 0, 0, 0, 0, 64, 64, $srcW, $srcH);

		ob_start();
		imagepng($dst);
		$pngBytes = ob_get_clean();

		imagedestroy($dst);
		imagedestroy($src);

		if(!is_string($pngBytes) || $pngBytes === ""){
			return null;
		}
		return "data:image/png;base64," . base64_encode($pngBytes);
	}
}
