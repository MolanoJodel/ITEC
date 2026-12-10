<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Campus Animal Care</title>
  <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>">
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
      <a href="index.php">Home</a>
      <a href="report.php" class="active-btn">Report Animal</a>
      <a href="admin.php">Admin</a>
      <a href="track.php">Track Report</a>
    </nav>
  </header>

  <!-- Hero -->
  <section class="hero">
    <h1>Help Community Animals on Campus</h1>
    <p>
      Report injured or sick animals you encounter on campus. Our Veterinary Department
      team will respond quickly to provide care and assistance.
    </p>
    <a href="report.php" class="primary-btn">Submit a Report</a>
  </section>

  <!-- Emergency Alert -->
  <section class="container">
    <div class="alert-box warning">
      <strong>Emergency Situations</strong>
      <p>If you encounter an animal in immediate danger or requiring urgent care, please call 555-VET-HELP before submitting a report.</p>
    </div>
  </section>

  <!-- Feature Cards -->
  <section class="container cards-grid">
    <div class="card">
      <div class="icon green">📷</div>
      <h3>Upload Photos</h3>
      <p>Attach photos to help our team assess the animal's condition and identify the species.</p>
    </div>

    <div class="card">
      <div class="icon blue">📍</div>
      <h3>Location Tracking</h3>
      <p>Mark the exact location where you found the animal to help our team locate them quickly.</p>
    </div>

    <div class="card">
      <div class="icon purple">💜</div>
      <h3>Status Updates</h3>
      <p>Track the progress of your report from submission to resolution with real-time status updates.</p>
    </div>

    <div class="card">
      <div class="icon red">🩺</div>
      <h3>Quick Response</h3>
      <p>Our veterinary team reviews all reports and responds within hours to provide necessary care.</p>
    </div>

    <div class="card">
      <div class="icon indigo">🕒</div>
      <h3>Historical Records</h3>
      <p>All reports are maintained for future reference and help us identify patterns and trends.</p>
    </div>
  </section>

  <!-- How it Works -->
  <section class="container how-section">
    <h2>How It Works</h2>
    <div class="steps">
      <div class="step">
        <div class="step-circle">1</div>
        <h4>Spot an Animal</h4>
        <p>Encounter an injured or sick animal on campus</p>
      </div>
      <div class="step">
        <div class="step-circle">2</div>
        <h4>Submit Report</h4>
        <p>Fill out the form with photos and location details</p>
      </div>
      <div class="step">
        <div class="step-circle">3</div>
        <h4>Team Reviews</h4>
        <p>Veterinary team assesses and prioritizes the report</p>
      </div>
      <div class="step">
        <div class="step-circle">4</div>
        <h4>Care Provided</h4>
        <p>Animal receives necessary medical attention and care</p>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="footer">
    <p>Campus Animal Care Platform - Veterinary Department</p>
    <p>For emergencies, call: 555-VET-HELP</p>
  </footer>

</body>
</html>