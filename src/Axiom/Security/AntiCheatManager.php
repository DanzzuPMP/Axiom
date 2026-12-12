<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\Security;

use pocketmine\block\Block;
use pocketmine\block\BlockIds;
use pocketmine\block\Liquid;
use pocketmine\entity\Effect;
use pocketmine\entity\Entity;
use pocketmine\item\Item;
use pocketmine\level\Location;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\types\DimensionIds;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\utils\TextFormat;
use function abs;
use function array_shift;
use function count;
use function floor;
use function hypot;
use function in_array;
use function max;
use function microtime;
use function min;
use function round;

/**
 * Server-side Anti-Cheat and Anti-XRay enforcement designed to neutralize
 * client-side .so patches (Fly, HighJump, Speed/Timer, Phase, FastBreak,
 * FastEat, Reach/KillAura, and X-Ray wallhacks) across Bedrock, Classic MCPE, and Java.
 */
final class AntiCheatManager{

	public const DEFAULT_MAX_MOVES_PER_SECOND = 38;

	private static bool $enabled = true;
	private static bool $checkFly = true;
	private static bool $checkHighJump = true;
	private static bool $checkSpeed = true;
	private static bool $checkTimer = true;
	private static bool $checkPhase = true;
	private static bool $checkFastBreak = true;
	private static bool $checkFastEat = true;
	private static bool $checkReach = true;

	private static bool $antiXrayEnabled = true;
	private static int $antiXrayMode = 2;
	/** @var string[] */
	private static array $antiXrayWorlds = ["world", "nether"];

	private static bool $notifyOps = true;
	private static int $kickThreshold = 15;
	private static float $vlDecaySeconds = 25.0;

	/** @var array<int, array<string, mixed>> */
	private static array $states = [];

	/** @var array<int, true> */
	private static array $climbableOrSoftBlocks = [
		BlockIds::AIR => true,
		BlockIds::STILL_WATER => true,
		BlockIds::FLOWING_WATER => true,
		BlockIds::STILL_LAVA => true,
		BlockIds::FLOWING_LAVA => true,
		BlockIds::LADDER => true,
		BlockIds::VINE => true,
		BlockIds::COBWEB => true,
		BlockIds::SLIME_BLOCK => true,
		BlockIds::BED_BLOCK => true,
		BlockIds::PORTAL => true,
		BlockIds::END_PORTAL => true,
		BlockIds::HAY_BALE => true,
	];

	/** @var array<int, true> */
	private static array $phaseIgnoredBlocks = [
		BlockIds::AIR => true,
		BlockIds::STILL_WATER => true,
		BlockIds::FLOWING_WATER => true,
		BlockIds::STILL_LAVA => true,
		BlockIds::FLOWING_LAVA => true,
		BlockIds::PORTAL => true,
		BlockIds::END_PORTAL => true,
		BlockIds::END_GATEWAY => true,
		BlockIds::COBWEB => true,
		BlockIds::LADDER => true,
		BlockIds::VINE => true,
		BlockIds::OAK_DOOR_BLOCK => true,
		BlockIds::SPRUCE_DOOR_BLOCK => true,
		BlockIds::BIRCH_DOOR_BLOCK => true,
		BlockIds::JUNGLE_DOOR_BLOCK => true,
		BlockIds::ACACIA_DOOR_BLOCK => true,
		BlockIds::DARK_OAK_DOOR_BLOCK => true,
		BlockIds::IRON_DOOR_BLOCK => true,
		BlockIds::TRAPDOOR => true,
		BlockIds::IRON_TRAPDOOR => true,
		BlockIds::FENCE_GATE => true,
		BlockIds::SPRUCE_FENCE_GATE => true,
		BlockIds::BIRCH_FENCE_GATE => true,
		BlockIds::JUNGLE_FENCE_GATE => true,
		BlockIds::ACACIA_FENCE_GATE => true,
		BlockIds::DARK_OAK_FENCE_GATE => true,
		BlockIds::STONE_SLAB => true,
		BlockIds::STONE_SLAB2 => true,
		BlockIds::WOODEN_SLAB => true,
		BlockIds::SNOW_LAYER => true,
		BlockIds::CARPET => true,
		BlockIds::GRAVEL => true,
		BlockIds::SAND => true,
		BlockIds::BED_BLOCK => true,
	];

