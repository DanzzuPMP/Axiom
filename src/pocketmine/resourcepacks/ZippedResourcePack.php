<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\resourcepacks;

use Ahc\Json\Comment as CommentedJsonDecoder;
use InvalidArgumentException;
use RuntimeException;
use stdClass;
use ZipArchive;
use function count;
use function ctype_xdigit;
use function fclose;
use function feof;
use function file_exists;
use function filesize;
use function fopen;
use function fread;
use function fseek;
use function hash_file;
use function implode;
use function is_array;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;
use function trim;

class ZippedResourcePack implements ResourcePack{

	public static function verifyManifest(stdClass $manifest) : bool{
		if(!isset($manifest->format_version) or !isset($manifest->header) or !isset($manifest->modules)){
			return false;
		}

		if(
			!isset($manifest->header->name) or
			!isset($manifest->header->uuid) or
			!isset($manifest->header->version) or
			!is_array($manifest->header->version) or
			count($manifest->header->version) !== 3
		){
			return false;
		}

		$hex = str_replace("-", "", trim((string) $manifest->header->uuid));
		return strlen($hex) === 32 && ctype_xdigit($hex);
	}

	protected $path;

	protected $manifest;

	protected $sha256 = null;

	protected $fileResource;

	protected $encryptionKey;

	protected string $cdnUrl = "";

	public function __construct(string $zipPath){
		$this->path = $zipPath;

		if(!file_exists($zipPath)){
			throw new ResourcePackException("File not found");
		}

		$archive = new ZipArchive();
		if(($openResult = $archive->open($zipPath)) !== true){
			throw new ResourcePackException("Encountered ZipArchive error code $openResult while trying to open $zipPath");
		}

		if(($manifestData = $archive->getFromName("manifest.json")) === false){
			if($archive->locateName("pack_manifest.json") !== false){
				throw new ResourcePackException("Unsupported old pack format");
			}else{
				throw new ResourcePackException("manifest.json not found in the archive root");
			}
		}

		$archive->close();

		if(str_starts_with($manifestData, "\xEF\xBB\xBF")){
			$manifestData = substr($manifestData, 3);
		}

		
		try{
			$manifest = (new CommentedJsonDecoder())->decode($manifestData);
		}catch(RuntimeException $e){
			throw new ResourcePackException("Failed to parse manifest.json: " . $e->getMessage(), $e->getCode(), $e);
		}
		if(!($manifest instanceof stdClass)){
			throw new ResourcePackException("manifest.json should contain a JSON object, not " . gettype($manifest));
		}
		if(!self::verifyManifest($manifest)){
			throw new ResourcePackException("manifest.json is missing required fields");
		}

		$this->manifest = $manifest;

		$this->fileResource = fopen($zipPath, "rb");
	}

	public function __destruct(){
		fclose($this->fileResource);
	}

	public function getPath() : string{
		return $this->path;
	}

	public function getPackName() : string{
		return $this->manifest->header->name;
	}

	public function getPackVersion() : string{
		return implode(".", $this->manifest->header->version);
	}

	public function getPackId() : string{
		return trim((string) $this->manifest->header->uuid);
	}

	public function getPackSize() : int{
		$size = filesize($this->path);
		return $size === false ? 0 : $size;
	}

	public function getSha256(bool $cached = true) : string{
		if($this->sha256 === null or !$cached){
			$this->sha256 = hash_file("sha256", $this->path, true);
		}
		return $this->sha256;
	}

	public function getPackChunk(int $start, int $length) : string{
		$size = $this->getPackSize();
		if($start < 0 || $length <= 0 || $start >= $size){
			return "";
		}
		fseek($this->fileResource, $start);
		if(feof($this->fileResource)){
			return "";
		}
		$data = fread($this->fileResource, $length);
		return $data === false ? "" : $data;
	}

	public function getEncryptionKey() : ?string{
		return $this->encryptionKey ?? null;
	}

	public function setEncryptionKey(string $key){
		$this->encryptionKey = $key;
	}

	public function getCdnUrl() : string{
		return $this->cdnUrl;
	}

	public function setCdnUrl(string $url) : void{
		$this->cdnUrl = $url;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
