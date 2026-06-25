function escapeHtml(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

function alertClass(type) {
  if (type === "danger" || type === "error") return "alert-danger";
  if (type === "warning") return "alert-warning";
  return "alert-info";
}

async function loadAlerts() {
  try {
    const response = await fetch("../backend/alerts.php", {
      method: "GET",
      headers: { "Content-Type": "application/json" }
    });

    const data = await response.json();
    if (!data.success) {
      if (response.status === 401) window.location.href = "login.html";
      throw new Error(data.message || "Unable to load alerts");
    }

    renderAlerts(data.alerts || [], data.unread_count || 0);
  } catch (error) {
    const feed = document.getElementById("alertFeed");
    if (feed) {
      feed.innerHTML = `<div class="alert-item alert-danger"><div><strong>Error loading alerts</strong><p style="margin:0;">${escapeHtml(error.message)}</p></div></div>`;
    }
  }
}

function renderAlerts(alerts, unreadCount) {
  const feed = document.getElementById("alertFeed");
  const subtitle = document.getElementById("alertSubtitle");
  const unreadDot = document.getElementById("unreadNavDot");

  if (subtitle) subtitle.textContent = `${unreadCount} unread notification(s).`;
  if (unreadDot) unreadDot.innerHTML = unreadCount > 0 ? '<span class="unread-dot"></span>' : '';

  if (!feed) return;
  if (!alerts.length) {
    feed.innerHTML = `<div class="alert-item alert-info"><div><strong>No notifications yet</strong><p style="margin:0;">Couple requests and partner updates will appear here.</p></div></div>`;
    return;
  }

  feed.innerHTML = alerts.map(alert => {
    const isRead = Number(alert.is_read) === 1;
    return `
      <div class="alert-item ${alertClass(alert.type)} ${isRead ? 'alert-read' : ''}">
        <div>
          <strong style="display:block; margin-bottom:0.3rem;">${escapeHtml(alert.title)}${isRead ? '' : '<span class="unread-dot"></span>'}</strong>
          <p style="margin:0;">${escapeHtml(alert.message)}</p>
        </div>
        <div class="alert-actions">
          <span class="alert-time">${new Date(alert.created_at).toLocaleString()}</span>
          ${isRead ? '<span class="muted">Read</span>' : `<button type="button" class="btn btn-soft" data-alert-read="${alert.id}">Mark read</button>`}
        </div>
      </div>
    `;
  }).join("");
}

async function markAlertRead(id) {
  const response = await fetch("../backend/alerts.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ id })
  });
  const data = await response.json();
  if (!data.success) throw new Error(data.message || "Unable to update alert");
  await loadAlerts();
}

async function markAllRead() {
  const response = await fetch("../backend/alerts.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ action: "mark_all_read" })
  });
  const data = await response.json();
  if (!data.success) throw new Error(data.message || "Unable to update alerts");
  await loadAlerts();
}

document.addEventListener("DOMContentLoaded", function () {
  document.addEventListener("click", async function (event) {
    const readButton = event.target.closest("[data-alert-read]");
    if (readButton) {
      try {
        await markAlertRead(readButton.getAttribute("data-alert-read"));
      } catch (error) {
        alert(error.message);
      }
    }
  });

  document.getElementById("markAllReadBtn")?.addEventListener("click", async function () {
    try {
      await markAllRead();
    } catch (error) {
      alert(error.message);
    }
  });

  loadAlerts();
});
