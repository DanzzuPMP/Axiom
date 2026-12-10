<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\thread;

use pmmp\thread\ThreadSafe;
use pmmp\thread\ThreadSafeArray;
use function array_map;
use function array_pop;
use function class_alias;
use function class_exists;
use function count;
use function dirname;
use function explode;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function function_exists;
use function getmypid;
use function implode;
use function interface_exists;
use function is_array;
use function is_dir;
use function is_file;
use function method_exists;
use function mkdir;
use function mt_rand;
use function preg_match;
use function rename;
use function rtrim;
use function sha1;
use function spl_autoload_register;
use function str_replace;
use function stripos;
use function strpos;
use function strrpos;
use function substr;
use function sys_get_temp_dir;
use function token_get_all;
use function trait_exists;
use function trim;
use function var_export;
use const DIRECTORY_SEPARATOR;
use const T_COMMENT;
use const T_AS;
use const T_CONST;
use const T_CURLY_OPEN;
use const T_DIR;
use const T_DOC_COMMENT;
use const T_DOLLAR_OPEN_CURLY_BRACES;
use const T_DOUBLE_COLON;
use const T_ENCAPSED_AND_WHITESPACE;
use const T_FILE;
use const T_FOREACH;
use const T_FUNCTION;
use const T_NAME_FULLY_QUALIFIED;
use const T_NEW;
use const T_NS_SEPARATOR;
use const T_NULLSAFE_OBJECT_OPERATOR;
use const T_OBJECT_OPERATOR;
use const T_START_HEREDOC;
use const T_STRING;
use const T_USE;
use const T_VARIABLE;
use const T_WHITESPACE;
use ReflectionClass;

class ThreadSafeClassLoader extends ThreadSafe{

	private $fallbackLookup;
	private $psr4Lookup;

	public function __construct(){
		$this->fallbackLookup = new ThreadSafeArray();
		$this->psr4Lookup = new ThreadSafeArray();
	}

	protected function normalizePath(string $path) : string{
		$parts = explode("://", $path, 2);
		if(count($parts) === 2){
			return $parts[0] . "://" . str_replace('/', DIRECTORY_SEPARATOR, $parts[1]);
		}
		return str_replace('/', DIRECTORY_SEPARATOR, $parts[0]);
	}

	public function addPath(string $namespacePrefix, string $path, bool $prepend = false) : void{
		$path = $this->normalizePath($path);
		if($namespacePrefix === '' || $namespacePrefix === '\\'){
			$this->fallbackLookup->synchronized(function() use ($path, $prepend) : void{
				$this->appendOrPrependLookupEntry($this->fallbackLookup, $path, $prepend);
			});
		}else{
			$namespacePrefix = trim($namespacePrefix, '\\') . '\\';
			$this->psr4Lookup->synchronized(function() use ($namespacePrefix, $path, $prepend) : void{
				$list = $this->psr4Lookup[$namespacePrefix] ?? null;
				if($list === null){
					$list = $this->psr4Lookup[$namespacePrefix] = new ThreadSafeArray();
				}
				$this->appendOrPrependLookupEntry($list, $path, $prepend);
			});
		}
	}

	protected function appendOrPrependLookupEntry(ThreadSafeArray $list, string $entry, bool $prepend) : void{
		if($prepend){
			$entries = $this->getAndRemoveLookupEntries($list);
			$list[] = $entry;
			foreach($entries as $removedEntry){
				$list[] = $removedEntry;
			}
		}else{
			$list[] = $entry;
		}
	}

	protected function getAndRemoveLookupEntries(ThreadSafeArray $list) : array{
		$entries = [];
		while(($entry = $list->shift()) !== null){
			$entries[] = $entry;
		}
		return $entries;
	}

	public function register(bool $prepend = false) : bool{
		return spl_autoload_register(function(string $name) : void{
			$this->loadClass($name);
		}, true, $prepend);
	}

