<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Compat;

use Closure;
use function array_key_exists as php_array_key_exists;
use function array_keys as php_array_keys;
use function array_values as php_array_values;
use function arsort as php_arsort;
use function asort as php_asort;
use function count as php_count;
use function current;
use function explode as php_explode;
use function implode as php_implode;
use function in_array as php_in_array;
use function is_array;
use function is_countable;
use function key;
use function krsort as php_krsort;
use function ksort as php_ksort;
use function ltrim as php_ltrim;
use function max as php_max;
use function min as php_min;
use function next;
use function preg_match as php_preg_match;
use function preg_replace as php_preg_replace;
use function rsort as php_rsort;
use function rtrim as php_rtrim;
use function sort as php_sort;
use function str_ireplace as php_str_ireplace;
use function str_replace as php_str_replace;
use function stripos as php_stripos;
use function strlen as php_strlen;
use function strpos as php_strpos;
use function strrpos as php_strrpos;
use function strtolower as php_strtolower;
use function strtoupper as php_strtoupper;
use function substr as php_substr;
use function trim as php_trim;

/**
 * Runtime compatibility shims allowing legacy PHP 5/7 PocketMine plugins
 * to run cleanly on PHP 8.2+ without fatal TypeErrors or removed functions.
 */
final class LegacyPhpCompat{

	public const WRAPPED_FUNCTIONS = [
		"arsort" => true,
		"asort" => true,
		"sort" => true,
		"rsort" => true,
		"ksort" => true,
		"krsort" => true,
		"each" => true,
		"create_function" => true,
		"max" => true,
		"min" => true,
		"count" => true,
		"strlen" => true,
		"strtolower" => true,
		"strtoupper" => true,
		"substr" => true,
		"strpos" => true,
		"stripos" => true,
		"strrpos" => true,
		"trim" => true,
		"ltrim" => true,
		"rtrim" => true,
		"explode" => true,
		"implode" => true,
		"str_replace" => true,
		"str_ireplace" => true,
		"preg_match" => true,
		"preg_replace" => true,
		"array_keys" => true,
		"array_values" => true,
		"array_key_exists" => true,
		"in_array" => true,
	];

	public static function arsort(&$array, int $flags = SORT_REGULAR) : bool{
		return is_array($array) ? php_arsort($array, $flags) : false;
	}

	public static function asort(&$array, int $flags = SORT_REGULAR) : bool{
		return is_array($array) ? php_asort($array, $flags) : false;
	}

	public static function sort(&$array, int $flags = SORT_REGULAR) : bool{
		return is_array($array) ? php_sort($array, $flags) : false;
	}

	public static function rsort(&$array, int $flags = SORT_REGULAR) : bool{
		return is_array($array) ? php_rsort($array, $flags) : false;
	}

	public static function ksort(&$array, int $flags = SORT_REGULAR) : bool{
		return is_array($array) ? php_ksort($array, $flags) : false;
	}

	public static function krsort(&$array, int $flags = SORT_REGULAR) : bool{
		return is_array($array) ? php_krsort($array, $flags) : false;
	}

	/**
	 * Polyfill for PHP 7 each() removed in PHP 8.0.
	 *
	 * @return array<int|string, mixed>|false
	 */
	public static function each(&$array){
		if(!is_array($array)){
			return false;
		}
		$k = key($array);
		if($k === null){
			return false;
		}
		$v = current($array);
		next($array);
		return [
			1 => $v,
			"value" => $v,
			0 => $k,
			"key" => $k,
		];
	}

	public static function create_function(string $args, string $code) : Closure{
		return eval("return function($args){\n$code\n};");
	}

	public static function max(...$values){
		if(php_count($values) === 1 && is_array($values[0])){
			return php_count($values[0]) === 0 ? 0 : php_max($values[0]);
		}
		return php_count($values) === 0 ? 0 : php_max(...$values);
	}

	public static function min(...$values){
		if(php_count($values) === 1 && is_array($values[0])){
			return php_count($values[0]) === 0 ? 0 : php_min($values[0]);
		}
		return php_count($values) === 0 ? 0 : php_min(...$values);
	}