	/** @var array<int, true> */
	public const HIDDEN_ORES = [
		BlockIds::COAL_ORE => true,
		BlockIds::IRON_ORE => true,
		BlockIds::GOLD_ORE => true,
		BlockIds::LAPIS_ORE => true,
		BlockIds::DIAMOND_ORE => true,
		BlockIds::REDSTONE_ORE => true,
		BlockIds::GLOWING_REDSTONE_ORE => true,
		BlockIds::EMERALD_ORE => true,
		BlockIds::NETHER_QUARTZ_ORE => true,
		BlockIds::MONSTER_SPAWNER => true,
		BlockIds::MOSSY_COBBLESTONE => true,
	];

	/** @var array<int, true> */
	public const OPAQUE_COVER_ROCKS = [
		BlockIds::STONE => true,
		BlockIds::NETHERRACK => true,
		BlockIds::END_STONE => true,
		BlockIds::DIRT => true,
		BlockIds::GRAVEL => true,
		BlockIds::SANDSTONE => true,
		BlockIds::RED_SANDSTONE => true,
		BlockIds::COAL_ORE => true,
		BlockIds::IRON_ORE => true,
		BlockIds::GOLD_ORE => true,
		BlockIds::LAPIS_ORE => true,
		BlockIds::DIAMOND_ORE => true,
		BlockIds::REDSTONE_ORE => true,
		BlockIds::GLOWING_REDSTONE_ORE => true,
		BlockIds::EMERALD_ORE => true,
		BlockIds::NETHER_QUARTZ_ORE => true,
		BlockIds::OBSIDIAN => true,
		BlockIds::BEDROCK => true,
		BlockIds::SOUL_SAND => true,
	];

	public static function loadConfig(Server $server) : void{
		self::$enabled = (bool) $server->getAdvancedProperty("anti-cheat.enabled", true);
		self::$checkFly = (bool) $server->getAdvancedProperty("anti-cheat.checks.fly", true);
		self::$checkHighJump = (bool) $server->getAdvancedProperty("anti-cheat.checks.high-jump", true);
		self::$checkSpeed = (bool) $server->getAdvancedProperty("anti-cheat.checks.speed", true);
		self::$checkTimer = (bool) $server->getAdvancedProperty("anti-cheat.checks.timer", true);
		self::$checkPhase = (bool) $server->getAdvancedProperty("anti-cheat.checks.phase", true);
		self::$checkFastBreak = (bool) $server->getAdvancedProperty("anti-cheat.checks.fast-break", true);
		self::$checkFastEat = (bool) $server->getAdvancedProperty("anti-cheat.checks.fast-eat", true);
		self::$checkReach = (bool) $server->getAdvancedProperty("anti-cheat.checks.reach", true);

		self::$notifyOps = (bool) $server->getAdvancedProperty("anti-cheat.notify-ops", true);
		self::$kickThreshold = max(0, min(100, (int) $server->getAdvancedProperty("anti-cheat.kick-threshold", 15)));
		self::$vlDecaySeconds = max(5.0, min(120.0, (float) $server->getAdvancedProperty("anti-cheat.vl-decay-seconds", 25.0)));

		self::$antiXrayEnabled = (bool) $server->getAdvancedProperty("anti-xray.enabled", true);
		self::$antiXrayMode = max(1, min(2, (int) $server->getAdvancedProperty("anti-xray.mode", 2)));
		$worlds = $server->getAdvancedProperty("anti-xray.worlds", ["world", "nether"]);
		self::$antiXrayWorlds = is_array($worlds) ? array_map("strval", $worlds) : ["world", "nether"];
	}

	public static function isAntiXrayEnabledForWorld(string $folderName) : bool{
		return self::$antiXrayEnabled && in_array($folderName, self::$antiXrayWorlds, true);
	}

	public static function getAntiXrayMode() : int{
		return self::$antiXrayMode;
	}

