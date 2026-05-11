/* ============================================================
   /assets/js/main.js — Student Menu JavaScript
   Handles: real-time availability polling, cart drawer,
   add-to-cart, update cart, place order, toast notifications.
   ============================================================ */

"use strict";

/* ── Globals ─────────────────────────────────────────────── */
const POLL_INTERVAL_MS = 5000;
let pollTimer = null;

/* ============================================================
   CART DRAWER
   ============================================================ */
function openCart() {
  document.getElementById("cart-overlay").classList.add("open");
  document.getElementById("cart-drawer").classList.add("open");
  loadCart();
}
function closeCart() {
  document.getElementById("cart-overlay").classList.remove("open");
  document.getElementById("cart-drawer").classList.remove("open");
}

function updateCartBadge(count) {
  const badge = document.getElementById("cart-badge");
  if (!badge) return;
  badge.textContent = count;
  badge.classList.toggle("hidden", count === 0);
}

async function loadCart() {
  try {
    const res = await fetch("api/get_cart.php");
    const data = await res.json();
    if (!data.ok) return;

    updateCartBadge(data.cart_count);
    renderCartItems(data.cart, data.total);
  } catch (e) {
    console.warn("Cart fetch error", e);
  }
}

function renderCartItems(items, total) {
  const el = document.getElementById("cart-items");
  const footerTotal = document.getElementById("cart-total-value");

  if (footerTotal) footerTotal.textContent = "₱" + total;

  if (!items || items.length === 0) {
    el.innerHTML = `
            <div class="cart-empty">
                <div class="cart-empty-icon">🛒</div>
                <p>Your cart is empty</p>
            </div>`;
    return;
  }

  el.innerHTML = items
    .map(
      (item) => `
        <div class="cart-item" data-id="${item.food_id}">
            <div style="flex:1">
                <div class="cart-item-name">${escHtml(item.name)}</div>
                <div class="cart-item-price">₱${(item.unit_price * item.quantity).toFixed(2)}</div>
            </div>
            <div class="qty-ctrl">
                <button class="qty-btn" onclick="updateCart(${item.food_id},'decrement')">−</button>
                <span class="qty-val">${item.quantity}</span>
                <button class="qty-btn" onclick="updateCart(${item.food_id},'increment')">+</button>
            </div>
            <button class="cart-remove" onclick="updateCart(${item.food_id},'remove')">✕</button>
        </div>
    `,
    )
    .join("");
}

async function updateCart(foodId, action) {
  const fd = new FormData();
  fd.append("food_id", foodId);
  fd.append("action", action);

  try {
    const res = await fetch("api/update_cart.php", {
      method: "POST",
      body: fd,
    });
    const data = await res.json();
    if (!data.ok) {
      showToast(data.message, "error");
      return;
    }

    updateCartBadge(data.cart_count);
    renderCartItems(data.cart, data.total);
  } catch (e) {
    showToast("Network error", "error");
  }
}

/* ============================================================
   ADD TO CART
   ============================================================ */
async function addToCart(foodId, btn) {
  if (btn) btn.disabled = true;

  const fd = new FormData();
  fd.append("food_id", foodId);

  try {
    const res = await fetch("api/add_to_cart.php", {
      method: "POST",
      body: fd,
    });
    const data = await res.json();

    if (data.ok) {
      showToast(data.message, "success");
      updateCartBadge(data.cart_count);
    } else {
      showToast(data.message, "error");
    }
  } catch (e) {
    showToast("Network error. Please try again.", "error");
  } finally {
    if (btn)
      setTimeout(() => {
        btn.disabled = false;
      }, 800);
  }
}

/* ============================================================
   PLACE ORDER
   ============================================================ */
async function placeOrder() {
  const btn = document.getElementById("btn-place-order");
  if (btn) btn.disabled = true;

  try {
    const res = await fetch("api/place_order.php", { method: "POST" });
    const data = await res.json();

    if (data.ok) {
      showToast(data.message, "success", 5000);
      updateCartBadge(0);
      renderCartItems([], "0.00");
      closeCart();
    } else {
      showToast(data.message, "error");
    }
  } catch (e) {
    showToast("Order failed. Please try again.", "error");
  } finally {
    if (btn) btn.disabled = false;
  }
}

/* ============================================================
   REAL-TIME AVAILABILITY POLLING
   ============================================================ */
async function pollAvailability() {
  try {
    const res = await fetch("api/get_availability.php");
    const data = await res.json();
    if (!data.ok) return;

    data.items.forEach((item) => {
      const card = document.querySelector(`[data-food-id="${item.id}"]`);
      if (!card) return;

      const wasAvailable = !card.classList.contains("unavailable");
      const isNowAvailable = item.is_available == 1;

      if (wasAvailable !== isNowAvailable) {
        card.classList.toggle("unavailable", !isNowAvailable);

        const badge = card.querySelector(".avail-badge");
        if (badge) {
          badge.className =
            "avail-badge " + (isNowAvailable ? "available" : "unavailable");
          badge.textContent = isNowAvailable ? "Available" : "Sold Out";
        }

        const btn = card.querySelector(".btn-add-cart");
        if (btn) {
          btn.disabled = !isNowAvailable;
          btn.textContent = isNowAvailable ? "Add to Cart" : "Unavailable";
        }
      }
    });
  } catch (e) {
    // Silent fail — next poll will retry
  }
}

/* ============================================================
   CATEGORY FILTER
   ============================================================ */
function filterCategory(pill, cat) {
  document
    .querySelectorAll(".cat-pill")
    .forEach((p) => p.classList.remove("active"));
  pill.classList.add("active");

  const cards = document.querySelectorAll(".food-card");
  cards.forEach((card) => {
    const match = cat === "all" || card.dataset.category === cat;
    card.style.display = match ? "" : "none";
  });

  // Hide empty section headings
  document.querySelectorAll(".section-group").forEach((group) => {
    const visible = [...group.querySelectorAll(".food-card")].some(
      (c) => c.style.display !== "none",
    );
    group.style.display = visible ? "" : "none";
  });
}

/* ============================================================
   UTILS
   ============================================================ */
function escHtml(str) {
  const d = document.createElement("div");
  d.textContent = str;
  return d.innerHTML;
}

/* ============================================================
   INIT
   ============================================================ */
document.addEventListener("DOMContentLoaded", () => {
  // Start polling
  pollAvailability();
  pollTimer = setInterval(pollAvailability, POLL_INTERVAL_MS);

  // Initial cart badge
  loadCart();

  // Cart FAB
  const fab = document.getElementById("cart-fab");
  if (fab) fab.addEventListener("click", openCart);

  // Cart overlay close
  const overlay = document.getElementById("cart-overlay");
  if (overlay) overlay.addEventListener("click", closeCart);

  // Place order button
  const orderBtn = document.getElementById("btn-place-order");
  if (orderBtn) orderBtn.addEventListener("click", placeOrder);
});
