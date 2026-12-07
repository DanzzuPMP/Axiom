(function () {
  "use strict";

  var mounted = false;
  var cfg = { supabaseUrl: "", supabaseAnonKey: "", pollIntervalMs: 15000 };
  var serversCache = [];
  var liveSummary = null;
  var pollTimer = null;
  var ws = null;
  var wsHb = null;
  var filterQuery = "";
  var currentPage = 0;
  var PAGE_SIZE = 5;

  function escHtml(str) {
    return String(str == null ? "" : str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function isJwt(k) {
    return typeof k === "string" && k.indexOf("eyJ") === 0;
  }

  function buildHeaders() {
    var h = {
      apikey: cfg.supabaseAnonKey,
      "Content-Type": "application/json"
    };
    if (isJwt(cfg.supabaseAnonKey)) {
      h.Authorization = "Bearer " + cfg.supabaseAnonKey;
    }
    return h;
  }

  function createServersSection() {
    var sec = document.createElement("section");
    sec.id = "servers";
    sec.className = "swiss-section doc-page";
    sec.innerHTML = [
      '<div class="section-grid">',
      '  <div class="section-meta">',
      '    <div class="section-num">06</div>',
      '    <h2>Active Servers</h2>',
      '    <p class="section-note">Public servers running Axiom right now. Updates live as servers come online.</p>',
      '  </div>',
      '  <div class="section-body">',
      '    <div class="servers-summary" id="servers-summary">',
      '      <span class="spec-tag" id="srv-live-badge">Syncing network...</span>',
      '      <span class="muted-copy" id="srv-live-counts">Checking active Axiom instances...</span>',
      '    </div>',
      '    <div class="servers-toolbar">',
      '      <input id="servers-search" class="servers-search" type="search" placeholder="Search by server name, IP, or version..." autocomplete="off">',
      '    </div>',
      '    <div id="servers-grid" class="servers-grid">',
      '      <div class="swiss-details">Loading servers...</div>',
      '    </div>',
      '    <div class="servers-pager" id="servers-pager" hidden>',
      '      <button type="button" class="srv-arrow" id="srv-prev" aria-label="Previous servers">',
      '        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>',
      '      </button>',
      '      <span class="srv-page-info" id="srv-page-info">1 / 1</span>',
      '      <button type="button" class="srv-arrow" id="srv-next" aria-label="Next servers">',
      '        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>',
      '      </button>',
      '    </div>',
      '    <div class="callout" style="margin-top:20px">',
      '      <strong>Want your server here?</strong>',
      '      <p>Public listing is off by default. Whenever you want to join the list, set <code>server-list.enabled: true</code> in <code>axiom.yml</code>, add your server name and IP or domain, and pick <code>ip-mode: "single"</code> for one shared port or <code>"both"</code> to display Bedrock and Java ports separately.</p>',
      '    </div>',
      '  </div>',
      '</div>'
    ].join("\n");
    return sec;
  }

  function formatAgo(iso) {
    if (!iso) return "just now";
    var ts = Date.parse(iso);
    if (!ts) return "online";
    var sec = Math.max(0, Math.floor((Date.now() - ts) / 1000));
    if (sec < 60) return sec + "s ago";
    if (sec < 3600) return Math.floor(sec / 60) + "m ago";
    return Math.floor(sec / 3600) + "h ago";
  }

  function renderSummary() {
    var badge = document.getElementById("srv-live-badge");
    var counts = document.getElementById("srv-live-counts");
    if (!badge || !counts) return;

    var onlineServers = serversCache.length;
    if (liveSummary && liveSummary.active_servers != null) {
      badge.textContent = "LIVE · " + Number(liveSummary.active_servers) + " Active";
      counts.textContent =
        onlineServers + " public server(s) · " +
        Number(liveSummary.online_players || 0) + " online · " +
        Number(liveSummary.total_registered_servers || 0) + " registered";
    } else {
      badge.textContent = "PUBLIC · " + onlineServers + " Listed";
      counts.textContent = onlineServers + " public server(s) online";
    }
  }

  function renderGrid(errorHint) {
    var grid = document.getElementById("servers-grid");
    var pager = document.getElementById("servers-pager");
    var pageInfo = document.getElementById("srv-page-info");
    var prevBtn = document.getElementById("srv-prev");
    var nextBtn = document.getElementById("srv-next");
    if (!grid) return;

    renderSummary();

    var q = filterQuery.trim().toLowerCase();
    var filtered = serversCache.filter(function (srv) {
      if (!q) return true;
      var hay = [
        srv.name || "",
        srv.address || "",
        srv.axiom_version || "",
        srv.description || ""
      ].join(" ").toLowerCase();
      return hay.indexOf(q) !== -1;
    });

    if (filtered.length === 0) {
      if (pager) pager.hidden = true;
      var msg = errorHint
        ? escHtml(errorHint)
        : (serversCache.length === 0
            ? "No servers are listed yet. Turn on server-list.enabled: true in axiom.yml to show yours here."
            : "No servers matched \"" + escHtml(filterQuery) + "\".");
      grid.innerHTML = '<div class="swiss-details">' + msg + "</div>";
      return;
    }

    var totalPages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
    if (currentPage >= totalPages) currentPage = totalPages - 1;
    if (currentPage < 0) currentPage = 0;

    var startIdx = currentPage * PAGE_SIZE;
    var pageItems = filtered.slice(startIdx, startIdx + PAGE_SIZE);

    if (pager) {
      pager.hidden = totalPages <= 1;
      if (pageInfo) pageInfo.textContent = (currentPage + 1) + " / " + totalPages;
      if (prevBtn) prevBtn.disabled = currentPage <= 0;
      if (nextBtn) nextBtn.disabled = currentPage >= totalPages - 1;
    }

    grid.innerHTML = pageItems.map(function (srv) {
      var name = escHtml(srv.name || "Axiom Server");
      var addr = escHtml(srv.address || "");
      var bPort = Number(srv.bedrock_port || 19132);
      var jPort = Number(srv.java_port || 0);
      var ver = escHtml(srv.axiom_version || "AV1.3.0-1");
      var online = Number(srv.online_players || 0);
      var maxP = Math.max(1, Number(srv.max_players || 20));
      var desc = srv.description
        ? '<p class="server-desc">' + escHtml(srv.description) + "</p>"
        : '<p class="server-desc server-desc-muted">Cross-edition Axiom Minecraft Server (Java &amp; Bedrock)</p>';
      var iconHtml = (typeof srv.icon === "string" && srv.icon.indexOf("data:image/png;base64,") === 0)
        ? '<img src="' + escHtml(srv.icon) + '" alt="' + name + ' icon" loading="eager">'
        : '<span>' + escHtml((srv.name || "A").trim().charAt(0).toUpperCase() || "A") + "</span>";

      var bedrockEndpoint = addr + ":" + bPort;
      var javaEndpoint = (jPort > 0 && jPort !== bPort) ? addr + ":" + jPort : "";

      var endpointsHtml = [];
      if (javaEndpoint) {
        endpointsHtml.push(
          '<div class="srv-ep">',
          '  <span class="srv-ep-label">Bedrock</span>',
          '  <code>' + bedrockEndpoint + "</code>",
          '  <button type="button" class="copy-btn" data-copy="' + bedrockEndpoint + '">Copy</button>',
          "</div>",
          '<div class="srv-ep">',
          '  <span class="srv-ep-label">Java</span>',
          '  <code>' + javaEndpoint + "</code>",
          '  <button type="button" class="copy-btn" data-copy="' + javaEndpoint + '">Copy</button>',
          "</div>"
        );
      } else {
        endpointsHtml.push(
          '<div class="srv-ep">',
          '  <span class="srv-ep-label">IP</span>',
          '  <code>' + bedrockEndpoint + "</code>",
          '  <button type="button" class="copy-btn" data-copy="' + bedrockEndpoint + '">Copy</button>',
          "</div>"
        );
      }

      return [
        '<article class="server-card server-banner">',
        '  <div class="server-icon">' + iconHtml + "</div>",
        '  <div class="server-banner-main">',
        '    <div class="server-title-row">',
        '      <div class="server-name-group">',
        '        <strong>' + name + "</strong>",
        '        <span class="spec-tag">' + ver + "</span>",
        "      </div>",
        '      <span class="srv-ping-meta">' + escHtml(formatAgo(srv.last_seen)) + "</span>",
        "    </div>",
        desc,
        '    <div class="server-endpoints">' + endpointsHtml.join("") + "</div>",
        "  </div>",
        '  <div class="server-banner-status">',
        '    <span class="srv-signal" aria-hidden="true"><i></i><i></i><i></i><i></i></span>',
        '    <span class="srv-players-count"><b>' + online + "</b> / " + maxP + "</span>",
        '    <span class="srv-players-label">Online</span>',
        "  </div>",
        "</article>"
      ].join("\n");
    }).join("\n");

    grid.querySelectorAll(".copy-btn[data-copy]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var text = btn.getAttribute("data-copy") || "";
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).catch(function () {});
        }
        var old = btn.textContent;
        btn.textContent = "Copied!";
        setTimeout(function () { btn.textContent = old; }, 1200);
      });
    });
  }

  async function fetchServers() {
    if (!cfg.supabaseUrl || !cfg.supabaseAnonKey) return;
    var headers = buildHeaders();
    try {
      var statsPromise = fetch(cfg.supabaseUrl + "/rest/v1/rpc/get_axiom_live_stats", {
        method: "POST",
        headers: headers,
        body: "{}"
      }).then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; });

      var cutoff = new Date(Date.now() - 5 * 60 * 1000).toISOString();
      var listUrl = cfg.supabaseUrl +
        "/rest/v1/axiom_public_servers?select=server_id,name,address,bedrock_port,java_port,axiom_version,online_players,max_players,bedrock_players,java_players,description,icon,last_seen&last_seen=gte." +
        encodeURIComponent(cutoff) +
        "&order=online_players.desc,last_seen.desc&limit=100";

      var listResp = await fetch(listUrl, { method: "GET", headers: headers, cache: "no-store" });
      liveSummary = await statsPromise;

      if (listResp.ok) {
        var rows = await listResp.json();
        serversCache = Array.isArray(rows) ? rows : [];
        renderGrid("");
      } else {
        serversCache = [];
        renderGrid(listResp.status === 404
          ? "Public server directory table is waiting for Supabase migration (docs/data/supabase_servers.sql)."
          : "");
      }
    } catch (e) {
      renderGrid("");
    }
  }

  function connectRealtime() {
    if (!cfg.supabaseUrl || !cfg.supabaseAnonKey || typeof WebSocket === "undefined" || ws) return;
    try {
      var wsUrl = cfg.supabaseUrl.replace(/^https:/, "wss:").replace(/^http:/, "ws:") +
        "/realtime/v1/websocket?apikey=" + encodeURIComponent(cfg.supabaseAnonKey) + "&vsn=1.0.0";
      ws = new WebSocket(wsUrl);
      var ref = 1;
      ws.onopen = function () {
        ws.send(JSON.stringify({
          topic: "realtime:public:axiom_public_servers",
          event: "phx_join",
          payload: {
            config: {
              broadcast: { self: false },
              presence: { key: "" },
              postgres_changes: [{ event: "*", schema: "public", table: "axiom_public_servers" }]
            }
          },
          ref: String(ref++)
        }));
        wsHb = setInterval(function () {
          if (ws && ws.readyState === 1) {
            ws.send(JSON.stringify({ topic: "phoenix", event: "heartbeat", payload: {}, ref: String(ref++) }));
          }
        }, 25000);
      };
      ws.onmessage = function (ev) {
        try {
          var msg = JSON.parse(ev.data);
          if (msg && msg.event === "postgres_changes") {
            fetchServers();
          }
        } catch (e) {}
      };
      ws.onclose = function () {
        if (wsHb) { clearInterval(wsHb); wsHb = null; }
        ws = null;
      };
    } catch (e) {}
  }

  function bindUi() {
    var search = document.getElementById("servers-search");
    if (search) {
      search.addEventListener("input", function () {
        filterQuery = search.value || "";
        currentPage = 0;
        renderGrid("");
      });
    }
    var prevBtn = document.getElementById("srv-prev");
    if (prevBtn) {
      prevBtn.addEventListener("click", function () {
        if (currentPage > 0) {
          currentPage--;
          renderGrid("");
        }
      });
    }
    var nextBtn = document.getElementById("srv-next");
    if (nextBtn) {
      nextBtn.addEventListener("click", function () {
        currentPage++;
        renderGrid("");
      });
    }
  }

  function initTelemetryAndLoad() {
    fetch("data/telemetry.json?v=1.2.6", { cache: "no-store" })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) {
        if (data && data.supabaseUrl && data.supabaseAnonKey) {
          cfg.supabaseUrl = String(data.supabaseUrl).replace(/\/+$/, "");
          cfg.supabaseAnonKey = String(data.supabaseAnonKey).trim();
          if (typeof data.pollIntervalMs === "number" && data.pollIntervalMs >= 5000) {
            cfg.pollIntervalMs = data.pollIntervalMs;
          }
          fetchServers();
          connectRealtime();
          if (!pollTimer) {
            pollTimer = setInterval(fetchServers, cfg.pollIntervalMs);
          }
        }
      })
      .catch(function () {});
  }

  function mountCrossplayShowcase() {
    var overview = document.getElementById("overview");
    if (!overview || overview.querySelector(".hero-showcase")) return;
    var hero = overview.querySelector(".hero");
    if (!hero) return;

    var copy = document.createElement("div");
    copy.className = "hero-copy";
    while (hero.firstChild) {
      copy.appendChild(hero.firstChild);
    }

    var figure = document.createElement("figure");
    figure.className = "hero-visual hero-showcase";
    figure.innerHTML = [
      '<div class="hero-visual-frame">',
      '  <img src="assets/multiversion.png" alt="Axiom cross-play POV: MCPE 0.15.10 and Bedrock 26.66 players together in the same world" loading="eager">',
      '</div>',
      '<figcaption class="hero-visual-cap">',
      '  <span class="spec-tag">Cross-Play POV</span>',
      '  <span>MCPE 0.15.10 &amp; Bedrock 26.66 sharing one world in real time</span>',
      '</figcaption>'
    ].join("\n");

    hero.classList.add("hero-split");
    hero.appendChild(copy);
    hero.appendChild(figure);
  }

  function mountServersSection() {
    mountCrossplayShowcase();
    var root = document.getElementById("_ax");
    if (!root || document.getElementById("servers")) {
      return;
    }

    var topNav = root.querySelector(".nav-links");
    if (topNav && !topNav.querySelector('a[href="#servers"]')) {
      var link = document.createElement("a");
      link.setAttribute("href", "#servers");
      link.textContent = "Servers";
      var dlTop = topNav.querySelector('a[href="#downloads"]');
      if (dlTop) {
        topNav.insertBefore(link, dlTop);
      } else {
        topNav.appendChild(link);
      }
    }

    var sidebar = root.querySelector("#sidebar");
    if (sidebar && !sidebar.querySelector('a[href="#servers"]')) {
      var groups = sidebar.querySelectorAll(".side-group");
      var refGroup = groups.length > 2 ? groups[2] : groups[groups.length - 1];
      if (refGroup) {
        var sideLink = document.createElement("a");
        sideLink.setAttribute("href", "#servers");
        sideLink.className = "nav-link";
        sideLink.textContent = "Active Servers";
        var dlSide = refGroup.querySelector('a[href="#downloads"]');
        if (dlSide) {
          refGroup.insertBefore(sideLink, dlSide);
        } else {
          refGroup.appendChild(sideLink);
        }
      }
    }

    var downloads = root.querySelector("#downloads");
    var sec = createServersSection();
    if (downloads && downloads.parentNode) {
      downloads.parentNode.insertBefore(sec, downloads);
    } else {
      var content = root.querySelector(".content");
      if (content) content.appendChild(sec);
    }

    if (!mounted) {
      mounted = true;
      bindUi();
      initTelemetryAndLoad();
    }
  }

  var prevMount = window.__axiomMountPluginDocs;
  window.__axiomMountPluginDocs = function () {
    if (typeof prevMount === "function") {
      prevMount();
    }
    mountServersSection();
  };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", mountServersSection);
  } else {
    mountServersSection();
  }
  setTimeout(mountServersSection, 150);
  setTimeout(mountServersSection, 600);
}());
