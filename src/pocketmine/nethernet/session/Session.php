<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\nethernet\session;

use pocketmine\nethernet\protocol\DisconnectReason;
use pocketmine\nethernet\protocol\framing\Assembler;
use pocketmine\nethernet\protocol\framing\FramingException;
use pocketmine\nethernet\protocol\framing\Segmenter;
use pocketmine\nethernet\protocol\Reliability;
use pocketmine\nethernet\transport\ChannelPair;
use pocketmine\nethernet\transport\ConnectionBudgetConfiguration;
use pocketmine\nethernet\transport\PeerTransport;
use pocketmine\nethernet\transport\TransportException;
use pocketmine\nethernet\transport\TransportState;
use pocketmine\nethernet\utils\InternetAddress;
use function count;
use function strlen;

final class Session{

	public const DISCONNECT_TIMEOUT = 3.0;

	private readonly array $assemblers;

	private SessionState $state = SessionState::CONNECTED;
	private ?DisconnectReason $disconnectReason = null;

	private int $reportedBytesSent = 0;
	private int $reportedBytesReceived = 0;
	private ?int $reportedPing = null;

	private array $queuedBytes = [];

	private array $pendingReceipts = [];

	private int $pendingReceiptCount = 0;

	private ?float $disconnectDeadline = null;
	private bool $awaitPeerClose = true;

	public function __construct(
		private readonly int $id,
		private readonly PeerTransport $transport,
		private readonly ChannelPair $channels,
		private readonly InternetAddress $address,
		private readonly ?string $clientAddress,
		private readonly Segmenter $segmenter,
		private readonly ConnectionBudgetConfiguration $budget
	){
		$assemblers = [];
		foreach(Reliability::cases() as $reliability){
			$assemblers[$reliability->name] = new Assembler($reliability->isFragmentationSupported(), $budget->maxPayloadSize);
			$this->queuedBytes[$reliability->name] = 0;
			$this->pendingReceipts[$reliability->name] = new \SplQueue();
		}
		$this->assemblers = $assemblers;
	}

	public function getId() : int{ return $this->id; }

	public function getRemoteAddress() : InternetAddress{ return $this->address; }

	public function getClientAddress() : ?string{ return $this->clientAddress; }

	public function isConnected() : bool{ return $this->state === SessionState::CONNECTED; }

	public function isFullyDisconnected() : bool{ return $this->state === SessionState::DISCONNECTED; }

	public function getDisconnectReason() : ?DisconnectReason{ return $this->disconnectReason; }

	public function send(string $payload, Reliability $reliability = Reliability::RELIABLE, ?int $receiptId = null) : void{
		if($this->state === SessionState::DISCONNECT_PENDING){
			return;
		}
		$this->requireOpen();

		try{
			$segments = $this->segmenter->segment($payload);
		}catch(FramingException $e){
			throw new \InvalidArgumentException($e->getMessage(), 0, $e);
		}
		if(count($segments) > 1 && !$reliability->isFragmentationSupported()){
			throw new \InvalidArgumentException("Payload requires " . count($segments) . " segments, but " . $reliability->getChannelLabel() . " does not support fragmentation");
		}

		try{
			$channel = $this->channels->get($reliability);
			if($channel->isClosed()){
				$this->forciblyDisconnect($this->getTransportDisconnectReason());
				return;
			}
			foreach($segments as $segment){
				$channel->send($segment);
				$this->queuedBytes[$reliability->name] += strlen($segment);
			}
		}catch(TransportException $e){
			$reason = $this->channels->get($reliability)->isClosed() ? $this->getTransportDisconnectReason() : DisconnectReason::SEND_FAILED;
			$this->forciblyDisconnect($reason);

			throw new SessionException("Failed to send on channel " . $reliability->getChannelLabel() . ": " . $e->getMessage(), 0, $e);
		}

		if($receiptId !== null){
			$this->pendingReceipts[$reliability->name]->enqueue([$receiptId, $this->queuedBytes[$reliability->name]]);
			++$this->pendingReceiptCount;
		}
	}

	public function takeAcknowledgedReceipts() : array{
		if($this->state === SessionState::DISCONNECTED || $this->pendingReceiptCount === 0){
			return [];
		}

		$acknowledged = [];
		foreach(Reliability::cases() as $reliability){
			$pending = $this->pendingReceipts[$reliability->name];
			if($pending->isEmpty()){
				continue;
			}

			$delivered = $this->queuedBytes[$reliability->name] - $this->channels->get($reliability)->getBufferedAmount();
			while(!$pending->isEmpty()){
				[$receiptId, $watermark] = $pending->bottom();
				if($watermark > $delivered){
					break;
				}
				$pending->dequeue();
				--$this->pendingReceiptCount;
				$acknowledged[] = $receiptId;
			}
		}

		return $acknowledged;
	}

