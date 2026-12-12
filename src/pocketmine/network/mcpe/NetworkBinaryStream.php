<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe;

use pocketmine\block\BlockFactory;
use pocketmine\block\BlockIds;
use pocketmine\entity\Attribute;
use pocketmine\entity\Entity;
use pocketmine\entity\Skin;
use pocketmine\item\Durable;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\item\ItemIds;
use pocketmine\math\Vector3;
use pocketmine\math\Vector2;
use pocketmine\nbt\LittleEndianNBTStream;
use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\LongTag;
use pocketmine\nbt\tag\NamedTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\multiversion\block\BlockPalette;
use pocketmine\network\mcpe\multiversion\inventory\ItemPalette;
use pocketmine\network\mcpe\multiversion\MetadataConvertor;
use pocketmine\network\mcpe\multiversion\MultiversionEnums;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\CommandOriginData;
use pocketmine\network\mcpe\protocol\types\entity\AttributeModifier;
use pocketmine\network\mcpe\protocol\types\EntityLink;
use pocketmine\network\mcpe\protocol\types\GameRuleType;
use pocketmine\network\mcpe\protocol\types\PersonaPieceTintColor;
use pocketmine\network\mcpe\protocol\types\PersonaSkinPiece;
use pocketmine\network\mcpe\protocol\types\SerializedSkin;
use pocketmine\network\mcpe\protocol\types\SkinAnimation;
use pocketmine\network\mcpe\protocol\types\SkinImage;
use pocketmine\network\mcpe\protocol\types\StructureEditorData;
use pocketmine\network\mcpe\protocol\types\StructureSettings;
use pocketmine\utils\BinaryStream;
use pocketmine\utils\Color;
use pocketmine\utils\UUID;
use SplFixedArray;
use UnexpectedValueException;
use function chr;
use function count;
use function ord;
use function strlen;
use Closure;

class NetworkBinaryStream extends BinaryStream{

	private const DAMAGE_TAG = "Damage"; 
	private const DAMAGE_TAG_CONFLICT_RESOLUTION = "___Damage_ProtocolCollisionResolution___";
	private const PM_ID_TAG = "___Id___";
	private const PM_META_TAG = "___Meta___";

	protected $protocol;

	public function setProtocol(int $protocol) : void{
	    $this->protocol = $protocol;
	}
	
	public function getProtocol() : int{
	    return $this->protocol;
	}

	public function getString() : string{
		return $this->get($this->getUnsignedVarInt());
	}

	public function putString(string $v) : void{
	    $this->putUnsignedVarInt(strlen($v));
		($this->buffer .= $v);
	}

	public function getShortString() : string{
		return $this->get($this->getShort());
	}

	public function putShortString(string $v) : void{
	    $this->putShort(strlen($v));
		($this->buffer .= $v);
	}

	public function getUUID() : UUID{
		
		$part1 = $this->getLInt();
		$part0 = $this->getLInt();
		$part3 = $this->getLInt();
		$part2 = $this->getLInt();

		return new UUID($part0, $part1, $part2, $part3);
	}

	public function putUUID(UUID $uuid) : void{
        $this->putLInt($uuid->getPart(1));
        $this->putLInt($uuid->getPart(0));
        $this->putLInt($uuid->getPart(3));
        $this->putLInt($uuid->getPart(2));
	}

	private const PERSONA_PIECE_TINT_WIRE_MAP = [
		"persona_hand" => "hands",
		"persona_facial_hair" => "facialhair",
		"persona_face_accessory" => "faceaccessory",
		"persona_left_leg" => "leftleg",
		"persona_right_leg" => "rightleg",
		"persona_left_arm" => "leftarm",
		"persona_right_arm" => "rightarm",
		"persona_classic_skin" => "classicskin",
	];

	private static function personaPieceTintWireType(string $pieceType) : string{
		if(isset(self::PERSONA_PIECE_TINT_WIRE_MAP[$pieceType])){
			return self::PERSONA_PIECE_TINT_WIRE_MAP[$pieceType];
		}
		return substr($pieceType, 0, 8) === "persona_" ? substr($pieceType, 8) : $pieceType;
	}

	private static function personaPieceTintLoginType(string $pieceType) : string{
		static $reverse = null;
		if($reverse === null){
			$reverse = array_flip(self::PERSONA_PIECE_TINT_WIRE_MAP);
		}
		if(isset($reverse[$pieceType])){
			return $reverse[$pieceType];
		}
		if($pieceType === "unsupported" || substr($pieceType, 0, 8) === "persona_"){
			return $pieceType;
		}
		return "persona_" . $pieceType;
	}

