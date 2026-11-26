<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\thread\log;

use pmmp\thread\ThreadSafeArray;

abstract class AttachableThreadSafeLogger extends ThreadSafeLogger{

	protected ?ThreadSafeArray $attachments = null;

	public function __construct(){
		$this->attachments = new ThreadSafeArray();
	}

	public function addAttachment(ThreadSafeLoggerAttachment $attachment) : void{
		$this->attachments[] = $attachment;
	}

	public function removeAttachment(ThreadSafeLoggerAttachment $attachment) : void{
		foreach($this->attachments as $i => $a){
			if($attachment === $a){
				unset($this->attachments[$i]);
			}
		}
	}

	public function removeAttachments() : void{
		foreach($this->attachments as $i => $a){
			unset($this->attachments[$i]);
		}
	}

	public function getAttachments() : array{
		return (array) $this->attachments;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
