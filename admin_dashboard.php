<?php
session_start();
require 'db_config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header('Location: signIn_page.html');
  exit();
}
$adminName = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TicXpress - Admin Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --sidebar-width: 250px;
      --primary-color: #2980b9;
      --sidebar-bg: #2c3e50;
      --sidebar-text: #ecf0f1;
    }

    body {
      font-family: 'Segoe UI', sans-serif;
      background-color: #f8f9fa;
      margin-left: var(--sidebar-width);
    }

    /* Sidebar Styles */
    .sidebar {
      position: fixed;
      top: 0;
      left: 0;
      width: var(--sidebar-width);
      height: 100vh;
      background: var(--sidebar-bg);
      color: var(--sidebar-text);
      padding: 20px 0;
      z-index: 1000;
      transition: all 0.3s;
    }

    .sidebar-brand {
      padding: 0 20px 20px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      margin-bottom: 20px;
    }

    .sidebar-brand h3 {
      color: white;
      font-weight: 600;
    }

    .sidebar-menu {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .sidebar-menu li a {
      display: flex;
      align-items: center;
      padding: 12px 20px;
      color: var(--sidebar-text);
      text-decoration: none;
      transition: all 0.3s;
    }

    .sidebar-menu li a:hover,
    .sidebar-menu li a.active {
      background: rgba(255, 255, 255, 0.1);
      color: white;
    }

    .sidebar-menu li a i {
      margin-right: 10px;
      width: 20px;
      text-align: center;
    }

    /* Main Content */
    .main-content {
      padding: 20px;
    }

    /* Header */
    .admin-header {
      background-color: white;
      padding: 15px 20px;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
      margin-bottom: 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    /* Cards */
    .dashboard-card {
      border: none;
      border-radius: 10px;
      box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
      margin-bottom: 20px;
    }

    .card-header {
      background-color: white;
      border-bottom: 1px solid rgba(0, 0, 0, 0.05);
      padding: 15px 20px;
    }

    /* Stats Cards */
    .stat-card {
      border-radius: 10px;
      color: white;
      padding: 15px;
      margin-bottom: 20px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    /* Tables */
    .table-responsive {
      overflow-x: auto;
    }

    .table {
      margin-bottom: 0;
    }

    .table th {
      background-color: #f8f9fa;
      font-weight: 600;
    }

    /* Badges */
    .badge {
      font-weight: 500;
      padding: 5px 10px;
    }

    /* Buttons */
    .btn-sm {
      padding: 0.25rem 0.5rem;
    }

    /* Status Badges */
    .status-badge {
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: bold;
    }

    .status-approved {
      background-color: #2ecc71;
      color: white;
    }

    .status-pending {
      background-color: #f39c12;
      color: white;
    }

    .status-rejected {
      background-color: #e74c3c;
      color: white;
    }

    /* Responsive */
    @media (max-width: 992px) {
      body {
        margin-left: 0;
      }

      .sidebar {
        transform: translateX(-100%);
      }

      .sidebar.active {
        transform: translateX(0);
      }
    }
  </style>
</head>

<body>
  <!-- Sidebar Navigation -->
  <nav class="sidebar">
    <div class="sidebar-brand">
      <h3>TicXpress</h3>
    </div>
    <ul class="sidebar-menu">
      <li>
        <a href="admin_dashboard.php" class="active">
          <i class="fas fa-tachometer-alt"></i>
          <span>Dashboard</span>
        </a>
      </li>
      <li>
        <a href="admin_profile.php">
          <i class="fas fa-user"></i>
          <span>Profile</span>
        </a>
      </li>
      <li>
        <a href="logout.php">
          <i class="fas fa-sign-out-alt"></i>
          <span>Logout</span>
        </a>
      </li>
    </ul>
  </nav>

  <!-- Main Content -->
  <div class="main-content">
    <div class="admin-header">
      <h2 class="mb-0">Admin Dashboard</h2>
      <div class="d-flex align-items-center gap-3">
        <span>Welcome, <?= htmlspecialchars(ucfirst($adminName)) ?></span>
        <a href="admin_signUp_page.html" class="btn btn-primary btn-sm">
          <i class="fas fa-user-plus"></i> Add Admin
        </a>
        <button class="btn btn-outline-secondary btn-sm" onclick="location.reload()">
          <i class="fas fa-sync-alt"></i> Refresh
        </button>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4">
      <div class="col-md-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #f39c12, #f1c40f);">
          <h6>Pending Events</h6>
          <p class="display-6" id="pendingCount">0</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #2ecc71, #27ae60);">
          <h6>Approved Events</h6>
          <p class="display-6" id="approvedCount">0</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
          <h6>Rejected Events</h6>
          <p class="display-6" id="rejectedCount">0</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="stat-card" style="background: linear-gradient(135deg, #3498db, #2980b9);">
          <h6>Total Users</h6>
          <p class="display-6" id="usersCount">0</p>
        </div>
      </div>
    </div>

    <!-- Events Table -->
    <div class="dashboard-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Event Management</h5>
        <button class="btn btn-sm btn-outline-secondary" onclick="fetchEvents()">
          <i class="fas fa-sync-alt"></i> Refresh
        </button>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Organizer</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="eventsTable">
              <tr>
                <td colspan="6" class="text-center py-4">Loading events...</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Users Table -->
    <div class="dashboard-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">User Management</h5>
        <button class="btn btn-sm btn-outline-secondary" onclick="fetchUsers()">
          <i class="fas fa-sync-alt"></i> Refresh
        </button>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="usersTable">
              <tr>
                <td colspan="5" class="text-center py-4">Loading users...</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Toggle sidebar on mobile
    function toggleSidebar() {
      document.querySelector('.sidebar').classList.toggle('active');
    }

    // Data management
    let eventsData = [];
    let usersData = [];

    function updateStats() {
      const pending = eventsData.filter(e => e.status === 'pending').length;
      const approved = eventsData.filter(e => e.status === 'approved').length;
      const rejected = eventsData.filter(e => e.status === 'rejected').length;

      document.getElementById('pendingCount').textContent = pending;
      document.getElementById('approvedCount').textContent = approved;
      document.getElementById('rejectedCount').textContent = rejected;
      document.getElementById('usersCount').textContent = usersData.length;
    }

    function fetchEvents() {
      document.getElementById('eventsTable').innerHTML = `
        <tr>
          <td colspan="6" class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
              <span class="visually-hidden">Loading...</span>
            </div>
          </td>
        </tr>`;

      fetch('backend/admin/fetch_events.php')
        .then(r => r.json())
        .then(d => {
          if (d.success) {
            eventsData = d.events;
            renderEvents();
            updateStats();
          } else {
            document.getElementById('eventsTable').innerHTML = `
              <tr>
                <td colspan="6" class="text-center py-4 text-danger">Error loading events</td>
              </tr>`;
          }
        })
        .catch(error => {
          console.error('Error:', error);
          document.getElementById('eventsTable').innerHTML = `
            <tr>
              <td colspan="6" class="text-center py-4 text-danger">Failed to load events</td>
            </tr>`;
        });
    }

    function renderEvents() {
      if (eventsData.length === 0) {
        document.getElementById('eventsTable').innerHTML = `
          <tr>
            <td colspan="6" class="text-center py-4 text-muted">No events found</td>
          </tr>`;
        return;
      }

      const rows = eventsData.map(e => `
        <tr>
          <td>#EV-${e.event_id}</td>
          <td>${escapeHtml(e.event_name)}</td>
          <td>${escapeHtml(e.organizer_name || 'N/A')}</td>
          <td>${new Date(e.event_date).toLocaleDateString()}</td>
          <td>
            <span class="status-badge ${getStatusBadgeClass(e.status)}">
              ${capitalizeFirstLetter(e.status)}
            </span>
          </td>
          <td>
            <div class="d-flex gap-2">
              ${e.status === 'pending' ? `
              <button class="btn btn-success btn-sm" onclick="updateEvent(${e.event_id}, 'approved')">
                <i class="fas fa-check"></i>
              </button>
              <button class="btn btn-danger btn-sm" onclick="updateEvent(${e.event_id}, 'rejected')">
                <i class="fas fa-times"></i>
              </button>` : ''}
              <a href="backend/admin/view_event.php?event_id=${e.event_id}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-eye"></i>
              </a>
            </div>
          </td>
        </tr>`).join('');

      document.getElementById('eventsTable').innerHTML = rows;
    }

    function updateEvent(id, status) {
      if (!confirm(`Are you sure you want to ${status} this event?`)) return;

      const form = new FormData();
      form.append('event_id', id);
      form.append('status', status);

      fetch('backend/admin/update_event_status.php', {
        method: 'POST',
        body: form
      })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            alert(`Event has been ${status} successfully`);
            fetchEvents();
          } else {
            alert('Error: ' + res.message);
          }
        })
        .catch(error => {
          console.error('Error:', error);
          fetchEvents();
        });
    }

    function fetchUsers() {
      document.getElementById('usersTable').innerHTML = `
        <tr>
          <td colspan="5" class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
              <span class="visually-hidden">Loading...</span>
            </div>
          </td>
        </tr>`;

      fetch('backend/admin/fetch_users.php')
        .then(r => r.json())
        .then(d => {
          if (d.success) {
            usersData = d.users;
            renderUsers();
            updateStats();
          } else {
            document.getElementById('usersTable').innerHTML = `
              <tr>
                <td colspan="5" class="text-center py-4 text-danger">Error loading users</td>
              </tr>`;
          }
        })
        .catch(error => {
          console.error('Error:', error);
          document.getElementById('usersTable').innerHTML = `
            <tr>
              <td colspan="5" class="text-center py-4 text-danger">Failed to load users</td>
            </tr>`;
        });
    }

    function renderUsers() {
      if (usersData.length === 0) {
        document.getElementById('usersTable').innerHTML = `
          <tr>
            <td colspan="5" class="text-center py-4 text-muted">No users found</td>
          </tr>`;
        return;
      }

      const rows = usersData.map(u => `
        <tr>
          <td>#US-${u.user_id}</td>
          <td>${escapeHtml(u.full_name)}</td>
          <td>${escapeHtml(u.email)}</td>
          <td>${escapeHtml(u.role)}</td>
          <td>
            <div class="d-flex gap-2">
              <button class="btn btn-warning btn-sm" onclick="editUser(${u.user_id})">
                <i class="fas fa-edit"></i>
              </button>
              <button class="btn btn-danger btn-sm" onclick="deleteUser(${u.user_id})">
                <i class="fas fa-trash"></i>
              </button>
            </div>
          </td>
        </tr>`).join('');

      document.getElementById('usersTable').innerHTML = rows;
    }

    function editUser(id) {
      const user = usersData.find(u => u.user_id == id);
      if (!user) return;

      const newRole = prompt(`Set new role for ${user.full_name} (event_host/customer/admin):`, user.role);
      if (!newRole || newRole === user.role) return;

      const fd = new FormData();
      fd.append('user_id', id);
      fd.append('role', newRole);

      fetch('backend/admin/update_user.php', {
        method: 'POST',
        body: fd
      })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            alert('User role updated successfully');
            fetchUsers();
          } else {
            alert('Error: ' + res.message);
          }
        });
    }

    function deleteUser(id) {
      if (!confirm('Are you sure you want to delete this user? This action cannot be undone.')) return;

      const fd = new FormData();
      fd.append('user_id', id);

      fetch('backend/admin/delete_user.php', {
        method: 'POST',
        body: fd
      })
        .then(r => r.json())
        .then(res => {
          if (res.success) {
            alert('User deleted successfully');
            fetchUsers();
          } else {
            alert('Error: ' + res.message);
          }
        });
    }

    // Helper functions
    function getStatusBadgeClass(status) {
      switch (status) {
        case 'approved': return 'status-approved';
        case 'pending': return 'status-pending';
        case 'rejected': return 'status-rejected';
        default: return 'bg-secondary';
      }
    }

    function capitalizeFirstLetter(string) {
      return string.charAt(0).toUpperCase() + string.slice(1);
    }

    function escapeHtml(unsafe) {
      if (!unsafe) return '';
      return unsafe.toString()
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', function () {
      fetchEvents();
      fetchUsers();

      // Add mobile sidebar toggle button
      const toggleBtn = document.createElement('button');
      toggleBtn.className = 'btn btn-primary d-lg-none';
      toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
      toggleBtn.style.position = 'fixed';
      toggleBtn.style.bottom = '20px';
      toggleBtn.style.right = '20px';
      toggleBtn.style.zIndex = '1050';
      toggleBtn.onclick = toggleSidebar;
      document.body.appendChild(toggleBtn);
    });
  </script>
</body>

</html>