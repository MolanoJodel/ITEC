<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Track Report</title>

  <link rel="stylesheet" href="css/style.css"/>
</head>
<body>

  <!-- NAVBAR -->
  <header class="navbar">
    <div class="logo-section">
      <div class="logo-box">🐾</div>
      <div>
        <h2>Animal Incident Reporting</h2>
        <p>CvSU Campus</p>
      </div>
    </div>

    <nav>
      <a href="index.php">Home</a>
      <a href="report.php">Report Incident</a>
      <a href="track.php" class="active-btn">Track Report</a>
    </nav>
  </header>

  <!-- PAGE HEADER -->
  <section class="page-header">
    <h1>Track Your Report</h1>
    <p>
      Enter your Report ID to check the current status of your submitted incident report.
    </p>
  </section>

  <!-- TRACK SECTION -->
  <div class="form-wrapper">

    <div class="form-card">

      <label>Report ID</label>
      <input
          type="text"
          id="trackInput"
          placeholder="Enter Report ID">

      <div style="margin-top:20px;">
        <button class="submit-btn" id="trackBtn">
          Check Status
        </button>
      </div>

    </div>

    <!-- RESULT -->
    <div class="form-card hidden" id="resultCard">
      <h3>Report Status</h3>

      <div id="resultContent"></div>
    </div>

  </div>

  <script src="js/track.js"></script>
</body>
</html>