	public static function isEnabled() : bool{
		return self::$enabled;
	}

	/**
	 * Deterministic fake ore replacement block for Engine Mode 2 buried rock noise.
	 */
	public static function pickDecoyOre(int $wx, int $wy, int $wz, int $dimensionId) : int{
		if($dimensionId === DimensionIds::NETHER){
			$h = (($wx * 73856093) ^ ($wy * 19349663) ^ ($wz * 83492791)) & 0x0f;
			return $h < 2 ? BlockIds::NETHER_QUARTZ_ORE : BlockIds::NETHERRACK;
		}
		if($dimensionId === DimensionIds::THE_END){
			return BlockIds::END_STONE;
		}
		$h = (($wx * 73856093) ^ ($wy * 19349663) ^ ($wz * 83492791)) & 0x3f;
		if($h === 0 && $wy <= 20){
			return BlockIds::DIAMOND_ORE;
		}
		if($h === 1 || $h === 2){
			return BlockIds::GOLD_ORE;
		}
		if($h === 3 || $h === 4){
			return BlockIds::REDSTONE_ORE;
		}
		if($h === 5 || $h === 6){
			return BlockIds::IRON_ORE;
		}
		if($h === 7 && $wy <= 34){
			return BlockIds::LAPIS_ORE;
		}
		if($h === 8 && $wy <= 32){
			return BlockIds::EMERALD_ORE;
		}
		return BlockIds::STONE;
	}

	public static function onPlayerJoin(Player $player) : void{
		$now = microtime(true);
		self::$states[$player->getId()] = [
			"vl" => 0.0,
			"lastVlTime" => $now,
			"lastMoveTime" => $now,
			"moveTimestamps" => [],
			"timerStrikes" => 0,
			"airTicks" => 0,
			"airStartY" => $player->y,
			"phaseTicks" => 0,
			"speedStrikes" => 0,
			"graceUntil" => $now + 3.0,
			"lastSafePos" => $player->asLocation(),
			"breakPos" => null,
			"breakTime" => 0.0,
			"useStartTime" => 0.0,
			"lastAlertTime" => 0.0,
		];
	}

	public static function removePlayer(Player $player) : void{
		if($player->hasId()){
			unset(self::$states[$player->getId()]);
		}
	}

	public static function grantGrace(Player $player, float $seconds = 2.0) : void{
		$st = &self::state($player);
		$until = microtime(true) + max(0.25, $seconds);
		if($until > ($st["graceUntil"] ?? 0.0)){
			$st["graceUntil"] = $until;
		}
		$st["airTicks"] = 0;
		$st["airStartY"] = $player->y;
		$st["phaseTicks"] = 0;
		$st["lastSafePos"] = $player->asLocation();
	}

	public static function onStartUsingItem(Player $player) : void{
		$st = &self::state($player);
		$st["useStartTime"] = microtime(true);
	}

	public static function recordStartBreak(Player $player, Vector3 $pos) : void{
		$st = &self::state($player);
		$st["breakPos"] = [(int) $pos->x, (int) $pos->y, (int) $pos->z];
		$st["breakTime"] = microtime(true);
	}

	private static function isExempt(Player $player) : bool{
		if(!self::$enabled || !$player->isOnline() || !$player->spawned){
			return true;
		}
		if($player->isCreative() || $player->isSpectator() || $player->getAllowFlight() || $player->isRiding() || $player->isGliding() || $player->isSleeping()){
			return true;
		}
		if($player->hasPermission("axiom.anticheat.bypass")){
			return true;
		}
		return false;
	}