	private const LEGACY_CLASS_ALIASES = [
		"pocketmine\\Permission" => "pocketmine\\permission\\Permission",
		"pocketmine\\level\\generator\\biome\\Biome" => "pocketmine\\level\\biome\\Biome",
		"pocketmine\\network\\protocol\\Info" => "pocketmine\\network\\mcpe\\protocol\\ProtocolInfo",
		"pocketmine\\utils\\CallbackTask" => "pocketmine\\scheduler\\CallbackTask",
		"pocketmine\\nbt\\tag\\Enum" => "pocketmine\\nbt\\tag\\ListTag",
		"pocketmine\\network\\protocol\\TextPacket" => "pocketmine\\network\\mcpe\\protocol\\TextPacket",
		"pocketmine\\network\\protocol\\AnimatePacket" => "pocketmine\\network\\mcpe\\protocol\\AnimatePacket",
		"pocketmine\\network\\protocol\\RespawnPacket" => "pocketmine\\network\\mcpe\\protocol\\RespawnPacket",
		"pocketmine\\network\\protocol\\MobEquipmentPacket" => "pocketmine\\network\\mcpe\\protocol\\MobEquipmentPacket",
		"pocketmine\\network\\protocol\\MobArmorEquipmentPacket" => "pocketmine\\network\\mcpe\\protocol\\MobArmorEquipmentPacket",
		"pocketmine\\network\\protocol\\ContainerOpenPacket" => "pocketmine\\network\\mcpe\\protocol\\ContainerOpenPacket",
		"pocketmine\\network\\protocol\\ContainerClosePacket" => "pocketmine\\network\\mcpe\\protocol\\ContainerClosePacket",
		"pocketmine\\network\\protocol\\ContainerSetContentPacket" => "pocketmine\\network\\mcpe\\protocol\\InventoryContentPacket",
		"pocketmine\\network\\protocol\\ContainerSetSlotPacket" => "pocketmine\\network\\mcpe\\protocol\\InventorySlotPacket",
		"pocketmine\\network\\protocol\\TakeItemEntityPacket" => "pocketmine\\network\\mcpe\\protocol\\TakeItemActorPacket",
		"pocketmine\\network\\protocol\\TileEntityDataPacket" => "pocketmine\\network\\mcpe\\protocol\\BlockActorDataPacket",
		"pocketmine\\network\\protocol\\TransferPacket" => "pocketmine\\network\\mcpe\\protocol\\TransferPacket",
		"pocketmine\\network\\protocol\\SetTitlePacket" => "pocketmine\\network\\mcpe\\protocol\\SetTitlePacket",
		"pocketmine\\network\\protocol\\PlaySoundPacket" => "pocketmine\\network\\mcpe\\protocol\\PlaySoundPacket",
		"pocketmine\\network\\protocol\\LevelEventPacket" => "pocketmine\\network\\mcpe\\protocol\\LevelEventPacket",
		"pocketmine\\network\\protocol\\LevelSoundEventPacket" => "pocketmine\\network\\mcpe\\protocol\\LevelSoundEventPacket",
		"pocketmine\\network\\protocol\\SpawnExperienceOrbPacket" => "pocketmine\\network\\mcpe\\protocol\\SpawnExperienceOrbPacket",
		"pocketmine\\network\\protocol\\BossEventPacket" => "pocketmine\\network\\mcpe\\protocol\\BossEventPacket",
		"pocketmine\\network\\protocol\\ChunkRadiusUpdatedPacket" => "pocketmine\\network\\mcpe\\protocol\\ChunkRadiusUpdatedPacket",
		"pocketmine\\network\\protocol\\ModalFormRequestPacket" => "pocketmine\\network\\mcpe\\protocol\\ModalFormRequestPacket",
		"pocketmine\\network\\protocol\\ModalFormResponsePacket" => "pocketmine\\network\\mcpe\\protocol\\ModalFormResponsePacket",
	];

