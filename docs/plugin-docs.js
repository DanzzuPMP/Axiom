(function () {
  "use strict";

  function buildCodeFrame(label, codeText) {
    var frame = document.createElement("div");
    frame.className = "code-frame";

    var bar = document.createElement("div");
    bar.className = "code-bar";

    var lang = document.createElement("span");
    lang.textContent = label;

    var btn = document.createElement("button");
    btn.className = "copy-btn";
    btn.setAttribute("data-copy", codeText);
    btn.textContent = "Copy";

    bar.appendChild(lang);
    bar.appendChild(btn);

    var pre = document.createElement("pre");
    var code = document.createElement("code");
    code.textContent = codeText;
    pre.appendChild(code);

    frame.appendChild(bar);
    frame.appendChild(pre);
    return frame;
  }

  function createPluginSection() {
    var section = document.createElement("section");
    section.id = "plugins";
    section.className = "swiss-section doc-page";

    var classicSnippet = [
      "<?php",
      "namespace MyClassicPlugin;",
      "",
      "use pocketmine\\plugin\\PluginBase;",
      "use pocketmine\\event\\Listener;",
      "",
      "class Main extends PluginBase implements Listener {",
      "    public function onEnable() {",
      "        $this->getServer()->getPluginManager()->registerEvents($this, $this);",
      "    }",
      "",
      "    public function onCommand($sender, $command, $label, $args) {",
      "        $sender->sendMessage(\"Classic PMMP2/3 style works on PHP 8.3!\");",
      "        return true;",
      "    }",
      "}"
    ].join("\n");

    var modernSnippet = [
      "<?php",
      "declare(strict_types=1);",
      "",
      "namespace MyModernPlugin;",
      "",
      "use pocketmine\\command\\{Command, CommandSender};",
      "use pocketmine\\Player;",
      "use pocketmine\\plugin\\PluginBase;",
      "",
      "final class Main extends PluginBase {",
      "    public function onEnable(): void {",
      "        $this->getLogger()->info(\"Modern PHP 8.3 strict plugin enabled!\");",
      "    }",
      "",
      "    public function onCommand(CommandSender $sender, Command $cmd, string $label, array $args): bool {",
      "        if ($sender instanceof Player) {",
      "            $label = match (true) {",
      "                $sender->isJavaClient() => \"Java\",",
      "                $sender->isLegacyBedrockClient() => \"Bedrock 0.15.x\",",
      "                default => \"Bedrock Modern\",",
      "            };",
      "            $sender->sendMessage(\"Connected on {$label}\");",
      "        }",
      "        return true;",
      "    }",
      "}"
    ].join("\n");

    var apiSnippet = [
      "// Edition & protocol inspection on any Player instance",
      "$player->isJavaClient();             // bool: Java 1.21.4 / 26.1 - 26.3",
      "$player->isBedrockClient();          // bool: Bedrock 0.14.0 - 1.26.66.1+",
      "$player->isLegacyBedrockClient();    // bool: Bedrock < PROTOCOL_91 (0.14.x - 0.15.x)",
      "$player->isModernClient();           // bool: Java or Bedrock >= PROTOCOL_130",
      "$player->getClientEdition();         // string: \"java\" or \"bedrock\"",
      "$player->getProtocol();              // int: normalized protocol (70 = 0.14.x, 81 = 0.15.10, 2225 = 26.66+)",
      "$player->getOriginalProtocol();      // int: raw login protocol",
      "$player->getClientVersionName();     // string: version string or \"Bedrock #<proto>\"",
      "",
      "// Per-feature UI capability checks (zero crashes if called per-player)",
      "$player->supportsForm();             // bool: !$javaClient && protocol >= 130",
      "$player->supportsBossBar();          // bool: javaClient || protocol >= 91",
      "$player->supportsTitle();            // bool: javaClient || protocol >= 105",
      "$player->supportsActionBar();        // bool: javaClient || protocol >= 105",
      "$player->supportsScoreboard();       // bool: javaClient || protocol >= 280"
    ].join("\n");

    var layoutSnippet = [
      "MyDualPlugin.phar",
      "├─ plugin.yml",
      "└─ src/",
      "   └─ MyDualPlugin/",
      "      ├─ Main.php              # Shared gameplay logic + per-player UI router",
      "      ├─ modern/",
      "      │  └─ ModernMenu.php     # Form UI, Titles, BossBar, Scoreboards (modern clients)",
      "      └─ legacy/",
      "         └─ LegacyMenu.php     # Chat menus, Popups, Subcommands, Chest UI (0.15.10 & fallback)"
    ].join("\n");

    var dualMainSnippet = [
      "<?php",
      "declare(strict_types=1);",
      "",
      "namespace MyDualPlugin;",
      "",
      "use MyDualPlugin\\legacy\\LegacyMenu;",
      "use MyDualPlugin\\modern\\ModernMenu;",
      "use pocketmine\\command\\{Command, CommandSender};",
      "use pocketmine\\Player;",
      "use pocketmine\\plugin\\PluginBase;",
      "",
      "final class Main extends PluginBase {",
      "    public function onCommand(CommandSender $sender, Command $command, string $label, array $args): bool {",
      "        if ($command->getName() !== \"menu\" || !$sender instanceof Player) {",
      "            return false;",
      "        }",
      "",
      "        // Route dynamically per player: 0.15.10, 1.26.66, and Java coexist safely",
      "        if ($sender->supportsForm()) {",
      "            $sender->sendForm(new ModernMenu($this));",
      "        } else {",
      "            LegacyMenu::open($sender, $args);",
      "        }",
      "        return true;",
      "    }",
      "}"
    ].join("\n");

    var dualModernSnippet = [
      "<?php",
      "declare(strict_types=1);",
      "",
      "namespace MyDualPlugin\\modern;",
      "",
      "use MyDualPlugin\\Main;",
      "use pocketmine\\form\\Form;",
      "use pocketmine\\Player;",
      "",
      "final class ModernMenu implements Form {",
      "    public function __construct(private Main $plugin) {}",
      "",
      "    public function jsonSerialize(): array {",
      "        return [",
      "            \"type\" => \"form\",",
      "            \"title\" => \"Server Menu\",",
      "            \"content\" => \"Choose an action:\",",
      "            \"buttons\" => [",
      "                [\"text\" => \"Teleport to Spawn\"],",
      "                [\"text\" => \"Check Client Info\"],",
      "            ],",
      "        ];",
      "    }",
      "",
      "    public function handleResponse(Player $player, $data): void {",
      "        if ($data === null) return;",
      "        match ((int) $data) {",
      "            0 => $player->teleport($player->getServer()->getDefaultLevel()->getSafeSpawn()),",
      "            1 => $player->addTitle(\"Client Info\", $player->getClientEdition() . \" #\" . $player->getOriginalProtocol()),",
      "            default => null,",
      "        };",
      "    }",
      "}"
    ].join("\n");

    var dualLegacySnippet = [
      "<?php",
      "declare(strict_types=1);",
      "",
      "namespace MyDualPlugin\\legacy;",
      "",
      "use pocketmine\\Player;",
      "use pocketmine\\utils\\TextFormat;",
      "",
      "final class LegacyMenu {",
      "    public static function open(Player $player, array $args = []): void {",
      "        if (strtolower((string) ($args[0] ?? \"\")) === \"spawn\") {",
      "            $player->teleport($player->getServer()->getDefaultLevel()->getSafeSpawn());",
      "            $player->sendPopup(TextFormat::GREEN . \"Teleported to spawn!\");",
      "            return;",
      "        }",
      "",
      "        $player->sendMessage(TextFormat::GOLD . \"=== Server Menu (\" . $player->getClientVersionName() . \") ===\");",
      "        $player->sendMessage(TextFormat::YELLOW . \"/menu spawn\" . TextFormat::WHITE . \" - Teleport to spawn\");",
      "        if ($player->supportsTitle()) {",
      "            $player->addActionBarMessage(TextFormat::AQUA . \"Tip: run /menu spawn\");",
      "        }",
      "    }",
      "}"
    ].join("\n");

    section.innerHTML = [
      '<div class="section-grid">',
      '  <div class="section-meta">',
      '    <div class="section-num">06</div>',
      '    <h2>Plugin Development</h2>',
      '    <p class="section-note">Build classic PMMP2/3 plugins, strict PHP 8.3 plugins, or dual <code>modern/</code> &amp; <code>legacy/</code> cross-edition <code>.phar</code> plugins in one codebase.</p>',
      '  </div>',
      '  <div class="section-body">',
      '    <h3>Modern &amp; Classic PHP Support</h3>',
      '    <p>Axiom runs on <strong>PHP 8.3 ZTS</strong> while relaxing inheritance contracts on <code>PluginBase</code>, <code>CommandExecutor</code>, <code>Task</code>, <code>AsyncTask</code>, and <code>Entity</code>/<code>Human</code>, and accepts plugin APIs <code>1.0.0 – 3.x</code>. Both classic untyped plugins and strict typed PHP 8.3 plugins run side by side without signature fatal errors, while protocol translators shield clients from server-side PHP syntax.</p>',
      '    <div data-slot="code-classic"></div>',
      '    <div data-slot="code-modern"></div>',
      '    <div class="callout"><strong>Legacy Compatibility Layer</strong><p><code>ThreadSafeClassLoader</code> rewrites removed PHP 5/7 curly-brace string/array offsets (<code>$str{0}</code>), maps classic aliases and <code>pocketmine\\network\\protocol\\*</code> adapters across Bedrock &amp; Java, and <code>PluginManager</code> auto-recovers missing bundled plugin resources (such as <code>settings.yml</code>) on first boot.</p></div>',
      '',
      '    <h3>Player Edition &amp; Capability APIs</h3>',
      '    <p>Never assume every online player shares the same UI capabilities. Query per-player capabilities dynamically on any <code>Player</code> object:</p>',
      '    <div data-slot="code-api"></div>',
      '    <div class="table-wrap">',
      '      <table>',
      '        <thead>',
      '          <tr><th>Feature / API</th><th>Bedrock 0.14 – 0.15.x</th><th>Bedrock 0.16 – 1.1.x</th><th>Bedrock 1.2+ – 1.26.66+</th><th>Java 1.21.4 – 26.3</th><th>Unsupported Behavior</th></tr>',
      '        </thead>',
      '        <tbody>',
      '          <tr><td><code>sendMessage()</code> / <code>sendPopup()</code></td><td><span class="state state-ok">Supported</span></td><td><span class="state state-ok">Supported</span></td><td><span class="state state-ok">Supported</span></td><td><span class="state state-ok">Supported</span></td><td>Universal across all versions</td></tr>',
      '          <tr><td><code>Commands &amp; Chest UI</code></td><td><span class="state state-ok">Supported</span></td><td><span class="state state-ok">Supported</span></td><td><span class="state state-ok">Supported</span></td><td><span class="state state-ok">Supported</span></td><td>Universal across all versions</td></tr>',
      '          <tr><td><code>sendBossBar()</code></td><td><span class="state state-warn">No</span></td><td><span class="state state-ok">Supported (&ge; 91)</span></td><td><span class="state state-ok">Supported</span></td><td><span class="state state-ok">Supported</span></td><td>Returns <code>false</code> safely</td></tr>',
      '          <tr><td><code>addTitle()</code> / <code>ActionBar</code></td><td><span class="state state-warn">No</span></td><td><span class="state state-ok">Supported (&ge; 105)</span></td><td><span class="state state-ok">Supported</span></td><td><span class="state state-ok">Supported</span></td><td>Skips safely (no crash)</td></tr>',
      '          <tr><td><code>sendForm(Form)</code></td><td><span class="state state-warn">No</span></td><td><span class="state state-warn">No</span></td><td><span class="state state-ok">Supported (&ge; 130)</span></td><td><span class="state state-warn">No</span></td><td>Skips safely (no crash)</td></tr>',
      '          <tr><td><code>Scoreboard</code></td><td><span class="state state-warn">No</span></td><td><span class="state state-warn">No</span></td><td><span class="state state-ok">Supported (&ge; 280)</span></td><td><span class="state state-ok">Supported</span></td><td>Check <code>supportsScoreboard()</code></td></tr>',
      '        </tbody>',
      '      </table>',
      '    </div>',
      '',
      '    <h3>Dual-Folder .phar Architecture (modern &amp; legacy)</h3>',
      '    <p><code>PharPluginLoader</code> automatically registers <code>src/</code> inside your <code>.phar</code>. You can organize a single plugin into separate <code>modern/</code> and <code>legacy/</code> directories under <code>src/&lt;Namespace&gt;/</code> so modern GUI/Forms and classic <code>0.15.10</code> fallbacks live cleanly side by side without conflicts:</p>',
      '    <div data-slot="code-layout"></div>',
      '    <div class="callout warn"><strong>Keep Both Folders Inside <code>src/</code></strong><p>Axiom loads classes from <code>src/</code> inside each <code>.phar</code> (it does not scan two separate <code>plugin.yml</code> roots). Put both <code>modern/</code> and <code>legacy/</code> under <code>src/&lt;YourNamespace&gt;/</code> and let <code>Main</code> route per player.</p></div>',
      '    <ol class="swiss-steps">',
      '      <li><strong>Modern-Only Mode:</strong> Implement only modern features (Forms, Titles, BossBars, Scoreboards). Modern clients receive them, while older <code>0.15.10</code> or Java clients safely ignore unsupported UI calls without disconnecting.</li>',
      '      <li><strong>Legacy-First / Universal Mode:</strong> Build around classic <code>0.15.10</code> APIs (chat commands, popups, standard chest GUIs, classic items/entities). Axiom translates them automatically for modern Bedrock and Java clients too.</li>',
      '      <li><strong>Dual-Version Mode (<code>modern/</code> + <code>legacy/</code>):</strong> Keep shared logic in <code>Main.php</code> and branch UI handlers using <code>supportsForm()</code>, <code>supportsTitle()</code>, <code>isLegacyBedrockClient()</code>, and <code>isJavaClient()</code> so every client edition gets an experience tailored to its version simultaneously.</li>',
      '    </ol>',
      '',
      '    <h3>Complete Dual-Module Example</h3>',
      '    <p>Use one shared command entrypoint in <code>Main.php</code> that dispatches to <code>modern\\ModernMenu</code> for Form-capable clients and <code>legacy\\LegacyMenu</code> for <code>0.15.10</code>, intermediate Bedrock, and Java players:</p>',
      '    <div data-slot="code-dual-main"></div>',
      '    <div data-slot="code-dual-modern"></div>',
      '    <div data-slot="code-dual-legacy"></div>',
      '',
      '    <h3>Cross-Edition Best Practices</h3>',
      '    <ul class="swiss-list">',
      '      <li><strong>Classic Item Safety:</strong> Validate survival rewards with <code>ItemFactory::isAllowedItemIn015($item)</code> so items render cleanly across <code>0.15.10</code>, <code>1.26.x</code>, and Java.</li>',
      '      <li><strong>Height &amp; World Bounds:</strong> Keep plugin-generated structures within classic Overworld height (<code>Y &lt; 128</code>) so every client generation sees the same builds.</li>',
      '      <li><strong>Folder &amp; Data Options:</strong> To load unpacked folder plugins instead of <code>.phar</code> archives, enable <code>developer.folder-plugin-loader: true</code>. To store configs under <code>plugins/&lt;Name&gt;/</code> instead of <code>plugin_data/</code>, set <code>plugins.legacy-data-dir: true</code> in <code>pocketmine.yml</code>.</li>',
      '      <li><strong>Full Guide in Repository:</strong> See <a href="https://github.com/DanzzuPMP/Axiom/blob/main/docs/PLUGIN_DEV_GUIDE.md" target="_blank" rel="noopener"><code>docs/PLUGIN_DEV_GUIDE.md</code></a> and use <code>/netdebug hex</code> to inspect live Bedrock &amp; Java packet translation during development.</li>',
      '    </ul>',
      '  </div>',
      '</div>'
    ].join("\n");

    var slots = {
      "code-classic": buildCodeFrame("PHP — CLASSIC STYLE (PMMP2/3)", classicSnippet),
      "code-modern": buildCodeFrame("PHP — MODERN PHP 8.3 (TYPED)", modernSnippet),
      "code-api": buildCodeFrame("PHP — PLAYER CAPABILITY APIS", apiSnippet),
      "code-layout": buildCodeFrame("PHAR LAYOUT — DUAL FOLDERS UNDER src/", layoutSnippet),
      "code-dual-main": buildCodeFrame("PHP — src/MyDualPlugin/Main.php", dualMainSnippet),
      "code-dual-modern": buildCodeFrame("PHP — src/MyDualPlugin/modern/ModernMenu.php", dualModernSnippet),
      "code-dual-legacy": buildCodeFrame("PHP — src/MyDualPlugin/legacy/LegacyMenu.php", dualLegacySnippet)
    };

    Object.keys(slots).forEach(function (key) {
      var target = section.querySelector('[data-slot="' + key + '"]');
      if (target && target.parentNode) {
        target.parentNode.replaceChild(slots[key], target);
      }
    });

    return section;
  }

  window.__axiomMountPluginDocs = function () {
    var root = document.getElementById("_ax");
    if (!root || document.getElementById("plugins")) {
      return;
    }

    var topNav = root.querySelector(".nav-links");
    if (topNav) {
      var navPluginLink = document.createElement("a");
      navPluginLink.setAttribute("href", "#plugins");
      navPluginLink.textContent = "Plugins";
      var dlTop = topNav.querySelector('a[href="#downloads"]');
      if (dlTop) {
        topNav.insertBefore(navPluginLink, dlTop);
      } else {
        topNav.appendChild(navPluginLink);
      }
    }

    var sidebar = root.querySelector("#sidebar");
    if (sidebar) {
      var groups = sidebar.querySelectorAll(".side-group");
      var refGroup = groups.length > 1 ? groups[1] : groups[0];
      if (refGroup) {
        var sideLink = document.createElement("a");
        sideLink.setAttribute("href", "#plugins");
        sideLink.className = "nav-link";
        sideLink.textContent = "Plugin Development";
        refGroup.appendChild(sideLink);
      }
    }

    var downloads = root.querySelector("#downloads");
    var pluginSection = createPluginSection();
    if (downloads && downloads.parentNode) {
      downloads.parentNode.insertBefore(pluginSection, downloads);
    } else {
      var content = root.querySelector(".content");
      if (content) {
        content.appendChild(pluginSection);
      }
    }
  };
}());
