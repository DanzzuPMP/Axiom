/* Axiom Docs extras: sponsor banner + credit avatars.
 * Data lives in data/sponsors.json and data/credits.json (no code changes needed to edit them). */
(function () {
  "use strict";

  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
  // Web links must be http(s); image paths may also be relative (assets/...)
  function webUrl(u) { u = String(u || "").trim(); return /^https?:\/\//i.test(u) ? u : ""; }
  function imgUrl(u) { u = String(u || "").trim(); return /^(https?:\/\/|assets\/|\.\/|\/)/i.test(u) ? u : ""; }
  function getJson(path) {
    return fetch(path, { cache: "no-cache" }).then(function (r) {
      if (!r.ok) throw new Error(r.status);
      return r.json();
    }).catch(function () { return null; });
  }
  function hue(name) {
    var h = 0;
    for (var i = 0; i < name.length; i++) h = (h * 31 + name.charCodeAt(i)) % 360;
    return h;
  }

  /* ---------- Sponsors ---------- */
  function sponsorCard(s) {
    var link = webUrl(s.url), img = imgUrl(s.image);
    var tag = link ? "a" : "div";
    var attrs = link ? ' href="' + esc(link) + '" target="_blank" rel="sponsored noopener"' : "";
    return "<" + tag + ' class="sponsor-card' + (s.layout === "banner" ? " is-banner" : "") + '"' + attrs + ">" +
      (img ? '<img class="sponsor-img" src="' + esc(img) + '" alt="' + esc(s.name) + ' banner" decoding="async">' : "") +
      '<div class="sponsor-body"><span class="sponsor-tier">' + esc(s.tier || "Sponsor") + "</span>" +
      "<strong>" + esc(s.name) + "</strong>" +
      (s.tagline ? "<p>" + esc(s.tagline) + "</p>" : "") +
      (link ? '<span class="sponsor-cta">Visit website →</span>' : "") +
      "</div></" + tag + ">";
  }

  function mountSponsors(list) {
    var overview = document.getElementById("overview");
    if (!overview || !list.length || overview.querySelector(".sponsors")) return;
    var wrap = document.createElement("div");
    wrap.className = "sponsors";
    wrap.innerHTML = '<div class="sponsors-title">Proudly sponsored by</div>' + list.map(sponsorCard).join("");
    var anchor = overview.querySelector(".live") || overview.querySelector(".cards");
    if (anchor && anchor.parentNode) anchor.parentNode.insertBefore(wrap, anchor);
    else overview.appendChild(wrap);
  }

  function mountSponsorCredits(list) {
    var body = document.querySelector("#credits .section-body");
    if (!body || !list.length || document.getElementById("credits-sponsors")) return;
    var h = document.createElement("h3");
    h.id = "credits-sponsors";
    h.textContent = "Sponsors";
    var grid = document.createElement("div");
    grid.className = "credits-grid";
    grid.innerHTML = list.map(function (s) {
      var img = imgUrl(s.logo || s.image), link = webUrl(s.url);
      var av = img ? '<div class="avatar has-img"><img src="' + esc(img) + '" alt="" loading="lazy"></div>'
                   : '<div class="avatar">' + esc(String(s.name).charAt(0).toUpperCase()) + "</div>";
      return '<div class="credit-card">' + av + "<div><strong>" + esc(s.name) + "</strong><span>" + esc(s.tier || "Sponsor") +
        (link ? ' &middot; <a href="' + esc(link) + '" target="_blank" rel="sponsored noopener">Website</a>' : "") + "</span></div></div>";
    }).join("");
    body.appendChild(h);
    body.appendChild(grid);
    if (location.hash === "#credits") window.dispatchEvent(new HashChangeEvent("hashchange")); // rebuild "On this page"
  }

  /* ---------- Credit avatars ---------- */
  var creditsMap = null;

  function enhanceCredits() {
    var grid = document.getElementById("credits-grid");
    if (!grid || !creditsMap) return;
    grid.querySelectorAll(".credit-card").forEach(function (card) {
      var av = card.querySelector(".avatar"), nm = card.querySelector("strong");
      if (!av || !nm || av.getAttribute("data-x")) return;
      av.setAttribute("data-x", "1");
      var name = nm.textContent.trim();
      var entry = creditsMap[name.toLowerCase()];
      if (entry && entry.avatar === "brand") {
        av.className = "avatar is-brand";
        av.innerHTML = '<svg viewBox="110 50 300 224" aria-hidden="true"><use href="#axiom-mark"/></svg>';
        return;
      }
      av.style.background = "hsl(" + hue(name) + " 55% 42%)";
      var src = entry && imgUrl(entry.avatar);
      if (!src) return;
      var im = new Image();
      im.alt = "";
      im.decoding = "async";
      im.onload = function () { av.textContent = ""; av.style.background = ""; av.appendChild(im); av.classList.add("has-img"); };
      im.src = src; // if it fails to load, the colored initial stays
    });
  }

  function initCredits() {
    var grid = document.getElementById("credits-grid");
    if (!grid) return;
    new MutationObserver(enhanceCredits).observe(grid, { childList: true });
    getJson("data/credits.json").then(function (d) {
      if (!d) return;
      creditsMap = {};
      if (d.project && d.project.name) creditsMap[String(d.project.name).toLowerCase()] = d.project;
      (d.testers || []).forEach(function (t) { if (t && t.name) creditsMap[String(t.name).toLowerCase()] = t; });
      enhanceCredits();
    });
  }

  function init() {
    if (!document.getElementById("_ax") || !document.getElementById("overview")) return false;
    initCredits();
    getJson("data/sponsors.json").then(function (d) {
      var list = d && Array.isArray(d.sponsors) ? d.sponsors.filter(function (s) { return s && s.name; }) : [];
      mountSponsors(list);
      mountSponsorCredits(list);
    });
    return true;
  }

  if (!init()) document.addEventListener("DOMContentLoaded", init);
}());
