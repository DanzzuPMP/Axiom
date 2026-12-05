(function () {
  "use strict";

  var CACHE_VER = "1.2.4-1";
  var avatarMap = null;

  function isSafeImgUrl(url) {
    var u = String(url || "").trim();
    return /^(https:\/\/|assets\/|\.\/|\/)/i.test(u);
  }

  function withCacheBust(url) {
    var u = String(url || "").trim();
    if (!u || /^https:\/\//i.test(u)) {
      return u;
    }
    return u + (u.indexOf("?") === -1 ? "?" : "&") + "v=" + encodeURIComponent(CACHE_VER);
  }

  function applyCreditAvatars() {
    var grid = document.getElementById("credits-grid");
    if (!grid || !avatarMap) {
      return;
    }

    grid.querySelectorAll(".credit-card").forEach(function (card) {
      var av = card.querySelector(".avatar");
      var strong = card.querySelector("strong");
      if (!av || !strong) {
        return;
      }

      var existingImg = av.querySelector("img");
      if (av.getAttribute("data-avatar-done") === "1" && existingImg) {
        return;
      }

      var key = strong.textContent.trim().toLowerCase();
      var entry = avatarMap[key];
      var srcVal = entry ? (entry.avatar || entry.brand || "") : "";
      if (!srcVal) {
        return;
      }

      av.setAttribute("data-avatar-done", "1");

      if (srcVal === "brand") {
        av.className = "avatar is-brand";
        av.innerHTML = '<svg viewBox="110 50 300 224" aria-hidden="true"><use href="#axiom-mark"/></svg>';
        return;
      }

      if (!isSafeImgUrl(srcVal)) {
        return;
      }

      var fallbackText = strong.textContent.trim().charAt(0).toUpperCase() || "A";
      var img = document.createElement("img");
      img.alt = strong.textContent.trim();
      img.decoding = "async";
      img.loading = "eager";
      img.onerror = function () {
        av.className = "avatar";
        av.textContent = fallbackText;
        av.removeAttribute("data-avatar-done");
      };
      img.src = withCacheBust(srcVal);

      av.className = "avatar has-img";
      av.textContent = "";
      av.appendChild(img);
    });
  }

  function initCreditAvatars() {
    var grid = document.getElementById("credits-grid");
    if (!grid) {
      return false;
    }

    if (typeof MutationObserver === "function") {
      new MutationObserver(function () {
        applyCreditAvatars();
      }).observe(grid, { childList: true });
    }

    fetch(withCacheBust("data/credits.json"), { cache: "no-store" })
      .then(function (r) {
        return r && r.ok ? r.json() : null;
      })
      .then(function (data) {
        if (!data) {
          return;
        }
        avatarMap = {};
        if (data.project && data.project.name) {
          avatarMap[String(data.project.name).trim().toLowerCase()] = data.project;
        }
        if (Array.isArray(data.testers)) {
          data.testers.forEach(function (t) {
            if (t && t.name) {
              avatarMap[String(t.name).trim().toLowerCase()] = t;
            }
          });
        }
        applyCreditAvatars();
        setTimeout(applyCreditAvatars, 150);
        setTimeout(applyCreditAvatars, 800);
      })
      .catch(function () {});

    return true;
  }

  if (!initCreditAvatars()) {
    document.addEventListener("DOMContentLoaded", initCreditAvatars);
  }
}());
