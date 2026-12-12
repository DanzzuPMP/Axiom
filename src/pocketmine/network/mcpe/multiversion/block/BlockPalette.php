<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\multiversion\block;

use pocketmine\network\mcpe\multiversion\block\palettes\Palette;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette220;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette221;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette240;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette260;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette270;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette274;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette280;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette310;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette330;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette340;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette354;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette360;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette370;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette389;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette407;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette408;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette419;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette428;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette440;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette448;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette465;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette471;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette486;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette503;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette526;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette534;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette544;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette560;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette567;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette575;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette582;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette589;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette594;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette618;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette622;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette630;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette649;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette662;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette671;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette685;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette712;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette729;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette748;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette766;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette776;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette786;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette800;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette2225;
use pocketmine\network\mcpe\multiversion\block\palettes\BlockPalette2259;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\Server;
use function krsort;

class BlockPalette{
    protected static $palettes = [];
    /** @var array<int, int> */
    protected static $resolvedProtocols = [];

    public static function getPalettePools() : array{
        return [
            ProtocolInfo::PROTOCOL_2259 => new BlockPalette2259(),
            ProtocolInfo::PROTOCOL_2225 => new BlockPalette2225(),
            ProtocolInfo::PROTOCOL_2193 => new BlockPalette2225(),
            ProtocolInfo::PROTOCOL_800 => new BlockPalette800(),
            ProtocolInfo::PROTOCOL_786 => new BlockPalette786(),
            ProtocolInfo::PROTOCOL_776 => new BlockPalette776(),
            ProtocolInfo::PROTOCOL_766 => new BlockPalette766(),
            ProtocolInfo::PROTOCOL_748 => new BlockPalette748(),
            ProtocolInfo::PROTOCOL_729 => new BlockPalette729(),
            ProtocolInfo::PROTOCOL_712 => new BlockPalette712(),
            ProtocolInfo::PROTOCOL_685 => new BlockPalette685(),
            ProtocolInfo::PROTOCOL_671 => new BlockPalette671(),
            ProtocolInfo::PROTOCOL_662 => new BlockPalette662(),
            ProtocolInfo::PROTOCOL_649 => new BlockPalette649(),
            ProtocolInfo::PROTOCOL_630 => new BlockPalette630(),
            ProtocolInfo::PROTOCOL_622 => new BlockPalette622(),
            ProtocolInfo::PROTOCOL_618 => new BlockPalette618(),
            ProtocolInfo::PROTOCOL_594 => new BlockPalette594(),
            ProtocolInfo::PROTOCOL_589 => new BlockPalette589(),
            ProtocolInfo::PROTOCOL_582 => new BlockPalette582(),
            ProtocolInfo::PROTOCOL_575 => new BlockPalette575(),
            ProtocolInfo::PROTOCOL_567 => new BlockPalette567(),
            ProtocolInfo::PROTOCOL_560 => new BlockPalette560(),
            ProtocolInfo::PROTOCOL_544 => new BlockPalette544(),
            ProtocolInfo::PROTOCOL_534 => new BlockPalette534(),
            ProtocolInfo::PROTOCOL_526 => new BlockPalette526(),
            ProtocolInfo::PROTOCOL_503 => new BlockPalette503(),
            ProtocolInfo::PROTOCOL_486 => new BlockPalette486(),
            ProtocolInfo::PROTOCOL_471 => new BlockPalette471(),
            ProtocolInfo::PROTOCOL_465 => new BlockPalette465(),
            ProtocolInfo::PROTOCOL_448 => new BlockPalette448(),
            ProtocolInfo::PROTOCOL_440 => new BlockPalette440(),
            ProtocolInfo::PROTOCOL_428 => new BlockPalette428(),
            ProtocolInfo::PROTOCOL_419 => new BlockPalette419(),
            ProtocolInfo::PROTOCOL_408 => new BlockPalette408(),
            ProtocolInfo::PROTOCOL_407 => new BlockPalette407(),
            ProtocolInfo::PROTOCOL_389 => new BlockPalette389(),
            ProtocolInfo::PROTOCOL_370 => new BlockPalette370(),
            ProtocolInfo::PROTOCOL_360 => new BlockPalette360(),
            ProtocolInfo::PROTOCOL_354 => new BlockPalette354(),
            ProtocolInfo::PROTOCOL_340 => new BlockPalette340(),
            ProtocolInfo::PROTOCOL_330 => new BlockPalette330(),
            ProtocolInfo::PROTOCOL_310 => new BlockPalette310(),
            ProtocolInfo::PROTOCOL_280 => new BlockPalette280(),
            ProtocolInfo::PROTOCOL_274 => new BlockPalette274(),
            ProtocolInfo::PROTOCOL_270 => new BlockPalette270(),
            ProtocolInfo::PROTOCOL_260 => new BlockPalette260(),
            ProtocolInfo::PROTOCOL_240 => new BlockPalette240(),
            ProtocolInfo::PROTOCOL_221 => new BlockPalette221(),
            ProtocolInfo::PROTOCOL_220 => new BlockPalette220()
        ];
    }

    public static function initPalette(int $paletteProtocol) : void{
        $pools = self::getPalettePools();

        foreach($pools as $protocol => $paletteClass){
            if($paletteProtocol >= $protocol){
                if(!isset(self::$palettes[$protocol])){
                    $asyncPool = null;
                    try{
                        $server = Server::getInstance();
                        $asyncPool = $server->getAsyncPool();
                    }catch(\Throwable $e){
                        $asyncPool = null;
                    }

                    if($protocol >= ProtocolInfo::PROTOCOL_2193 || $asyncPool === null){
                        $paletteClass::init();
                        self::$palettes[$protocol] = $paletteClass;
                        krsort(self::$palettes);
                    }else{
                        $asyncPool->submitTask(new BlockPaletteInitTask(
                            $paletteClass,
                            $protocol,
                            function(Palette $palette, int $protocol) : void{
                                self::$palettes[$protocol] = $palette;
                                krsort(self::$palettes);
                            }
                        ));
                    }
                }

                break;
            }
        }
    }

    public static function initPaletteSync(int $paletteProtocol) : void{
        $pools = self::getPalettePools();
        foreach($pools as $protocol => $paletteClass){
            if($paletteProtocol >= $protocol){
                if(!isset(self::$palettes[$protocol])){
                    $paletteClass::init();
                    self::$palettes[$protocol] = $paletteClass;
                    krsort(self::$palettes);
                }
                break;
            }
        }
    }

    public static function getPalette(int $playerProtocol) : ?Palette{
        if(isset(self::$resolvedProtocols[$playerProtocol])){
            $targetProtocol = self::$resolvedProtocols[$playerProtocol];
            if($targetProtocol === 0){
                return null;
            }
            if(isset(self::$palettes[$targetProtocol])){
                return clone self::$palettes[$targetProtocol];
            }
        }
        foreach(self::getPalettePools() as $protocol => $paletteClass){
            if($playerProtocol >= $protocol){
                self::$resolvedProtocols[$playerProtocol] = $protocol;
                if(!isset(self::$palettes[$protocol])){
                    $paletteClass::init();
                    self::addPalette($paletteClass, $protocol);
                }
                return clone self::$palettes[$protocol];
            }
        }
        self::$resolvedProtocols[$playerProtocol] = 0;
        return null;
    }

    public static function addPalette(Palette $palette, int $paletteProtocol) : void{
        
        self::$palettes[$paletteProtocol] = $palette;
        krsort(self::$palettes);
    }

}

/* Based on PocketMine-MP (LGPL-3.0) */
