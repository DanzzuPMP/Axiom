<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\protocol\framing;

use function ord;
use function strlen;
use function substr;

final class Assembler{

	private string $buffer = "";

	private int $remaining = 0;

	public function __construct(
		private readonly bool $fragmentationAllowed,
		private readonly int $maxPayloadSize = Segmenter::MAX_PAYLOAD_SIZE
	){
		if($maxPayloadSize < 1){
			throw new \InvalidArgumentException("Maximum payload size must be positive, got $maxPayloadSize");
		}
	}

	private function reset() : void{
		$this->buffer = "";
		$this->remaining = 0;
	}

	public function accept(string $segment) : ?string{
		$length = strlen($segment);
		if($length < 2){
			$this->reset();
			throw new FramingException("Segment must have a counter byte and at least one payload byte, got $length bytes");
		}

		$remaining = ord($segment[0]);
		if(!$this->fragmentationAllowed && $remaining !== 0){
			$this->reset();
			throw new FramingException("Channel does not support fragmentation, but received a segment with remaining count $remaining");
		}
		if($this->remaining > 0 && $remaining !== $this->remaining - 1){
			$expected = $this->remaining - 1;
			$this->reset();
			throw new FramingException("Expected segment countdown $expected, got $remaining");
		}

		if(strlen($this->buffer) + $length - 1 > $this->maxPayloadSize){
			$this->reset();
			throw new FramingException("Assembled payload would exceed the $this->maxPayloadSize byte limit");
		}

		$this->buffer .= substr($segment, 1);
		$this->remaining = $remaining;

		if($remaining !== 0){
			return null;
		}

		$payload = $this->buffer;
		$this->buffer = "";

		return $payload;
	}
}
