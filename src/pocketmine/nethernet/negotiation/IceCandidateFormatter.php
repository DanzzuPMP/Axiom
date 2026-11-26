<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\negotiation;

use pocketmine\nethernet\protocol\ErrorCode;
use pocketmine\nethernet\sdp\SessionDescription;
use pocketmine\nethernet\utils\InternetAddress;
use function array_map;
use function array_merge;
use function array_unique;
use function array_values;
use function in_array;
use function str_contains;
use function str_starts_with;
use function strlen;
use function substr;

final class IceCandidateFormatter{

	private const PREFIX = "candidate:";

	private const ADVERTISED_FOUNDATION = 80000000;

	private function __construct(){}

	public static function signalingPeer(SessionDescription $offer, string $address) : ?string{
		$port = null;
		foreach(array_merge($offer->getSessionAttributeValues("candidate"), $offer->getMediaAttributeValues("candidate")) as $value){
			$candidate = IceCandidate::parse($value);
			if($candidate === null){
				continue;
			}
			if((InternetAddress::normalizeIp($candidate->address) ?? $candidate->address) === $address){
				return null;
			}
			if($port === null && $candidate->isUdpHost()){
				$port = $candidate->port;
			}
		}
		if($port === null){
			return null;
		}

		return self::PREFIX . IceCandidate::serverReflexive("signaling", $address, $port)->toString();
	}

	public static function advertise(array $candidates, array $addresses) : array{
		$addresses = array_values(array_unique(array_map(fn(string $address) => InternetAddress::normalizeIp($address) ?? $address, $addresses)));
		$ports = [];
		foreach($candidates as $value){
			$candidate = IceCandidate::parse($value);
			if($candidate === null){
				continue;
			}
			if($candidate->isUdpHost()){
				$ports[$candidate->isIpv6()] ??= (string) $candidate->port;
			}
		}

		$kept = [];
		$matchedAddresses = [];

		
		
		
		
		foreach($candidates as $value){
			$candidate = IceCandidate::parse($value);
			if($candidate === null){
				continue;
			}
			$address = InternetAddress::normalizeIp($candidate->address) ?? $candidate->address;
			$isIpv6 = $candidate->isIpv6();
			$expectedPort = $ports[$isIpv6] ?? null;
			$listed = in_array($address, $addresses, true);

			if($listed){
				
				if($expectedPort !== null && (string) $candidate->port === (string) $expectedPort){
					$kept[] = $candidate->toString();
					$matchedAddresses[$address] = true;
				}
			}elseif(!$candidate->isHost() && count($addresses) === 0){
				
				$kept[] = $candidate->withoutRelatedAddress()->toString();
			}
		}

		$announced = 0;
		foreach($addresses as $address){
			$port = $ports[str_contains($address, ":")] ?? null;
			if($port === null || isset($matchedAddresses[$address])){
				continue;
			}

			
			$kept[] = IceCandidate::serverReflexive(
				(string) (self::ADVERTISED_FOUNDATION + $announced),
				$address,
				(string) $port,
				IceCandidate::SERVER_REFLEXIVE_PRIORITY - ($announced << 8)
			)->toString();
			$announced++;
		}

		return $kept;
	}

	public static function format(string $candidate, string $ufrag, int $index) : string{
		if(str_starts_with($candidate, "a=")){
			$candidate = substr($candidate, 2);
		}
		if(!str_starts_with($candidate, self::PREFIX)){
			throw new NegotiationException("Candidate does not start with \"" . self::PREFIX . "\": $candidate", ErrorCode::CANDIDATE_ADD);
		}

		$parsed = IceCandidate::parse(substr($candidate, strlen(self::PREFIX)));
		if($parsed === null){
			throw new NegotiationException("Candidate is not in the expected form: $candidate", ErrorCode::CANDIDATE_ADD);
		}

		return self::PREFIX . $parsed->toString() . " generation 0 ufrag $ufrag network-id $index network-cost 0";
	}
}
