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
use const T_CURLY_OPEN;
use const T_DIR;
use const T_DOC_COMMENT;
use const T_DOLLAR_OPEN_CURLY_BRACES;
use const T_ENCAPSED_AND_WHITESPACE;
use const T_FILE;
use const T_NULLSAFE_OBJECT_OPERATOR;
use const T_OBJECT_OPERATOR;
use const T_START_HEREDOC;
use const T_STRING;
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
		if(!$needBraceFix && !$needAsyncTaskFix){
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
		if(!$changed){
			return $path;
		}
		$cacheDir = rtrim(sys_get_temp_dir(), "\\/") . DIRECTORY_SEPARATOR . "axiom_phpcompat";
		if(!is_dir($cacheDir)){
			@mkdir($cacheDir, 0777, true);
		}
		$cacheFile = $cacheDir . DIRECTORY_SEPARATOR . sha1($path . "\0" . $code) . ".php";
		if(!is_file($cacheFile)){
			$tmpFile = $cacheFile . "." . getmypid() . "." . mt_rand() . ".tmp";
			if(@file_put_contents($tmpFile, $rewritten) !== false){
				@rename($tmpFile, $cacheFile);
			}
		}
		return is_file($cacheFile) ? $cacheFile : $path;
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
