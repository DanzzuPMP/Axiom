<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Security;

use Axiom\Brand;
use Phar;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use function basename;
use function dirname;
use function file_get_contents;
use function hash;
use function hash_equals;
use function hash_hmac;
use function in_array;
use function is_array;
use function is_dir;
use function is_file;
use function json_decode;
use function json_encode;
use function scandir;
use function str_replace;
use function str_starts_with;
use function strlen;
use function strpos;
use function substr;

final class IntegrityGuard{

	private static bool $bootVerified = false;

	private static array $verifiedDigests = [];

	private static array $verifiedPaths = [];

	private static int $spotCursor = 0;

	public static function verifyBoot() : void{
		if(self::$bootVerified){
			return;
		}

		$rootPath = self::resolveRootPath();
		self::assertBrandAndFolder($rootPath);

		$manifestPath = $rootPath . "src/Axiom/Security/integrity.dat";
		if(!is_file($manifestPath)){
			self::abort("Missing integrity manifest at src/Axiom/Security/integrity.dat.");
		}

		$raw = file_get_contents($manifestPath);
		$decoded = is_string($raw) ? json_decode($raw, true) : null;
		if(!is_array($decoded) || !isset($decoded["files"], $decoded["sig"]) || !is_array($decoded["files"])){
			self::abort("Corrupted Axiom integrity manifest.");
		}

		$files = $decoded["files"];
		$expectedSig = self::computeManifestSignature($files);
		if(!is_string($decoded["sig"]) || !hash_equals($expectedSig, $decoded["sig"])){
			self::abort("Axiom integrity manifest signature mismatch.");
		}

		$srcRoot = $rootPath . "src/";
		$actualCount = 0;
		$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($srcRoot));

		foreach($iterator as $entry){
			if(!$entry->isFile() || $entry->getExtension() !== "php"){
				continue;
			}
			$fullPath = str_replace("\\", "/", $entry->getPathname());
			$relativePath = "src/" . ltrim(substr($fullPath, strlen(str_replace("\\", "/", $srcRoot))), "/");
			$actualCount++;

			if(!isset($files[$relativePath])){
				self::abort("Unregistered PHP file detected: " . $relativePath);
			}

			$content = file_get_contents($fullPath);
			if(!is_string($content)){
				self::abort("Unable to read protected file: " . $relativePath);
			}

			self::assertCreditHeader($relativePath, $content);

			$digest = hash("sha256", $content);
			if(!hash_equals($files[$relativePath], $digest)){
				self::abort("Integrity mismatch detected in: " . $relativePath);
			}
		}

		if($actualCount !== count($files)){
			self::abort("Protected PHP file count mismatch.");
		}

		self::$verifiedDigests = $files;
		self::$verifiedPaths = array_keys($files);
		self::$bootVerified = true;
	}

	public static function verifyCheckpoint() : void{
		if(!self::$bootVerified){
			self::verifyBoot();
			return;
		}

		$rootPath = self::resolveRootPath();
		self::assertBrandAndFolder($rootPath);

		$total = count(self::$verifiedPaths);
		if($total === 0){
			self::abort("Integrity state is empty.");
		}

		$batch = 12;
		for($i = 0; $i < $batch; $i++){
			$rel = self::$verifiedPaths[self::$spotCursor % $total];
			self::$spotCursor++;
			$content = file_get_contents($rootPath . $rel);
			if(!is_string($content)){
				self::abort("Protected file missing at runtime: " . $rel);
			}
			self::assertCreditHeader($rel, $content);
			if(!hash_equals(self::$verifiedDigests[$rel], hash("sha256", $content))){
				self::abort("Runtime modification detected in: " . $rel);
			}
		}
	}

	public static function computeManifestSignature(array $files) : string{
		ksort($files);
		return hash_hmac("sha256", (string) json_encode($files, JSON_UNESCAPED_SLASHES), Brand::signatureKey());
	}

	private static function assertBrandAndFolder(string $rootPath) : void{
		if(Brand::NAME !== "Axiom" || Brand::WEBSITE !== "axiommc.bond" || Brand::CORE_DIRECTORY !== "Axiom"){
			self::abort("Axiom brand constants were altered.");
		}
		if(!defined("pocketmine\\NAME") || \pocketmine\NAME !== "Axiom"){
			self::abort("Core server NAME constant must remain Axiom.");
		}

		$srcDir = rtrim($rootPath, "/\\") . DIRECTORY_SEPARATOR . "src";
		if(!is_dir($srcDir)){
			self::abort("Missing src directory.");
		}

		$entries = @scandir($srcDir);
		if(!is_array($entries) || !in_array("Axiom", $entries, true)){
			self::abort("Required internal folder src/Axiom is missing or renamed.");
		}

		$axiomDir = $srcDir . DIRECTORY_SEPARATOR . "Axiom";
		if(!is_dir($axiomDir) || !is_file($axiomDir . DIRECTORY_SEPARATOR . "Brand.php")){
			self::abort("Axiom core folder structure is invalid.");
		}

		$pharRunning = class_exists(Phar::class, false) ? Phar::running(false) : "";
		if($pharRunning !== ""){
			$phar = new Phar($pharRunning);
			$meta = $phar->getMetadata();
			if(!is_array($meta) || ($meta["name"] ?? "") !== "Axiom" || ($meta["website"] ?? "") !== "axiommc.bond"){
				self::abort("PHAR package metadata does not match Axiom (axiommc.bond).");
			}
		}
	}

	private static function assertCreditHeader(string $relativePath, string $content) : void{
		$head = substr($content, 0, 260);
		if(strpos($head, "Axiom") === false || strpos($head, "axiommc.bond") === false){
			self::abort("Required Axiom (axiommc.bond) credit missing in: " . $relativePath);
		}
	}

	private static function resolveRootPath() : string{
		if(defined("pocketmine\\PATH")){
			$p = (string) \pocketmine\PATH;
			return str_ends_with($p, "/") || str_ends_with($p, "\\") ? $p : $p . "/";
		}
		return str_replace("\\", "/", dirname(__DIR__, 3)) . "/";
	}

	private static function abort(string $reason) : never{
		$msg = "[CRITICAL] Axiom Integrity Failure: " . $reason . " (Expected Axiom / axiommc.bond)\n";
		if(defined("STDERR")){
			@fwrite(STDERR, $msg);
		}else{
			echo $msg;
		}
		throw new RuntimeException($msg);
	}
}
