<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\resourcepacks;

use ErrorException;
use InvalidArgumentException;
use Logger;
use LogicException;
use pocketmine\utils\Config;
use SplFileInfo;
use function array_keys;
use function basename;
use function copy;
use function file_exists;
use function file_get_contents;
use function gettype;
use function in_array;
use function is_array;
use function is_dir;
use function is_file;
use function is_string;
use function mkdir;
use function natsort;
use function pathinfo;
use function scandir;
use function strpos;
use function strtolower;
use function substr;
use function trim;
use const DIRECTORY_SEPARATOR;
use const PATHINFO_EXTENSION;
use const pocketmine\RESOURCE_PATH;

class ResourcePackManager{

	private $path;

	private $serverForceResources = false;

	private $resourcePacks = [];

	private $uuidList = [];

	private $encryptionKeys = [];

	/** @var array<string, string> */
	private array $cdnUrls = [];

	public function __construct(string $path, Logger $logger, bool $autoDiscover = false){
		$this->path = $path;

		if(!file_exists($this->path)){
			$logger->debug("Resource packs path $path does not exist, creating directory");
			mkdir($this->path);
		}elseif(!is_dir($this->path)){
			throw new InvalidArgumentException("Resource packs path $path exists and is not a directory");
		}

		if(!file_exists($this->path . "resource_packs.yml")){
			copy(RESOURCE_PATH . "resource_packs.yml", $this->path . "resource_packs.yml");
		}

		$resourcePacksConfig = new Config($this->path . "resource_packs.yml", Config::YAML, []);

		$this->serverForceResources = (bool) $resourcePacksConfig->get("force_resources", false);

		$resourceStack = $resourcePacksConfig->get("resource_stack", []);
		if(!is_array($resourceStack)){
			throw new InvalidArgumentException("\"resource_stack\" key should contain a list of pack names");
		}

		if(count($resourceStack) > 0){
			foreach($resourceStack as $pos => $pack){
				try{
					$pack = (string) $pack;
				}catch(ErrorException $e){
					$logger->critical("Found invalid entry in resource pack list at offset $pos of type " . gettype($pack));
					continue;
				}
				$this->loadPackFile($pack, $logger);
			}
		}elseif($autoDiscover){
			$entries = @scandir($this->path);
			if(is_array($entries)){
				natsort($entries);
				foreach($entries as $entry){
					if($entry === "." || $entry === ".."){
						continue;
					}
					$ext = strtolower((string) pathinfo($entry, PATHINFO_EXTENSION));
					if(in_array($ext, ["mcpack", "zip"], true) && is_file($this->path . DIRECTORY_SEPARATOR . $entry)){
						$this->loadPackFile($entry, $logger);
					}
				}
			}
		}
	}

	private function loadPackFile(string $pack, Logger $logger) : void{
		try{
			$packPath = $this->path . DIRECTORY_SEPARATOR . $pack;
			if(!file_exists($packPath)){
				throw new ResourcePackException("File or directory not found");
			}
			if(is_dir($packPath)){
				throw new ResourcePackException("Directory resource packs are unsupported");
			}

			$newPack = null;

			$info = new SplFileInfo($packPath);
			switch(strtolower($info->getExtension())){
				case "zip":
				case "mcpack":
					$newPack = new ZippedResourcePack($packPath);
					break;
			}

			if($newPack instanceof ResourcePack){
				$keyId = strtolower($newPack->getPackId());
				if(isset($this->uuidList[$keyId])){
					return;
				}
				$this->resourcePacks[] = $newPack;
				$this->uuidList[$keyId] = $newPack;

				$keyPath = $this->path . DIRECTORY_SEPARATOR . $pack . ".key";
				if(file_exists($keyPath)){
					try{
						$key = file_get_contents($keyPath);
						if($key === false){
							throw new LogicException("Block must not return false when no error occurred. Use trap() if the block may return false.");
						}

						$this->encryptionKeys[$keyId] = $key;
						$newPack->setEncryptionKey($key);
					}catch(\ErrorException $e){
						throw new ResourcePackException("Could not read encryption key file: " . $e->getMessage(), 0, $e);
					}
				}
			}else{
				throw new ResourcePackException("Format not recognized");
			}
		}catch(ResourcePackException $e){
			$logger->critical("Could not load resource pack \"$pack\": " . $e->getMessage());
		}
	}

	public function mergeFrom(ResourcePackManager $other) : void{
		if($other->resourcePacksRequired()){
			$this->serverForceResources = true;
		}
		foreach($other->getResourceStack() as $pack){
			$id = strtolower($pack->getPackId());
			if(!isset($this->uuidList[$id])){
				$this->addPack($pack);
			}
		}
		foreach($other->getCdnUrls() as $packId => $url){
			if(!isset($this->cdnUrls[$packId])){
				$this->cdnUrls[$packId] = $url;
			}
		}
	}

    public function addPack(ResourcePack $pack) : void{
		$this->resourcePacks[] = $pack;
		$this->uuidList[strtolower($pack->getPackId())] = $pack;

		$key = $pack->getEncryptionKey();
		if($key !== null){
		    $this->encryptionKeys[strtolower($pack->getPackId())] = $key;
		}
    }

	public function getPath() : string{
		return $this->path;
	}

	public function resourcePacksRequired() : bool{
		return $this->serverForceResources;
	}

	public function getResourceStack() : array{
		return $this->resourcePacks;
	}

	public function getPackById(string $id){
		$key = strtolower($id);
		if(isset($this->uuidList[$key])){
			return $this->uuidList[$key];
		}
		$splitPos = strpos($key, "_");
		if($splitPos !== false){
			return $this->uuidList[substr($key, 0, $splitPos)] ?? null;
		}
		return null;
	}

	public function getPackIdList() : array{
		return array_keys($this->uuidList);
	}

	public function getPackEncryptionKey(string $id) : ?string{
		return $this->encryptionKeys[strtolower($id)] ?? null;
	}

	/**
	 * Applies CDN download URLs keyed by pack UUID (optionally with _version) or archive filename.
	 *
	 * @param array<string, mixed> $cdnMap
	 */
	public function applyCdnUrls(array $cdnMap) : void{
		if(empty($cdnMap)){
			return;
		}
		$normalized = [];
		foreach($cdnMap as $k => $v){
			if(is_string($k) && is_string($v) && trim($v) !== ""){
				$normalized[strtolower(trim($k))] = trim($v);
			}
		}
		if(empty($normalized)){
			return;
		}
		foreach($this->resourcePacks as $pack){
			$idLower = strtolower($pack->getPackId());
			$idVerLower = $idLower . "_" . strtolower($pack->getPackVersion());
			$fileLower = strtolower(basename($pack->getPath()));
			$url = $normalized[$idLower] ?? $normalized[$idVerLower] ?? $normalized[$fileLower] ?? null;
			if($url !== null){
				$this->cdnUrls[$pack->getPackId()] = $url;
				if($pack instanceof ZippedResourcePack){
					$pack->setCdnUrl($url);
				}
			}
		}
	}

	/**
	 * @return array<string, string>
	 */
	public function getCdnUrls() : array{
		return $this->cdnUrls;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
