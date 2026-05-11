/* ============================================================
   /assets/js/utils.js — Shared JavaScript Utilities
   ============================================================ */

"use strict";

/* ── Toast Notification System ───────────────────────────── */
function showToast(message, type = "default", duration = 3500) {
  let container = document.getElementById("toast-container");
  if (!container) {
    container = document.createElement("div");
    container.id = "toast-container";
    container.className = "toast-container";
    document.body.appendChild(container);
  }
  const icons = { success: "✅", error: "❌", default: "🔔" };
  const toast = document.createElement("div");
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `<span>${icons[type] ?? "🔔"}</span> ${message}`;
  container.prepend(toast);
  setTimeout(() => {
    toast.classList.add("hiding");
    toast.addEventListener("animationend", () => toast.remove());
  }, duration);
}
