<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\plugin;

use pocketmine\thread\ThreadSafeClassLoader;
use Phar;
use PharFileInfo;
use function is_file;
use function strlen;
use function substr;

class PharPluginLoader implements PluginLoader{

	private $loader;

	public function __construct(ThreadSafeClassLoader $loader){
		$this->loader = $loader;
	}

	public function canLoadPlugin(string $path) : bool{
		$ext = ".phar";
		return is_file($path) and substr($path, -strlen($ext)) === $ext;
	}

	public function loadPlugin(string $file) : void{
		$this->loader->addPath("", "$file/src");
	}

	public function getPluginDescription(string $file) : ?PluginDescription{
		$phar = new Phar($file);
		if(isset($phar["plugin.yml"])){
			$pluginYml = $phar["plugin.yml"];
			if($pluginYml instanceof PharFileInfo){
				return new PluginDescription($pluginYml->getContent());
			}
		}

		return null;
	}

	public function getAccessProtocol() : string{
		return "phar://";
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