	public function loadClass(string $name) : bool{
		$path = $this->findClass($name);
		if($path === null){
			$aliasTarget = self::LEGACY_CLASS_ALIASES[$name] ?? null;
			if($aliasTarget !== null && (class_exists($aliasTarget) || interface_exists($aliasTarget) || trait_exists($aliasTarget))){
				class_alias($aliasTarget, $name);
				return true;
			}
			// Fallback for case-mismatched pocketmine\* namespaces on case-sensitive filesystems (e.g. pocketmine\Item\Item)
			if(strpos($name, "\\") !== false && stripos($name, "pocketmine\\") === 0){
				$canonical = $this->resolveCaseInsensitivePocketMineClass($name);
				if($canonical !== null && (class_exists($canonical) || interface_exists($canonical) || trait_exists($canonical))){
					if($canonical !== $name){
						class_alias($canonical, $name);
					}
					return true;
				}
			}
			return false;
		}
		include($this->resolveCompatIncludePath($name, $path));
		if(!class_exists($name, false) && !interface_exists($name, false) && !trait_exists($name, false)){
			return false;
		}

		if(method_exists($name, "onClassLoaded") && (new ReflectionClass($name))->getMethod("onClassLoaded")->isStatic()){
			$name::onClassLoaded();
		}

		return true;
	}

	private function resolveCaseInsensitivePocketMineClass(string $name) : ?string{
		$parts = explode("\\", $name);
		$baseName = array_pop($parts);
		if($baseName === null || $parts === []){
			return null;
		}
		$lowerParts = array_map("\\strtolower", $parts);
		$relDir = implode(DIRECTORY_SEPARATOR, $lowerParts);
		foreach($this->fallbackLookup as $root){
			$candidate = $root . DIRECTORY_SEPARATOR . $relDir . DIRECTORY_SEPARATOR . $baseName . ".php";
			if(file_exists($candidate)){
				return implode("\\", $lowerParts) . "\\" . $baseName;
			}
		}
		return null;
	}

	private function resolveCompatIncludePath(string $name, string $path) : string{
		if(
			substr($name, 0, 11) === "pocketmine\\" ||
			substr($name, 0, 7) === "raklib\\" ||
			substr($name, 0, 5) === "pmmp\\" ||
			substr($name, 0, 6) === "Axiom\\" ||
			!function_exists("token_get_all")
		){
			return $path;
		}
		$code = @file_get_contents($path);
		if($code === false){
			return $path;
		}
		$needBraceFix = strpos($code, "{") !== false && preg_match('/(?:\$[a-zA-Z0-9_\x80-\xff]+|\]|->\s*[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*)\s*\{/', $code) === 1;
		$needAsyncTaskFix = preg_match('/\bextends\s+[\\\\A-Za-z0-9_]*AsyncTask\b/', $code) === 1 && strpos($code, "compatThreadSafe(") === false;
		$needPhp7FuncFix = preg_match('/\b(?:foreach|arsort|asort|sort|rsort|ksort|krsort|each|create_function|max|min|count|strlen|strtolower|strtoupper|substr|strpos|stripos|strrpos|trim|ltrim|rtrim|explode|implode|str_replace|str_ireplace|preg_match|preg_replace|array_keys|array_values|array_key_exists|in_array)\s*\(/i', $code) === 1;
		if(!$needBraceFix && !$needAsyncTaskFix && !$needPhp7FuncFix){
			return $path;
		}
		$rewritten = $code;
		$changed = false;
		if($needBraceFix){
			$braceRes = self::rewriteLegacyOffsetBraces($rewritten, $path);
			if($braceRes !== null){
				$rewritten = $braceRes;
				$changed = true;
			}
		}
		if($needAsyncTaskFix){
			$asyncRes = self::rewriteLegacyAsyncTaskProps($rewritten, $path);
			if($asyncRes !== null){
				$rewritten = $asyncRes;
				$changed = true;
			}
		}
		if($needPhp7FuncFix){
			$funcRes = self::rewriteLegacyPhp7Calls($rewritten, $path);
			if($funcRes !== null){
				$rewritten = $funcRes;
				$changed = true;
			}
		}
		if(!$changed){
			return $path;
		}
		$pharUrl = self::extractPharUrl($path);
		if($pharUrl !== null && stripos($rewritten, "Phar") !== false){
			$pharRes = self::rewriteLegacyPharRunning($rewritten, $pharUrl);
			if($pharRes !== null){
				$rewritten = $pharRes;
			}
		}
		$cacheDir = rtrim(sys_get_temp_dir(), "\\/") . DIRECTORY_SEPARATOR . "axiom_phpcompat";
		if(!is_dir($cacheDir)){
			@mkdir($cacheDir, 0777, true);
		}
		$cacheFile = $cacheDir . DIRECTORY_SEPARATOR . sha1("v4\0" . $path . "\0" . $code) . ".php";
		if(!is_file($cacheFile)){
			$tmpFile = $cacheFile . "." . getmypid() . "." . mt_rand() . ".tmp";
			if(@file_put_contents($tmpFile, $rewritten) !== false){
				@rename($tmpFile, $cacheFile);
			}
		}
		return is_file($cacheFile) ? $cacheFile : $path;
	}

