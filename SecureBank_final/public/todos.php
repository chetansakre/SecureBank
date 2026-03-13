<?php
require_once "../config/session.php";
require_once "../middleware/auth.php";
require_once "../config/csrf.php";
require_once "../config/security_headers.php";
require_once "../config/db.php";
require_once "../config/logger.php";

log_activity($conn, $_SESSION['username'], 'public/todos.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SecureBank – To-Do List</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
  <span class="brand">🏦 SecureBank</span>
  <div class="nav-links">
    <a href="dashboard.php">Dashboard</a>
    <a href="profile.php">My Profile</a>
    <a href="logout.php" class="danger">Logout</a>
  </div>
</nav>

<div class="container-sm" style="margin-top:32px;">

  <div class="card">
    <h2>📝 My To-Do List</h2>

    <form id="todoForm" class="todo-form">
      <input type="hidden" name="csrf_token" id="csrfToken"
             value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
      <div class="todo-input-row">
        <input type="text" id="todoTitle" name="title"
               placeholder="What do you need to do?" maxlength="255" required>
        <button type="submit" class="btn btn-primary">Add</button>
      </div>
    </form>

    <div id="todoList"><p class="meta">Loading…</p></div>
  </div>

</div>

<script>
const csrfInput = document.getElementById("csrfToken");

function escHtml(str) {
  const d = document.createElement("div");
  d.textContent = str ?? "";
  return d.innerHTML;
}

async function loadTodos() {
  const res  = await fetch("../api/todos.php");
  const data = await res.json();
  const list = document.getElementById("todoList");

  if (!data.length) {
    list.innerHTML = '<p class="meta">No tasks yet. Add one above!</p>';
    return;
  }

  let html = '<ul class="todo-items">';
  data.forEach(t => {
    const doneClass = t.is_done == 1 ? "done" : "";
    html += `<li class="todo-item ${doneClass}" data-id="${t.id}">
      <label class="todo-check">
        <input type="checkbox" ${t.is_done == 1 ? "checked" : ""}
               onchange="toggleTodo(${t.id})">
        <span class="todo-title">${escHtml(t.title)}</span>
      </label>
      <button class="btn btn-sm btn-danger" onclick="deleteTodo(${t.id})">✕</button>
    </li>`;
  });
  html += '</ul>';
  list.innerHTML = html;
}

async function postAction(body) {
  const res = await fetch("../api/todos.php", {
    method: "POST",
    body: body
  });
  if (!res.ok) {
    const err = await res.json().catch(() => ({ error: "Request failed." }));
    alert(err.error || "Something went wrong.");
    return null;
  }
  const json = await res.json();
  if (json.csrf_token) csrfInput.value = json.csrf_token;
  return json;
}

document.getElementById("todoForm").addEventListener("submit", async function(e) {
  e.preventDefault();
  const title = document.getElementById("todoTitle").value.trim();
  if (!title) return;

  const fd = new FormData();
  fd.append("csrf_token", csrfInput.value);
  fd.append("action", "add");
  fd.append("title", title);

  await postAction(fd);
  document.getElementById("todoTitle").value = "";
  loadTodos();
});

async function toggleTodo(id) {
  const fd = new FormData();
  fd.append("csrf_token", csrfInput.value);
  fd.append("action", "toggle");
  fd.append("todo_id", id);
  await postAction(fd);
  loadTodos();
}

async function deleteTodo(id) {
  const fd = new FormData();
  fd.append("csrf_token", csrfInput.value);
  fd.append("action", "delete");
  fd.append("todo_id", id);
  await postAction(fd);
  loadTodos();
}

window.onload = loadTodos;
</script>
</body>
</html>
