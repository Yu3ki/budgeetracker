function formatMoney(value) {
  return "$" + Number(value || 0).toFixed(2);
}

function escapeHtml(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/\"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

function setCoupleMessage(message, isError = false) {
  const el = document.getElementById("coupleMessage");
  if (!el) return;
  el.textContent = message;
  el.style.color = isError ? "#dc2626" : "#15803d";
}

function setSharedExpenseMessage(message, isError = false) {
  const el = document.getElementById("sharedExpenseMessage");
  if (!el) return;
  el.textContent = message;
  el.style.color = isError ? "#dc2626" : "#15803d";
}

function setBudgetMessage(message, isError = false) {
  const el = document.getElementById("budgetMessage");
  if (!el) return;
  el.textContent = message;
  el.style.color = isError ? "#dc2626" : "#15803d";
}

async function parseJsonResponse(response) {
  const text = await response.text();
  let data;
  try {
    data = JSON.parse(text);
  } catch (error) {
    throw new Error("Server returned invalid JSON. Check PHP/XAMPP error output.");
  }
  if (!response.ok || !data.success) {
    throw new Error(data.message || "Request failed");
  }
  return data;
}

async function coupleRequest(action, payload = {}) {
  const response = await fetch("../backend/couple.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ action, ...payload })
  });
  return parseJsonResponse(response);
}

async function loadCoupleData() {
  try {
    const response = await fetch("../backend/couple.php", {
      method: "GET",
      headers: { "Content-Type": "application/json" }
    });

    if (response.status === 401) {
      window.location.href = "login.html";
      return;
    }

    const data = await parseJsonResponse(response);
    renderCouplePage(data);
  } catch (error) {
    setCoupleMessage(error.message, true);
    const status = document.getElementById("coupleStatus");
    if (status) {
      status.innerHTML = `<div class="status-text"><h3>Error loading couple data</h3><p style="margin:0; color:#dc2626;">${escapeHtml(error.message)}</p></div><span style="font-size:2rem;">⚠️</span>`;
    }
  }
}

function renderCouplePage(data) {
  renderStatus(data);
  renderRequests(data.incoming_requests || [], data.outgoing_requests || []);

  const notLinkedArea = document.getElementById("notLinkedArea");
  const linkedArea = document.getElementById("linkedArea");

  if (data.linked && data.partner) {
    if (notLinkedArea) notLinkedArea.style.display = "none";
    if (linkedArea) linkedArea.style.display = "block";
    renderBudget(data);
    renderSharedExpenses(data);
  } else {
    if (notLinkedArea) notLinkedArea.style.display = "grid";
    if (linkedArea) linkedArea.style.display = "none";
  }
}

function renderStatus(data) {
  const status = document.getElementById("coupleStatus");
  if (!status) return;

  status.classList.remove("connected", "pending");

  if (data.linked && data.partner) {
    status.classList.add("connected");
    status.innerHTML = `
      <div class="status-text">
        <h3>Connected with @${escapeHtml(data.partner.username)}</h3>
        <p style="color:#15803d; margin:0;">Shared Budget Workspace is active. Only expenses added inside this workspace are shared.</p>
      </div>
      <span style="font-size:2rem;">💖</span>
    `;
    return;
  }

  const incomingCount = (data.incoming_requests || []).length;
  const outgoingCount = (data.outgoing_requests || []).length;
  if (incomingCount || outgoingCount) {
    status.classList.add("pending");
    status.innerHTML = `
      <div class="status-text">
        <h3>Not connected yet — ${incomingCount} incoming / ${outgoingCount} sent invite(s)</h3>
        <p style="color:#92400e; margin:0;">Accept a request or wait for your partner to respond. Sent invites also create notification records.</p>
      </div>
      <span style="font-size:2rem;">⏳</span>
    `;
    return;
  }

  status.innerHTML = `
    <div class="status-text">
      <h3>Not currently connected</h3>
      <p style="color:#475569; margin:0;">Invite your partner using their real Budgee username or email.</p>
    </div>
    <span style="font-size:2rem;">🔗</span>
  `;
}

