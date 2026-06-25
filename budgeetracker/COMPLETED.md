# BudgeeTracker — Complete Feature Documentation

BudgeeTracker is a PHP + MySQL budgeting web application for tracking personal income/expenses and managing a shared couple budget workspace. This version removes dummy/sample data from the main user flow and connects the dashboard, couple management, shared expenses, budgeting, and alert features to the real database.

---

## 1. Application Overview

The app has two main budgeting areas:

1. **Personal Dashboard**  
   Used for the logged-in user's private income and expense records.

2. **Couple Management / Shared Budget Workspace**  
   Used for linked partners to manage only shared couple expenses and a monthly shared budget.

Personal expenses and couple expenses are separated. Personal dashboard expenses do **not** appear inside the couple shared expense history.

---

## 2. User Account Features

### 2.1 User Registration

Users can create a real account using:

- full name
- username
- email
- password

The registration data is saved in the `users` table.

### 2.2 Login

Users can log in using their username and password. After login, the app stores the user session using PHP sessions.

### 2.3 Logout

Users can log out from the sidebar. The logout feature clears the active PHP session.

### 2.4 Session Protection

Main backend APIs check whether `$_SESSION['user_id']` exists before returning user data. If the user is not logged in, protected endpoints return an authentication error.

---

## 3. Personal Dashboard Features

The personal dashboard is for the logged-in user's own financial records.

### 3.1 Add Income

Users can add income manually from the dashboard form.

Income fields include:

- type: `income`
- name / description
- source / category
- amount
- date
- optional note

Income records are saved in the `transactions` table with `type = income`.

### 3.2 Add Personal Expense

Users can add personal expenses from the dashboard form.

Expense fields include:

- type: `expense`
- description
- category
- amount
- date
- optional note

Personal expense records are saved in the `transactions` table with:

- `type = expense`
- `is_couple_shared = 0`
- `couple_id = NULL`

### 3.3 Dashboard Summary Cards

The dashboard shows real totals from the database:

- total income
- total expenses
- remaining balance

Remaining balance is calculated as:

```text
Total Income - Total Expenses
```

### 3.4 Full Transaction History

The dashboard displays the user's complete personal transaction history.

The history table shows:

- date
- type
- description
- category / source
- note
- amount
- delete action

The records are loaded from `backend/transactions.php`, not from hardcoded dummy data.

### 3.5 Delete Personal Transactions

Users can delete their own personal transaction records. The backend checks both transaction ID and logged-in user ID before deleting.

---

## 4. Couple Management Features

The Couple Management page connects two real user accounts and creates a shared budget workspace.

### 4.1 Send Couple Invitation

A user can invite a partner by entering the partner's:

- username, or
- email

The invitation is saved in the `couples` table with `status = pending`.

When an invitation is sent:

- the receiver gets a notification
- the sender also gets a confirmation notification
- the sent request appears in the sender's outgoing request list

### 4.2 Incoming Requests

Users can view real incoming couple requests from other users.

For each incoming request, the user can:

- accept
- reject

### 4.3 Outgoing Requests

Users can view real outgoing couple requests they have sent.

For each outgoing request, the user can:

- see pending status
- cancel the sent invitation

### 4.4 Accept Couple Request

When a request is accepted:

- the request status changes to `accepted`
- both users become linked as a couple
- the shared budget workspace becomes active
- both users receive database notifications
- other pending requests involving either account are rejected automatically

### 4.5 Reject Couple Request

When a request is rejected:

- the request status changes to `rejected`
- the accounts are not linked
- the sender gets a notification
- the receiver also gets a confirmation notification

### 4.6 Cancel Sent Request

The sender can cancel a pending invitation before the receiver accepts it.

When cancelled:

- the request status changes to `rejected`
- both users receive related notifications

### 4.7 Disconnect Partner

A linked couple can disconnect from the shared workspace.

When disconnected:

- the accepted couple link is removed
- both users receive notifications
- partner access to the shared budget workspace stops
- users can no longer view the shared couple workspace together

---

## 5. Shared Budget Workspace Features

The Shared Budget Workspace is only available after two users are connected as a couple.

### 5.1 Shared Expenses Only

The shared expense history shows **only expenses added from the Shared Budget Workspace**.

Personal dashboard expenses are hidden from Couple Management.

A transaction appears in the couple workspace only when:

```text
type = expense
is_couple_shared = 1
couple_id = active accepted couple ID
```

### 5.2 Add Shared Couple Expense

Linked users can add shared expenses from the Couple Management page.

Shared expense fields include:

- description
- category
- amount
- date
- optional note

When a shared expense is added:

- it is saved to the `transactions` table
- `is_couple_shared` is set to `1`
- `couple_id` is set to the active couple ID
- the partner receives a notification
- the sender receives a confirmation notification

### 5.3 Shared Expense History

The shared history table shows:

- date
- owner
- description
- category
- note
- amount
- action

The owner is shown as:

- `Me` for expenses created by the logged-in user
- partner username for expenses created by the partner

