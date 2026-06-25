// Load admin stats on page load
async function loadAdminStats() {
  try {
    const response = await fetch("../backend/admin.php?action=stats", {
      method: "GET",
      headers: {
        "Content-Type": "application/json"
      }
    });

    const data = await response.json();

    if (data.success) {
      updateAdminDashboard(data.stats);
    } else {
      console.error("Error loading stats:", data.message);
    }
  } catch (error) {
    console.error("Error:", error);
  }
}

function updateAdminDashboard(stats) {
  // Update stat cards if they exist
  const incomeCard = document.querySelector(".admin-dashboard .income-card h2");
  const expenseCard = document.querySelector(".admin-dashboard .expense-card h2");
  const balanceCard = document.querySelector(".admin-dashboard .balance-card h2");
  
  if (incomeCard) incomeCard.textContent = "$" + stats.total_income.toFixed(2);
  if (expenseCard) expenseCard.textContent = "$" + stats.total_expense.toFixed(2);
  if (balanceCard) balanceCard.textContent = "$" + (stats.total_income - stats.total_expense).toFixed(2);

  // Update stats grid
  const statsGrid = document.querySelector(".stats-grid");
  if (statsGrid) {
    statsGrid.innerHTML = `
      <article class="stat-card income-card">
        <span>Total Income</span>
        <h2>$${stats.total_income.toFixed(2)}</h2>
        <p>${stats.income_count} transactions</p>
      </article>
      <article class="stat-card expense-card">
        <span>Total Expenses</span>
        <h2>$${stats.total_expense.toFixed(2)}</h2>
        <p>${stats.expense_count} transactions</p>
      </article>
      <article class="stat-card balance-card">
        <span>Platform Balance</span>
        <h2>$${(stats.total_income - stats.total_expense).toFixed(2)}</h2>
        <p>${stats.total_users} users</p>
      </article>
    `;
  }
}

async function loadAdminUsers() {
  try {
    const response = await fetch("../backend/admin.php?action=users", {
      method: "GET",
      headers: {
        "Content-Type": "application/json"
      }
    });

    const data = await response.json();

    if (data.success) {
      displayUsers(data.users);
    } else {
      console.error("Error loading users:", data.message);
    }
  } catch (error) {
    console.error("Error:", error);
  }
}

function displayUsers(users) {
  const container = document.querySelector("[id*='user']") || document.querySelector("main");
  if (!container) return;

  let html = `
    <div class="panel" style="margin-top: 2rem;">
      <div class="panel-header">
        <div>
          <p class="eyebrow">System Users</p>
          <h2>All User Accounts</h2>
        </div>
      </div>
      <table class="data-table">
        <thead>
          <tr>
            <th>Username</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Joined</th>
          </tr>
        </thead>
        <tbody>
  `;

  users.forEach((user) => {
    const joinDate = new Date(user.created_at).toLocaleDateString();
    html += `
      <tr>
        <td><strong>${user.username}</strong></td>
        <td>${user.fullname}</td>
        <td>${user.email}</td>
        <td>${joinDate}</td>
      </tr>
    `;
  });

  html += `
        </tbody>
      </table>
    </div>
  `;

  container.insertAdjacentHTML("beforeend", html);
}

async function loadAdminTransactions() {
  try {
    const response = await fetch("../backend/admin.php?action=transactions", {
      method: "GET",
      headers: {
        "Content-Type": "application/json"
      }
    });

    const data = await response.json();

    if (data.success) {
      displayAdminTransactions(data.transactions);
    } else {
      console.error("Error loading transactions:", data.message);
    }
  } catch (error) {
    console.error("Error:", error);
  }
}

function displayAdminTransactions(transactions) {
  const container = document.querySelector("main");
  if (!container) return;

  let html = `
    <div class="panel" style="margin-top: 2rem;">
      <div class="panel-header">
        <div>
          <p class="eyebrow">Transaction History</p>
          <h2>Recent Transactions (All Users)</h2>
        </div>
      </div>
      <table class="data-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>User</th>
            <th>Description</th>
            <th>Category</th>
            <th>Amount</th>
          </tr>
        </thead>
        <tbody>
  `;

  transactions.forEach((transaction) => {
    const isIncome = transaction.type === "income";
    const amountColor = isIncome ? "color: green;" : "color: red;";
    const amountSign = isIncome ? "+" : "-";
    const date = new Date(transaction.date).toLocaleDateString();

    html += `
      <tr>
        <td>${date}</td>
        <td><strong>${transaction.username}</strong></td>
        <td>${transaction.description}</td>
        <td>${transaction.category}</td>
        <td style="${amountColor}">${amountSign}$${parseFloat(transaction.amount).toFixed(2)}</td>
      </tr>
    `;
  });

  html += `
        </tbody>
      </table>
    </div>
  `;

  container.insertAdjacentHTML("beforeend", html);
}

// Load data when admin page loads
document.addEventListener("DOMContentLoaded", function () {
  loadAdminStats();
});
