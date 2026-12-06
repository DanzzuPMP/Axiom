<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace Axiom\World;

use pocketmine\Server;
use function max;
use function min;
use function round;

/**
 * Adaptive TPS Guard (#12): monitors sustained TPS drops and temporarily throttles
 * chunk ticking, mob AI intervals, and effective view distance, restoring baseline settings
 * automatically once server TPS recovers.
 */
final class TpsGuardManager{

	private static bool $enabled = true;
	private static float $thresholdTps = 17.5;
	private static float $recoverTps = 19.5;
	private static int $sustainTicks = 200;
	private static int $minViewDistance = 4;
	private static float $chunkTickRatio = 0.5;
	private static int $mobAiMultiplier = 2;

	private static bool $throttled = false;
	private static int $lowTicksStreak = 0;
	private static int $highTicksStreak = 0;
	private static int $baseMobAiInterval = 2;
	private static int $activationCount = 0;

	public static function loadConfig(Server $server) : void{
		self::$enabled = (bool) $server->getAdvancedProperty("tps-guard.enabled", true);
		self::$thresholdTps = max(5.0, min(19.9, (float) $server->getAdvancedProperty("tps-guard.threshold-tps", 17.5)));
		self::$recoverTps = max(self::$thresholdTps + 0.3, min(20.0, (float) $server->getAdvancedProperty("tps-guard.recover-tps", 19.5)));
		$sustainSec = max(3, min(120, (int) $server->getAdvancedProperty("tps-guard.sustain-seconds", 10)));
		self::$sustainTicks = $sustainSec * 20;
		self::$minViewDistance = max(2, min(16, (int) $server->getAdvancedProperty("tps-guard.min-view-distance", 4)));
		self::$chunkTickRatio = max(0.1, min(1.0, (float) $server->getAdvancedProperty("tps-guard.throttle-chunk-tick-ratio", 0.5)));
		self::$mobAiMultiplier = max(1, min(5, (int) $server->getAdvancedProperty("tps-guard.mob-ai-multiplier", 2)));
		self::$baseMobAiInterval = max(1, (int) $server->getAdvancedProperty("mobs.ai-tick-interval", 2));

		if(!self::$enabled && self::$throttled){
			self::restore($server, false);
		}
	}

	public static function tick(Server $server, int $tickCounter) : void{
		if(!self::$enabled || ($tickCounter % 20) !== 0){
			return;
		}
		if($tickCounter < 100){
			return;
		}

		$tps = (float) $server->getTicksPerSecondAverage();
		if($tps <= 0.0){
			$tps = (float) $server->getTicksPerSecond();
		}

		if(!self::$throttled){
			if($tps < self::$thresholdTps){
				self::$lowTicksStreak += 20;
				if(self::$lowTicksStreak >= self::$sustainTicks){
					self::engage($server, $tps);
				}
			}else{
				self::$lowTicksStreak = 0;
			}
		}else{
			if($tps >= self::$recoverTps){
				self::$highTicksStreak += 20;
				if(self::$highTicksStreak >= 100){
					self::restore($server, true, $tps);
				}
			}else{
				self::$highTicksStreak = 0;
			}
		}
	}

	private static function engage(Server $server, float $tps) : void{
		self::$throttled = true;
		self::$lowTicksStreak = 0;
		self::$highTicksStreak = 0;
		self::$activationCount++;

		self::$baseMobAiInterval = max(1, (int) $server->getAdvancedProperty("mobs.ai-tick-interval", self::$baseMobAiInterval));
		$server->mobAiTickInterval = min(6, self::$baseMobAiInterval * self::$mobAiMultiplier);

		$server->getLogger()->warning(
			"[TPSGuard] TPS dropped to " . round($tps, 2)
			. " (< " . self::$thresholdTps . "): engaging adaptive throttle (chunk-tick="
			. (int) round(self::$chunkTickRatio * 100) . "%, ai-interval="
			. $server->mobAiTickInterval . ", view-cap=" . self::$minViewDistance . ")."
		);
	}

	private static function restore(Server $server, bool $log, float $tps = 20.0) : void{
		self::$throttled = false;
		self::$lowTicksStreak = 0;
		self::$highTicksStreak = 0;
		$server->mobAiTickInterval = max(1, self::$baseMobAiInterval);
		if($log){
			$server->getLogger()->info("[TPSGuard] TPS recovered to " . round($tps, 2) . "; restored baseline chunk ticking and mob AI intervals.");
		}
	}

	public static function isThrottled() : bool{
		return self::$enabled && self::$throttled;
	}

	public static function isEnabled() : bool{
		return self::$enabled;
	}

	public static function getEffectiveChunksPerTick(int $configured) : int{
		if(!self::isThrottled() || $configured <= 1){
			return $configured;
		}
		return max(1, (int) round($configured * self::$chunkTickRatio));
	}

	public static function getEffectiveViewDistance(int $requested) : int{
		if(!self::isThrottled()){
			return $requested;
		}
		return min($requested, max(2, self::$minViewDistance));
	}

	/**
	 * @return array{enabled: bool, throttled: bool, thresholdTps: float, recoverTps: float, activations: int}
	 */
	public static function getStatusSnapshot() : array{
		return [
			"enabled" => self::$enabled,
			"throttled" => self::$throttled,
			"thresholdTps" => self::$thresholdTps,
			"recoverTps" => self::$recoverTps,
			"activations" => self::$activationCount,
		];
	}

	public static function resetForTests() : void{
		self::$throttled = false;
		self::$lowTicksStreak = 0;
		self::$highTicksStreak = 0;
	}
}