function renderRequests(incoming, outgoing) {
  const incomingEl = document.getElementById("incomingRequests");
  const outgoingEl = document.getElementById("outgoingRequests");

  if (incomingEl) {
    if (!incoming.length) {
      incomingEl.innerHTML = `<p class="muted">No incoming invites.</p>`;
    } else {
      incomingEl.innerHTML = incoming.map(req => `
        <div class="request-card">
          <div>
            <strong>@${escapeHtml(req.username)}</strong>
            <p style="margin:0; font-size:0.9em; color:#666;">${escapeHtml(req.fullname || req.email)} wants to connect a shared budget workspace with you.</p>
          </div>
          <div class="mini-actions">
            <button class="btn btn-success" data-accept-request="${req.id}" style="background:#22c55e; color:white;">Accept</button>
            <button class="btn btn-danger" data-reject-request="${req.id}" style="background:#ef4444; color:white;">Reject</button>
          </div>
        </div>
      `).join("");
    }
  }

  if (outgoingEl) {
    if (!outgoing.length) {
      outgoingEl.innerHTML = `<p class="muted">No sent invites.</p>`;
    } else {
      outgoingEl.innerHTML = outgoing.map(req => `
        <div class="request-card">
          <div>
            <strong>@${escapeHtml(req.username)}</strong>
            <p style="margin:0; font-size:0.9em; color:#666;">Invite sent. Waiting for ${escapeHtml(req.fullname || req.email)} to accept or reject.</p>
          </div>
          <div class="mini-actions">
            <span class="chip" style="background:#fef3c7; color:#92400e; align-self:center;">Pending</span>
            <button class="btn btn-soft" data-cancel-request="${req.id}" type="button">Cancel</button>
          </div>
        </div>
      `).join("");
    }
  }
}

function renderBudget(data) {
  const budget = data.budget || {};
  const budgetAmountEl = document.getElementById("coupleBudgetAmount");
  const spentEl = document.getElementById("monthlySharedSpent");
  const remainingEl = document.getElementById("monthlyBudgetRemaining");
  const progressEl = document.getElementById("budgetProgressText");
  const progressBar = document.getElementById("budgetProgressBar");
  const budgetInput = document.getElementById("budgetAmountInput");
  const budgetMonthInput = document.getElementById("budgetMonthInput");

  if (budgetAmountEl) budgetAmountEl.textContent = formatMoney(budget.budget_amount);
  if (spentEl) spentEl.textContent = formatMoney(budget.spent);
  if (remainingEl) {
    remainingEl.textContent = formatMoney(budget.remaining);
    remainingEl.style.color = Number(budget.remaining) < 0 ? "#dc2626" : "#15803d";
  }
  if (progressEl) progressEl.textContent = `${budget.progress || 0}% used for ${escapeHtml(budget.month || "this month")}`;
  if (progressBar) {
    progressBar.style.width = Math.min(Number(budget.progress || 0), 100) + "%";
    progressBar.style.background = Number(budget.progress || 0) > 100 ? "#dc2626" : "#2563eb";
  }
  if (budgetInput) budgetInput.value = Number(budget.budget_amount || 0) || "";
  if (budgetMonthInput) budgetMonthInput.value = budget.month || new Date().toISOString().slice(0, 7);
}

function renderSharedExpenses(data) {
  const partnerUsername = data.partner?.username || "partner";
  const totals = data.totals || {};
  const transactions = data.shared_transactions || [];

  const combinedEl = document.getElementById("combinedExpenses");
  const myEl = document.getElementById("myExpenses");
  const partnerEl = document.getElementById("partnerExpenses");
  const partnerLabel = document.getElementById("partnerExpenseLabel");
  const subtitle = document.getElementById("partnerHistorySubtitle");
  const body = document.getElementById("sharedExpenseBody");

  if (combinedEl) combinedEl.textContent = formatMoney(totals.combined_shared_expenses);
  if (myEl) myEl.textContent = formatMoney(totals.my_shared_expenses);
  if (partnerEl) partnerEl.textContent = formatMoney(totals.partner_shared_expenses);
  if (partnerLabel) partnerLabel.textContent = `@${partnerUsername} Shared Expenses`;
  if (subtitle) subtitle.textContent = `Only expenses added through Shared Budget Workspace are shown here. Personal dashboard expenses are hidden.`;

  if (!body) return;
  if (!transactions.length) {
    body.innerHTML = `<tr><td colspan="7" style="text-align:center; padding:20px;">No couple expenses yet. Add one from the shared workspace form.</td></tr>`;
    return;
  }

  body.innerHTML = transactions.map(tx => {
    const owner = tx.owner === "me" ? '<span class="badge-me">Me</span>' : `<span class="badge-partner">@${escapeHtml(tx.username)}</span>`;
    const canDelete = tx.owner === "me" ? `<button class="btn btn-soft" data-delete-shared-expense="${tx.id}" type="button">Delete</button>` : "-";
    return `
      <tr>
        <td>${new Date(tx.date).toLocaleDateString()}</td>
        <td>${owner}</td>
        <td>${escapeHtml(tx.description)}</td>
        <td>${escapeHtml(tx.category)}</td>
        <td>${escapeHtml(tx.note || "-")}</td>
        <td style="color:#dc2626; font-weight:700;">-${formatMoney(tx.amount)}</td>
        <td>${canDelete}</td>
      </tr>
    `;
  }).join("");
}