	public function receive() : ?ReceivedMessage{
		$this->requireOpen();

		foreach(Reliability::cases() as $reliability){
			$channel = $this->channels->get($reliability);
			$assembler = $this->assemblers[$reliability->name];

			try{
				while(($segment = $channel->receive()) !== null){
					$payload = $assembler->accept($segment);
					if($payload !== null){
						return new ReceivedMessage($reliability, $payload);
					}
				}
			}catch(FramingException|TransportException $e){
				$this->forciblyDisconnect(DisconnectReason::BAD_DATA);

				throw new SessionException("Bad data on channel " . $reliability->getChannelLabel() . ": " . $e->getMessage(), 0, $e);
			}
		}

		return null;
	}

	public function takeBandwidth() : array{
		$sent = $this->transport->getBytesSent();
		$received = $this->transport->getBytesReceived();
		$diff = [$sent - $this->reportedBytesSent, $received - $this->reportedBytesReceived];
		$this->reportedBytesSent = $sent;
		$this->reportedBytesReceived = $received;

		return $diff;
	}

	public function takePingChange() : ?int{
		$ping = $this->transport->getRoundTripTime();
		if($ping === null || $ping === $this->reportedPing){
			return null;
		}

		return $this->reportedPing = $ping;
	}

	public function update(float $now) : void{
		if($this->state === SessionState::DISCONNECTED){
			return;
		}

		$transportState = $this->transport->getState();
		if($transportState === TransportState::FAILED){
			$this->forciblyDisconnect(DisconnectReason::CONNECTION_FAILED);

			return;
		}

		if($this->state === SessionState::DISCONNECT_PENDING){
			$this->disconnectDeadline ??= $now + self::DISCONNECT_TIMEOUT;
			
			$completed = $this->awaitPeerClose ? $this->hasClosedChannel() : $this->bufferedBytes() === 0;
			$channelFailed = !$this->discardIncoming();
			if($completed || $channelFailed || $transportState !== TransportState::CONNECTED || $now >= $this->disconnectDeadline){
				$this->forciblyDisconnect($this->disconnectReason ?? DisconnectReason::SERVER_DISCONNECT);
			}

			return;
		}

		
		$queuedBytes = 0;
		$queuedMessages = 0;
		foreach($this->channels->all() as $channel){
			$queuedBytes += $channel->getAvailableAmount();
			$queuedMessages += $channel->getQueuedMessageCount();
		}
		if($queuedBytes > $this->budget->maxReceiveQueueSize){
			$this->forciblyDisconnect(DisconnectReason::RECEIVE_QUEUE_TOO_MANY_BYTES);

			return;
		}
		if($queuedMessages > $this->budget->maxReceiveQueueMessages){
			$this->forciblyDisconnect(DisconnectReason::RECEIVE_QUEUE_TOO_MANY_MESSAGES);

			return;
		}
		if($this->bufferedBytes() > $this->budget->maxSendQueueSize){
			$this->forciblyDisconnect(DisconnectReason::SEND_QUEUE_TOO_MANY_BYTES);

			return;
		}

		if($transportState === TransportState::CLOSED || $this->hasClosedChannel()){
			$this->forciblyDisconnect($this->getTransportDisconnectReason());
		}
	}

	private function discardIncoming() : bool{
		foreach($this->channels->all() as $channel){
			try{
				while($channel->receive() !== null);
			}catch(TransportException){
				return false;
			}
		}

		return true;
	}

	private function hasClosedChannel() : bool{
		foreach($this->channels->all() as $channel){
			if($channel->isClosed()){
				return true;
			}
		}

		return false;
	}

	private function getTransportDisconnectReason() : DisconnectReason{
		return $this->transport->hasLostConnectivity() ? DisconnectReason::CONNECTION_FAILED : DisconnectReason::PEER_DISCONNECT;
	}

	public function initiateDisconnect(DisconnectReason $reason, bool $awaitPeerClose = true) : void{
		if($this->state !== SessionState::CONNECTED){
			return;
		}

		$this->state = SessionState::DISCONNECT_PENDING;
		$this->disconnectReason = $reason;
		$this->awaitPeerClose = $awaitPeerClose;
	}

	private function bufferedBytes() : int{
		$buffered = 0;
		foreach($this->channels->all() as $channel){
			$buffered += $channel->getBufferedAmount();
		}

		return $buffered;
	}

	public function forciblyDisconnect(DisconnectReason $reason) : void{
		if($this->state === SessionState::DISCONNECTED){
			return;
		}
		$this->state = SessionState::DISCONNECTED;
		$this->disconnectReason = $reason;

		foreach($this->channels->all() as $channel){
			$channel->close();
		}
		$this->transport->close();
	}

	private function requireOpen() : void{
		if($this->state === SessionState::DISCONNECTED){
			throw new SessionException("Session is closed" . ($this->disconnectReason !== null ? ": " . $this->disconnectReason->getMessage() : ""));
		}
		if($this->hasClosedChannel()){
			$this->forciblyDisconnect($this->getTransportDisconnectReason());

			throw new SessionException("Data channel of the session is closed");
		}
	}
}