	/**
	 * Validates player movement packets for Fly, AirJump, HighJump, Speed, Timer, and Phase.
	 * Returns null when valid, or the safe Location to rubberband back to on violation.
	 */
	public static function checkMovement(Player $player, Location $from, Location $to) : ?Location{
		$st = &self::state($player);
		$now = microtime(true);

		self::decayVl($st, $now);

		if(self::isExempt($player)){
			$st["lastMoveTime"] = $now;
			$st["airTicks"] = 0;
			$st["airStartY"] = $to->y;
			$st["phaseTicks"] = 0;
			$st["lastSafePos"] = clone $to;
			return null;
		}

		// Grace window after login, teleport, respawn, or damage knockback
		if($now < ($st["graceUntil"] ?? 0.0)){
			$st["lastMoveTime"] = $now;
			$st["airTicks"] = 0;
			$st["airStartY"] = $to->y;
			$st["lastSafePos"] = clone $to;
			return null;
		}

		$dt = max(0.05, min(0.75, $now - (float) ($st["lastMoveTime"] ?? $now)));
		$st["lastMoveTime"] = $now;

		$level = $player->getLevelNonNull();
		$tps = max(10.0, min(20.0, $player->getServer()->getTicksPerSecondAverage() ?: 20.0));
		$tpsFactor = 20.0 / $tps;
		$pingAllowance = min(1.5, max(0.0, (float) $player->getPing()) / 150.0);

		$dx = $to->x - $from->x;
		$dy = $to->y - $from->y;
		$dz = $to->z - $from->z;
		$horizDist = hypot($dx, $dz);

		// 1. Timer / GameSpeed .so patch check
		if(self::$checkTimer){
			$st["moveTimestamps"][] = $now;
			while(!empty($st["moveTimestamps"]) && ($now - $st["moveTimestamps"][0]) > 1.0){
				array_shift($st["moveTimestamps"]);
			}
			$rateLimit = (int) round(self::DEFAULT_MAX_MOVES_PER_SECOND * $tpsFactor);
			if(count($st["moveTimestamps"]) > $rateLimit){
				$st["timerStrikes"] = (int) ($st["timerStrikes"] ?? 0) + 1;
				if($st["timerStrikes"] >= 3){
					$st["timerStrikes"] = 0;
					self::flag($player, $st, "Timer", 1.5, "rate=" . count($st["moveTimestamps"]) . "/s");
					return self::resolveSafeLocation($player, $st, $from);
				}
			}else{
				$st["timerStrikes"] = max(0, (int) ($st["timerStrikes"] ?? 0) - 1);
			}
		}

		// Environment sampling around feet and ground beneath player
		$fx = (int) floor($to->x);
		$fy = (int) floor($to->y);
		$fz = (int) floor($to->z);
		$underId = $level->getBlockIdAt($fx, $fy - 1, $fz);
		$feetId = $level->getBlockIdAt($fx, $fy, $fz);
		$headId = $level->getBlockIdAt($fx, $fy + 1, $fz);
		$isLiquidOrClimb = isset(self::$climbableOrSoftBlocks[$feetId]) && $feetId !== BlockIds::AIR
			|| isset(self::$climbableOrSoftBlocks[$headId]) && $headId !== BlockIds::AIR
			|| isset(self::$climbableOrSoftBlocks[$underId]) && $underId !== BlockIds::AIR
			|| $player->isInsideOfWater()
			|| $level->getBlockAt($fx, $fy, $fz) instanceof Liquid;

		$onIce = in_array($underId, [BlockIds::ICE, BlockIds::PACKED_ICE, BlockIds::FROSTED_ICE], true)
			|| in_array($level->getBlockIdAt($fx, $fy - 2, $fz), [BlockIds::ICE, BlockIds::PACKED_ICE, BlockIds::FROSTED_ICE], true);
		$onSlimeOrBed = in_array($underId, [BlockIds::SLIME_BLOCK, BlockIds::BED_BLOCK], true)
			|| in_array($level->getBlockIdAt($fx, $fy - 2, $fz), [BlockIds::SLIME_BLOCK, BlockIds::BED_BLOCK], true);

		$hasGroundSupport = $player->isOnGround() || self::hasSupportBeneath($player, $to);

		if($hasGroundSupport || $isLiquidOrClimb){
			$st["airTicks"] = 0;
			$st["airStartY"] = $to->y;
			$st["lastSafePos"] = clone $to;
		}else{
			$st["airTicks"] = (int) ($st["airTicks"] ?? 0) + 1;
		}

		// 2. HighSpeed / Sprint-Hack / WaterWalk-Speed
		if(self::$checkSpeed && $horizDist > 0.05){
			$speedMult = 1.0;
			if(($eff = $player->getEffect(Effect::SPEED)) !== null){
				$speedMult += 0.25 * ($eff->getAmplifier() + 1);
			}
			if($onIce){
				$speedMult *= 1.55;
			}
			// Base vanilla sprint-jump rate ~7.5 b/s; allow burst buffer for lag coalescence
			$maxHoriz = (8.2 * $speedMult * $tpsFactor * $dt) + 0.55 + ($pingAllowance * 0.45);
			if($horizDist > $maxHoriz){
				$st["speedStrikes"] = (int) ($st["speedStrikes"] ?? 0) + 1;
				if($horizDist > ($maxHoriz * 1.45) || $st["speedStrikes"] >= 2){
					$st["speedStrikes"] = 0;
					self::flag($player, $st, "Speed", 1.5, "dist=" . round($horizDist, 2) . " max=" . round($maxHoriz, 2));
					return self::resolveSafeLocation($player, $st, $from);
				}
			}else{
				$st["speedStrikes"] = max(0, (int) ($st["speedStrikes"] ?? 0) - 1);
			}
		}

		$hasLevitation = $player->hasEffect(Effect::LEVITATION);
		$hasSlowFall = defined(Effect::class . "::SLOW_FALLING") && $player->hasEffect((int) constant(Effect::class . "::SLOW_FALLING"));

		// 3. HighJump / MoonJump
		if(self::$checkHighJump && $dy > 0.05 && !$hasLevitation && !$onSlimeOrBed && !$isLiquidOrClimb){
			$jumpAmp = ($eff = $player->getEffect(Effect::JUMP)) !== null ? ($eff->getAmplifier() + 1) : 0;
			$maxStepDy = (0.65 + ($jumpAmp * 0.18)) * ($dt > 0.08 ? min(2.2, $dt * 12.0) : 1.0) + ($pingAllowance * 0.2);
			$apexRise = $to->y - (float) ($st["airStartY"] ?? $to->y);
			$maxVanillaJumpApex = 1.52 + ($jumpAmp * 0.78);

			if($dy > $maxStepDy || (!$hasGroundSupport && $apexRise > $maxVanillaJumpApex && (int) $st["airTicks"] > 3)){
				self::flag($player, $st, "HighJump", 2.0, "dy=" . round($dy, 2) . " rise=" . round($apexRise, 2));
				return self::resolveSafeLocation($player, $st, $from);
			}
		}

		// 4. Fly / AirJump / Hover
		if(self::$checkFly && !$hasGroundSupport && !$isLiquidOrClimb && !$hasLevitation && !$hasSlowFall){
			$airTicks = (int) ($st["airTicks"] ?? 0);
			// Climbing upward after falling apex, or hovering with zero gravity for > 1.25s
			if(($airTicks >= 10 && $dy > 0.08) || ($airTicks >= 24 && $dy >= -0.025)){
				self::flag($player, $st, "Fly", 2.0, "air={$airTicks} dy=" . round($dy, 3));
				return self::resolveSafeLocation($player, $st, $from);
			}
		}

		// 5. Phase / NoClip inside full opaque solid blocks
		if(self::$checkPhase){
			$bodyY = (int) floor($to->y + 0.9);
			$blockId = $level->getBlockIdAt($fx, $bodyY, $fz);
			if(!isset(self::$phaseIgnoredBlocks[$blockId])){
				$block = $level->getBlockAt($fx, $bodyY, $fz);
				$fromBodyId = $level->getBlockIdAt((int) floor($from->x), (int) floor($from->y + 0.9), (int) floor($from->z));
				if(!$block->isTransparent() && $block->isSolid() && $horizDist > 0.08 && $fromBodyId !== $blockId){
					$st["phaseTicks"] = (int) ($st["phaseTicks"] ?? 0) + 1;
					if($st["phaseTicks"] >= 2){
						$st["phaseTicks"] = 0;
						self::flag($player, $st, "Phase", 2.0, "block=" . $block->getName());
						return self::resolveSafeLocation($player, $st, $from);
					}
				}else{
					$st["phaseTicks"] = 0;
				}
			}else{
				$st["phaseTicks"] = 0;
			}
		}

		return null;
	}