	public static function count($value, int $mode = COUNT_NORMAL) : int{
		if(is_countable($value)){
			return php_count($value, $mode);
		}
		return ($value === null || $value === false) ? 0 : 1;
	}

	public static function strlen($string) : int{
		return php_strlen((string) ($string ?? ""));
	}

	public static function strtolower($string) : string{
		return php_strtolower((string) ($string ?? ""));
	}

	public static function strtoupper($string) : string{
		return php_strtoupper((string) ($string ?? ""));
	}

	public static function substr($string, int $offset, ?int $length = null) : string{
		$str = (string) ($string ?? "");
		$res = $length === null ? php_substr($str, $offset) : php_substr($str, $offset, $length);
		return $res === false ? "" : $res;
	}

	public static function strpos($haystack, $needle, int $offset = 0){
		return php_strpos((string) ($haystack ?? ""), (string) ($needle ?? ""), $offset);
	}

	public static function stripos($haystack, $needle, int $offset = 0){
		return php_stripos((string) ($haystack ?? ""), (string) ($needle ?? ""), $offset);
	}

	public static function strrpos($haystack, $needle, int $offset = 0){
		return php_strrpos((string) ($haystack ?? ""), (string) ($needle ?? ""), $offset);
	}

	public static function trim($string, string $characters = " \n\r\t\v\0") : string{
		return php_trim((string) ($string ?? ""), $characters);
	}

	public static function ltrim($string, string $characters = " \n\r\t\v\0") : string{
		return php_ltrim((string) ($string ?? ""), $characters);
	}

	public static function rtrim($string, string $characters = " \n\r\t\v\0") : string{
		return php_rtrim((string) ($string ?? ""), $characters);
	}

	public static function explode($separator, $string, int $limit = PHP_INT_MAX) : array{
		$sep = (string) ($separator ?? "");
		$str = (string) ($string ?? "");
		if($sep === ""){
			return [$str];
		}
		return php_explode($sep, $str, $limit);
	}

	public static function implode($separatorOrArray, $array = null) : string{
		if($array === null){
			return is_array($separatorOrArray) ? php_implode("", $separatorOrArray) : "";
		}
		if(is_array($separatorOrArray)){
			return php_implode((string) $array, $separatorOrArray);
		}
		return is_array($array) ? php_implode((string) ($separatorOrArray ?? ""), $array) : "";
	}

	public static function str_replace($search, $replace, $subject, &$count = null){
		return php_str_replace($search ?? "", $replace ?? "", $subject ?? "", $count);
	}

	public static function str_ireplace($search, $replace, $subject, &$count = null){
		return php_str_ireplace($search ?? "", $replace ?? "", $subject ?? "", $count);
	}

	public static function preg_match($pattern, $subject, &$matches = null, int $flags = 0, int $offset = 0){
		return php_preg_match((string) $pattern, (string) ($subject ?? ""), $matches, $flags, $offset);
	}

	public static function preg_replace($pattern, $replacement, $subject, int $limit = -1, &$count = null){
		return php_preg_replace($pattern, $replacement ?? "", $subject ?? "", $limit, $count);
	}

	public static function array_keys($array, ...$args) : array{
		return is_array($array) ? php_array_keys($array, ...$args) : [];
	}

	public static function array_values($array) : array{
		return is_array($array) ? php_array_values($array) : [];
	}

	public static function array_key_exists($key, $array) : bool{
		if(!is_array($array) && !($array instanceof \ArrayAccess)){
			return false;
		}
		return is_array($array) ? php_array_key_exists($key ?? "", $array) : $array->offsetExists($key ?? "");
	}

	public static function in_array($needle, $haystack, bool $strict = false) : bool{
		return is_array($haystack) ? php_in_array($needle, $haystack, $strict) : false;
	}

	public static function iterable($value) : iterable{
		return is_iterable($value) ? $value : [];
	}

	public static function pharRunning(string $pharUrl, bool $returnPhar = true) : string{
		return $returnPhar ? $pharUrl : php_substr($pharUrl, 7);
	}
}
