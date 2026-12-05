# Axiom Plugin & Developer Guide

Axiom combines a **modern PHP 8.3 (ZTS)** runtime (`Zend Engine v4.3`, `pmmpthread`, `ext-webrtc`) with a **cross-edition core** (`Bedrock 0.14.0 – 1.26.66.1+` & `Java 1.21.4, 26.1 – 26.3`) while keeping the classic PocketMine/Genisys plugin ergonomics intact.

This design gives plugin developers maximum creative freedom: **legacy untyped plugins and modern PHP 8.3 plugins run side by side on the same server without signature compatibility crashes**, and all packet translation toward Bedrock & Java clients is handled transparently by the Axiom core.

---

## 1. Why Axiom Is Powerful for Developers

- **PHP 8.3 Speed & Modern Language Features:** Write plugins using `match`, `enum`, typed properties, constructor property promotion, closures, `WeakMap`, attributes, strict typing (`declare(strict_types=1)`), and modern async tasks—backed by PHP 8.3's JIT & memory optimizations.
- **Dual-Style API Compatibility (Untyped & Typed):**
  Core plugin contracts ([PluginBase](https://github.com/DanzzuPMP/Axiom/blob/main/src/pocketmine/plugin/PluginBase.php), [CommandExecutor](https://github.com/DanzzuPMP/Axiom/blob/main/src/pocketmine/command/CommandExecutor.php), [Task](https://github.com/DanzzuPMP/Axiom/blob/main/src/pocketmine/scheduler/Task.php), and [AsyncTask](https://github.com/DanzzuPMP/Axiom/blob/main/src/pocketmine/scheduler/AsyncTask.php)) are structured using PHP 8 variance rules so **both** styles work without `Fatal error: Declaration ... must be compatible`:
  - **Classic PMMP2/3 / Genisys style** (`api: 1.0.0 – 3.x`, `onLoad()`, `onEnable()`, `onDisable()`, `onCommand($sender, $cmd, $label, $args)`, `PluginTask`, `AsyncTask::onRun()`)
  - **Modern PHP 8 style** (`onLoad(): void`, `onEnable(): void`, `onDisable(): void`, `onCommand(CommandSender $sender, Command $cmd, string $label, array $args): bool`, `Task::onRun(int $currentTick): void`, `AsyncTask::onRun(): void`)
- **Zero Client-Side Lock-In:** Minecraft clients (Bedrock `0.15.10`, `1.21.x`, `1.26.x`, or Java `1.21.4 – 26.3`) never see or restrict your PHP syntax—they only speak translated network packets. You write one plugin once, and Axiom translates inventories, crafting, skins, entities, titles, forms/UI, and chunks to every connected edition automatically.

---

## 2. Side-by-Side Example (Both Valid on Axiom)

### Classic Style (Unmodified Legacy Ergonomics)

```php
<?php

namespace MyClassicPlugin;

use pocketmine\plugin\PluginBase;
use pocketmine\event\Listener;
use pocketmine\command\CommandSender;
use pocketmine\command\Command;

class Main extends PluginBase implements Listener {

    public function onEnable() {
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
        $this->getLogger()->info("Classic style plugin enabled!");
    }

    public function onCommand($sender, $command, $label, $args) {
        if (strtolower($command->getName()) === "hello") {
            $sender->sendMessage("Hello from Axiom!");
            return true;
        }
        return false;
    }
}
```

### Modern PHP 8.3 Style (Typed, Match, Enums, Strict Types)

```php
<?php

declare(strict_types=1);

namespace MyModernPlugin;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\event\Listener;
use pocketmine\Player;
use pocketmine\plugin\PluginBase;

final class Main extends PluginBase implements Listener {

    public function onEnable(): void {
        $this->getServer()->getPluginManager()->registerEvents($this, $this);
        $this->getLogger()->info("Modern PHP 8.3 plugin enabled!");
    }

    public function onCommand(CommandSender $sender, Command $command, string $label, array $args): bool {
        if ($command->getName() !== "edition") {
            return false;
        }
        if ($sender instanceof Player) {
            $tag = match (true) {
                $sender->isJavaClient() => "Java Edition",
                default => "Bedrock Edition",
            };
            $sender->sendMessage("Connected via {$tag} (proto {$sender->getOriginalProtocol()})");
        }
        return true;
    }
}
```

> **Note for very old PHP 5/7 plugins:** Legacy OOP method signatures work out of the box, while PHP language constructs removed in PHP 8 (such as `$str{0}` curly-brace string offsets or `each()`) must still use standard PHP syntax (`$str[0]`, `foreach`).

---

## 3. Cross-Edition & Capability Detection APIs for Plugins

Plugins can inspect client edition, exact protocol version, and per-feature support on any `Player` instance (`src/pocketmine/Player.php`):

```php
$player->isJavaClient();             // bool: true for Java 1.21.4 / 26.1 - 26.3
$player->isBedrockClient();          // bool: true for Bedrock 0.14.0 - 1.26.66.1+
$player->isLegacyBedrockClient();    // bool: true for Bedrock < PROTOCOL_91 (0.14.x - 0.15.x)
$player->isModernClient();           // bool: true for Java or Bedrock >= PROTOCOL_130
$player->getClientEdition();         // string: "java" or "bedrock"
$player->getProtocol();              // int: normalized server protocol ID (e.g. 70 for 0.14.x, 81 for 0.15.10, 2225 for 26.66+)
$player->getOriginalProtocol();      // int: raw client protocol reported on login
$player->getClientProtocolVersion(); // int: alias of getOriginalProtocol()
$player->getClientVersionName();     // string: version string or "Bedrock #<proto>"

// Per-feature capability flags (never assume all players share the same UI capabilities!)
$player->supportsForm();             // bool: !$javaClient && protocol >= 130 (Bedrock 1.2+ only)
$player->supportsBossBar();          // bool: javaClient || protocol >= 91
$player->supportsTitle();            // bool: javaClient || protocol >= 105
$player->supportsActionBar();        // bool: javaClient || protocol >= 105
$player->supportsScoreboard();       // bool: javaClient || protocol >= 280
```

### Feature Matrix Across Client Generations

| Feature / API | Bedrock `0.14 – 0.15.x` (`proto < 91`) | Bedrock `0.16 – 1.1.x` (`91..113`) | Bedrock `1.2+ – 1.26.66+` (`>= 130`) | Java `1.21.4 – 26.3` | Safe on Unsupported Clients? |
| --- | --- | --- | --- | --- | --- |
| `sendMessage()`, `sendPopup()`, `sendTip()` | Supported | Supported | Supported | Supported | Universal across all editions |
| Commands & Chest/Inventory UI | Supported | Supported | Supported | Supported | Universal across all editions |
| `sendBossBar()` | No | Supported (`>= 91`) | Supported | Supported | Yes (returns `false`, no crash) |
| `addTitle()`, `addSubTitle()`, `addActionBarMessage()` | No | Supported (`>= 105`) | Supported | Supported | Yes (returns early, no crash) |
| `sendForm(Form $form)` | No | No | Supported (`>= 130`) | No | Yes (returns early, no crash) |
| Scoreboard (`supportsScoreboard()`) | No | No | Supported (`>= 280`) | Supported | Check `supportsScoreboard()` before sending |

---

## 4. Dual-Module Plugin Architecture Inside One `.phar` (`modern/` + `legacy/`)

Because `PharPluginLoader` automatically adds `phar://<YourPlugin.phar>/src` to the server autoloader, **a single `.phar` plugin can cleanly contain two (or more) separate sub-folders inside `src/`**—one tailored for **modern clients** (Forms, Titles, ActionBar, Scoreboards) and one tailored for **`0.15.10` / legacy or non-Form fallback** (Chat menus, Popups, Subcommands, Chest GUIs)—without naming conflicts or crashing older/newer players who are online at the same time.

```text
MyDualPlugin.phar
├─ plugin.yml
└─ src/
   └─ MyDualPlugin/
      ├─ Main.php                 # Shared core logic + per-player UI router
      ├─ modern/
      │  └─ ModernMenu.php        # Uses pocketmine\form\Form, addTitle(), BossBar, Scoreboard
      └─ legacy/
         └─ LegacyMenu.php        # Uses sendMessage(), sendPopup(), commands / Chest UI for 0.15.10 & fallback
```

### How the Three Design Modes Behave

1. **Modern-Only Plugin (Modern Clients Only, Older Clients Unaffected):**
   If you choose to implement **only** modern features (for example `sendForm()`, `addTitle()`, `sendBossBar()`, or `Scoreboard` packets without writing a `legacy/` handler), **only clients that support those features receive them**. Axiom safely skips unsupported UI packets (`sendForm()` and `addTitle()` return early; `sendBossBar()` returns `false`), so `0.15.10` or Java players stay connected without errors—and you can optionally send a short fallback notice if `!$player->supportsForm()`.
2. **Legacy-First Plugin (`0.15.10` Target That Automatically Scales to Modern Clients):**
   If your plugin builds on classic `0.15.10`-safe APIs (`sendMessage()`, `sendPopup()`, commands, standard `0.15.10` items/entities, classic chests, and `pocketmine\network\protocol\*` packets), **modern Bedrock (`1.26.66+`), intermediate Bedrock (`0.16–1.21.x`), and Java Edition (`1.21.4–26.3`) automatically understand and render it** via Axiom's protocol translators—so one legacy codebase works everywhere.
3. **True Dual-Version Plugin (`modern/` + `legacy/` Inside One `.phar`):**
   Keep shared gameplay logic (permissions, data, economy, world edits) in `Main.php`, and route each player's presentation layer dynamically using Axiom's capability helpers (`supportsForm()`, `isLegacyBedrockClient()`, `isJavaClient()`, `supportsTitle()`, `supportsScoreboard()`, `getProtocol()`). Every connected client gets an experience tailored to its exact version simultaneously, with zero interference between players.

> **Important:** `PharPluginLoader` auto-loads classes from `src/` (not outside `src/`). Always place both `modern/` and `legacy/` directories **under `src/<YourNamespace>/`** and let your `Main` class route players per session/event.

### Complete Dual-Module Example (`modern/` + `legacy/`)

**`src/MyDualPlugin/Main.php`**

```php
<?php

declare(strict_types=1);

namespace MyDualPlugin;

use MyDualPlugin\legacy\LegacyMenu;
use MyDualPlugin\modern\ModernMenu;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\Player;
use pocketmine\plugin\PluginBase;

final class Main extends PluginBase {

    public function onCommand(CommandSender $sender, Command $command, string $label, array $args): bool {
        if ($command->getName() !== "menu") {
            return false;
        }
        if (!$sender instanceof Player) {
            $sender->sendMessage("Use /menu in-game.");
            return true;
        }

        // Route dynamically per-player so Bedrock 0.15.10, modern Bedrock, and Java never collide
        if ($sender->supportsForm()) {
            // Modern Bedrock (1.2+ – 1.26.66+): rich Form UI + optional Title
            $sender->sendForm(new ModernMenu($this));
        } else {
            // Bedrock 0.15.10, 0.16–1.1.x, and Java Edition: classic text / command / chest fallback
            LegacyMenu::open($sender, $args);
        }

        return true;
    }
}
```

**`src/MyDualPlugin/modern/ModernMenu.php`**

```php
<?php

declare(strict_types=1);

namespace MyDualPlugin\modern;

use MyDualPlugin\Main;
use pocketmine\form\Form;
use pocketmine\Player;

final class ModernMenu implements Form {

    public function __construct(private Main $plugin) {}

    public function jsonSerialize(): array {
        return [
            "type" => "form",
            "title" => "Server Menu",
            "content" => "Choose an action:",
            "buttons" => [
                ["text" => "Teleport to Spawn"],
                ["text" => "Check Client Info"],
            ],
        ];
    }

    public function handleResponse(Player $player, $data): void {
        if ($data === null) {
            return;
        }
        match ((int) $data) {
            0 => $player->teleport($player->getServer()->getDefaultLevel()->getSafeSpawn()),
            1 => $player->addTitle("Client Info", $player->getClientEdition() . " #" . $player->getOriginalProtocol()),
            default => null,
        };
    }
}
```

**`src/MyDualPlugin/legacy/LegacyMenu.php`**

```php
<?php

declare(strict_types=1);

namespace MyDualPlugin\legacy;

use pocketmine\Player;
use pocketmine\utils\TextFormat;

final class LegacyMenu {

    public static function open(Player $player, array $args = []): void {
        $sub = strtolower((string) ($args[0] ?? ""));
        if ($sub === "spawn") {
            $player->teleport($player->getServer()->getDefaultLevel()->getSafeSpawn());
            $player->sendPopup(TextFormat::GREEN . "Teleported to spawn!");
            return;
        }

        // Works cleanly on Bedrock 0.15.10, intermediate Bedrock, and Java Edition
        $player->sendMessage(TextFormat::GOLD . "=== Server Menu (" . $player->getClientVersionName() . ") ===");
        $player->sendMessage(TextFormat::YELLOW . "/menu spawn" . TextFormat::WHITE . " - Teleport to spawn");

        // Optional enhancement for versions supporting Titles (Bedrock >= 105 & Java)
        if ($player->supportsTitle()) {
            $player->addActionBarMessage(TextFormat::AQUA . "Tip: run /menu spawn");
        }
    }
}
```

---

## 5. Tips for Multi-Edition Creativity
- **Keep custom items `0.15.10`-safe** when designing survival rewards/kits (`ItemFactory::isAllowedItemIn015($item)` ensures items render cleanly across all Bedrock & Java clients).
- **Respect classic Overworld height (`Y < 128`)** when spawning custom plugin structures so `0.15.10`, `1.26.x`, and Java players all explore identical builds.
- **Avoid hardcoding `Packet` UI calls without capability guards:** If your plugin only serves modern clients, guard with `$player->supportsForm()` / `$player->isModernClient()` or let Axiom ignore unsupported packets gracefully; if you want full cross-play parity, always provide a lightweight `legacy/` handler using `sendMessage()`, `sendPopup()`, chest windows, or subcommands.
- **Inspect live packets during development:** Enable deep/HEX logging in `axiom.yml` (`network.log-level: "deep"` or `"hex"`) or toggle live via `/netdebug hex` to trace C2S/S2C bytes across RakNet, NetherNet, and Java TCP.