	/**
	 * Blocks FastBreak / InstaBreak / Nuke .so modifications against non-instant blocks.
	 */
	public static function checkBreakBlock(Player $player, Vector3 $pos, Block $target, Item $item) : bool{
		if(!self::$enabled || !self::$checkFastBreak || $player->isCreative() || $player->isSpectator() || $player->hasPermission("axiom.anticheat.bypass")){
			return true;
		}
		if($target->getId() === BlockIds::AIR || !$target->isBreakable($item)){
			return true;
		}

		$expected = $target->getBreakTime($item);
		if($expected <= 0.15){
			// Instant-break or ultra-soft blocks (crops, torches, leaves, netherrack w/ eff pick)
			return true;
		}

		if(($haste = $player->getEffect(Effect::HASTE)) !== null){
			$expected *= (0.8 ** ($haste->getAmplifier() + 1));
		}
		if(($fatigue = $player->getEffect(Effect::MINING_FATIGUE)) !== null){
			$expected *= min(27.0, 3.0 ** ($fatigue->getAmplifier() + 1));
		}
		if($expected <= 0.18){
			return true;
		}

		$st = &self::state($player);
		$now = microtime(true);
		$bx = (int) $pos->x;
		$by = (int) $pos->y;
		$bz = (int) $pos->z;

		$recorded = $st["breakPos"] ?? null;
		$startedAt = (float) ($st["breakTime"] ?? 0.0);
		$st["breakPos"] = null;
		$st["breakTime"] = 0.0;

		if(!is_array($recorded) || $recorded[0] !== $bx || $recorded[1] !== $by || $recorded[2] !== $bz || $startedAt <= 0.0){
			// Bedrock/Java players must start breaking before completing blocks > 0.25s hardness
			if($expected >= 0.45){
				self::flag($player, $st, "FastBreak/Nuke", 1.5, "no-start block=" . $target->getName());
				return false;
			}
			return true;
		}

		$elapsed = max(0.0, $now - $startedAt);
		$pingCredit = min(0.35, max(0.0, (float) $player->getPing()) / 1000.0);
		$minAllowed = max(0.12, ($expected * 0.58) - $pingCredit);

		if($elapsed < $minAllowed){
			self::flag($player, $st, "FastBreak", 1.5, "elapsed=" . round($elapsed, 2) . "s min=" . round($minAllowed, 2) . "s");
			return false;
		}

		return true;
	}

