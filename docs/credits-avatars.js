(function () {
  "use strict";

  var avatarMap = null;

  function isSafeImgUrl(url) {
    var u = String(url || "").trim();
    return /^(https:\/\/|assets\/|\.\/|\/)/i.test(u);
  }

  function applyCreditAvatars() {
    var grid = document.getElementById("credits-grid");
    if (!grid || !avatarMap) {
      return;
    }

    grid.querySelectorAll(".credit-card").forEach(function (card) {
      var av = card.querySelector(".avatar");
      var strong = card.querySelector("strong");
      if (!av || !strong || av.getAttribute("data-avatar-done") === "1") {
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

      var img = new Image();
      img.alt = strong.textContent.trim();
      img.decoding = "async";
      img.loading = "lazy";
      img.onload = function () {
        av.className = "avatar has-img";
        av.textContent = "";
        av.appendChild(img);
      };
      img.src = String(srcVal).trim();
    });
  }

  function initCreditAvatars() {
    var grid = document.getElementById("credits-grid");
    if (!grid) {
      return false;
    }

    if (typeof MutationObserver === "function") {
      new MutationObserver(applyCreditAvatars).observe(grid, { childList: true });
    }

    fetch("data/credits.json", { cache: "no-cache" })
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
      })
      .catch(function () {});

    return true;
  }

  if (!initCreditAvatars()) {
    document.addEventListener("DOMContentLoaded", initCreditAvatars);
  }
}());
