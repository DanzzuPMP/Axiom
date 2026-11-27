# Directory Guide

If you are new to Axiom and want to edit a feature or track down a bug, this guide points you straight to the right folder.

## Where Things Live

- `src/Axiom/` holds Axiom's own core modules and upcoming Java Edition support.
  - `src/Axiom/Brand.php` stores the Axiom name, website (`axiommc.bond`), and target Java version.
  - `src/Axiom/Security/` contains startup and runtime integrity checks that protect the `Axiom` folder and file credits.
  - `src/Axiom/Java/` is reserved for built-in Java Edition support.
- `src/pocketmine/` holds the shared server runtime, gameplay systems, and Bedrock edition support.
  - `src/pocketmine/Server.php` and `PocketMine.php` manage startup, ticks, worlds, plugins, and network transport registration.
  - `src/pocketmine/Player.php` handles player sessions, movement, interactions, combat, eating, and inventory actions.
  - `src/pocketmine/network/` manages transport interfaces and filtered debug logging.
  - `src/pocketmine/network/mcpe/` contains Bedrock RakNet and NetherNet connections, translators, packets, and block/item palettes.
  - `src/pocketmine/nethernet/` implements the built-in WebRTC and HTTP signaling transport for newer Bedrock clients.
  - `src/pocketmine/entity/` handles mobs, projectiles, item drops, and knockback physics.
  - `src/pocketmine/item/` and `src/pocketmine/inventory/` manage items, potions, crafting, transactions, and 0.15.10 item filtering.
  - `src/pocketmine/block/` and `src/pocketmine/level/` handle blocks, chunks, lighting, and world saving.
- `vendor/` holds bundled PHP libraries used by the server.
- `docs/` contains user and contributor documentation, including licensing status (`docs/licenses.md`).
- `build_phar.php` verifies integrity and packages `src/` and `vendor/` into runnable `.phar` files.
- `server.properties.example` provides a clean starting template before you create `server.properties`.