### 5.4 Delete Own Shared Expense

Users can delete only their own shared expenses.

A user cannot delete shared expenses created by their partner.

### 5.5 Couple Expense Totals

The Couple Management page shows:

- all couple expenses
- my couple expenses
- partner couple expenses

These totals count only shared workspace expenses, not personal dashboard expenses.

---

## 6. Couple Budgeting Features

The app includes a real monthly budgeting feature for couples.

### 6.1 Set Monthly Couple Budget

A linked couple can set a shared monthly budget by choosing:

- month
- budget amount

Budget data is stored in the `couple_budgets` table.

### 6.2 Budget Summary

The budgeting panel shows:

- monthly budget amount
- shared couple spending for the selected/current month
- remaining budget
- budget usage percentage

### 6.3 Budget Progress Bar

The progress bar shows how much of the monthly couple budget has been used.

Example:

```text
Spent This Month / Monthly Budget × 100
```

If spending is higher than the budget, the progress can pass 100% and the remaining amount becomes negative.

### 6.4 Budget Update Notification

When one partner updates the couple budget:

- the other partner receives a notification
- the user who updated it receives a confirmation notification

---

## 7. Alert / Notification Features

The Alerts page loads real notifications from the `alerts` table.

### 7.1 Notification Events

Notifications are created when:

- a couple invitation is sent
- a user receives a couple invitation
- a couple invitation is accepted
- a couple invitation is rejected
- a sent invitation is cancelled
- a partner disconnects
- a shared couple expense is added
- a couple budget is updated

### 7.2 Unread Notifications

The Alerts page shows unread notification count.

Unread notifications display an unread dot indicator.

### 7.3 Mark One Notification as Read

Users can mark a single notification as read.

### 7.4 Mark All Notifications as Read

Users can mark all notifications as read using the `Mark All as Read` button.

### 7.5 Database-Based Alerts

Notifications are saved in the database. They are not hardcoded dummy alerts.

Note: alerts are database notifications shown inside the app, not operating system push notifications.

---

## 8. Admin Features

The app includes basic admin pages and APIs.

### 8.1 Admin Dashboard Statistics

Admin can view platform-level statistics:

- total users
- total transactions
- total income
- total expenses
- income transaction count
- expense transaction count

### 8.2 User Management View

Admin can view registered users.

### 8.3 Transaction Management View

Admin can view recent transactions across users.

### 8.4 Admin Access Rule

The current demo-style admin rule treats the username `admin` as an admin account after login.

---

## 9. Database Tables

### 9.1 `users`

Stores registered user accounts.

Main columns:

- `id`
- `username`
- `email`
- `password`
- `fullname`
- `created_at`
- `updated_at`

### 9.2 `transactions`

Stores personal income, personal expenses, and shared couple expenses.

Main columns:

- `id`
- `user_id`
- `description`
- `category`
- `amount`
- `type`
- `date`
- `note`
- `is_couple_shared`
- `couple_id`
- `created_at`
- `updated_at`

Usage:

- personal income: `type = income`
- personal expense: `type = expense`, `is_couple_shared = 0`
- shared couple expense: `type = expense`, `is_couple_shared = 1`, `couple_id = active couple ID`

### 9.3 `couples`

Stores couple invitations and partner links.

Main columns:

- `id`
- `user1_id`
- `user2_id`
- `status`
- `created_at`
- `updated_at`

Statuses:

- `pending`
- `accepted`
- `rejected`

### 9.4 `couple_budgets`

Stores monthly couple budget records.

Main columns:

- `id`
- `couple_id`
- `month`
- `budget_amount`
- `created_by`
- `created_at`
- `updated_at`

### 9.5 `alerts`

Stores real app notifications.

Main columns:

- `id`
- `user_id`
- `title`
- `message`
- `type`
- `is_read`
- `created_at`

---

## 10. Backend API Summary

### 10.1 Authentication APIs

| Method | File | Purpose |
|---|---|---|
| POST | `backend/register.php` | Create user account |
| POST | `backend/login.php` | Log in user |
| POST | `backend/logout.php` | Log out user |

### 10.2 Transaction APIs

| Method | File | Purpose |
|---|---|---|
| GET | `backend/transactions.php` | Load personal dashboard transactions and totals |
| POST | `backend/transactions.php` | Add income or personal expense |
| DELETE | `backend/transactions.php` | Delete user's own transaction |

### 10.3 Couple APIs

All couple actions use `backend/couple.php`.

| Method | Action | Purpose |
|---|---|---|
| GET | none | Load couple status, requests, partner data, shared expenses, and budget |
| POST | `send_request` | Send couple invitation |
| POST | `accept_request` | Accept incoming invitation |
| POST | `reject_request` | Reject incoming invitation |
| POST | `cancel_request` | Cancel sent invitation |
| POST | `add_shared_expense` | Add shared couple expense |
| POST | `set_budget` | Save monthly couple budget |
| POST | `delete_shared_expense` | Delete own shared expense |
| POST | `disconnect` | Disconnect linked partner |