function initSharedExpenseForm() {
  const dateInput = document.getElementById("sharedExpenseDate");
  if (dateInput) dateInput.value = new Date().toISOString().split("T")[0];

  document.getElementById("sharedExpenseForm")?.addEventListener("submit", async function (event) {
    event.preventDefault();
    const payload = {
      description: document.getElementById("sharedExpenseDescription").value.trim(),
      category: document.getElementById("sharedExpenseCategory").value,
      amount: document.getElementById("sharedExpenseAmount").value,
      date: document.getElementById("sharedExpenseDate").value,
      note: document.getElementById("sharedExpenseNote").value.trim()
    };

    if (!payload.description || !payload.category || !payload.amount || !payload.date) {
      setSharedExpenseMessage("Please fill in description, category, amount, and date.", true);
      return;
    }

    try {
      const data = await coupleRequest("add_shared_expense", payload);
      setSharedExpenseMessage(data.message || "Shared couple expense added. Your partner was notified.");
      this.reset();
      if (dateInput) dateInput.value = new Date().toISOString().split("T")[0];
      await loadCoupleData();
    } catch (error) {
      setSharedExpenseMessage(error.message, true);
    }
  });
}

function initBudgetForm() {
  const monthInput = document.getElementById("budgetMonthInput");
  if (monthInput && !monthInput.value) monthInput.value = new Date().toISOString().slice(0, 7);

  document.getElementById("budgetForm")?.addEventListener("submit", async function (event) {
    event.preventDefault();
    const budget_amount = document.getElementById("budgetAmountInput").value;
    const month = document.getElementById("budgetMonthInput").value;
    try {
      const data = await coupleRequest("set_budget", { budget_amount, month });
      setBudgetMessage(data.message || "Couple budget saved.");
      await loadCoupleData();
    } catch (error) {
      setBudgetMessage(error.message, true);
    }
  });
}

document.addEventListener("DOMContentLoaded", function () {
  document.getElementById("partnerRequestForm")?.addEventListener("submit", async function (event) {
    event.preventDefault();
    const partner = document.getElementById("partnerUsername").value.trim();
    if (!partner) {
      setCoupleMessage("Please enter your partner's username or email", true);
      return;
    }

    try {
      const data = await coupleRequest("send_request", { partner });
      setCoupleMessage(data.message || "Invite sent successfully. Notification created.");
      this.reset();
      await loadCoupleData();
    } catch (error) {
      setCoupleMessage(error.message, true);
    }
  });

  document.addEventListener("click", async function (event) {
    const acceptBtn = event.target.closest("[data-accept-request]");
    const rejectBtn = event.target.closest("[data-reject-request]");
    const cancelBtn = event.target.closest("[data-cancel-request]");
    const disconnectBtn = event.target.closest("#disconnectPartnerBtn");
    const deleteSharedBtn = event.target.closest("[data-delete-shared-expense]");

    try {
      if (acceptBtn) {
        const data = await coupleRequest("accept_request", { request_id: acceptBtn.getAttribute("data-accept-request") });
        setCoupleMessage(data.message || "Request accepted");
        await loadCoupleData();
      }

      if (rejectBtn) {
        const data = await coupleRequest("reject_request", { request_id: rejectBtn.getAttribute("data-reject-request") });
        setCoupleMessage(data.message || "Request rejected");
        await loadCoupleData();
      }

      if (cancelBtn) {
        const data = await coupleRequest("cancel_request", { request_id: cancelBtn.getAttribute("data-cancel-request") });
        setCoupleMessage(data.message || "Invitation cancelled");
        await loadCoupleData();
      }

      if (deleteSharedBtn) {
        if (!confirm("Delete this shared expense? Only your own shared expense can be deleted.")) return;
        const data = await coupleRequest("delete_shared_expense", { expense_id: deleteSharedBtn.getAttribute("data-delete-shared-expense") });
        setSharedExpenseMessage(data.message || "Shared expense deleted.");
        await loadCoupleData();
      }

      if (disconnectBtn) {
        if (!confirm("Disconnect from your partner? You will stop sharing the couple workspace.")) return;
        const data = await coupleRequest("disconnect");
        setCoupleMessage(data.message || "Partner disconnected");
        await loadCoupleData();
      }
    } catch (error) {
      setCoupleMessage(error.message, true);
      setSharedExpenseMessage(error.message, true);
    }
  });

  initSharedExpenseForm();
  initBudgetForm();
  loadCoupleData();
});