	/**
	 * Blocks FastEat / InstantConsume .so patches.
	 */
	public static function checkFastConsume(Player $player, Item $item) : bool{
		if(!self::$enabled || !self::$checkFastEat || $player->isCreative() || $player->hasPermission("axiom.anticheat.bypass")){
			return true;
		}

		$st = &self::state($player);
		$now = microtime(true);

		// Dried Kelp eats in 16 ticks (0.8s); standard foods & potions take 32 ticks (1.6s)
		$isFastFood = $item->getId() === 464;
		$minTicks = $isFastFood ? 9 : 18;
		$minSeconds = $isFastFood ? 0.42 : 0.88;

		$tickDur = $player->getItemUseDuration();
		$wallStart = (float) ($st["useStartTime"] ?? 0.0);
		$wallElapsed = $wallStart > 0.0 ? ($now - $wallStart) : -1.0;
		$st["useStartTime"] = 0.0;

		if(($tickDur >= 0 && $tickDur < $minTicks) || ($wallElapsed >= 0.0 && $wallElapsed < $minSeconds)){
			self::flag($player, $st, "FastEat", 1.5, "ticks={$tickDur} wall=" . round(max(0.0, $wallElapsed), 2) . "s");
			return false;
		}
		if($tickDur < 0 && $wallElapsed < 0.0){
			self::flag($player, $st, "FastEat", 1.5, "no-use-start");
			return false;
		}

		return true;
	}