	private static function extractPharUrl(string $origPath) : ?string{
		if(stripos($origPath, "phar://") === 0 && preg_match('#^(phar://.+?\.phar)(?:/|$)#i', $origPath, $m) === 1){
			return $m[1];
		}
		return null;
	}

	private static function rewriteLegacyPharRunning(string $code, string $pharUrl) : ?string{
		$tokens = @token_get_all($code);
		if(!is_array($tokens)){
			return null;
		}
		$count = count($tokens);
		$changed = false;
		$out = [];
		$nextSig = static function(int $idx) use ($tokens, $count) : ?int{
			for($j = $idx + 1; $j < $count; $j++){
				$t = $tokens[$j];
				if(!is_array($t) || ($t[0] !== T_WHITESPACE && $t[0] !== T_COMMENT && $t[0] !== T_DOC_COMMENT)){
					return $j;
				}
			}
			return null;
		};
		$pharLiteral = var_export($pharUrl, true);
		for($i = 0; $i < $count; $i++){
			$tok = $tokens[$i];
			$text = is_array($tok) ? $tok[1] : $tok;
			$id = is_array($tok) ? $tok[0] : null;
			if(($id === T_STRING && strcasecmp($text, "Phar") === 0) || ($id === T_NAME_FULLY_QUALIFIED && strcasecmp($text, "\\Phar") === 0)){
				$iColon = $nextSig($i);
				$iMethod = $iColon !== null ? $nextSig($iColon) : null;
				$iOpen = $iMethod !== null ? $nextSig($iMethod) : null;
				if(
					$iColon !== null && is_array($tokens[$iColon]) && $tokens[$iColon][0] === T_DOUBLE_COLON &&
					$iMethod !== null && is_array($tokens[$iMethod]) && $tokens[$iMethod][0] === T_STRING && strcasecmp($tokens[$iMethod][1], "running") === 0 &&
					$iOpen !== null && $tokens[$iOpen] === "("
				){
					// Preserve Phar::running() / Phar::running(false) for phar plugins cached in axiom_phpcompat
					$afterOpen = $nextSig($iOpen);
					$out[] = "\\Axiom\\Compat\\LegacyPhpCompat::pharRunning(" . $pharLiteral;
					if($afterOpen !== null && $tokens[$afterOpen] !== ")"){
						$out[] = ", ";
					}
					$i = $iOpen;
					$changed = true;
					continue;
				}
			}
			$out[] = $text;
		}
		return $changed ? implode("", $out) : null;
	}

