<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\protocol\PacketsIds\PacketMagicNumbers;
use function in_array;

final class ProtocolInfo implements PacketMagicNumbers{

	public const CURRENT_PROTOCOL = ProtocolInfo::PROTOCOL_81;

	public const ACCEPTED_PROTOCOLS = [
	    ProtocolInfo::PROTOCOL_41,
	    ProtocolInfo::PROTOCOL_45,
	    ProtocolInfo::PROTOCOL_46,
	    ProtocolInfo::PROTOCOL_60,
	    ProtocolInfo::PROTOCOL_70,
	    ProtocolInfo::PROTOCOL_81,
	    ProtocolInfo::PROTOCOL_82,
	    ProtocolInfo::PROTOCOL_83,
	    ProtocolInfo::PROTOCOL_84,
	    ProtocolInfo::PROTOCOL_90,
	    ProtocolInfo::PROTOCOL_91,
	    ProtocolInfo::PROTOCOL_92,
		ProtocolInfo::PROTOCOL_100,
		ProtocolInfo::PROTOCOL_101,
		ProtocolInfo::PROTOCOL_102,
		ProtocolInfo::PROTOCOL_105,
		ProtocolInfo::PROTOCOL_106,
		ProtocolInfo::PROTOCOL_107,
		ProtocolInfo::PROTOCOL_110,
		ProtocolInfo::PROTOCOL_111,
		ProtocolInfo::PROTOCOL_112,
		ProtocolInfo::PROTOCOL_113,
		ProtocolInfo::PROTOCOL_130,
		ProtocolInfo::PROTOCOL_131,
		ProtocolInfo::PROTOCOL_132,
		ProtocolInfo::PROTOCOL_133,
		ProtocolInfo::PROTOCOL_134,
		ProtocolInfo::PROTOCOL_135,
		ProtocolInfo::PROTOCOL_136,
		ProtocolInfo::PROTOCOL_137,
		ProtocolInfo::PROTOCOL_140,
		ProtocolInfo::PROTOCOL_141,
		ProtocolInfo::PROTOCOL_150,
		ProtocolInfo::PROTOCOL_160,
		ProtocolInfo::PROTOCOL_200,
		ProtocolInfo::PROTOCOL_201,
		ProtocolInfo::PROTOCOL_220,
		ProtocolInfo::PROTOCOL_221,
		ProtocolInfo::PROTOCOL_222,
		ProtocolInfo::PROTOCOL_223,
		ProtocolInfo::PROTOCOL_224,
		ProtocolInfo::PROTOCOL_240,
		ProtocolInfo::PROTOCOL_250,
		ProtocolInfo::PROTOCOL_260,
		ProtocolInfo::PROTOCOL_261,
		ProtocolInfo::PROTOCOL_270,
		ProtocolInfo::PROTOCOL_271,
		ProtocolInfo::PROTOCOL_273,
		ProtocolInfo::PROTOCOL_274,
		ProtocolInfo::PROTOCOL_280,
		ProtocolInfo::PROTOCOL_281,
		ProtocolInfo::PROTOCOL_282,
		ProtocolInfo::PROTOCOL_290,
		ProtocolInfo::PROTOCOL_291,
		ProtocolInfo::PROTOCOL_310,
		ProtocolInfo::PROTOCOL_311,
		ProtocolInfo::PROTOCOL_312,
		ProtocolInfo::PROTOCOL_313,
		ProtocolInfo::PROTOCOL_330,
		ProtocolInfo::PROTOCOL_331,
		ProtocolInfo::PROTOCOL_332,
		ProtocolInfo::PROTOCOL_340,
		ProtocolInfo::PROTOCOL_342,
		ProtocolInfo::PROTOCOL_350,
		ProtocolInfo::PROTOCOL_351,
		ProtocolInfo::PROTOCOL_352,
		ProtocolInfo::PROTOCOL_353,
		ProtocolInfo::PROTOCOL_354,
		ProtocolInfo::PROTOCOL_360,
		ProtocolInfo::PROTOCOL_361,
		ProtocolInfo::PROTOCOL_370,
		ProtocolInfo::PROTOCOL_371,
		ProtocolInfo::PROTOCOL_385,
		ProtocolInfo::PROTOCOL_386,
		ProtocolInfo::PROTOCOL_387,
		ProtocolInfo::PROTOCOL_388,
		ProtocolInfo::PROTOCOL_389,
		ProtocolInfo::PROTOCOL_390,
		ProtocolInfo::PROTOCOL_391,
		ProtocolInfo::PROTOCOL_392,
		ProtocolInfo::PROTOCOL_393,
		ProtocolInfo::PROTOCOL_394,
		ProtocolInfo::PROTOCOL_395,
		ProtocolInfo::PROTOCOL_396,
		ProtocolInfo::PROTOCOL_400,
		ProtocolInfo::PROTOCOL_401,
		ProtocolInfo::PROTOCOL_402,
		ProtocolInfo::PROTOCOL_403,
		ProtocolInfo::PROTOCOL_404,
		ProtocolInfo::PROTOCOL_405,
		ProtocolInfo::PROTOCOL_406,
		ProtocolInfo::PROTOCOL_407,
		ProtocolInfo::PROTOCOL_408,
		ProtocolInfo::PROTOCOL_409,
		ProtocolInfo::PROTOCOL_410,
		ProtocolInfo::PROTOCOL_411,
		ProtocolInfo::PROTOCOL_412,
		ProtocolInfo::PROTOCOL_413,
		ProtocolInfo::PROTOCOL_414,
		ProtocolInfo::PROTOCOL_415,
		ProtocolInfo::PROTOCOL_416,
		ProtocolInfo::PROTOCOL_417,
		ProtocolInfo::PROTOCOL_418,
		ProtocolInfo::PROTOCOL_419,
		ProtocolInfo::PROTOCOL_420,
		ProtocolInfo::PROTOCOL_421,
		ProtocolInfo::PROTOCOL_422,
		ProtocolInfo::PROTOCOL_423,
		ProtocolInfo::PROTOCOL_424,
		ProtocolInfo::PROTOCOL_425,
		ProtocolInfo::PROTOCOL_427,
		ProtocolInfo::PROTOCOL_428,
		ProtocolInfo::PROTOCOL_429,
		ProtocolInfo::PROTOCOL_430,
		ProtocolInfo::PROTOCOL_431,
		ProtocolInfo::PROTOCOL_440,
		ProtocolInfo::PROTOCOL_448,
		ProtocolInfo::PROTOCOL_465,
		ProtocolInfo::PROTOCOL_471,
		ProtocolInfo::PROTOCOL_475,
		ProtocolInfo::PROTOCOL_486,
		ProtocolInfo::PROTOCOL_503,
		ProtocolInfo::PROTOCOL_526,
		ProtocolInfo::PROTOCOL_527,
		ProtocolInfo::PROTOCOL_534,
		ProtocolInfo::PROTOCOL_544,
		ProtocolInfo::PROTOCOL_545,
		ProtocolInfo::PROTOCOL_553,
		ProtocolInfo::PROTOCOL_554,
		ProtocolInfo::PROTOCOL_557,
		ProtocolInfo::PROTOCOL_560,
		ProtocolInfo::PROTOCOL_567,
		ProtocolInfo::PROTOCOL_568,
		ProtocolInfo::PROTOCOL_575,
		ProtocolInfo::PROTOCOL_582,
		ProtocolInfo::PROTOCOL_589,
		ProtocolInfo::PROTOCOL_594,
		ProtocolInfo::PROTOCOL_618,
		ProtocolInfo::PROTOCOL_622,
		ProtocolInfo::PROTOCOL_630,
		ProtocolInfo::PROTOCOL_649,
		ProtocolInfo::PROTOCOL_662,
		ProtocolInfo::PROTOCOL_671,
		ProtocolInfo::PROTOCOL_685,
		ProtocolInfo::PROTOCOL_686,
		ProtocolInfo::PROTOCOL_712,
		ProtocolInfo::PROTOCOL_729,
		ProtocolInfo::PROTOCOL_748,
		ProtocolInfo::PROTOCOL_766,
		ProtocolInfo::PROTOCOL_776,
		ProtocolInfo::PROTOCOL_786,
		ProtocolInfo::PROTOCOL_800,
        ProtocolInfo::PROTOCOL_818,
        ProtocolInfo::PROTOCOL_824,
        ProtocolInfo::PROTOCOL_827,
        ProtocolInfo::PROTOCOL_844,
        ProtocolInfo::PROTOCOL_859,
        ProtocolInfo::PROTOCOL_898,
        ProtocolInfo::PROTOCOL_924,
        ProtocolInfo::PROTOCOL_2193,
        2220, 2221, 2222, 2223, 2224,
        ProtocolInfo::PROTOCOL_2225,
        2226, 2227, 2228, 2229, 2230, 2231, 2232, 2233, 2234, 2235,
        ProtocolInfo::PROTOCOL_2259,
	];

