# Axiom Plugin & Developer Guide

Axiom combines a **modern PHP 8.3 (ZTS)** runtime (`Zend Engine v4.3`, `pmmpthread`, `ext-webrtc`) with a **cross-edition core** (`Bedrock 0.15.10 – 1.26.66.1+` & `Java 1.21.4, 26.1 – 26.3`) while keeping the classic PocketMine/Genisys plugin ergonomics intact.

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

## 3. Cross-Edition Helper APIs for Plugins

Plugins can inspect client edition and protocol details seamlessly on any `Player` instance:

```php
$player->isJavaClient();        // bool: true for Java 1.21.4 / 26.1 - 26.3
$player->isBedrockClient();     // bool: true for Bedrock 0.15.0 - 1.26.66.1+
$player->getClientEdition();    // string: "Java" or "Bedrock"
$player->getProtocol();         // int: normalized server protocol ID
$player->getOriginalProtocol(); // int: raw client protocol reported on login
```

### Tips for Multi-Edition Creativity
- **Keep custom items `0.15.10`-safe** when designing survival rewards/kits (`ItemFactory::isAllowedItemIn015($item)` ensures items render cleanly across all Bedrock & Java clients).
- **Respect classic Overworld height (`Y < 128`)** when spawning custom plugin structures so `0.15.10`, `1.26.x`, and Java players all explore identical builds.
- **Inspect live packets during development:** Enable deep/HEX logging in `axiom.yml` (`network.log-level: "deep"` or `"hex"`) or toggle live via `/netdebug hex` to trace C2S/S2C bytes across RakNet, NetherNet, and Java TCP.