	/**
	 * Rewrites unqualified/root calls to PHP 7->8 sensitive built-in functions in legacy plugin files
	 * so null/non-array arguments or removed PHP 7 functions like each()/create_function() behave safely.
	 */
	private static function rewriteLegacyPhp7Calls(string $code, string $origPath) : ?string{
		$tokens = @token_get_all($code);
		if(!is_array($tokens)){
			return null;
		}
		$count = count($tokens);
		$changed = false;
		$out = [];
		$prevSig = null;
		$prevPrevSig = null;

		$nextSig = static function(int $idx) use ($tokens, $count) : ?int{
			for($j = $idx + 1; $j < $count; $j++){
				$t = $tokens[$j];
				if(!is_array($t) || ($t[0] !== T_WHITESPACE && $t[0] !== T_COMMENT && $t[0] !== T_DOC_COMMENT)){
					return $j;
				}
			}
			return null;
		};

		for($i = 0; $i < $count; $i++){
			$tok = $tokens[$i];
			$text = is_array($tok) ? $tok[1] : $tok;
			$id = is_array($tok) ? $tok[0] : null;

			if($id === T_DIR){
				$out[] = var_export(dirname($origPath), true);
			}elseif($id === T_FILE){
				$out[] = var_export($origPath, true);
			}elseif($id === T_FOREACH){
				$iOpen = $nextSig($i);
				if($iOpen !== null && $tokens[$iOpen] === "("){
					$depth = 0;
					$asIdx = null;
					for($k = $iOpen + 1; $k < $count; $k++){
						$tk = $tokens[$k];
						if($tk === "(") $depth++;
						elseif($tk === ")"){
							if($depth === 0) break;
							$depth--;
						}elseif($depth === 0 && is_array($tk) && $tk[0] === T_AS){
							$asIdx = $k;
							break;
						}
					}
					if($asIdx !== null){
						$afterAs = $nextSig($asIdx);
						$isByRef = ($afterAs !== null && $tokens[$afterAs] === "&");
						if(!$isByRef){
							$out[] = $text;
							for($k = $i + 1; $k <= $iOpen; $k++){
								$tk = $tokens[$k];
								$out[] = is_array($tk) ? $tk[1] : $tk;
							}
							$out[] = "\\Axiom\\Compat\\LegacyPhpCompat::iterable(";
							for($k = $iOpen + 1; $k < $asIdx; $k++){
								$tk = $tokens[$k];
								if(is_array($tk) && $tk[0] === T_DIR){
									$out[] = var_export(dirname($origPath), true);
								}elseif(is_array($tk) && $tk[0] === T_FILE){
									$out[] = var_export($origPath, true);
								}else{
									$out[] = is_array($tk) ? $tk[1] : $tk;
								}
							}
							$out[] = ") ";
							$out[] = is_array($tokens[$asIdx]) ? $tokens[$asIdx][1] : $tokens[$asIdx];
							$i = $asIdx;
							$changed = true;
							if(!is_array($tokens[$asIdx]) || ($tokens[$asIdx][0] !== T_WHITESPACE && $tokens[$asIdx][0] !== T_COMMENT && $tokens[$asIdx][0] !== T_DOC_COMMENT)){
								$prevPrevSig = $prevSig;
								$prevSig = $asIdx;
							}
							continue;
						}
					}
				}
				$out[] = $text;
			}elseif($id === T_STRING || $id === T_NAME_FULLY_QUALIFIED){
				$lowerFn = \strtolower(ltrim($text, "\\"));
				if(isset(\Axiom\Compat\LegacyPhpCompat::WRAPPED_FUNCTIONS[$lowerFn])){
					$next = $nextSig($i);
					$prevTok = $prevSig !== null ? $tokens[$prevSig] : null;
					$prevId = is_array($prevTok) ? $prevTok[0] : null;
					$prevPrevTok = $prevPrevSig !== null ? $tokens[$prevPrevSig] : null;
					$prevPrevId = is_array($prevPrevTok) ? $prevPrevTok[0] : null;

					$blocked =
						$prevId === T_OBJECT_OPERATOR ||
						$prevId === T_NULLSAFE_OBJECT_OPERATOR ||
						$prevId === T_DOUBLE_COLON ||
						$prevId === T_FUNCTION ||
						$prevId === T_NEW ||
						$prevId === T_CONST ||
						$prevId === T_USE ||
						($prevTok === "&" && $prevPrevId === T_FUNCTION) ||
						($id === T_STRING && $prevId === T_NS_SEPARATOR && $prevPrevId !== null);

					if(!$blocked && $next !== null && $tokens[$next] === "("){
						$out[] = "\\Axiom\\Compat\\LegacyPhpCompat::" . $lowerFn;
						$changed = true;
					}else{
						$out[] = $text;
					}
				}else{
					$out[] = $text;
				}
			}else{
				$out[] = $text;
			}

			if(!is_array($tok) || ($tok[0] !== T_WHITESPACE && $tok[0] !== T_COMMENT && $tok[0] !== T_DOC_COMMENT)){
				$prevPrevSig = $prevSig;
				$prevSig = $i;
			}
		}

		return $changed ? implode("", $out) : null;
	}

