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
        size: 31617827,
        browser_download_url: `https://github.com/${REPO_OWNER}/${REPO_NAME}/releases/latest/download/Axiom.phar`
      },
      {
        name: "PocketMine-MP.phar",
        size: 31617827,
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
    const title = document.getElementById("rel-title");
    const dateEl = document.getElementById("rel-date");
    const assetsEl = document.getElementById("rel-assets");
    const shaEl = document.getElementById("rel-sha256");
    const copyBtn = document.getElementById("copy-sha-btn");

    const tag = rel.tag_name || "AV1.1.8-1";
    if (badge) badge.textContent = tag;
    if (title) title.textContent = tag;
    if (dateEl) {
      const d = rel.published_at ? new Date(rel.published_at).toLocaleDateString("en-US", {
        year: "numeric", month: "short", day: "numeric"
      }) : "Latest";
      dateEl.textContent = `Published: ${d}`;
    }

    if (assetsEl && Array.isArray(rel.assets) && rel.assets.length > 0) {
      assetsEl.innerHTML = rel.assets.map((a, i) => {
        const cls = i === 0 ? "btn btn-primary" : "btn btn-secondary";
        const sz = formatSize(a.size);
        return `<a class="${cls}" href="${escapeHtml(a.browser_download_url)}" target="_blank" rel="noopener">${escapeHtml(a.name)}${sz ? ` (${sz})` : ""}</a>`;
      }).join("");
    }

    const sha = rel.sha256 || extractSha(rel.body || "");
    if (shaEl) shaEl.textContent = sha || "Check release notes on GitHub";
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
        .filter(l => l.startsWith("- "))
        .slice(0, 12);
      const listHtml = rawLines.length
        ? `<ul>${rawLines.map(l => `<li>${escapeHtml(l.slice(2).replace(/`/g, ""))}</li>`).join("")}</ul>`
        : `<p class="muted">See full notes on <a href="${escapeHtml(rel.html_url)}" target="_blank" rel="noopener">GitHub Releases</a>.</p>`;
      return `<details class="changelog-item"${idx === 0 ? " open" : ""}>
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
      const bullets = lines.filter(l => l.trim().startsWith("- ") && !l.includes("SHA-256:"));
      const items = bullets.slice(0, 12).map(b => `<li>${escapeHtml(b.trim().slice(2).replace(/`/g, ""))}</li>`).join("");
      return `<details class="changelog-item"${idx === 0 ? " open" : ""}>
        <summary>${heading}</summary>
        ${items ? `<ul>${items}</ul>` : ""}
      </details>`;
    }).join("");
  }

  function renderCredits(data) {
    const grid = document.getElementById("credits-grid");
    if (!grid || !data) return;

    const proj = data.project || { name: "Axiom", website: "axiommc.bond", discord: "danzupmp" };
    const cards = [
      `<div class="mini-card">
        <div class="eyebrow">Core Project</div>
        <h3>${escapeHtml(proj.name || "Axiom")}</h3>
        <p>Website: <a href="https://${escapeHtml(proj.website || "axiommc.bond")}" target="_blank" rel="noopener">${escapeHtml(proj.website || "axiommc.bond")}</a><br>Discord: <code>${escapeHtml(proj.discord || "danzupmp")}</code></p>
      </div>`
    ];

    const testers = Array.isArray(data.testers) ? data.testers : [];
    testers.forEach((t) => {
      if (t && t.name) {
        const sub = t.url
          ? `<a href="${escapeHtml(t.url)}" target="_blank" rel="noopener">${escapeHtml(t.platform || "")}: ${escapeHtml(t.handle || t.name)}</a>`
          : `${escapeHtml(t.platform || "")} ${escapeHtml(t.handle || "")}`;
        cards.push(`<div class="mini-card">
          <div class="eyebrow">Tester Slot #${escapeHtml(t.slot)}</div>
          <h3>${escapeHtml(t.name)}</h3>
          <p>${sub}</p>
        </div>`);
      } else if (t) {
        cards.push(`<div class="mini-card">
          <div class="eyebrow">Tester Slot #${escapeHtml(t.slot)}</div>
          <h3>Open Slot</h3>
          <p class="muted">Reserved for community cross-play testers.</p>
        </div>`);
      }
    });

    grid.innerHTML = cards.join("");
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

    setStatus(releaseLoaded ? "Synced with GitHub" : (creditsLoaded ? "Loaded repo snapshot" : "Offline snapshot"));
  }

  function setupUi() {
    const themeBtn = document.getElementById("theme-toggle");
    const savedTheme = localStorage.getItem("axiom-docs-theme") || "dark";
    document.documentElement.setAttribute("data-theme", savedTheme);

    if (themeBtn) {
      themeBtn.addEventListener("click", () => {
        const cur = document.documentElement.getAttribute("data-theme") === "light" ? "dark" : "light";
        document.documentElement.setAttribute("data-theme", cur);
        localStorage.setItem("axiom-docs-theme", cur);
      });
    }

    const menuBtn = document.getElementById("menu-toggle");
    const sidebar = document.getElementById("sidebar");
    if (menuBtn && sidebar) {
      menuBtn.addEventListener("click", () => sidebar.classList.toggle("open"));
      sidebar.querySelectorAll(".nav-link").forEach((a) => {
        a.addEventListener("click", () => sidebar.classList.remove("open"));
      });
    }

    const searchInput = document.getElementById("doc-search");
    const sections = Array.from(document.querySelectorAll(".doc-section"));
    if (searchInput) {
      searchInput.addEventListener("input", () => {
        const q = searchInput.value.trim().toLowerCase();
        sections.forEach((sec) => {
          const hit = !q || sec.textContent.toLowerCase().includes(q);
          sec.classList.toggle("hidden-by-filter", !hit);
        });
      });
    }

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

    const navLinks = Array.from(document.querySelectorAll(".nav-link"));
    const obs = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          const id = "#" + entry.target.id;
          navLinks.forEach((link) => {
            link.classList.toggle("active", link.getAttribute("href") === id);
          });
        }
      });
    }, { rootMargin: "-25% 0px -65% 0px" });
    sections.forEach((s) => obs.observe(s));
  }

  setupUi();
  syncData();
})();