	public function getSkin() : Skin{
		$skinId = $this->getString();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			$skinPlayFabId = $this->getProtocol() < ProtocolInfo::PROTOCOL_2225 ? $this->getString() : "";
			$skinResourcePatch = $this->getString();
			$skinData = $this->getSkinImage();
			$animationCount = $this->getUnsignedVarInt();
			$animations = [];
			for($i = 0; $i < $animationCount; ++$i){
				$animations[] = new SkinAnimation(
					$this->getSkinImage(),
					$this->getUnsignedVarInt(),
					$this->getLFloat(),
					$this->getUnsignedVarInt()
				);
			}
			$capeData = $this->getSkinImage();
			$geometryData = $this->getString();
			$geometryDataVersion = $this->getString();
			$animationData = $this->getString();
			$capeId = $this->getString();
			$fullSkinId = $this->getString();
			$armSize = ($this->getByte() === 1) ? "slim" : "wide";
			$skinColor = Color::fromARGB($this->getLInt());
			$personaPieceCount = $this->getUnsignedVarInt();
			$personaPieces = [];
			for($i = 0; $i < $personaPieceCount; ++$i){
				$personaPieces[] = new PersonaSkinPiece(
					$this->getString(),
					(string) $this->getLInt(),
					$this->getUUID()->toString(),
					$this->getBool(),
					$this->getString()
				);
			}
			$pieceTintColorCount = $this->getUnsignedVarInt();
			$pieceTintColors = [];
			for($i = 0; $i < $pieceTintColorCount; ++$i){
				$pieceType = self::personaPieceTintLoginType($this->getString());
				$colors = [];
				for($j = 0; $j < 4; ++$j){
					$colors[] = Color::fromARGB($this->getLInt())->toHexString();
				}
				$pieceTintColors[] = new PersonaPieceTintColor($pieceType, $colors);
			}
			$premium = $this->getBool();
			$persona = $this->getBool();
			$capeOnClassic = $this->getBool();
			$isPrimaryUser = $this->getBool();
			$override = $this->getBool();
			$trustedSkinFlag = $this->getString();
			$profileHash = $this->getString();
			return (new SerializedSkin($skinId, $skinPlayFabId, $skinData, $capeId, $capeData, $skinResourcePatch, $geometryData, $geometryDataVersion, $animationData, $animations, $premium, $persona, $capeOnClassic, $fullSkinId, $armSize, $skinColor, SplFixedArray::fromArray($personaPieces), SplFixedArray::fromArray($pieceTintColors), $isPrimaryUser, $override))->toSkin();
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_425){
	    	$skinPlayFabId = $this->getString();
		}
		$skinResourcePatch = $this->getString();
		$skinData = $this->getSkinImage();
		$animationCount = $this->getLInt();
		if($animationCount > 128){
			throw new UnexpectedValueException("Too many skin animations: $animationCount");
		}
		$animations = [];
		for($i = 0; $i < $animationCount; ++$i){
			$animations[] = new SkinAnimation(
				$skinImage = $this->getSkinImage(),
				$animationType = $this->getLInt(),
				$animationFrames = $this->getLFloat(),
				$expressionType = ($this->getProtocol() >= ProtocolInfo::PROTOCOL_419 ? $this->getLInt() : 0)
			);
		}
		$capeData = $this->getSkinImage();
		$geometryData = $this->getString();
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
            $geometryDataVersion = $this->getString();
        }
		$animationData = $this->getString();
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_465){
	    	$premium = $this->getBool();
	    	$persona = $this->getBool();
	    	$capeOnClassic = $this->getBool();
		}
		$capeId = $this->getString();
		$fullSkinId = $this->getString();

		if($this->getProtocol() === ProtocolInfo::PROTOCOL_390 || $this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
	    	$armSize = $this->getString();
	    	$skinColor = Color::fromHexString($this->getString());
	    	$personaPieceCount = $this->getLInt();
			if($personaPieceCount > 128){
				throw new UnexpectedValueException("Too many persona pieces: $personaPieceCount");
			}
    		$personaPieces = [];
	    	for($i = 0; $i < $personaPieceCount; ++$i){
		    	$personaPieces[] = new PersonaSkinPiece(
			    	$pieceId = $this->getString(),
			    	$pieceType = $this->getString(),
			    	$packId = $this->getString(),
			    	$isDefaultPiece = $this->getBool(),
			    	$productId = $this->getString()
		    	);
	    	}
	    	$pieceTintColorCount = $this->getLInt();
			if($pieceTintColorCount > 128){
				throw new UnexpectedValueException("Too many piece tint colors: $pieceTintColorCount");
			}
	    	$pieceTintColors = [];
	    	for($i = 0; $i < $pieceTintColorCount; ++$i){
		    	$pieceType = $this->getString();
		    	$colorCount = $this->getLInt();
		    	$colors = [];
		    	for($j = 0; $j < $colorCount; ++$j){
			    	$colors[] = $this->getString();
		    	}
		    	$pieceTintColors[] = new PersonaPieceTintColor(
			    	$pieceType,
			    	$colors
		    	);
	    	}
	    	$personaPieces = SplFixedArray::fromArray($personaPieces);
	    	$pieceTintColors = SplFixedArray::fromArray($pieceTintColors);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
	        	$premium = $this->getBool();
	        	$persona = $this->getBool();
	        	$capeOnClassic = $this->getBool();
	        	$isPrimaryUser = $this->getBool();
	        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_568){
	        	    $override = $this->getBool();
	        	}
	    	}
		}else{
            $armSize = "wide";
            $skinColor = new Color(0, 0, 0);
            $personaPieces = SplFixedArray::fromArray([]);
            $pieceTintColors = SplFixedArray::fromArray([]);
		}

        return (new SerializedSkin($skinId, $skinPlayFabId ?? "", $skinData, $capeId, $capeData, $skinResourcePatch, $geometryData, $geometryDataVersion ?? "", $animationData, $animations, $premium, $persona, $capeOnClassic, $fullSkinId, $armSize, $skinColor, $personaPieces, $pieceTintColors, $isPrimaryUser ?? true, $override ?? true))->toSkin();
	}

	public function putSkin(Skin $skin){
	    $skin = $skin->getSerializedSkin();
		$this->putString($skin->getSkinId());
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			if($this->getProtocol() < ProtocolInfo::PROTOCOL_2225){
				$this->putString($skin->getPlayFabId());
			}
			$resourcePatch = $skin->getResourcePatch();
			if($resourcePatch === ""){
				$resourcePatch = '{"geometry":{"default":"geometry.humanoid.custom"}}';
			}
			$this->putString($resourcePatch);
			$this->putSkinImage($skin->getSkinImage());
			$animations = $skin->getAnimationFrames();
			$this->putUnsignedVarInt(count($animations));
			foreach($animations as $animation){
				$this->putSkinImage($animation->getImage());
				$this->putUnsignedVarInt($animation->getType());
				$this->putLFloat($animation->getFrames());
				$this->putUnsignedVarInt($animation->getExpressionType());
			}
			$this->putSkinImage($skin->getCapeImage());
			$geometryData = $skin->getGeometryData();
			if($geometryData === ""){
				$geometryData = SerializedSkin::defaultGeometryData($skin->getArmSize());
			}
			$this->putString($geometryData);
			$this->putString($skin->getGeometryDataEngineVersion() !== "" ? $skin->getGeometryDataEngineVersion() : SerializedSkin::DEFAULT_GEOMETRY_DATA_ENGINE_VERSION);
			$this->putString($skin->getAnimationData());
			$this->putString($skin->getCapeId());
			$this->putString($skin->getFullSkinId());
			$armSizeOrdinal = ($skin->getArmSize() === "slim") ? 1 : 0;
			$this->putByte($armSizeOrdinal);
			$this->putLInt($skin->getSkinColor()->toARGB());
			$pieceTypeOrdinals = [
				"persona_unknown" => 0, "persona_skeleton" => 1, "persona_body" => 2, "persona_skin" => 3,
				"persona_bottom" => 4, "persona_feet" => 5, "persona_dress" => 6, "persona_top" => 7,
				"persona_high_pants" => 8, "persona_hand" => 9, "persona_outerwear" => 10,
				"persona_facial_hair" => 11, "persona_mouth" => 12, "persona_eyes" => 13,
				"persona_hair" => 14, "persona_hood" => 15, "persona_back" => 16,
				"persona_face_accessory" => 17, "persona_head" => 18, "persona_legs" => 19,
				"persona_left_leg" => 20, "persona_right_leg" => 21, "persona_arms" => 22,
				"persona_left_arm" => 23, "persona_right_arm" => 24, "persona_capes" => 25,
				"persona_classic_skin" => 26, "persona_emote" => 27, "persona_coco" => 28,
				"persona_unsupported" => 29
			];
			$personaPieces = $skin->getPersonaPieces();
			$this->putUnsignedVarInt(count($personaPieces));
			foreach($personaPieces as $piece){
				$this->putString($piece->getPieceId());
				$pt = $piece->getPieceType();
				$this->putLInt(is_numeric($pt) ? (int) $pt : ($pieceTypeOrdinals[$pt] ?? 0));
				$packId = $piece->getPackId();
				try{
					$uuid = ($packId !== "") ? UUID::fromString($packId) : UUID::fromRandom();
				}catch(\Throwable $e){
					$uuid = UUID::fromRandom();
				}
				$this->putUUID($uuid);
				$this->putBool($piece->isDefaultPiece());
				$this->putString($piece->getProductId());
			}
			$pieceTintColors = $skin->getPieceTintColors();
			$this->putUnsignedVarInt(count($pieceTintColors));
			foreach($pieceTintColors as $tint){
				$this->putString(self::personaPieceTintWireType($tint->getPieceType()));
				$colors = $tint->getColors();
				for($j = 0; $j < 4; ++$j){
					$color = $colors[$j] ?? null;
					if($color instanceof Color){
						$this->putLInt($color->toARGB());
					}elseif(is_string($color) && $color !== ""){
						$this->putLInt(Color::fromHexString($color)->toARGB());
					}else{
						$this->putLInt(0);
					}
				}
			}
			$this->putBool($skin->isPremiumSkin());
			$this->putBool($skin->isPersonaSkin());
			$this->putBool($skin->isCapeOnClassicSkin());
			$this->putBool($skin->isPrimaryUser());
			$this->putBool($skin->isOverride());
			$this->putString("true");
			$this->putString("");
			return;
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_425){
		    $this->putString($skin->getPlayFabId());
		}
		$this->putString($skin->getResourcePatch());
		$this->putSkinImage($skin->getSkinImage());
        $this->putLInt(count($skin->getAnimationFrames()));
		foreach($skin->getAnimationFrames() as $animation){
			$this->putSkinImage($animation->getImage());
            $this->putLInt($animation->getType());
            $this->putLFloat($animation->getFrames());
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
                $this->putLInt($animation->getExpressionType());
			}
		}
		$this->putSkinImage($skin->getCapeImage());
		$this->putString($skin->getGeometryData());
        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
            $this->putString($skin->getGeometryDataEngineVersion());
        }
		$this->putString($skin->getAnimationData());
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_465){
            $this->putBool($skin->isPremiumSkin());
            $this->putBool($skin->isPersonaSkin());
            $this->putBool($skin->isCapeOnClassicSkin());
		}
		$this->putString($skin->getCapeId());
		$this->putString($skin->getFullSkinId());
		if($this->getProtocol() === ProtocolInfo::PROTOCOL_390 || $this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
	    	$this->putString($skin->getArmSize());
	    	$this->putString($skin->getSkinColor()->toHexString());
            $this->putLInt(count($skin->getPersonaPieces()));
	    	foreach($skin->getPersonaPieces() as $piece){
		    	$this->putString($piece->getPieceId());
		    	$this->putString($piece->getPieceType());
		    	$this->putString($piece->getPackId());
                $this->putBool($piece->isDefaultPiece());
		    	$this->putString($piece->getProductId());
	    	}
            $this->putLInt(count($skin->getPieceTintColors()));
	    	foreach($skin->getPieceTintColors() as $tint){
		    	$this->putString($tint->getPieceType());
                $this->putLInt(count($tint->getColors()));
		    	foreach($tint->getColors() as $color){
			    	$this->putString($color);
		    	}
	    	}
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_465){
                $this->putBool($skin->isPremiumSkin());
                $this->putBool($skin->isPersonaSkin());
                $this->putBool($skin->isCapeOnClassicSkin());
                $this->putBool($skin->isPrimaryUser());
	        	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_568){
                    $this->putBool($skin->isOverride());
	        	}
	    	}
		}
	}

	private function getSkinImage() : SkinImage{
		$width = $this->getLInt();
		$height = $this->getLInt();
		$data = $this->getString();
		return new SkinImage($height, $width, $data);
	}

	private function putSkinImage(SkinImage $image) : void{
        $this->putLInt($image->getWidth());
        $this->putLInt($image->getHeight());
		$this->putString($image->getData());
	}

	public function getSlot(bool $withStackId = true) : Item{
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_429){
	        return $this->getItemStack($withStackId);
	    }

		$id = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getShort();
		if($id === 0){
			return ItemFactory::get(0, 0, 0);
		}

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$auxValue = $this->getVarInt();
	    	$data = $auxValue >> 8;
	    	$cnt = $auxValue & 0xff;

	        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110 && $this->getProtocol() < ProtocolInfo::PROTOCOL_130 && $data === 0x7fff){
		        $data = -1;
	        }
		}else{
		    $cnt = $this->getByte();
		    $data = $this->getShort();
		}

        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
            $palette = ItemPalette::getPalette($this->getProtocol());
            [$id, $data] = $palette::getLegacyFromRuntimeId($id, $data);
        }

		$nbtLen = $this->getProtocol() < ProtocolInfo::PROTOCOL_81 ? $this->getShort() : $this->getLShort();

		$nbt = null;
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_330){
	    	if($nbtLen === 0xffff){
		    	$c = $this->getByte();
		    	if($c !== 1){
			    	throw new UnexpectedValueException("Unexpected NBT count $c");
		    	}
		    	$decodedNBT = (new NetworkLittleEndianNBTStream())->read($this->buffer, false, $this->offset, 512);
		    	if(!($decodedNBT instanceof CompoundTag)){
			    	throw new UnexpectedValueException("Unexpected root tag type for itemstack");
		    	}
		    	$nbt = $decodedNBT;
		    }elseif($nbtLen !== 0){
		    	throw new UnexpectedValueException("Unexpected fake NBT length $nbtLen");
		    }
		}
		elseif($nbtLen > 0){
		    $decodedNBT = (new LittleEndianNBTStream())->read($this->get($nbtLen));
		    if(!($decodedNBT instanceof CompoundTag)){
			    throw new UnexpectedValueException("Unexpected root tag type for itemstack");
		    }
            if($this->getProtocol() < ProtocolInfo::PROTOCOL_130 && $id === ItemIds::FILLED_MAP && $decodedNBT->hasTag("map_uuid", StringTag::class)){
                $decodedNBT->setLong("map_uuid", (int) $decodedNBT->getString("map_uuid"), true);
            }
		    $nbt = $decodedNBT;
		}

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	    	
	    	$canPlaceOn = $this->getVarInt();
	     	if($canPlaceOn > 128){
	    		throw new UnexpectedValueException("Too many canPlaceOn: $canPlaceOn");
	    	}
	    	for($i = 0; $i < $canPlaceOn; ++$i){
		    	$this->getString();
	    	}

	    	
		    $canDestroy = $this->getVarInt();
	    	if($canDestroy > 128){
		    	throw new UnexpectedValueException("Too many canDestroy: $canDestroy");
	    	}
		    for($i = 0; $i < $canDestroy; ++$i){
		    	$this->getString();
	    	}

	    	if($id === ItemIds::SHIELD){
		    	$this->getVarLong(); 
	    	}
		}

		if($nbt !== null){
			if($nbt->hasTag(self::PM_ID_TAG, IntTag::class)){
				$id = $nbt->getInt(self::PM_ID_TAG);
				$nbt->removeTag(self::PM_ID_TAG);
				if($nbt->count() === 0){
					$nbt = null;
				}
			}
			if($nbt->hasTag(self::DAMAGE_TAG, IntTag::class)){
				$data = $nbt->getInt(self::DAMAGE_TAG);
				$nbt->removeTag(self::DAMAGE_TAG);
				if($nbt->count() === 0){
					$nbt = null;
					goto end;
				}
			}
			if(($conflicted = $nbt->getTag(self::DAMAGE_TAG_CONFLICT_RESOLUTION)) !== null){
				$nbt->removeTag(self::DAMAGE_TAG_CONFLICT_RESOLUTION);
				$conflicted->setName(self::DAMAGE_TAG);
				$nbt->setTag($conflicted);
			}
		    if(($metaTag = $nbt->getTag(self::PM_META_TAG)) instanceof IntTag){
		    	$data = $metaTag->getValue();
		    	$nbt->removeTag(self::PM_META_TAG);
		    	if($nbt->count() === 0){
			     	$nbt = null;
		    	}
	    	}
		}
		end:
		return ItemFactory::get($id, $data, $cnt, $nbt);
	}

	public function putSlot(Item $item, bool $withStackId = true) : void{
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_429){
	        $this->putItemStack($item, $withStackId);

	        return;
	    }

		if($this->getProtocol() <= ProtocolInfo::PROTOCOL_70){
			static $unsupportedIn014 = [
				29 => true, 33 => true, 34 => true, 250 => true, 251 => true,
				385 => true, 416 => true, 417 => true, 418 => true, 419 => true,
				420 => true, 421 => true, 423 => true, 424 => true,
			];
			if(isset($unsupportedIn014[$item->getId()])){
				$this->putShort(0);
				return;
			}
		}

		if($item->getId() === 0){
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	$this->putVarInt(0);
		    }else{
		        $this->putShort(0);
		    }

			return;
		}

        $id = $item->getId();
        $damage = $item->getDamage();

		$nbt = null;
		if($item->hasCompoundTag()){
			$nbt = clone $item->getNamedTag();
		}

		$protocolItem = $item->getItemProtocol($this->getProtocol());
		if($protocolItem !== null){
			if($nbt === null){
		    	$nbt = new CompoundTag();
	    	}
	    	$nbt->setInt(self::PM_ID_TAG, $item->getId());
	    	$nbt->setInt(self::PM_META_TAG, $item->getDamage());

            [$id, $damage] = [$protocolItem->getId(), $protocolItem->getDamage()];
		}

        $legacyId = $id;
        $netId = $id;
        $netDamage = $damage;

        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
            $palette = ItemPalette::getPalette($this->getProtocol());
            $idMeta = $palette::getRuntimeFromLegacyIdQuiet($id, $damage);

			if($idMeta === null){
				
				
				[$netId, $netDamage] = $palette::getRuntimeFromLegacyId(ItemIds::INFO_UPDATE, 0);
				if($nbt === null){
					$nbt = new CompoundTag();
				}
				$nbt->setInt(self::PM_ID_TAG, $item->getId());
				$nbt->setInt(self::PM_META_TAG, $item->getDamage());
			}else{
				[$netId, $netDamage] = $idMeta;
				if($item instanceof Durable and $item->getDamage() > 0){
					if($nbt !== null){
						if(($existing = $nbt->getTag(self::DAMAGE_TAG)) !== null){
							$nbt->removeTag(self::DAMAGE_TAG);
							$existing->setName(self::DAMAGE_TAG_CONFLICT_RESOLUTION);
							$nbt->setTag($existing);
						}
					}else{
						$nbt = new CompoundTag();
					}
					$nbt->setInt(self::DAMAGE_TAG, $item->getDamage());
				}
			}
        }else{
			if($item instanceof Durable and $item->getDamage() > 0){
				if($nbt !== null){
					if(($existing = $nbt->getTag(self::DAMAGE_TAG)) !== null){
						$nbt->removeTag(self::DAMAGE_TAG);
						$existing->setName(self::DAMAGE_TAG_CONFLICT_RESOLUTION);
						$nbt->setTag($existing);
					}
				}else{
					$nbt = new CompoundTag();
				}
				$nbt->setInt(self::DAMAGE_TAG, $item->getDamage());
			}
		}

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarInt($netId);
	    	if($this->getProtocol() < ProtocolInfo::PROTOCOL_110){
		    	$auxValue = ($netDamage << 8) | $item->getCount();
	    	}else{
	    		$auxValue = (($netDamage & 0x7fff) << 8) | $item->getCount();
	    	}
	    	$this->putVarInt($auxValue);
		}else{
		    $this->putShort($netId);
		    $this->putByte($item->getCount());
		    $this->putShort($netDamage);
		}

		if($nbt !== null){
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_330){
                $this->putLShort(0xffff);
                $this->putByte(1); 
		    	$this->put((new NetworkLittleEndianNBTStream())->write($nbt));
		    }else{
                if($this->getProtocol() < ProtocolInfo::PROTOCOL_130 && $item->getId() === ItemIds::FILLED_MAP && $item->getNamedTag()->hasTag("map_uuid", LongTag::class)){
                    $tag = $item->getNamedTag();
                    $uuid = $tag->getLong("map_uuid");
                    $nbt->setString("map_uuid", (string) $uuid, true);
                }
                $nbt = (new LittleEndianNBTStream())->write($nbt);
                if($this->getProtocol() < ProtocolInfo::PROTOCOL_81){
                    $this->putShort(strlen($nbt));
                }else{
                    $this->putLShort(strlen($nbt));
                }
                $this->put($nbt);
		    }
		}else{
            if($this->getProtocol() < ProtocolInfo::PROTOCOL_81){
                $this->putShort(0);
            }else{
                $this->putLShort(0);
            }
		}

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_110){
	    	$this->putVarInt(0); 
	    	$this->putVarInt(0); 

	    	if($legacyId === ItemIds::SHIELD){
		    	$this->putVarLong(0); 
			}
		}
	}

	public function getItemStack(bool $withStackId = true) : Item{
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			if($withStackId){
				$netId = $this->getSignedLShort();
				$cnt = $this->getLShort();
				$netData = $this->getUnsignedVarInt();
				$hasNetId = $this->getBool();
				$stackId = $hasNetId ? $this->getVarInt() : 0;
				$blockRuntimeId = $this->getUnsignedVarInt();
				$extraDataRaw = $this->getString();
			}else{
				$netId = $this->getVarInt();
				$cnt = $this->getLShort();
				$netData = $this->getUnsignedVarInt();
				$blockRuntimeId = $this->getVarInt();
				$extraDataRaw = $this->getString();
			}
			if($netId === 0){
				return ItemFactory::get(0, 0, 0);
			}
			$palette = ItemPalette::getPalette($this->getProtocol());
			[$id, $meta] = $palette::getLegacyFromRuntimeId($netId, $netData);
			if($extraDataRaw === ""){
				return ItemFactory::get($id, $meta, $cnt);
			}
			$extraData = new NetworkBinaryStream($extraDataRaw);
			return (static function() use ($extraData, $netId, $id, $meta, $cnt) : Item{
				$nbtLen = $extraData->getLShort();
				$nbt = null;
				if($nbtLen === 0xffff){
					$nbtDataVersion = $extraData->getByte();
					if($nbtDataVersion !== 1){
						throw new UnexpectedValueException("Unexpected NBT data version $nbtDataVersion");
					}
					$decodedNBT = (new LittleEndianNBTStream())->read($extraData->buffer, false, $extraData->offset, 512);
					if(!($decodedNBT instanceof CompoundTag)){
						throw new UnexpectedValueException("Unexpected root tag type for itemstack");
					}
					$nbt = $decodedNBT;
				}elseif($nbtLen !== 0){
					throw new UnexpectedValueException("Unexpected fake NBT length $nbtLen");
				}

				$canPlaceOn = $extraData->getLInt();
				if($canPlaceOn > 128){
					throw new UnexpectedValueException("Too many canPlaceOn: $canPlaceOn");
				}
				for($i = 0; $i < $canPlaceOn; ++$i){
					$extraData->get($extraData->getLShort());
				}

				$canDestroy = $extraData->getLInt();
				if($canDestroy > 128){
					throw new UnexpectedValueException("Too many canDestroy: $canDestroy");
				}
				for($i = 0; $i < $canDestroy; ++$i){
					$extraData->get($extraData->getLShort());
				}

				if($id === ItemIds::SHIELD){
					$extraData->getLLong();
				}

				if($nbt !== null){
					if($nbt->hasTag(self::PM_ID_TAG, IntTag::class)){
						$id = $nbt->getInt(self::PM_ID_TAG);
						$nbt->removeTag(self::PM_ID_TAG);
						if($nbt->count() === 0){
							$nbt = null;
						}
					}
					if($nbt->hasTag(self::DAMAGE_TAG, IntTag::class)){
						$meta = $nbt->getInt(self::DAMAGE_TAG);
						$nbt->removeTag(self::DAMAGE_TAG);
						if(($conflicted = $nbt->getTag(self::DAMAGE_TAG_CONFLICT_RESOLUTION)) !== null){
							$nbt->removeTag(self::DAMAGE_TAG_CONFLICT_RESOLUTION);
							$conflicted->setName(self::DAMAGE_TAG);
							$nbt->setTag($conflicted);
						}elseif($nbt->count() === 0){
							$nbt = null;
						}
					}elseif(($metaTag = $nbt->getTag(self::PM_META_TAG)) instanceof IntTag){
						$meta = $metaTag->getValue();
						$nbt->removeTag(self::PM_META_TAG);
						if($nbt->count() === 0){
							$nbt = null;
						}
					}
				}
				return ItemFactory::get($id, $meta, $cnt, $nbt);
			})();
		}

		$netId = $this->getVarInt();
		if($netId === 0){
			return ItemFactory::get(0, 0, 0);
		}

		$cnt = $this->getLShort();
		$netData = $this->getUnsignedVarInt();

        $palette = ItemPalette::getPalette($this->getProtocol());
		[$id, $meta] = $palette::getLegacyFromRuntimeId($netId, $netData);

		if($withStackId === true){
			$includeNetId = $this->getBool();
			if($includeNetId === true){
				$this->getVarInt();
			}
		}

		$this->getVarInt();

		$extraData = new NetworkBinaryStream($this->getString());
		return (static function() use ($extraData, $netId, $id, $meta, $cnt) : Item{
			$nbtLen = $extraData->getLShort();

			$nbt = null;
			if($nbtLen === 0xffff){
				$nbtDataVersion = $extraData->getByte();
				if($nbtDataVersion !== 1){
					throw new UnexpectedValueException("Unexpected NBT data version $nbtDataVersion");
				}
				$decodedNBT = (new LittleEndianNBTStream())->read($extraData->buffer, false, $extraData->offset, 512);
				if(!($decodedNBT instanceof CompoundTag)){
					throw new UnexpectedValueException("Unexpected root tag type for itemstack");
				}
				$nbt = $decodedNBT;
			}elseif($nbtLen !== 0){
				throw new UnexpectedValueException("Unexpected fake NBT length $nbtLen");
			}

			
			$canPlaceOn = $extraData->getLInt();
			if($canPlaceOn > 128){
				throw new UnexpectedValueException("Too many canPlaceOn: $canPlaceOn");
			}
			for($i = 0; $i < $canPlaceOn; ++$i){
				$extraData->get($extraData->getLShort());
			}

			
			$canDestroy = $extraData->getLInt();
			if($canDestroy > 128){
				throw new UnexpectedValueException("Too many canDestroy: $canDestroy");
			}
			for($i = 0; $i < $canDestroy; ++$i){
				$extraData->get($extraData->getLShort());
			}

			if($id === ItemIds::SHIELD){
				$extraData->getLLong(); 
			}

			if(!$extraData->feof()){
				throw new UnexpectedValueException("Unexpected trailing extradata for network item $netId");
			}

			if($nbt !== null){
				if($nbt->hasTag(self::PM_ID_TAG, IntTag::class)){
					$id = $nbt->getInt(self::PM_ID_TAG);
					$nbt->removeTag(self::PM_ID_TAG);
					if($nbt->count() === 0){
						$nbt = null;
					}
				}
				if($nbt->hasTag(self::DAMAGE_TAG, IntTag::class)){
					$meta = $nbt->getInt(self::DAMAGE_TAG);
					$nbt->removeTag(self::DAMAGE_TAG);
					if(($conflicted = $nbt->getTag(self::DAMAGE_TAG_CONFLICT_RESOLUTION)) !== null){
						$nbt->removeTag(self::DAMAGE_TAG_CONFLICT_RESOLUTION);
						$conflicted->setName(self::DAMAGE_TAG);
						$nbt->setTag($conflicted);
					}elseif($nbt->count() === 0){
						$nbt = null;
					}
				}elseif(($metaTag = $nbt->getTag(self::PM_META_TAG)) instanceof IntTag){
					
					
					
					$meta = $metaTag->getValue();
					$nbt->removeTag(self::PM_META_TAG);
					if($nbt->count() === 0){
						$nbt = null;
					}
				}
			}
			return ItemFactory::get($id, $meta, $cnt, $nbt);
		})();
	}

	public function putItemStack(Item $item, bool $withStackId = true) : void{
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			if($item->getId() === 0){
				if($withStackId){
					$this->putLShort(0);
					$this->putLShort(0);
					$this->putUnsignedVarInt(0);
					$this->putBool(false);
					$this->putUnsignedVarInt(0);
					$this->putString("");
				}else{
					$this->putVarInt(0);
					$this->putLShort(0);
					$this->putUnsignedVarInt(0);
					$this->putVarInt(0);
					$this->putString("");
				}
				return;
			}
		}elseif($item->getId() === 0){
			$this->putVarInt(0);

			return;
		}

		$id = $item->getId();
		$coreData = $item->getDamage();

		$isBlockItem = $item->getId() < 256;

		$nbt = null;
		if($item->hasCompoundTag()){
			$nbt = clone $item->getNamedTag();
		}

		$protocolItem = $item->getItemProtocol($this->getProtocol());
        if($protocolItem !== null){
		    if($nbt === null){
		    	$nbt = new CompoundTag();
	    	}
	    	$nbt->setInt(self::PM_ID_TAG, $item->getId());
	    	$nbt->setInt(self::PM_META_TAG, $item->getDamage());

            [$id, $coreData] = [$protocolItem->getId(), $protocolItem->getDamage()];
		}

        $palette = ItemPalette::getPalette($this->getProtocol());
		$idMeta = $palette::getRuntimeFromLegacyIdQuiet($id, $coreData);
		if($idMeta === null){
			
			
			[$netId, $netData] = $palette::getRuntimeFromLegacyId(ItemIds::INFO_UPDATE, 0);
			if($nbt === null){
				$nbt = new CompoundTag();
			}
			$nbt->setInt(self::PM_ID_TAG, $item->getId());
			$nbt->setInt(self::PM_META_TAG, $item->getDamage());
		}else{
	    	[$netId, $netData] = $idMeta;

			if($item instanceof Durable and $coreData > 0){
				if($nbt !== null){
					if(($existing = $nbt->getTag(self::DAMAGE_TAG)) !== null){
						$nbt->removeTag(self::DAMAGE_TAG);
						$existing->setName(self::DAMAGE_TAG_CONFLICT_RESOLUTION);
						$nbt->setTag($existing);
					}
				}else{
					$nbt = new CompoundTag();
				}
				$nbt->setInt(self::DAMAGE_TAG, $coreData);
			}elseif($isBlockItem && $coreData !== 0){
				
				
				
				if($nbt === null){
					$nbt = new CompoundTag();
				}
				$nbt->setInt(self::PM_META_TAG, $coreData);
			}
		}

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
			if($withStackId){
				$this->putLShort($netId);
			}else{
				$this->putVarInt($netId);
			}
		}else{
			$this->putVarInt($netId);
		}
        $this->putLShort($item->getCount());
		$this->putUnsignedVarInt($netData);

		if($withStackId === true){
			if($item->getId() === 0){
				$this->putBool(false);
			}else{
				$this->putBool(true);
				$this->putVarInt(1);
			}
		}

		$blockRuntimeId = 0;
		if($isBlockItem){
		    $block = $item->getBlock()->getBlockProtocol($this->getProtocol()) ?? $item->getBlock();
			if($block->getId() !== BlockIds::AIR){
			    $palette = BlockPalette::getPalette($this->getProtocol());
			    if($palette !== null){
			        $blockRuntimeId = $palette::toStaticRuntimeId($block->getId(), $block->getDamage());
			    }
			}
		}
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193 && $withStackId){
			$this->putUnsignedVarInt($blockRuntimeId);
		}else{
			$this->putVarInt($blockRuntimeId);
		}

		$this->putString(
		(static function() use ($nbt, $id) : string{
			$extraData = new NetworkBinaryStream();

			if($nbt !== null){
				$extraData->putLShort(0xffff);
				$extraData->putByte(1); 
				$extraData->put((new LittleEndianNBTStream())->write($nbt));
			}else{
				$extraData->putLShort(0);
			}

			$extraData->putLInt(0); 
			$extraData->putLInt(0); 

			if($id === ItemIds::SHIELD){
				$extraData->putLLong(0); 
			}
			return $extraData->getBuffer();
		})());
	}

	public function getRecipeIngredient() : Item{
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_553){
			$type = $this->getByte();
			if($type === 0){
				$this->getVarInt(); 
				return ItemFactory::get(ItemIds::AIR, 0, 0);
			}elseif($type === 3){
				$tag = $this->getString();
				$count = $this->getVarInt();
				return ItemFactory::get(ItemIds::PLANKS, -1, $count);
			}else{
				$netId = $this->getSignedLShort();
				$netData = $this->getSignedLShort();
				$count = $this->getVarInt();
				$palette = ItemPalette::getPalette($this->getProtocol());
				[$id, $meta] = $palette::getLegacyFromRuntimeId($netId, $netData === 0x7fff ? 0 : $netData);
				return ItemFactory::get($id, $netData === 0x7fff ? -1 : $meta, $count);
			}
		}

		$id = $this->getVarInt();
		if($id === 0){
			return ItemFactory::get(ItemIds::AIR, 0, 0);
		}
		$meta = $this->getVarInt();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
            $palette = ItemPalette::getPalette($this->getProtocol());
		    [$id, $meta] = $palette::getLegacyFromRuntimeId($id, $meta);
		}elseif($meta === 0x7fff){
		    $meta = -1;
		}
		$count = $this->getVarInt();
		return ItemFactory::get($id, $meta, $count);
	}

	public function putRecipeIngredient(Item $item) : void{
	    if($this->getProtocol() < ProtocolInfo::PROTOCOL_553){
	    	if($item->isNull()){
		    	$this->putVarInt(0);
	    	}else{
		        $id = $item->getId();
		        $damage = $item->getDamage();
		        if($this->getProtocol() >= ProtocolInfo::PROTOCOL_419){
		            $palette = ItemPalette::getPalette($this->getProtocol());
		            if($item->hasAnyDamageValue()){
		                [$id, ] = $palette::getRuntimeFromLegacyId($id, 0);
		                $damage = 0x7fff;
		            }else{
		                [$id, $damage] = $palette::getRuntimeFromLegacyId($id, $damage);
		            }
		        }else{
		            $damage = $damage & 0x7fff;
		        }
		    	$this->putVarInt($id);
		    	$this->putVarInt($damage);
		    	$this->putVarInt($item->getCount());
	    	}
		}else{
			if($item->isNull()){
				$this->putByte(0); 
			    $this->putVarInt(0);
			}else{
			    
			    if($item->getId() === ItemIds::PLANKS && $item->getDamage() === -1){
			        $this->putByte(3); 
			        $this->putString("minecraft:planks");
			        $this->putVarInt($item->getCount());
			    }else{
			    	$this->putByte(1); 

		            $palette = ItemPalette::getPalette($this->getProtocol());
		            if($item->hasAnyDamageValue()){
		                [$netId, ] = $palette::getRuntimeFromLegacyId($item->getId(), 0);
		                $netData = 0x7fff;
		            }else{
		                [$netId, $netData] = $palette::getRuntimeFromLegacyId($item->getId(), $item->getDamage());
		            }

			        $this->putLShort($netId);
			    	$this->putLShort($netData);
			    	$this->putVarInt($item->getCount());
			    }
			}
		}
	}

	/**
	 * Encodes a RecipeIngredient using Protocol 2225+ (1.26.60+) StringIdMeta/Tag descriptor format.
	 * Returns false if the item does not map cleanly into ItemPalette2225.
	 */
	public function putRecipeIngredient2225(Item $item) : bool{
		if($item->isNull()){
			$this->putByte(0);
			$this->putVarInt(32767);
			$this->putVarInt(0);
			return true;
		}
		if($item->getId() === ItemIds::PLANKS && $item->hasAnyDamageValue()){
			$this->putByte(1);
			$this->putString("item_tag");
			$this->putString("minecraft:planks");
			$this->putVarInt(32767);
			$this->putVarInt($item->getCount());
			return true;
		}

		$palette = ItemPalette::getPalette($this->getProtocol());
		$meta = $item->hasAnyDamageValue() ? 0 : $item->getDamage();
		$mapped = $palette::getRuntimeFromLegacyIdQuiet($item->getId(), $meta);
		if($mapped === null && !$item->hasAnyDamageValue()){
			$mapped = $palette::getRuntimeFromLegacyIdQuiet($item->getId(), 0);
			$wild = true;
		}else{
			$wild = $item->hasAnyDamageValue();
		}
		if($mapped === null){
			return false;
		}
		[$netId, $netData] = $mapped;
		if(!method_exists($palette, "getStringFromRuntimeId")){
			return false;
		}
		$stringId = $palette::getStringFromRuntimeId($netId);
		if($stringId === "" || $stringId === "minecraft:unknown"){
			return false;
		}

		$this->putByte(1);
		$this->putString("name");
		$this->putString($stringId);
		$this->putVarInt($wild ? 32767 : $netData);
		$this->putVarInt($item->getCount());
		return true;
	}

	public function getEntityMetadata(bool $types = true) : array{
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$count = $this->getUnsignedVarInt();
	    	if($count > 128){
		    	throw new UnexpectedValueException("Too many actor metadata: $count");
	    	}

	    	$data = [];
	    	for($i = 0; $i < $count; ++$i){
		    	$key = $this->getUnsignedVarInt();
		    	$type = $this->getUnsignedVarInt();
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
					$innerType = $this->getByte();
				}
			    $value = $this->getMetadataValue($type);

		    	if($types){
			    	$data[$key] = [$type, $value];
		    	}else{
			    	$data[$key] = $value;
		    	}
	    	}
		}else{
		    $data = [];
		    $count = 0;
	    	$b = $this->getByte();

		    while($b !== 127 and !$this->feof()){
		        if($count++ > 128){
		            throw new UnexpectedValueException("Too many actor metadata: $count");
		        }

		    	$key = $b & 0x1F;
		    	$type = $b >> 5;
		    	$value = $this->getMetadataValue($type);

		    	if($types === true){
			    	$data[$key] = [$type, $value];
		    	}else{
			    	$data[$key] = $value;
		    	}

		    	$b = $this->getByte();
		    }
		}

		return MetadataConvertor::rollbackMeta($data, $this->getProtocol());
	}

    public function getMetadataValue(int $type) : mixed{
		switch($type){
			case Entity::DATA_TYPE_BYTE:
				$value = (ord($this->get(1)));
				break;
			case Entity::DATA_TYPE_SHORT:
				$value = $this->getSignedLShort();
				break;
			case Entity::DATA_TYPE_INT:
				$value = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarInt() : $this->getLInt();
				break;
			case Entity::DATA_TYPE_FLOAT:
				$value = $this->getLFloat();
				break;
			case Entity::DATA_TYPE_STRING:
				$value = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getString() : $this->get($this->getLShort());
				break;
			case Entity::DATA_TYPE_SLOT:
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_361){
				    $value = (new NetworkLittleEndianNBTStream())->read($this->buffer, false, $this->offset, 512);
				}else{
				    $value = $this->getSlot();
				}
				break;
			case Entity::DATA_TYPE_POS:
				$value = new Vector3();
				$this->getSignedBlockPosition($value->x, $value->y, $value->z);
				break;
			case Entity::DATA_TYPE_LONG:
				$value = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarLong() : $this->getLLong();
				break;
			case Entity::DATA_TYPE_VECTOR3F:
				$value = $this->getVector3();
				break;
			default:
				throw new UnexpectedValueException("Invalid data type " . $type);
		}

		return $value;
    }

	public function putEntityMetadata(array $metadata) : void{
	    $metadata = MetadataConvertor::updateMeta($metadata, $this->getProtocol());

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putUnsignedVarInt(count($metadata));
		}
		foreach($metadata as $key => $d){
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	$this->putUnsignedVarInt($key); 
		    	$this->putUnsignedVarInt($d[0]); 
				if($this->getProtocol() >= ProtocolInfo::PROTOCOL_2193){
					$this->putByte($d[0]); 
				}
		    }else{
		        $this->putByte(($d[0] << 5) | ($key & 0x1F));
		    }
			switch($d[0]){
				case Entity::DATA_TYPE_BYTE:
                    $this->putByte($d[1]);
					break;
				case Entity::DATA_TYPE_SHORT:
                    $this->putLShort($d[1]);
					break;
				case Entity::DATA_TYPE_INT:
				    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
				    	$this->putVarInt($d[1]);
				    }else{
				        $this->putLInt($d[1]);
				    }
					break;
				case Entity::DATA_TYPE_FLOAT:
                    $this->putLFloat($d[1]);
					break;
				case Entity::DATA_TYPE_STRING:
				    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
				    	$this->putString($d[1]);
				    }else{
				        $this->putLShort(strlen($d[1]));
				        $this->put($d[1]);
				    }
					break;
				case Entity::DATA_TYPE_SLOT:
				    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_361){
						$tag = ($d[1] instanceof \pocketmine\item\Item) ? $d[1]->getNamedTag() : $d[1];
				        ($this->buffer .= (new NetworkLittleEndianNBTStream())->write($tag));
				    }elseif($this->getProtocol() <= ProtocolInfo::PROTOCOL_70 && $d[1] instanceof Item){
				        $this->putLShort($d[1]->getId());
				        $this->putByte($d[1]->getCount());
				        $this->putLShort($d[1]->getDamage());
				    }else{
				        $this->putSlot($d[1]);
				    }
					break;
				case Entity::DATA_TYPE_POS:
					$v = $d[1];
					if($v !== null){
						$this->putSignedBlockPosition($v->x, $v->y, $v->z);
					}else{
						$this->putSignedBlockPosition(0, 0, 0);
					}
					break;
				case Entity::DATA_TYPE_LONG:
				    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
				    	$this->putVarLong($d[1]);
				    }else{
				        $this->putLLong($d[1]);
				    }
					break;
				case Entity::DATA_TYPE_VECTOR3F:
					$this->putVector3Nullable($d[1]);
					break;
				default:
					throw new UnexpectedValueException("Invalid data type " . $d[0]);
			}
		}
		if($this->getProtocol() < ProtocolInfo::PROTOCOL_90){
		    $this->put("\x7f"); 
		}
	}

	public function getAttributeList() : array{
		$list = [];
		$count = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getUnsignedVarInt() : $this->getShort();

		for($i = 0; $i < $count; ++$i){
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	$min = $this->getLFloat();
		    	$max = $this->getLFloat();
		    	$current = $this->getLFloat();
		    }else{
		    	$min = $this->getFloat();
		    	$max = $this->getFloat();
		    	$current = $this->getFloat();
		    }
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_729){
			    	$this->getLFloat(); 
                    $this->getLFloat(); 
		    	}
		    	$default = $this->getLFloat();
			}
			$name = $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getString() : $this->getShortString();
			$modifiers = [];
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_544){
		    	for($j = 0, $modifierCount = $this->getUnsignedVarInt(); $j < $modifierCount; $j++){
			    	$modifiers[] = AttributeModifier::read($this);
		    	}
			}

			$attr = Attribute::getAttributeByName($name);
			if($attr === null && ($legacyAttrId = MultiversionEnums::getAttributeIdByName($this->getProtocol(), $name)) !== null){
				$attr = Attribute::getAttribute($legacyAttrId);
			}
			if($attr !== null){
				$attr->setMinValue($min);
				$attr->setMaxValue($max);
				$attr->setValue($current);
				$attr->setDefaultValue($default ?? $current);
				$attr->setModifiers($modifiers);

				$list[] = $attr;
			}else{
				throw new UnexpectedValueException("Unknown attribute type \"$name\"");
			}
		}

		return $list;
	}

	public function putAttributeList(Attribute ...$attributes) : void{
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putUnsignedVarInt(count($attributes));
	    }else{
	        $this->putShort(count($attributes));
	    }
		foreach($attributes as $attribute){
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
                $this->putLFloat($attribute->getMinValue());
                $this->putLFloat($attribute->getMaxValue());
                $this->putLFloat($attribute->getValue());
		    }else{
                $this->putFloat($attribute->getMinValue());
                $this->putFloat($attribute->getMaxValue());
                $this->putFloat($attribute->getValue());
		    }
            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_729){
			    	$this->putLFloat($attribute->getMinValue()); 
                    $this->putLFloat($attribute->getMaxValue()); 
		    	}
                $this->putLFloat($attribute->getDefaultValue());
            }
            $name = MultiversionEnums::getAttributeName($this->getProtocol(), $attribute->getId()) ?? $attribute->getName();
            if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
		    	$this->putString($name);
            }else{
                $this->putShortString($name);
            }
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_544){
		    	$this->putUnsignedVarInt(count($attribute->getModifiers()));
		    	foreach($attribute->getModifiers() as $modifier){
		    	    $modifier->write($this);
		    	}
			}
		}
	}

	final public function getEntityUniqueId() : int{
		return $this->getProtocol() >= ProtocolInfo::PROTOCOL_90 ? $this->getVarLong() : $this->getLong();
	}

	public function putEntityUniqueId(int $eid) : void{
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarLong($eid);
	    }else{
	        $this->putLong($eid);
	    }
	}

	final public function getEntityRuntimeId() : int{
		return $this->getProtocol() < ProtocolInfo::PROTOCOL_90 ? $this->getLong() : $this->getUnsignedVarLong();
	}

	public function putEntityRuntimeId(int $eid) : void{
	    if($this->getProtocol() < ProtocolInfo::PROTOCOL_90){
	        $this->putLong($eid);
	    }else{
	    	$this->putUnsignedVarLong($eid);
	    }
	}

	public function getBlockPosition(&$x, &$y, &$z) : void{
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$x = $this->getVarInt();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_475){
	    		$y = $this->getVarInt();
	    	}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_92){
		        $y = $this->getUnsignedVarInt();
	    	}else{
		        $y = $this->getByte();
		    }
	    	$z = $this->getVarInt();
	    }else{
	        $x = $this->getInt();
	        $y = $this->getInt();
	        $z = $this->getInt();
	    }
	}

	public function putBlockPosition(int $x, int $y, int $z) : void{
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarInt($x);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_475){
	    		$this->putVarInt($y);
	    	}elseif($this->getProtocol() >= ProtocolInfo::PROTOCOL_92){
	        	$this->putUnsignedVarInt($y);
	    	}else{
		        $this->putByte($y);
	    	}
	    	$this->putVarInt($z);
	    }else{
	        $this->putInt($x);
	        $this->putInt($y);
	        $this->putInt($z);
	    }
	}

	public function getSignedBlockPosition(&$x, &$y, &$z) : void{
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$x = $this->getVarInt();
	    	$y = $this->getVarInt();
	    	$z = $this->getVarInt();
	    }else{
	    	$x = $this->getLInt();
	    	$y = $this->getLInt();
	    	$z = $this->getLInt();
	    }
	}

	public function putSignedBlockPosition(int $x, int $y, int $z) : void{
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	$this->putVarInt($x);
	    	$this->putVarInt($y);
	    	$this->putVarInt($z);
	    }else{
	    	$this->putLInt($x);
	    	$this->putLInt($y);
	    	$this->putLInt($z);
	    }
	}

	public function getVector3() : Vector3{
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
	    	return new Vector3(
                $this->getLFloat(),
                $this->getLFloat(),
                $this->getLFloat()
		    );
	    }else{
	    	return new Vector3(
                $this->getFloat(),
                $this->getFloat(),
                $this->getFloat()
		    );
	    }
	}

	public function putVector3Nullable(?Vector3 $vector) : void{
		if($vector){
			$this->putVector3($vector);
		}else{
		    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
                $this->putLFloat(0.0);
                $this->putLFloat(0.0);
                $this->putLFloat(0.0);
		    }else{
                $this->putFloat(0.0);
                $this->putFloat(0.0);
                $this->putFloat(0.0);
		    }
		}
	}

	public function putVector3(Vector3 $vector) : void{
	    if($this->getProtocol() >= ProtocolInfo::PROTOCOL_90){
            $this->putLFloat($vector->x);
            $this->putLFloat($vector->y);
            $this->putLFloat($vector->z);
	    }else{
            $this->putFloat($vector->x);
            $this->putFloat($vector->y);
            $this->putFloat($vector->z);
	    }
	}

    public function getVector2() : Vector2{
        $x = $this->getLFloat();
        $y = $this->getLFloat();
        return new Vector2($x, $y);
    }

    public function putVector2(Vector2 $vector2) : void{
        $this->putLFloat($vector2->x);
        $this->putLFloat($vector2->y);
    }

	public function getByteRotation() : float{
		return (float) ((ord($this->get(1))) * (360 / 256));
	}

	public function putByteRotation(float $rotation) : void{
		($this->buffer .= chr((int) ($rotation / (360 / 256))));
	}

	public function getGameRules(bool $isStartGame = false) : array{
		$count = $this->getUnsignedVarInt();
		$rules = [];
		for($i = 0; $i < $count; ++$i){
			$name = $this->getString();
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_440){
		    	$isPlayerModifiable = $this->getBool();
			}
			$type = $this->getUnsignedVarInt();
			$value = null;
			switch($type){
				case GameRuleType::BOOL:
					$value = (($this->get(1) !== "\x00"));
					break;
				case GameRuleType::INT:
					$value = ($this->getProtocol() >= ProtocolInfo::PROTOCOL_844 && !$isStartGame) ? $this->getLInt() : $this->getUnsignedVarInt();
					break;
				case GameRuleType::FLOAT:
					$value = $this->getLFloat();
					break;
			}

			$rules[$name] = [$type, $value, $isPlayerModifiable ?? false];
		}

		return $rules;
	}

	public function putGameRules(array $rules, bool $isStartGame = false) : void{
		$this->putUnsignedVarInt(count($rules));
		foreach($rules as $name => $rule){
			$this->putString($name);
			if($this->getProtocol() >= ProtocolInfo::PROTOCOL_440){
			    $this->putBool($rule[2]);
			}
	    	$this->putUnsignedVarInt($rule[0]);
			switch($rule[0]){
				case GameRuleType::BOOL:
                    $this->putBool($rule[1]);
					break;
				case GameRuleType::INT:
					if($this->getProtocol() >= ProtocolInfo::PROTOCOL_844 && !$isStartGame){
						$this->putLInt($rule[1]);
					}else{
						$this->putUnsignedVarInt($rule[1]);
					}
					break;
				case GameRuleType::FLOAT:
                    $this->putLFloat($rule[1]);
					break;
			}
		}
	}

	protected function getEntityLink() : EntityLink{
		$link = new EntityLink();

		$link->fromEntityUniqueId = $this->getEntityUniqueId();
		$link->toEntityUniqueId = $this->getEntityUniqueId();
		$link->type = $this->getByte();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
	    	$link->immediate = $this->getBool();
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
		        $link->causedByRider = $this->getBool();
                if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
                    $link->vehicleAngularVelocity = $this->getLFloat();
                }
	    	}
		}

		return $link;
	}

	protected function putEntityLink(EntityLink $link) : void{
		$this->putEntityUniqueId($link->fromEntityUniqueId);
		$this->putEntityUniqueId($link->toEntityUniqueId);
        $this->putByte($link->type);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_130){
            $this->putBool($link->immediate);
	    	if($this->getProtocol() >= ProtocolInfo::PROTOCOL_401){
                $this->putBool($link->causedByRider);
                if($this->getProtocol() >= ProtocolInfo::PROTOCOL_712){
                    $this->putLFloat($link->vehicleAngularVelocity);
                }
	    	}
		}
	}

	protected function getCommandOriginData() : CommandOriginData{
		$result = new CommandOriginData();

		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_898){
			$typeName = $this->getString();
			$result->typeName = $typeName;
			$result->type = CommandOriginData::STRING_TO_INT[$typeName] ?? CommandOriginData::ORIGIN_PLAYER;
			$result->uuid = $this->getUUID();
			$result->requestId = $this->getString();
			$result->varlong1 = $this->getLLong();
			return $result;
		}

		$result->type = $this->getUnsignedVarInt();
		$result->uuid = $this->getUUID();
		$result->requestId = $this->getString();

		if($result->type === CommandOriginData::ORIGIN_DEV_CONSOLE or $result->type === CommandOriginData::ORIGIN_TEST){
			$result->varlong1 = $this->getVarLong();
		}

		return $result;
	}

	protected function putCommandOriginData(CommandOriginData $data) : void{
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_898){
			$typeName = $data->typeName ?? (CommandOriginData::INT_TO_STRING[$data->type] ?? "player");
			$this->putString($typeName);
			$this->putUUID($data->uuid);
			$this->putString($data->requestId);
			$this->putLLong($data->varlong1 ?? -1);
			return;
		}

		$this->putUnsignedVarInt($data->type);
		$this->putUUID($data->uuid);
		$this->putString($data->requestId);

		if($data->type === CommandOriginData::ORIGIN_DEV_CONSOLE or $data->type === CommandOriginData::ORIGIN_TEST){
			$this->putVarLong($data->varlong1);
		}
	}

	protected function getStructureSettings() : StructureSettings{
		$result = new StructureSettings();

		$result->paletteName = $this->getString();

		$result->ignoreEntities = $this->getBool();
		$result->ignoreBlocks = $this->getBool();

		$this->getBlockPosition($result->structureSizeX, $result->structureSizeY, $result->structureSizeZ);
		$this->getBlockPosition($result->structureOffsetX, $result->structureOffsetY, $result->structureOffsetZ);

		$result->lastTouchedByPlayerID = $this->getEntityUniqueId();
		$result->rotation = $this->getByte();
		$result->mirror = $this->getByte();
		$result->integrityValue = $this->getFloat();
		$result->integritySeed = $this->getInt();

		return $result;
	}

	protected function putStructureSettings(StructureSettings $structureSettings) : void{
		$this->putString($structureSettings->paletteName);

        $this->putBool($structureSettings->ignoreEntities);
        $this->putBool($structureSettings->ignoreBlocks);

		$this->putBlockPosition($structureSettings->structureSizeX, $structureSettings->structureSizeY, $structureSettings->structureSizeZ);
		$this->putBlockPosition($structureSettings->structureOffsetX, $structureSettings->structureOffsetY, $structureSettings->structureOffsetZ);

		$this->putEntityUniqueId($structureSettings->lastTouchedByPlayerID);
        $this->putByte($structureSettings->rotation);
        $this->putByte($structureSettings->mirror);
        $this->putFloat($structureSettings->integrityValue);
        $this->putInt($structureSettings->integritySeed);
	}

	protected function getStructureEditorData() : StructureEditorData{
		$result = new StructureEditorData();

		$result->structureName = $this->getString();
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_776){
			$result->filteredStructureName = $this->getString();
		}
		$result->structureDataField = $this->getString();

		$result->includePlayers = $this->getBool();
		$result->showBoundingBox = $this->getBool();

		$result->structureBlockType = $this->getVarInt();
		$result->structureSettings = $this->getStructureSettings();
		$result->structureRedstoneSaveMove = $this->getVarInt();

		return $result;
	}

	protected function putStructureEditorData(StructureEditorData $structureEditorData) : void{
		$this->putString($structureEditorData->structureName);
		if($this->getProtocol() >= ProtocolInfo::PROTOCOL_776){
			$this->putString($structureEditorData->filteredStructureName);
		}
		$this->putString($structureEditorData->structureDataField);

        $this->putBool($structureEditorData->includePlayers);
        $this->putBool($structureEditorData->showBoundingBox);

		$this->putVarInt($structureEditorData->structureBlockType);
		$this->putStructureSettings($structureEditorData->structureSettings);
		$this->putVarInt($structureEditorData->structureRedstoneSaveMove);
	}

	public function getNbtRoot() : NamedTag{
		$offset = $this->getOffset();
		try{
			$result = (new NetworkLittleEndianNBTStream())->read($this->getBuffer(), false, $offset, 512);
			assert($result instanceof NamedTag, "doMultiple is false so we should definitely have a NamedTag here");
			return $result;
		}finally{
			$this->setOffset($offset);
		}
	}

	public function getNbtCompoundRoot() : CompoundTag{
		$root = $this->getNbtRoot();
		if(!($root instanceof CompoundTag)){
			throw new UnexpectedValueException("Expected TAG_Compound root");
		}
		return $root;
	}

	public function readGenericTypeNetworkId() : int{
		return $this->getVarInt();
	}

	public function writeGenericTypeNetworkId(int $id) : void{
		$this->putVarInt($id);
	}

	public function readRecipeNetId() : int{
		return $this->getUnsignedVarInt();
	}

	public function writeRecipeNetId(int $id) : void{
		$this->putUnsignedVarInt($id);
	}

	public function readCreativeItemNetId() : int{
		return $this->getUnsignedVarInt();
	}

	public function writeCreativeItemNetId(int $id) : void{
		$this->putUnsignedVarInt($id);
	}

	public function readItemStackNetIdVariant() : int{
		return $this->getVarInt();
	}

	public function writeItemStackNetIdVariant(int $id) : void{
		$this->putVarInt($id);
	}

	public function readItemStackRequestId() : int{
		return $this->getVarInt();
	}

	public function writeItemStackRequestId(int $id) : void{
		$this->putVarInt($id);
	}

	public function readLegacyItemStackRequestId() : int{
		return $this->getVarInt();
	}

	public function writeLegacyItemStackRequestId(int $id) : void{
		$this->putVarInt($id);
	}

	public function readServerItemStackId() : int{
		return $this->getVarInt();
	}

	public function writeServerItemStackId(int $id) : void{
		$this->putVarInt($id);
	}

	protected function prepareGeometryDataForOld(?string $skinGeometryData) : ?string{
		if(!empty($skinGeometryData)){
			if(($tempData = @json_decode($skinGeometryData, true))){
				unset($tempData["format_version"]);
				return json_encode($tempData);
			}
		}

		return $skinGeometryData;
	}

    public function readOptional(Closure $reader) : mixed{
        if($this->getBool()){
            return $reader();
        }
        return null;
    }

    public function writeOptional(mixed $value, Closure $writer) : void{
        if($value !== null){
            $this->putBool(true);
            $writer($value);
        }else{
            $this->putBool(false);
        }
    }
}

/* Based on PocketMine-MP (LGPL-3.0) */
