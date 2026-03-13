<?php
require_once "../config/session.php";
require_once "../middleware/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";
require_once "../config/security_headers.php";
require_once "../config/logger.php";

log_activity($conn, $_SESSION['username'], 'public/dashboard.php');

$stmt = $conn->prepare("SELECT balance FROM users WHERE id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$balance = $stmt->get_result()->fetch_assoc()['balance'];

$prefill_receiver = intval($_GET['prefill_receiver'] ?? 0);
$success = $_GET['success'] ?? '';
$error   = $_GET['error'] ?? '';

$error_msgs = [
  'invalid_transfer'   => 'Invalid transfer details.',
  'receiver_not_found' => 'Receiver user not found.',
  'transfer_failed'    => 'Transfer failed (insufficient funds?).',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SecureBank – Dashboard</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
  <span class="brand">🏦 SecureBank</span>
  <div class="nav-links">
    <a href="todos.php">To-Do List</a>
    <a href="profile.php">My Profile</a>
    <a href="logout.php" class="danger">Logout</a>
  </div>
</nav>

<div class="container">

  <?php if ($success): ?>
    <div class="alert alert-success">Transfer completed successfully.</div>
  <?php elseif ($error && isset($error_msgs[$error])): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error_msgs[$error]) ?></div>
  <?php endif; ?>

  <div class="row">

    <!-- Left column -->
    <div class="col-5">

      <div class="card">
        <div class="balance-box">
          <div class="label">Welcome, <?= htmlspecialchars($_SESSION['username']) ?></div>
          <div class="amount">₹<?= number_format($balance, 2) ?></div>
          <div class="meta">Available Balance</div>
        </div>
      </div>

      <div class="card">
        <h2>Search Users</h2>
        <div class="search-wrap">
          <input type="text" id="searchInput" placeholder="Username or User ID…" autocomplete="off">
          <div id="searchResults" class="search-results"></div>
        </div>
      </div>

      <div class="card">
        <h2>Transfer Money</h2>
        <form action="../api/transfer.php" method="POST">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
          <label for="receiver_id">Receiver User ID</label>
          <input type="number" name="receiver_id" id="receiverIdInput"
            placeholder="Enter user ID" required
            value="<?= $prefill_receiver ?: '' ?>">
          <label for="amount">Amount (₹)</label>
          <input type="number" name="amount" id="amount" step="0.01" min="0.01" placeholder="0.00" required>
          <label for="comment">Comment (optional)</label>
          <input type="text" name="comment" id="comment" placeholder="Add a note…" maxlength="500">
          <button type="submit" class="btn btn-success btn-full">Send Money</button>
        </form>
      </div>

    </div><!-- /col-5 -->

    <!-- Right column -->
    <div class="col-7">
      <div class="card">
        <h2>Transaction History</h2>
        <div id="txnContainer"><p class="meta">Loading…</p></div>
      </div>
    </div>

  </div><!-- /row -->
</div><!-- /container -->

<script>
const currentUserId = <?= intval($_SESSION['user_id']) ?>;

function escHtml(str) {
  const d = document.createElement("div");
  d.textContent = str ?? '';
  return d.innerHTML;
}

async function loadTransactions() {
  const res = await fetch("../api/transactions.php");
  const data = await res.json();
  const container = document.getElementById("txnContainer");
  if (!data.length) {
    container.innerHTML = '<p class="meta">No transactions yet.</p>';
    return;
  }
  let html = '<table><thead><tr><th>Date</th><th>From / To</th><th>Amount</th><th>Comment</th></tr></thead><tbody>';
  data.forEach(t => {
    const isSender = t.sender_id == currentUserId;
    const sign = isSender ? '−' : '+';
    const cls  = isSender ? 'sent' : 'received';
    const who  = isSender
      ? `To: <a href="view_profile.php?id=${t.receiver_id}">${escHtml(t.receiver_name)}</a>`
      : `From: <a href="view_profile.php?id=${t.sender_id}">${escHtml(t.sender_name)}</a>`;
    const date = new Date(t.created_at).toLocaleString();
    html += `<tr>
      <td class="meta">${date}</td>
      <td>${who}</td>
      <td class="${cls}">${sign}₹${parseFloat(t.amount).toFixed(2)}</td>
      <td class="meta">${escHtml(t.comment ?? '')}</td>
    </tr>`;
  });
  html += '</tbody></table>';
  container.innerHTML = html;
}

let searchTimer;
const searchInput = document.getElementById("searchInput");
const searchBox   = document.getElementById("searchResults");

searchInput.addEventListener("input", function () {
  clearTimeout(searchTimer);
  const q = this.value.trim();
  if (!q) { searchBox.style.display = "none"; searchBox.innerHTML = ""; return; }
  searchTimer = setTimeout(async () => {
    const res  = await fetch(`../api/search.php?q=${encodeURIComponent(q)}`);
    const data = await res.json();
    searchBox.innerHTML = "";
    if (!data.length) {
      searchBox.innerHTML = '<div class="search-result-item"><span>No users found</span></div>';
    } else {
      data.forEach(u => {
        const item = document.createElement("div");
        item.className = "search-result-item";
        item.innerHTML = `<span><strong>${escHtml(u.username)}</strong> <span class="uid">ID: ${u.id}</span></span>
          <a href="view_profile.php?id=${u.id}" class="btn btn-sm btn-secondary">View</a>`;
        item.addEventListener("click", e => {
          if (e.target.tagName === 'A') return;
          document.getElementById("receiverIdInput").value = u.id;
          searchInput.value = u.username + "  (ID: " + u.id + ")";
          searchBox.style.display = "none";
        });
        searchBox.appendChild(item);
      });
    }
    searchBox.style.display = "block";
  }, 300);
});

document.addEventListener("click", e => {
  if (!e.target.closest(".search-wrap"))
    searchBox.style.display = "none";
});

window.onload = loadTransactions;
</script>
</body>
</html>
