<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\upnp;

use COM;
use pocketmine\utils\Internet;
use pocketmine\utils\Utils;
use RuntimeException;
use Throwable;
use function class_exists;
use function is_object;

abstract class UPnP{

	public static function PortForward(int $port) : void{
		if(!Internet::$online){
			throw new RuntimeException("Server is offline");
		}
		if(Utils::getOS() !== "win"){
			throw new RuntimeException("UPnP is only supported on Windows");
		}
		if(!class_exists("COM")){
			throw new RuntimeException("UPnP requires the com_dotnet extension");
		}

		$myLocalIP = Internet::getInternalIP();

		$com = new COM("HNetCfg.NATUPnP");

		if(!is_object($com->StaticPortMappingCollection)){
			throw new RuntimeException("Failed to portforward using UPnP. Ensure that network discovery is enabled in Control Panel.");
		}

		$com->StaticPortMappingCollection->Add($port, "UDP", $port, $myLocalIP, true, "PocketMine-MP");
	}

	public static function RemovePortForward(int $port) : bool{
		if(!Internet::$online){
			return false;
		}
		if(Utils::getOS() != "win" or !class_exists("COM")){
			return false;
		}

		try{
			$com = new COM("HNetCfg.NATUPnP");
			if(!is_object($com->StaticPortMappingCollection)){
				return false;
			}
			$com->StaticPortMappingCollection->Remove($port, "UDP");
		}catch(Throwable $e){
			return false;
		}

		return true;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
