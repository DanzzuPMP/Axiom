<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\network\mcpe\NetworkSession;

class LessonProgressPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::LESSON_PROGRESS_PACKET;

	public const ACTION_START = 0;
	public const ACTION_FINISH = 1;
	public const ACTION_RESTART = 2;

	private int $action;
	private int $score;
	private string $activityId;

	public static function create(int $action, int $score, string $activityId) : self{
		$result = new self;
		$result->action = $action;
		$result->score = $score;
		$result->activityId = $activityId;
		return $result;
	}

	public function getAction() : int{ return $this->action; }

	public function getScore() : int{ return $this->score; }

	public function getActivityId() : string{ return $this->activityId; }

	protected function decodePayload(){
		$this->action = $this->getVarInt();
		$this->score = $this->getVarInt();
		$this->activityId = $this->getString();
	}

	protected function encodePayload(){
		$this->putVarInt($this->action);
		$this->putVarInt($this->score);
		$this->putString($this->activityId);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleLessonProgress($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
