const expenseCategories = [
  "Food & Dining",
  "Transportation",
  "Shopping",
  "Bills & Utilities",
  "Entertainment",
  "Health",
  "Education",
  "Other"
];

const incomeCategories = [
  "Salary",
  "Freelance",
  "Business",
  "Gift",
  "Allowance",
  "Investment",
  "Other Income"
];

function formatMoney(value) {
  return "$" + Number(value || 0).toFixed(2);
}

function escapeHtml(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

function setMessage(message, isError = false) {
  const messageEl = document.getElementById("transactionMessage");
  if (!messageEl) return;
  messageEl.textContent = message;
  messageEl.style.color = isError ? "#dc2626" : "#15803d";
}

function updateCategoryOptions() {
  const type = document.getElementById("transactionType")?.value || "expense";
  const categorySelect = document.getElementById("transactionCategory");
  if (!categorySelect) return;

  const options = type === "income" ? incomeCategories : expenseCategories;
  categorySelect.innerHTML = options.map(category => `<option value="${escapeHtml(category)}">${escapeHtml(category)}</option>`).join("");
}

async function loadTransactions() {
  try {
    const response = await fetch("../backend/transactions.php", {
      method: "GET",
      headers: { "Content-Type": "application/json" }
    });

    const data = await response.json();

    if (data.success) {
      updateDashboard(data);
      populateTransactionTable(data.transactions || []);
    } else {
      setMessage(data.message || "Error loading transactions", true);
      if (response.status === 401) {
        window.location.href = "login.html";
      }
    }
  } catch (error) {
    setMessage("Error loading transactions: " + error.message, true);
  }
}

function updateDashboard(data) {
  const totals = data.totals || { income: 0, expense: 0, balance: 0 };

  const incomeCard = document.querySelector(".income-card h2");
  const expenseCard = document.querySelector(".expense-card h2");
  const balanceCard = document.querySelector(".balance-card h2");

  if (incomeCard) incomeCard.textContent = formatMoney(totals.income);
  if (expenseCard) expenseCard.textContent = formatMoney(totals.expense);
  if (balanceCard) balanceCard.textContent = formatMoney(totals.balance);
}

function populateTransactionTable(transactions) {
  const tableBody = document.getElementById("transactionTableBody") || document.querySelector(".data-table tbody");
  if (!tableBody) return;

  tableBody.innerHTML = "";

  if (!transactions.length) {
    tableBody.innerHTML = "<tr><td colspan='7' style='text-align: center; padding: 20px;'>No transactions yet</td></tr>";
    return;
  }

  transactions.forEach((transaction) => {
    const row = document.createElement("tr");
    const isIncome = transaction.type === "income";
    const typeClass = isIncome ? "badge-income" : "badge-expense";
    const amountColor = isIncome ? "#15803d" : "#dc2626";
    const amountSign = isIncome ? "+" : "-";

    row.innerHTML = `
      <td>${new Date(transaction.date).toLocaleDateString()}</td>
      <td><span class="${typeClass}">${escapeHtml(transaction.type)}</span></td>
      <td>${escapeHtml(transaction.description)}</td>
      <td>${escapeHtml(transaction.category)}</td>
      <td>${escapeHtml(transaction.note || "-")}</td>
      <td style="color: ${amountColor}; font-weight: 700;">${amountSign}${formatMoney(transaction.amount)}</td>
      <td><button type="button" class="btn btn-soft" data-delete-id="${transaction.id}">Delete</button></td>
    `;

    tableBody.appendChild(row);
  });
}

async function addTransaction(payload) {
  try {
    const response = await fetch("../backend/transactions.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    });

    const data = await response.json();

    if (data.success) {
      setMessage(data.message || "Transaction added successfully");
      await loadTransactions();
      return true;
    }

    setMessage(data.message || "Error adding transaction", true);
    return false;
  } catch (error) {
    setMessage("Error: " + error.message, true);
    return false;
  }
}

async function deleteTransaction(id) {
  if (!confirm("Delete this transaction?")) return;

  try {
    const response = await fetch("../backend/transactions.php", {
      method: "DELETE",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ id })
    });

    const data = await response.json();
    if (data.success) {
      setMessage("Transaction deleted");
      await loadTransactions();
    } else {
      setMessage(data.message || "Error deleting transaction", true);
    }
  } catch (error) {
    setMessage("Error: " + error.message, true);
  }
}

document.addEventListener("DOMContentLoaded", function () {
  const dateInput = document.getElementById("transactionDate");
  if (dateInput) dateInput.value = new Date().toISOString().split("T")[0];

  updateCategoryOptions();
  document.getElementById("transactionType")?.addEventListener("change", updateCategoryOptions);

  document.getElementById("transactionForm")?.addEventListener("submit", async function (event) {
    event.preventDefault();

    const payload = {
      type: document.getElementById("transactionType").value,
      description: document.getElementById("transactionDescription").value.trim(),
      category: document.getElementById("transactionCategory").value,
      amount: document.getElementById("transactionAmount").value,
      date: document.getElementById("transactionDate").value,
      note: document.getElementById("transactionNote").value.trim()
    };

    if (!payload.description || !payload.category || !payload.amount || !payload.date) {
      setMessage("Please fill in all required fields", true);
      return;
    }

    const success = await addTransaction(payload);
    if (success) {
      this.reset();
      if (dateInput) dateInput.value = new Date().toISOString().split("T")[0];
      updateCategoryOptions();
    }
  });

  document.addEventListener("click", function (event) {
    const button = event.target.closest("[data-delete-id]");
    if (button) {
      deleteTransaction(button.getAttribute("data-delete-id"));
    }
  });

  loadTransactions();
});
