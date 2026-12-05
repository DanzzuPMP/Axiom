<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom;

use Logger;
use pocketmine\utils\Config;
use function array_is_list;
use function array_key_exists;
use function count;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function implode;
use function is_array;
use function is_bool;
use function is_file;
use function is_string;
use function preg_match;
use function preg_split;
use function rtrim;
use function trim;
use function yaml_parse;
use const pocketmine\RESOURCE_PATH;

/**
 * Non-destructive config migrator for existing Axiom installations.
 * Appends any newly introduced fields in pocketmine.yml, server.properties, and axiom.yml
 * when upgrading Axiom without overwriting user customizations.
 */
final class ConfigUpdater{

	/**
	 * Checks existing server.properties BEFORE Config loads defaults so missing lines
	 * can be appended cleanly with comments without stripping user formatting.
	 *
	 * @param array<string, mixed> $defaults
	 */
	public static function migratePropertiesFile(string $filePath, array $defaults, ?Logger $logger = null) : int{
		if(!is_file($filePath)){
			return 0;
		}
		$raw = @file_get_contents($filePath);
		if(!is_string($raw)){
			return 0;
		}

		$existingKeys = [];
		$lines = preg_split('/\r?\n/', $raw) ?: [];
		foreach($lines as $line){
			$trimmed = trim($line);
			if($trimmed === "" || $trimmed[0] === "#" || $trimmed[0] === ";"){
				continue;
			}
			if(preg_match('/^([^=:\s]+)\s*[=:]/', $trimmed, $m) === 1){
				$existingKeys[$m[1]] = true;
			}
		}

		$appendLines = [];
		foreach($defaults as $key => $value){
			if(isset($existingKeys[$key])){
				continue;
			}
			if(is_bool($value)){
				$valStr = $value ? "on" : "off";
			}else{
				$valStr = (string) $value;
			}
			$appendLines[] = $key . "=" . $valStr;
		}

		if($appendLines === []){
			return 0;
		}

		$base = rtrim($raw, "\r\n");
		$suffix = "\n\n# Added automatically by Axiom update\n" . implode("\n", $appendLines) . "\n";
		@file_put_contents($filePath, $base . $suffix);

		$count = count($appendLines);
		$logger?->info("[Axiom] Auto-updated server.properties (+$count new option(s), existing values preserved).");
		return $count;
	}

	/**
	 * Recursively merges missing default keys from a bundled YAML template into an existing Config.
	 */
	public static function migrateYamlConfig(Config $config, string $templatePath, string $label, ?Logger $logger = null) : int{
		if(!file_exists($templatePath)){
			return 0;
		}
		$rawTemplate = @file_get_contents($templatePath);
		if(!is_string($rawTemplate) || $rawTemplate === ""){
			return 0;
		}

		$parsedTemplate = @yaml_parse($rawTemplate);
		if(!is_array($parsedTemplate)){
			return 0;
		}

		$current = $config->getAll();
		$added = 0;
		$merged = self::mergeMissingRecursive($current, $parsedTemplate, $added);
		if($added > 0){
			$config->setAll($merged);
			$config->save();
			$logger?->info("[Axiom] Auto-updated $label (+$added new option(s), existing values preserved).");
		}
		return $added;
	}

	/**
	 * @param array<mixed> $current
	 * @param array<mixed> $template
	 * @return array<mixed>
	 */
	private static function mergeMissingRecursive(array $current, array $template, int &$added) : array{
		foreach($template as $key => $val){
			if(!array_key_exists($key, $current)){
				$current[$key] = $val;
				++$added;
				continue;
			}

			if(is_array($current[$key]) && is_array($val)){
				// Preserve sequential user lists (e.g. anti-xray.worlds, anti-ddos.whitelist)
				if(array_is_list($val) || array_is_list($current[$key])){
					continue;
				}
				$current[$key] = self::mergeMissingRecursive($current[$key], $val, $added);
			}
		}
		return $current;
	}

	public static function resolveAxiomTemplate(string $lang) : string{
		$path = RESOURCE_PATH . "axiom_$lang.yml";
		if(file_exists($path)){
			return $path;
		}
		return RESOURCE_PATH . "axiom_eng.yml";
	}
}