	public static function isAcceptedProtocol(int $protocol) : bool{
		return $protocol >= self::PROTOCOL_2220
			|| $protocol === self::PROTOCOL_2193
			|| ($protocol >= self::PROTOCOL_818 && $protocol < 1200)
			|| in_array($protocol, self::ACCEPTED_PROTOCOLS, true);
	}

    public const PROTOCOL_41 = 41; // 0.14.0 alpha
    public const PROTOCOL_45 = 45; // 0.14.0 - 0.14.1
    public const PROTOCOL_46 = 46; // 0.14.2 beta
    public const PROTOCOL_60 = 60; // 0.14.2
    public const PROTOCOL_70 = 70; // 0.14.3
    public const PROTOCOL_81 = 81; 
    public const PROTOCOL_82 = 82; 
    public const PROTOCOL_83 = 83; 
    public const PROTOCOL_84 = 84; // 0.15.10
    public const PROTOCOL_90 = 90; 
    public const PROTOCOL_91 = 91; 
    public const PROTOCOL_92 = 92; 
    public const PROTOCOL_100 = 100; 
	public const PROTOCOL_101 = 101; 
	public const PROTOCOL_102 = 102; 
	public const PROTOCOL_105 = 105; 
	public const PROTOCOL_106 = 106; 
	public const PROTOCOL_107 = 107; 

