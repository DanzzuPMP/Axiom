(function () {
  const REPO_OWNER = "DanzzuPMP";
  const REPO_NAME = "Axiom";
  const RELEASES_API = `https://api.github.com/repos/${REPO_OWNER}/${REPO_NAME}/releases?per_page=8`;
  const CHANGELOG_RAW = `https://raw.githubusercontent.com/${REPO_OWNER}/${REPO_NAME}/main/CHANGELOG.md`;
  const LOCAL_CREDITS = "data/credits.json";
  const RAW_CREDITS = `https://raw.githubusercontent.com/${REPO_OWNER}/${REPO_NAME}/main/docs/data/credits.json`;

  const FALLBACK_RELEASE = {
    tag_name: "AV1.1.8-1",
    published_at: "2026-11-29T00:00:00Z",
    html_url: `https://github.com/${REPO_OWNER}/${REPO_NAME}/releases/tag/AV1.1.8-1`,
    assets: [
      {
        name: "Axiom.phar",
        size: 31619361,
        browser_download_url: `https://github.com/${REPO_OWNER}/${REPO_NAME}/releases/latest/download/Axiom.phar`
      },
      {
        name: "PocketMine-MP.phar",
        size: 31619361,
        browser_download_url: `https://github.com/${REPO_OWNER}/${REPO_NAME}/releases/latest/download/PocketMine-MP.phar`
      }
    ],
    sha256: "881bac447d9ca4e2b768120c4a9a6515f83fe55d2a88b39f20886c9f2a90af3d"
  };

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function formatSize(bytes) {
    if (!bytes || isNaN(bytes)) return "";
    return (bytes / (1024 * 1024)).toFixed(2) + " MB";
  }

  function extractSha(text) {
    if (!text) return "";
    const m = text.match(/SHA-256:\s*`?([a-fA-F0-9]{64})`?/);
    return m ? m[1] : "";
  }

  function setStatus(msg) {
    const el = document.getElementById("repo-sync-status");
    if (el) el.textContent = msg;
  }

  function renderRelease(rel) {
    const badge = document.getElementById("nav-version-badge");
    const heroTag = document.getElementById("hero-tag");
    const title = document.getElementById("rel-title");
    const dateEl = document.getElementById("rel-date");
    const assetsEl = document.getElementById("rel-assets");
    const shaEl = document.getElementById("rel-sha256");
    const copyBtn = document.getElementById("copy-sha-btn");

    const tag = rel.tag_name || "AV1.1.8-1";
    if (badge) badge.textContent = tag;
    if (heroTag) heroTag.textContent = tag;
    if (title) title.textContent = tag;
    if (dateEl) {
      const d = rel.published_at ? new Date(rel.published_at).toLocaleDateString("en-US", {
        year: "numeric", month: "short", day: "numeric"
      }) : "Latest";
      dateEl.textContent = `Published: ${d}`;
    }

    if (assetsEl && Array.isArray(rel.assets) && rel.assets.length > 0) {
      assetsEl.innerHTML = rel.assets.map((a, i) => {
        const cls = i === 0 ? "swiss-btn swiss-btn-primary" : "swiss-btn swiss-btn-outline";
        const sz = formatSize(a.size);
        return `<a class="${cls}" href="${escapeHtml(a.browser_download_url)}" target="_blank" rel="noopener">${escapeHtml(a.name)}${sz ? ` (${sz})` : ""}</a>`;
      }).join("");
    }

    const sha = rel.sha256 || extractSha(rel.body || "");
    if (shaEl) shaEl.textContent = sha || "See release notes";
    if (copyBtn) copyBtn.setAttribute("data-copy", sha);
  }

  function renderChangelogFromReleases(releases) {
    const host = document.getElementById("changelog-list");
    if (!host || !Array.isArray(releases) || releases.length === 0) return;

    host.innerHTML = releases.map((rel, idx) => {
      const tag = escapeHtml(rel.tag_name || rel.name || "Release");
      const dateStr = rel.published_at ? rel.published_at.slice(0, 10) : "";
      const rawLines = (rel.body || "").split("\n")
        .map(l => l.trim())
        .filter(l => l.startsWith("- ") && !l.includes("SHA-256:") && !l.includes("Axiom.phar"))
        .slice(0, 12);
      const listHtml = rawLines.length
        ? `<ul>${rawLines.map(l => `<li>${escapeHtml(l.slice(2).replace(/`/g, ""))}</li>`).join("")}</ul>`
        : `<p class="muted-copy">See full notes on <a href="${escapeHtml(rel.html_url)}" target="_blank" rel="noopener">GitHub Releases</a>.</p>`;
      return `<details class="swiss-details"${idx === 0 ? " open" : ""}>
        <summary>${tag}${dateStr ? ` (${escapeHtml(dateStr)})` : ""}</summary>
        ${listHtml}
      </details>`;
    }).join("");
  }

  function renderChangelogMarkdown(md) {
    const host = document.getElementById("changelog-list");
    if (!host || !md) return;
    const sections = md.split(/\n(?=## AV)/g).filter(s => s.startsWith("## AV")).slice(0, 6);
    if (sections.length === 0) return;

    host.innerHTML = sections.map((sec, idx) => {
      const lines = sec.split("\n");
      const heading = escapeHtml(lines[0].replace(/^##\s*/, "").trim());
      const bullets = lines.filter(l => l.trim().startsWith("- ") && !l.includes("SHA-256:") && !l.includes("Axiom.phar"));
      const items = bullets.slice(0, 12).map(b => `<li>${escapeHtml(b.trim().slice(2).replace(/`/g, ""))}</li>`).join("");
      return `<details class="swiss-details"${idx === 0 ? " open" : ""}>
        <summary>${heading}</summary>
        ${items ? `<ul>${items}</ul>` : ""}
      </details>`;
    }).join("");
  }

  function renderCredits(data) {
    const grid = document.getElementById("credits-grid");
    if (!grid || !data) return;

    const proj = data.project || { name: "Axiom", website: "axiommc.bond", discord: "danzupmp" };
    const card = (name, sub) => `<div class="credit-card">
        <div class="avatar">${escapeHtml(String(name).charAt(0).toUpperCase())}</div>
        <div><strong>${escapeHtml(name)}</strong><span>${sub}</span></div>
      </div>`;
    const web = escapeHtml(proj.website || "axiommc.bond");
    const rows = [card(proj.name || "Axiom", `<a href="https://${web}" target="_blank" rel="noopener">${web}</a> &middot; Discord: <code>${escapeHtml(proj.discord || "danzupmp")}</code>`)];

    (Array.isArray(data.testers) ? data.testers : []).forEach((t) => {
      if (!t || !t.name) return;
      const label = `${escapeHtml(t.platform || "")}: ${escapeHtml(t.handle || t.name)}`;
      rows.push(card(t.name, t.url ? `Tester &middot; <a href="${escapeHtml(t.url)}" target="_blank" rel="noopener">${label}</a>` : `Tester &middot; ${label}`));
    });
    grid.innerHTML = rows.join("");
  }

  async function syncData() {
    let creditsLoaded = false;
    for (const url of [LOCAL_CREDITS, RAW_CREDITS]) {
      try {
        const res = await fetch(url, { cache: "no-store" });
        if (res.ok) {
          renderCredits(await res.json());
          creditsLoaded = true;
          break;
        }
      } catch (_) {}
    }

    let releaseLoaded = false;
    try {
      const r = await fetch(RELEASES_API, { headers: { Accept: "application/vnd.github+json" } });
      if (r.ok) {
        const list = await r.json();
        if (Array.isArray(list) && list.length > 0) {
          renderRelease(list[0]);
          renderChangelogFromReleases(list);
          releaseLoaded = true;
        }
      }
    } catch (_) {}

    if (!releaseLoaded) {
      renderRelease(FALLBACK_RELEASE);
      try {
        const mdRes = await fetch(CHANGELOG_RAW, { cache: "no-store" });
        if (mdRes.ok) {
          renderChangelogMarkdown(await mdRes.text());
        }
      } catch (_) {}
    }

    setStatus(releaseLoaded ? "Live GitHub API" : (creditsLoaded ? "Repo snapshot" : "Local fallback"));
  }

  function setupUi() {
    const $ = (q) => document.querySelector(q);
    const root = document.documentElement;
    const sidebar = $("#sidebar");
    const pages = Array.from(document.querySelectorAll(".doc-page"));
    const navLinks = Array.from(document.querySelectorAll(".nav-link"));
    const toc = $("#toc");
    const pager = $("#pager");
    const slug = (t) => t.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
    const pageTitle = (p) => p.querySelector("h2") ? p.querySelector("h2").textContent : "Overview";
    const NAME = "Axiom Docs";
    let spy = null;

    pages.forEach((p) => p.querySelectorAll(".section-body > h3").forEach((h) => { if (!h.id) h.id = `${p.id}-${slug(h.textContent)}`; }));

    // Theme
    $("#theme-toggle").addEventListener("click", () => {
      const t = root.dataset.theme === "dark" ? "light" : "dark";
      root.dataset.theme = t;
      try { localStorage.setItem("axiom-theme", t); } catch (_) {}
    });

    // Mobile drawer
    const setMenu = (open) => { sidebar.classList.toggle("open", open); document.body.classList.toggle("menu-open", open); };
    $("#menu-toggle").addEventListener("click", () => setMenu(!sidebar.classList.contains("open")));
    document.body.addEventListener("click", (e) => {
      if (document.body.classList.contains("menu-open") && !sidebar.contains(e.target) && !e.target.closest("#menu-toggle")) setMenu(false);
    });

    // "On this page" + scroll spy
    function buildToc(page) {
      const heads = Array.from(page.querySelectorAll(".section-body > h3"));
      if (spy) window.removeEventListener("scroll", spy);
      toc.hidden = heads.length < 2;
      if (toc.hidden) { toc.innerHTML = ""; return; }
      toc.innerHTML = `<div class="toc-title">On this page</div>` + heads.map((h) => `<a href="#${h.id}">${escapeHtml(h.textContent)}</a>`).join("");
      const links = Array.from(toc.querySelectorAll("a"));
      spy = () => {
        let cur = heads[0];
        heads.forEach((h) => { if (h.getBoundingClientRect().top < 120) cur = h; });
        links.forEach((a) => a.classList.toggle("active", a.getAttribute("href") === "#" + cur.id));
      };
      window.addEventListener("scroll", spy, { passive: true });
      spy();
    }

    // Prev / next
    function buildPager(page) {
      const i = pages.indexOf(page);
      const item = (p, cls, label) => p ? `<a class="${cls}" href="#${p.id}"><small>${label}</small>${escapeHtml(pageTitle(p))}</a>` : "";
      pager.innerHTML = item(pages[i - 1], "prev", "← Previous") + item(pages[i + 1], "next", "Next →");
    }

    // Page router (hash based, one "page" visible at a time)
    function show() {
      const id = decodeURIComponent(location.hash.slice(1)) || "overview";
      const target = document.getElementById(id);
      const page = (target && target.closest(".doc-page")) || pages[0];
      pages.forEach((p) => p.classList.toggle("active", p === page));
      navLinks.forEach((a) => a.classList.toggle("active", a.getAttribute("href") === "#" + page.id));
      document.title = page.id === "overview" ? `${NAME} — Cross-Edition Server Documentation` : `${pageTitle(page)} · ${NAME}`;
      buildToc(page);
      buildPager(page);
      setMenu(false);
      if (target && target !== page) target.scrollIntoView(); else window.scrollTo(0, 0);
    }
    window.addEventListener("hashchange", show);
    show();

    // Search (Ctrl/Cmd+K or "/")
    const modal = $("#search-modal");
    const input = $("#doc-search");
    const results = $("#search-results");
    let index = [];
    let sel = 0;

    function buildIndex() {
      index = [];
      pages.forEach((p) => {
        index.push({ id: p.id, title: pageTitle(p), group: "Page", raw: p.textContent.replace(/\s+/g, " "), text: p.textContent.toLowerCase().replace(/\s+/g, " ") });
        p.querySelectorAll(".section-body > h3").forEach((h) => index.push({ id: h.id, title: h.textContent, group: pageTitle(p), text: h.textContent.toLowerCase() }));
      });
    }
    function renderResults() {
      const q = input.value.trim().toLowerCase();
      if (!q) { results.innerHTML = ""; return; }
      const hits = index.map((e) => {
        const t = e.title.toLowerCase().includes(q);
        const pos = e.text.indexOf(q);
        return pos < 0 && !t ? null : { e, score: t ? 0 : 1, pos };
      }).filter(Boolean).sort((a, b) => a.score - b.score).slice(0, 8);
      sel = 0;
      results.innerHTML = hits.length ? hits.map((h, i) => {
        const snip = h.pos >= 0 && h.e.group === "Page" ? "…" + h.e.raw.slice(Math.max(0, h.pos - 30), h.pos + 70) + "…" : h.e.group;
        return `<li><a href="#${h.e.id}" class="${i === 0 ? "sel" : ""}">${escapeHtml(h.e.title)}<small>${escapeHtml(snip)}</small></a></li>`;
      }).join("") : `<li class="no-results">No results for “${escapeHtml(q)}”</li>`;
    }
    function openSearch() { buildIndex(); modal.hidden = false; input.value = ""; results.innerHTML = ""; input.focus(); }
    function closeSearch() { modal.hidden = true; }
    $("#search-open").addEventListener("click", openSearch);
    modal.addEventListener("click", (e) => { if (e.target === modal || e.target.closest("a")) closeSearch(); });
    input.addEventListener("input", renderResults);
    input.addEventListener("keydown", (e) => {
      const items = Array.from(results.querySelectorAll("a"));
      if (e.key === "ArrowDown" || e.key === "ArrowUp") {
        e.preventDefault();
        if (!items.length) return;
        sel = (sel + (e.key === "ArrowDown" ? 1 : items.length - 1)) % items.length;
        items.forEach((a, i) => a.classList.toggle("sel", i === sel));
      } else if (e.key === "Enter" && items[sel]) { items[sel].click(); }
    });
    document.addEventListener("keydown", (e) => {
      const typing = /input|textarea/i.test(document.activeElement.tagName);
      if ((e.key === "k" && (e.ctrlKey || e.metaKey)) || (e.key === "/" && !typing)) { e.preventDefault(); openSearch(); }
      else if (e.key === "Escape") { closeSearch(); setMenu(false); }
    });

    // Copy buttons
    document.addEventListener("click", async (ev) => {
      const btn = ev.target.closest(".copy-btn");
      if (!btn) return;
      const val = btn.getAttribute("data-copy") || "";
      if (!val) return;
      try {
        await navigator.clipboard.writeText(val);
        const old = btn.textContent;
        btn.textContent = "Copied";
        setTimeout(() => { btn.textContent = old; }, 1200);
      } catch (_) {}
    });
  }

  setupUi();
  syncData();
})();