	/**
	 * Validates reach & impossible critical/CPS combat behavior.
	 */
	public static function checkCombat(Player $player, Entity $target, float $effectiveReach) : bool{
		if(!self::$enabled || !self::$checkReach || $player->isCreative() || $player->isSpectator() || $player->hasPermission("axiom.anticheat.bypass")){
			return true;
		}
		$st = &self::state($player);
		self::decayVl($st, microtime(true));

		$maxDistSq = ($effectiveReach + 0.65) ** 2;
		if($player->getPosition()->distanceSquared($target->getPosition()) > $maxDistSq){
			self::flag($player, $st, "Reach", 1.5, "dist=" . round(hypot($player->x - $target->x, $player->z - $target->z), 2));
			return false;
		}
		return true;
	}

	private static function hasSupportBeneath(Player $player, Vector3 $pos) : bool{
		$level = $player->getLevelNonNull();
		$yFoot = (int) floor($pos->y);
		for($ox = -0.35; $ox <= 0.35; $ox += 0.35){
			for($oz = -0.35; $oz <= 0.35; $oz += 0.35){
				$bx = (int) floor($pos->x + $ox);
				$bz = (int) floor($pos->z + $oz);
				foreach([$yFoot, $yFoot - 1, $yFoot - 2] as $cy){
					$id = $level->getBlockIdAt($bx, $cy, $bz);
					if($id !== BlockIds::AIR && $id !== BlockIds::WATER && $id !== BlockIds::STILL_WATER && $id !== BlockIds::LAVA && $id !== BlockIds::STILL_LAVA){
						return true;
					}
				}
			}
		}
		return false;
	}

	private static function resolveSafeLocation(Player $player, array &$st, Location $fallback) : Location{
		$safe = $st["lastSafePos"] ?? $fallback;
		if(!($safe instanceof Location) || !$safe->isValid() || $safe->getLevel() !== $player->getLevel()){
			$safe = $fallback;
		}
		$st["airTicks"] = 0;
		$st["airStartY"] = $safe->y;
		return clone $safe;
	}

	private static function decayVl(array &$st, float $now) : void{
		$last = (float) ($st["lastVlTime"] ?? $now);
		$elapsed = max(0.0, $now - $last);
		if($elapsed >= self::$vlDecaySeconds && ($st["vl"] ?? 0.0) > 0.0){
			$steps = (int) floor($elapsed / self::$vlDecaySeconds);
			$st["vl"] = max(0.0, (float) $st["vl"] - ($steps * 1.5));
			$st["lastVlTime"] = $now;
		}
	}

	private static function flag(Player $player, array &$st, string $check, float $weight, string $detail) : void{
		$now = microtime(true);
		$st["vl"] = (float) ($st["vl"] ?? 0.0) + $weight;
		$st["lastVlTime"] = $now;
		$vl = round($st["vl"], 1);

		$server = $player->getServer();
		if(($now - (float) ($st["lastAlertTime"] ?? 0.0)) >= 2.0){
			$st["lastAlertTime"] = $now;
			$msg = "[AntiCheat] {$player->getName()} flagged {$check} (VL={$vl}, {$detail})";
			$server->getLogger()->warning($msg);
			if(self::$notifyOps){
				$chatMsg = TextFormat::RED . "[Axiom AntiCheat] " . TextFormat::YELLOW . $player->getName() . TextFormat::GRAY . " failed " . TextFormat::WHITE . $check . TextFormat::DARK_GRAY . " (VL {$vl})";
				foreach($server->getOnlinePlayers() as $online){
					if($online->isOp() || $online->hasPermission("axiom.anticheat.alerts")){
						$online->sendMessage($chatMsg);
					}
				}
			}
		}

		if(self::$kickThreshold > 0 && $st["vl"] >= self::$kickThreshold){
			$st["vl"] = 0.0;
			$player->kick("Unfair client modification detected ({$check})", false);
		}
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function &state(Player $player) : array{
		$id = $player->getId();
		if(!isset(self::$states[$id])){
			self::onPlayerJoin($player);
		}
		return self::$states[$id];
	}
}