	public const PROTOCOL_110 = 110; 
	public const PROTOCOL_111 = 111; 
	public const PROTOCOL_112 = 112; 
	public const PROTOCOL_113 = 113; 

	public const PROTOCOL_130 = 130; 
	public const PROTOCOL_131 = 131; 
	public const PROTOCOL_132 = 132; 
	public const PROTOCOL_133 = 133; 
	public const PROTOCOL_134 = 134; 
	public const PROTOCOL_135 = 135; 
	public const PROTOCOL_136 = 136; 
	public const PROTOCOL_137 = 137; 
	public const PROTOCOL_140 = 140; 
	public const PROTOCOL_141 = 141; 
	public const PROTOCOL_150 = 150; 
	public const PROTOCOL_160 = 160; 
	public const PROTOCOL_200 = 200; 
	public const PROTOCOL_201 = 201; 
	public const PROTOCOL_220 = 220; 
	public const PROTOCOL_221 = 221; 
	public const PROTOCOL_222 = 222; 
	public const PROTOCOL_223 = 223; 
	public const PROTOCOL_224 = 224; 
	public const PROTOCOL_240 = 240; 
	public const PROTOCOL_250 = 250; 
	public const PROTOCOL_260 = 260; 

	public const PROTOCOL_261 = 261; 

	public const PROTOCOL_270 = 270; 
	public const PROTOCOL_271 = 271; 
	public const PROTOCOL_273 = 273; 
	public const PROTOCOL_274 = 274; 

	public const PROTOCOL_280 = 280; 
	public const PROTOCOL_281 = 281; 
	public const PROTOCOL_282 = 282; 

	public const PROTOCOL_290 = 290; 
	public const PROTOCOL_291 = 291; 

	public const PROTOCOL_310 = 310; 
	public const PROTOCOL_311 = 311; 
	public const PROTOCOL_312 = 312; 
	public const PROTOCOL_313 = 313; 

	public const PROTOCOL_330 = 330; 
	public const PROTOCOL_331 = 331; 
	public const PROTOCOL_332 = 332; 

	public const PROTOCOL_340 = 340; 
	public const PROTOCOL_342 = 342; 

	public const PROTOCOL_350 = 350; 
	public const PROTOCOL_351 = 351; 
	public const PROTOCOL_352 = 352; 
	public const PROTOCOL_353 = 353; 
	public const PROTOCOL_354 = 354; 

	public const PROTOCOL_360 = 360; 
	public const PROTOCOL_361 = 361; 

	public const PROTOCOL_370 = 370; 
	public const PROTOCOL_371 = 371; 
	public const PROTOCOL_385 = 385; 
	public const PROTOCOL_386 = 386; 
	public const PROTOCOL_387 = 387; 
	public const PROTOCOL_388 = 388; 
	public const PROTOCOL_389 = 389; 

