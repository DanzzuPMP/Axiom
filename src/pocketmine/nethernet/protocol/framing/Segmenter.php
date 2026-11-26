<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\protocol\framing;

use function chr;
use function intdiv;
use function strlen;
use function substr;

final class Segmenter{

	public const HEADER_SIZE = 1;

	public const MAX_SEGMENT_PAYLOAD_SIZE = 262143;

	public const MAX_SEGMENTS = 255;

	public const MAX_PAYLOAD_SIZE = self::MAX_SEGMENT_PAYLOAD_SIZE * self::MAX_SEGMENTS;

	public function __construct(
		private readonly int $maxSegmentPayloadSize = self::MAX_SEGMENT_PAYLOAD_SIZE
	){
		if($maxSegmentPayloadSize < 1 || $maxSegmentPayloadSize > self::MAX_SEGMENT_PAYLOAD_SIZE){
			throw new \InvalidArgumentException("Segment payload size must be between 1 and " . self::MAX_SEGMENT_PAYLOAD_SIZE . ", got $maxSegmentPayloadSize");
		}
	}

	public function getMaxSegmentPayloadSize() : int{ return $this->maxSegmentPayloadSize; }

	public function segment(string $payload) : array{
		$length = strlen($payload);
		if($length === 0){
			return [];
		}

		$total = intdiv($length - 1, $this->maxSegmentPayloadSize) + 1;
		if($total > self::MAX_SEGMENTS){
			throw new FramingException("Payload of $length bytes needs $total segments, but at most " . self::MAX_SEGMENTS . " can be framed");
		}

		$segments = [];
		$remaining = $total - 1;
		for($offset = 0; $offset < $length; $offset += $this->maxSegmentPayloadSize){
			$segments[] = chr($remaining) . substr($payload, $offset, $this->maxSegmentPayloadSize);
			--$remaining;
		}

		return $segments;
	}
}
