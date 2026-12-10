
<?php

require_once __DIR__ . "/php/session_config.php";

// Prevent caching of the admin dashboard
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");

// ==========================
// CHECK ADMIN AUTHENTICATION
// ==========================

if (!isAdminAuthenticated()) {

    header("Location: login.php");
    exit;

}

// ==========================
// CSRF TOKEN
// ==========================

if (empty($_SESSION["csrf_token"])) {

    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta
    name="csrf-token"
    content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>">

  <!-- Leaflet CSS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
</head>
<body>

  
<!-- Navbar -->
<header class="navbar">

  <div class="logo-section">
    <div class="logo-box">❤</div>

    <div>
      <h2>Campus Animal Care</h2>
      <p>Community Animal Reporting Platform</p>
    </div>
  </div>

  <nav>

    <a href="index.php">Back to Home</a>

    <!-- Secure Logout -->
    <form action="php/logout.php"
          method="POST"
          class="logout-form">

      <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars(
          $_SESSION['csrf_token'],
          ENT_QUOTES,
          'UTF-8'
        ) ?>"
      >

      <button type="submit" class="logout-link">
        Logout
      </button>

    </form>

  </nav>

</header>


  <!-- Page Title -->
  <section class="dashboard-header container">
    <h1>Admin Dashboard</h1>
    <p>Veterinary Department - Animal Incident Reports</p>
  </section>

 
<!-- Stats -->
<section class="container stats-grid">

  <div class="stat-card blue">
    <h3>Total Reports</h3>
    <p id="totalReports">0</p>
  </div>

  <div class="stat-card yellow">
    <h3>Pending</h3>
    <p id="pendingReports">0</p>
  </div>

  <div class="stat-card verified">
    <h3>Verified</h3>
    <p id="verifiedReports">0</p>
  </div>

  <div class="stat-card purple">
    <h3>In Progress</h3>
    <p id="progressReports">0</p>
  </div>

<div class="stat-card green">
  <h3>Resolved</h3>
  <p id="resolvedReports">0</p>
</div>

<!-- Archived Reports Statistics -->
<div class="stat-card archived">
  <h3>Archived</h3>
  <p id="archivedReports">0</p>
</div>

</section>


  <!-- INCIDENT MAP -->
  <section class="container">
    <div class="map-card">
      <div class="map-card-header">
        <h2>Campus Incident Map</h2>
        <p>Monitor where reported animal incidents occurred on campus</p>
      </div>
      <div id="adminMap"></div>
    </div>
  </section>

  <!-- Search -->

<!-- Report Navigation Tabs -->
<section class="container report-tabs-section">

  <div class="report-tabs">

    <button
      type="button"
      id="activeReportsTab"
      class="report-tab active"
      aria-pressed="true"
    >
      Active Reports
    </button>

    <button
      type="button"
      id="archivedReportsTab"
      class="report-tab"
      aria-pressed="false"
    >
      Archived Reports
    </button>

  </div>

</section>

<!-- Search -->
<section class="container search-section">

  <input
    type="text"
    id="searchInput"
    placeholder="Search by animal type, location, building..."
  />

</section>


  <!-- Reports -->
  <section class="container">
    <div id="reportsContainer" class="reports-container"></div>
  </section>

  <!-- VIEW DETAILS MODAL -->
  <div id="detailsModal" class="modal hidden">
    <div class="modal-content">
      <div class="modal-header">
        <h2>Report Details</h2>
        <button id="closeModalBtn" class="close-btn">&times;</button>
      </div>

      <div id="modalBody" class="modal-body"></div>
    </div>
  </div>

  <!-- Footer -->
  <footer class="footer">
    <p>Campus Animal Care Platform - Veterinary Department</p>
    <p>For emergencies, call: 555 VET-HELP</p>
  </footer>

  <!-- Leaflet JS -->
  <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script src="js/admin.js?v=<?= filemtime(__DIR__ . '/js/admin.js') ?>"></script>

</body>
</html>