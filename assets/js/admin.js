/* ============================================================
   /assets/js/admin.js — Admin Dashboard JavaScript
   Handles: food CRUD modals, availability toggles,
   order status updates, order accordion rows.
   ============================================================ */

/* ============================================================
   FOOD MODAL
   ============================================================ */
function openFoodModal(foodData = null) {
  const modal = document.getElementById("food-modal");
  const title = document.getElementById("modal-food-title");
  const form = document.getElementById("food-form");

  form.reset();

  if (foodData) {
    title.textContent = "Edit Food Item";
    form.querySelector('[name="id"]').value = foodData.id;
    form.querySelector('[name="category_id"]').value = foodData.category_id;
    form.querySelector('[name="name"]').value = foodData.name;
    form.querySelector('[name="description"]').value = foodData.description;
    form.querySelector('[name="price"]').value = foodData.price;
    form.querySelector('[name="existing_image"]').value =
      foodData.image_path ?? "";
    if (foodData.is_available == 1) {
      form.querySelector('[name="is_available"]').checked = true;
    }

    const preview = document.getElementById("img-preview");
    if (preview && foodData.image_path) {
      // Prefix with ../ because we are in the admin/ directory
      preview.src = "../" + foodData.image_path;
      preview.style.display = "block";
    } else if (preview) {
      preview.style.display = "none";
    }
  } else {
    title.textContent = "Add New Food Item";
    form.querySelector('[name="id"]').value = "";
    const preview = document.getElementById("img-preview");
    if (preview) preview.style.display = "none";
  }

  modal.classList.add("open");
}

function closeFoodModal() {
  document.getElementById("food-modal").classList.remove("open");
}

async function submitFoodForm(e) {
  e.preventDefault();
  const form = document.getElementById("food-form");
  const fd = new FormData(form);
  // Search the document for the button associated with this form
  const btn =
    document.querySelector('button[form="food-form"]') ||
    form.querySelector('[type="submit"]');

  btn.disabled = true;
  btn.textContent = "Saving…";

  try {
    // Removed leading slash to make it relative to the current URL context
    const res = await fetch("../api/save_food.php", {
      method: "POST",
      body: fd,
    });
    const data = await res.json();

    if (data.ok) {
      showToast(data.message, "success");
      closeFoodModal();
      setTimeout(() => location.reload(), 600);
    } else {
      showToast(data.message, "error");
    }
  } catch {
    showToast("Network error. Try again.", "error");
  } finally {
    btn.disabled = false;
    btn.textContent = "Save Item";
  }
}

/* ============================================================
   DELETE FOOD
   ============================================================ */
async function deleteFood(foodId, name) {
  if (!confirm(`Delete "${name}"? This cannot be undone.`)) return;

  const fd = new FormData();
  fd.append("food_id", foodId);

  try {
    const res = await fetch("../api/delete_food.php", {
      method: "POST",
      body: fd,
    });
    const data = await res.json();

    if (data.ok) {
      showToast(data.message, "success");
      document.querySelector(`tr[data-food-id="${foodId}"]`)?.remove();
    } else {
      showToast(data.message, "error");
    }
  } catch {
    showToast("Network error.", "error");
  }
}

/* ============================================================
   TOGGLE AVAILABILITY
   ============================================================ */
async function toggleAvailability(foodId, checkbox) {
  const fd = new FormData();
  fd.append("food_id", foodId);

  try {
    const res = await fetch("../api/toggle_availability.php", {
      method: "POST",
      body: fd,
    });
    const data = await res.json();

    if (data.ok) {
      const label = checkbox.closest("tr")?.querySelector(".avail-label");
      if (label) {
        label.textContent = data.is_available ? "Available" : "Unavailable";
        label.className =
          "avail-label status-badge " +
          (data.is_available ? "completed" : "pending");
      }
      showToast("Availability updated.", "success");
    } else {
      // Revert
      checkbox.checked = !checkbox.checked;
      showToast(data.message, "error");
    }
  } catch {
    checkbox.checked = !checkbox.checked;
    showToast("Network error.", "error");
  }
}

/* ============================================================
   ORDER STATUS UPDATE
   ============================================================ */
async function updateOrderStatus(orderId, select) {
  const fd = new FormData();
  fd.append("order_id", orderId);
  fd.append("status", select.value);

  try {
    const res = await fetch("../api/update_order_status.php", {
      method: "POST",
      body: fd,
    });
    const data = await res.json();

    if (data.ok) {
      showToast("Order #" + orderId + " updated.", "success");

      // If we are currently filtering by status, hide the row if it no longer matches
      const params = new URLSearchParams(window.location.search);
      const filter = params.get("status");
      if (filter && filter !== select.value) {
        const row = select.closest(".order-row");
        const itemsRow = document.getElementById("order-items-" + orderId);
        if (row) row.style.display = "none";
        if (itemsRow) itemsRow.style.display = "none";
        return;
      }

      const badge = document.querySelector(
        `tr[data-order-id="${orderId}"] .status-badge`,
      );
      if (badge) {
        badge.textContent = select.value;
        badge.className = `status-badge ${select.value}`;
      }
    } else {
      showToast(data.message, "error");
    }
  } catch {
    showToast("Network error.", "error");
  }
}

/* ============================================================
   ORDER ACCORDION
   ============================================================ */
function toggleOrderItems(orderId) {
  const row = document.getElementById("order-items-" + orderId);
  if (row) {
    row.style.display = row.style.display === "none" ? "" : "none";
  }
}

/* ============================================================
   IMAGE PREVIEW
   ============================================================ */
function previewImage(input) {
  const preview = document.getElementById("img-preview");
  if (!preview || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = (e) => {
    preview.src = e.target.result;
    preview.style.display = "block";
  };
  reader.readAsDataURL(input.files[0]);
}

/* ============================================================
   MOBILE SIDEBAR TOGGLE
   ============================================================ */
function toggleSidebar() {
  document.querySelector(".admin-sidebar")?.classList.toggle("open");
}

/* ============================================================
   INIT
   ============================================================ */
document.addEventListener("DOMContentLoaded", () => {
  const foodForm = document.getElementById("food-form");
  if (foodForm) foodForm.addEventListener("submit", submitFoodForm);

  // Close modal on overlay click
  const modal = document.getElementById("food-modal");
  if (modal) {
    modal.addEventListener("click", (e) => {
      if (e.target === modal) closeFoodModal();
    });
  }
});
