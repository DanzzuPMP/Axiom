<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

use pocketmine\math\Vector2;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\camera\CameraAimAssistActionType;
use pocketmine\network\mcpe\protocol\types\camera\CameraAimAssistTargetMode;

class CameraAimAssistPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::CAMERA_AIM_ASSIST_PACKET;

	private Vector2 $viewAngle;
	private float $distance;
	private CameraAimAssistTargetMode $targetMode;
	private CameraAimAssistActionType $actionType;

	public static function create(Vector2 $viewAngle, float $distance, CameraAimAssistTargetMode $targetMode, CameraAimAssistActionType $actionType) : self{
		$result = new self;
		$result->viewAngle = $viewAngle;
		$result->distance = $distance;
		$result->targetMode = $targetMode;
		$result->actionType = $actionType;
		return $result;
	}

	public function getViewAngle() : Vector2{ return $this->viewAngle; }

	public function getDistance() : float{ return $this->distance; }

	public function getTargetMode() : CameraAimAssistTargetMode{ return $this->targetMode; }

	public function getActionType() : CameraAimAssistActionType{ return $this->actionType; }

	protected function decodePayload() : void{
		$this->viewAngle = $this->getVector2();
		$this->distance = $this->getLFloat();
		$this->targetMode = CameraAimAssistTargetMode::fromPacket($this->getByte());
		$this->actionType = CameraAimAssistActionType::fromPacket($this->getByte());
	}

	protected function encodePayload() : void{
		$this->putVector2($this->viewAngle);
		$this->putLFloat($this->distance);
		$this->putByte($this->targetMode->value);
		$this->putByte($this->actionType->value);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleCameraAimAssist($this);
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