    public const PROTOCOL_390 = 390; 

	public const PROTOCOL_391 = 391; 
	public const PROTOCOL_392 = 392; 
	public const PROTOCOL_393 = 393; 
	public const PROTOCOL_394 = 394; 
	public const PROTOCOL_395 = 395; 
	public const PROTOCOL_396 = 396; 

    public const PROTOCOL_400 = 400; 
	public const PROTOCOL_401 = 401; 
	public const PROTOCOL_402 = 402; 
	public const PROTOCOL_403 = 403; 
	public const PROTOCOL_404 = 404; 
	public const PROTOCOL_405 = 405; 
	public const PROTOCOL_406 = 406; 
	public const PROTOCOL_407 = 407; 
	public const PROTOCOL_408 = 408; 
	public const PROTOCOL_409 = 409; 
    public const PROTOCOL_410 = 410; 
    public const PROTOCOL_411 = 411; 
	public const PROTOCOL_412 = 412; 
	public const PROTOCOL_413 = 413; 
	public const PROTOCOL_414 = 414; 
	public const PROTOCOL_415 = 415; 
	public const PROTOCOL_416 = 416; 
	public const PROTOCOL_417 = 417; 
	public const PROTOCOL_418 = 418; 
	public const PROTOCOL_419 = 419; 
	public const PROTOCOL_420 = 420; 
	public const PROTOCOL_421 = 421; 
	public const PROTOCOL_422 = 422; 
	public const PROTOCOL_423 = 423; 
	public const PROTOCOL_424 = 424; 
	public const PROTOCOL_425 = 425; 
	public const PROTOCOL_427 = 427; 
	public const PROTOCOL_428 = 428; 
	public const PROTOCOL_429 = 429; 
	public const PROTOCOL_430 = 430; 
	public const PROTOCOL_431 = 431; 

	public const PROTOCOL_440 = 440; 
	public const PROTOCOL_448 = 448; 
	public const PROTOCOL_465 = 465; 
	public const PROTOCOL_471 = 471; 

	public const PROTOCOL_475 = 475; 
	public const PROTOCOL_486 = 486; 
	public const PROTOCOL_503 = 503; 

    public const PROTOCOL_526 = 526; 
    public const PROTOCOL_527 = 527; 
    public const PROTOCOL_534 = 534; 
    public const PROTOCOL_544 = 544; 
    public const PROTOCOL_545 = 545; 
	public const PROTOCOL_553 = 553; 
	public const PROTOCOL_554 = 554; 
	public const PROTOCOL_557 = 557; 
	public const PROTOCOL_560 = 560; 
	public const PROTOCOL_567 = 567; 
	public const PROTOCOL_568 = 568; 
	public const PROTOCOL_575 = 575; 
	public const PROTOCOL_582 = 582; 

	public const PROTOCOL_589 = 589; 
	public const PROTOCOL_594 = 594; 
	public const PROTOCOL_618 = 618; 
	public const PROTOCOL_622 = 622; 
	public const PROTOCOL_630 = 630; 
	public const PROTOCOL_649 = 649; 
	public const PROTOCOL_662 = 662; 
	public const PROTOCOL_671 = 671; 

	public const PROTOCOL_685 = 685; 
	public const PROTOCOL_686 = 686; 
	public const PROTOCOL_712 = 712; 
	public const PROTOCOL_729 = 729; 
	public const PROTOCOL_748 = 748; 
	public const PROTOCOL_766 = 766; 
	public const PROTOCOL_776 = 776; 
	public const PROTOCOL_786 = 786; 
	public const PROTOCOL_800 = 800; 
    public const PROTOCOL_818 = 818; 
    public const PROTOCOL_824 = 824; 
    public const PROTOCOL_827 = 827; 
    public const PROTOCOL_844 = 844; 
    public const PROTOCOL_859 = 859; 
    public const PROTOCOL_898 = 898; 
    public const PROTOCOL_924 = 924; 
    public const PROTOCOL_2193 = 2193; // 1.26.50 - 1.26.52
    public const PROTOCOL_2220 = 2220;
    public const PROTOCOL_2225 = 2225; 
    public const PROTOCOL_2259 = 2259; // 1.26.70
	public const MINECRAFT_VERSION = '0.14.0 - 1.26.70.1+';
	public const MINECRAFT_VERSION_NETWORK = '1.26.70';

}

/* Based on PocketMine-MP (LGPL-3.0) */
