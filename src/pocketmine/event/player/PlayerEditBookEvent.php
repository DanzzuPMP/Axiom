<?php

/*
 * Axiom
 * Website: axiommc.bond
 */

declare(strict_types=1);

namespace pocketmine\event\player;

use pocketmine\event\Cancellable;
use pocketmine\item\WritableBook;
use pocketmine\Player;

class PlayerEditBookEvent extends PlayerEvent implements Cancellable{
	public const ACTION_REPLACE_PAGE = 0;
	public const ACTION_ADD_PAGE = 1;
	public const ACTION_DELETE_PAGE = 2;
	public const ACTION_SWAP_PAGES = 3;
	public const ACTION_SIGN_BOOK = 4;

	private $oldBook;
	private $action;
	private $newBook;
	private $modifiedPages;

	public function __construct(Player $player, WritableBook $oldBook, WritableBook $newBook, int $action, array $modifiedPages){
		$this->player = $player;
		$this->oldBook = $oldBook;
		$this->newBook = $newBook;
		$this->action = $action;
		$this->modifiedPages = $modifiedPages;
	}

	public function getAction() : int{
		return $this->action;
	}

	public function getOldBook() : WritableBook{
		return $this->oldBook;
	}

	public function getNewBook() : WritableBook{
		return $this->newBook;
	}

	public function setNewBook(WritableBook $book) : void{
		$this->newBook = $book;
	}

	public function getModifiedPages() : array{
		return $this->modifiedPages;
	}
}

/* Based on PocketMine-MP (LGPL-3.0) */