	/**
	 * Wraps simple $this->prop = <expr>; assignments in legacy plugin AsyncTask subclasses
	 * so PHP arrays / non-ThreadSafe values become pmmpthread-compatible automatically.
	 */
	private static function rewriteLegacyAsyncTaskProps(string $code, string $origPath) : ?string{
		$tokens = @token_get_all($code);
		if(!is_array($tokens)){
			return null;
		}
		$count = count($tokens);
		$changed = false;
		$out = [];
		$nextSig = static function(int $idx) use ($tokens, $count) : ?int{
			for($j = $idx + 1; $j < $count; $j++){
				$t = $tokens[$j];
				if(!is_array($t) || ($t[0] !== T_WHITESPACE && $t[0] !== T_COMMENT && $t[0] !== T_DOC_COMMENT)){
					return $j;
				}
			}
			return null;
		};

		for($i = 0; $i < $count; $i++){
			$tok = $tokens[$i];
			$text = is_array($tok) ? $tok[1] : $tok;
			$id = is_array($tok) ? $tok[0] : null;
			if($id === T_DIR){
				$out[] = var_export(dirname($origPath), true);
				continue;
			}
			if($id === T_FILE){
				$out[] = var_export($origPath, true);
				continue;
			}
			if($id === T_VARIABLE && $text === '$this'){
				$iOp = $nextSig($i);
				$iProp = $iOp !== null ? $nextSig($iOp) : null;
				$iEq = $iProp !== null ? $nextSig($iProp) : null;
				if(
					$iOp !== null && is_array($tokens[$iOp]) && $tokens[$iOp][0] === T_OBJECT_OPERATOR &&
					$iProp !== null && is_array($tokens[$iProp]) && $tokens[$iProp][0] === T_STRING &&
					$iEq !== null && $tokens[$iEq] === "="
				){
					$iRhs = $nextSig($iEq);
					// Skip reference assignments (= &)
					if($iRhs !== null && $tokens[$iRhs] !== "&"){
						// Scan expression until ";" at balanced bracket depth 0
						$pDepth = 0;
						$bDepth = 0;
						$cDepth = 0;
						$endIdx = null;
						for($k = $iEq + 1; $k < $count; $k++){
							$tk = $tokens[$k];
							if($tk === "(") $pDepth++;
							elseif($tk === ")") $pDepth--;
							elseif($tk === "[") $bDepth++;
							elseif($tk === "]") $bDepth--;
							elseif($tk === "{" || (is_array($tk) && ($tk[0] === T_CURLY_OPEN || $tk[0] === T_DOLLAR_OPEN_CURLY_BRACES))) $cDepth++;
							elseif($tk === "}") $cDepth--;
							elseif($tk === ";" && $pDepth === 0 && $bDepth === 0 && $cDepth === 0){
								$endIdx = $k;
								break;
							}
						}
						if($endIdx !== null){
							for($k = $i; $k <= $iEq; $k++){
								$tk = $tokens[$k];
								$out[] = is_array($tk) ? $tk[1] : $tk;
							}
							$out[] = " \\pocketmine\\scheduler\\AsyncTask::compatThreadSafe(";
							for($k = $iEq + 1; $k < $endIdx; $k++){
								$tk = $tokens[$k];
								if(is_array($tk) && $tk[0] === T_DIR){
									$out[] = var_export(dirname($origPath), true);
								}elseif(is_array($tk) && $tk[0] === T_FILE){
									$out[] = var_export($origPath, true);
								}else{
									$out[] = is_array($tk) ? $tk[1] : $tk;
								}
							}
							$out[] = ");";
							$i = $endIdx;
							$changed = true;
							continue;
						}
					}
				}
			}
			$out[] = $text;
		}
		return $changed ? implode("", $out) : null;
	}