### 10.4 Alert APIs

| Method | File | Purpose |
|---|---|---|
| GET | `backend/alerts.php` | Load notifications and unread count |
| POST | `backend/alerts.php` | Mark one notification as read |
| POST | `backend/alerts.php` with `mark_all_read` | Mark all notifications as read |

### 10.5 Admin APIs

| Method | File / Action | Purpose |
|---|---|---|
| GET | `backend/admin.php?action=stats` | Load admin statistics |
| GET | `backend/admin.php?action=users` | Load users |
| GET | `backend/admin.php?action=transactions` | Load recent transactions |

---

## 11. Access Control Rules

The app applies these main access rules:

- Users must be logged in before accessing protected APIs.
- Users can view only their own personal dashboard transactions.
- Users can delete only their own personal transactions.
- Users can send requests only to real existing users.
- Users cannot send a couple request to themselves.
- Users can only have one accepted partner connection at a time.
- Shared couple expenses are visible only to the accepted couple members.
- Personal dashboard expenses are not shown in the shared couple workspace.
- Users can delete only shared expenses they created.
- After disconnecting, the shared workspace connection stops.

---

## 12. Frontend Pages

| Page | Purpose |
|---|---|
| `frontend/index.html` | Landing page |
| `frontend/register.html` | User registration |
| `frontend/login.html` | User login |
| `frontend/user_homepage.html` | Personal dashboard |
| `frontend/user_couplemanagement.html` | Couple management and shared budget workspace |
| `frontend/user_alerts.html` | Notifications / alerts |
| `frontend/admin_homepage.html` | Admin dashboard |
| `frontend/admin_management.html` | Admin management page |
| `frontend/admin_system.html` | Admin system page |

---

## 13. JavaScript Files

| File | Purpose |
|---|---|
| `frontend/js/auth.js` | Login handling |
| `frontend/js/register.js` | Registration handling |
| `frontend/js/logout.js` | Logout handling |
| `frontend/js/transactions.js` | Dashboard income/expense logic |
| `frontend/js/couple.js` | Couple invitation, shared expense, and couple budget logic |
| `frontend/js/alerts.js` | Notification display and mark-read logic |
| `frontend/js/admin.js` | Admin dashboard data loading |

---

## 14. Recommended Testing Flow

Use two real accounts to test couple features.

### Step 1: Register Two Users

Example:

- user A: `agnes`
- user B: `partner`

### Step 2: Log in as User A

Go to Couple Management and send an invitation to User B by username or email.

Expected result:

- User A sees the sent request under outgoing requests.
- User A receives an invitation sent notification.
- User B receives a new couple invitation notification.

### Step 3: Log in as User B

Open Couple Management and accept the incoming request.

Expected result:

- Both accounts become linked.
- Shared Budget Workspace becomes visible.
- Both users receive notifications.

### Step 4: Add Couple Budget

Set a monthly couple budget.

Expected result:

- Budget amount is saved.
- Budget progress updates.
- Partner receives a budget update notification.

### Step 5: Add Shared Couple Expense

Add an expense from the Shared Budget Workspace.

Expected result:

- The expense appears in shared couple history.
- The expense is counted in couple totals.
- The partner receives a notification.
- The expense does not appear as a normal personal-only item in Couple Management.

### Step 6: Add Personal Expense from Dashboard

Add a normal expense from the personal dashboard.

Expected result:

- The expense appears in the personal dashboard history.
- The expense does not appear in Couple Management shared expense history.

### Step 7: Disconnect Partner

Click Disconnect Partner Account.

Expected result:

- Both users receive notifications.
- Shared workspace access stops.

---

## 15. Setup Notes

After replacing project files, run:

```text
backend/init_db.php
```

This creates or updates the required tables and columns:

- `transactions.note`
- `transactions.is_couple_shared`
- `transactions.couple_id`
- `couples`
- `couple_budgets`
- `alerts`

The `database.sql` file no longer inserts demo/sample rows by default. Register real users from the app.

---

## 16. Important Notes and Limitations

- This is a local PHP/MySQL academic-style web app.
- Notifications are in-app database notifications, not mobile push notifications.
- The admin role is currently based on logging in with username `admin`.
- For production use, the app should improve authentication, validation, authorization, prepared statements coverage, CSRF protection, and environment-based configuration.

---

## 17. Final Feature Status

| Feature | Status |
|---|---|
| User registration | Working |
| User login/logout | Working |
| Add income | Working |
| Add personal expense | Working |
| Full dashboard history | Working |
| Real couple invitation | Working |
| Accept/reject request | Working |
| Cancel sent request | Working |
| Disconnect partner | Working |
| Shared expenses only for couples | Working |
| Hide personal expenses from couple workspace | Working |
| Add shared couple expense | Working |
| Delete own shared couple expense | Working |
| Couple monthly budget | Working |
| Budget progress display | Working |
| Database notifications | Working |
| Mark notifications as read | Working |
| Admin statistics | Working |
