<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\transport;

use pocketmine\nethernet\protocol\framing\Segmenter;

final class ConnectionBudgetConfiguration{

	public const DEFAULT_MAX_MESSAGE_SIZE = Segmenter::MAX_SEGMENT_PAYLOAD_SIZE + Segmenter::HEADER_SIZE;

	public const DEFAULT_MAX_PAYLOAD_SIZE = 256 * 9999;

	public const DEFAULT_MAX_RECEIVE_QUEUE_SIZE = 256 * 10000;

	public const DEFAULT_MAX_RECEIVE_QUEUE_MESSAGES = 512;

	public const DEFAULT_MAX_SEND_QUEUE_SIZE = 4194304;

	public const DEFAULT_MAX_PENDING_DATA_CHANNELS = 4;

	public function __construct(
		public readonly int $maxMessageSize = self::DEFAULT_MAX_MESSAGE_SIZE,
		public readonly int $maxPayloadSize = self::DEFAULT_MAX_PAYLOAD_SIZE,
		public readonly int $maxReceiveQueueSize = self::DEFAULT_MAX_RECEIVE_QUEUE_SIZE,
		public readonly int $maxReceiveQueueMessages = self::DEFAULT_MAX_RECEIVE_QUEUE_MESSAGES,
		public readonly int $maxSendQueueSize = self::DEFAULT_MAX_SEND_QUEUE_SIZE,
		public readonly int $maxPendingDataChannels = self::DEFAULT_MAX_PENDING_DATA_CHANNELS
	){
		if($maxMessageSize < 2 || $maxMessageSize > self::DEFAULT_MAX_MESSAGE_SIZE){
			throw new \InvalidArgumentException("Maximum message size must be between 2 and " . self::DEFAULT_MAX_MESSAGE_SIZE . ", got $maxMessageSize");
		}
		if($maxPayloadSize < $maxMessageSize - Segmenter::HEADER_SIZE || $maxPayloadSize > Segmenter::MAX_PAYLOAD_SIZE){
			throw new \InvalidArgumentException("Maximum payload size must be between " . ($maxMessageSize - Segmenter::HEADER_SIZE) . " and " . Segmenter::MAX_PAYLOAD_SIZE . ", got $maxPayloadSize");
		}
		if($maxReceiveQueueSize < $maxMessageSize){
			throw new \InvalidArgumentException("Maximum receive queue size must be at least the size of one message ($maxMessageSize bytes), got $maxReceiveQueueSize");
		}
		if($maxReceiveQueueMessages < 1){
			throw new \InvalidArgumentException("Maximum receive queue message count must be positive, got $maxReceiveQueueMessages");
		}
		if($maxSendQueueSize < $maxMessageSize){
			throw new \InvalidArgumentException("Maximum send queue size must be at least the size of one message ($maxMessageSize bytes), got $maxSendQueueSize");
		}
		if($maxPendingDataChannels < 2){
			throw new \InvalidArgumentException("Maximum pending data channels must be at least 2, got $maxPendingDataChannels");
		}
	}
}