	private static function rewriteLegacyOffsetBraces(string $code, string $origPath) : ?string{
		$tokens = @token_get_all($code);
		if(!is_array($tokens)){
			return null;
		}
		$count = count($tokens);
		$prevSigIdx = null;
		$prevPrevSigIdx = null;
		$braceStack = [];
		$braceChanged = false;
		$out = [];

		for($i = 0; $i < $count; $i++){
			$tok = $tokens[$i];
			$text = is_array($tok) ? $tok[1] : $tok;
			$id = is_array($tok) ? $tok[0] : null;

			if($id === T_DIR){
				$out[] = var_export(dirname($origPath), true);
			}elseif($id === T_FILE){
				$out[] = var_export($origPath, true);
			}elseif($tok === "{"){
				$isOffset = false;
				if($prevSigIdx !== null){
					$pt = $tokens[$prevSigIdx];
					$pid = is_array($pt) ? $pt[0] : null;
					$ppt = $prevPrevSigIdx !== null ? $tokens[$prevPrevSigIdx] : null;
					$ppid = is_array($ppt) ? $ppt[0] : null;
					if($pid === T_VARIABLE){
						if($ppid !== T_ENCAPSED_AND_WHITESPACE && $ppt !== '"' && $ppid !== T_START_HEREDOC){
							$isOffset = true;
						}
					}elseif($pt === "]"){
						if($ppid !== T_ENCAPSED_AND_WHITESPACE && $ppt !== '"'){
							$isOffset = true;
						}
					}elseif($pid === T_STRING && ($ppid === T_OBJECT_OPERATOR || $ppid === T_NULLSAFE_OBJECT_OPERATOR)){
						$isOffset = true;
					}
				}
				$braceStack[] = $isOffset;
				if($isOffset){
					$out[] = "[";
					$braceChanged = true;
				}else{
					$out[] = "{";
				}
			}elseif($tok === "}"){
				$wasOffset = !empty($braceStack) ? \array_pop($braceStack) : false;
				if($wasOffset){
					$out[] = "]";
					$braceChanged = true;
				}else{
					$out[] = "}";
				}
			}elseif($id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES){
				$braceStack[] = false;
				$out[] = $text;
			}else{
				$out[] = $text;
			}

			if(!is_array($tok) || ($tok[0] !== T_WHITESPACE && $tok[0] !== T_COMMENT && $tok[0] !== T_DOC_COMMENT)){
				$prevPrevSigIdx = $prevSigIdx;
				$prevSigIdx = $i;
			}
		}

		return $braceChanged ? implode("", $out) : null;
	}

	public function findClass(string $name) : ?string{
		$baseName = str_replace("\\", DIRECTORY_SEPARATOR, $name);

		foreach($this->fallbackLookup as $path){
			$filename = $path . DIRECTORY_SEPARATOR . $baseName . ".php";
			if(file_exists($filename)){
				return $filename;
			}
		}

		
		$logicalPathPsr4 = $baseName . ".php";

		return $this->psr4Lookup->synchronized(function() use ($name, $logicalPathPsr4) : ?string{
			$subPath = $name;
			while(false !== $lastPos = strrpos($subPath, '\\')){
				$subPath = substr($subPath, 0, $lastPos);
				$search = $subPath . '\\';
				$lookup = $this->psr4Lookup[$search] ?? null;
				if($lookup !== null){
					$pathEnd = DIRECTORY_SEPARATOR . substr($logicalPathPsr4, $lastPos + 1);
					foreach($lookup as $dir){
						if(file_exists($file = $dir . $pathEnd)){
							return $file;
						}
					}
				}
			}
			return null;
		});
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
