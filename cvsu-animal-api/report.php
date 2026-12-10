<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Report an Animal</title>

  <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>">

  <!-- Leaflet CSS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css">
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
  </nav>
</header>

<!-- Page Header -->
<section class="page-header">
  <h1>Report an Animal</h1>

  <p>
    Please provide as much detail as possible to help our team respond quickly and effectively.
  </p>
</section>

<main class="form-wrapper">

<form id="reportForm" method="POST" enctype="multipart/form-data">

<!-- Emergency -->
<div class="alert-box danger">
  <strong>Emergency?</strong>

  <p>
    If the animal is in immediate danger, please call the Veterinary Department before submitting this form.
  </p>
</div>

<!-- Animal Information -->
<div class="form-card">

<h3>Animal Information</h3>

<p>Tell us about the animal you found.</p>

<div class="form-grid">

<div>
<label>Animal Type *</label>

<input
type="text"
id="animalType"
name="animalType"
placeholder="e.g. Dog, Cat"
required>

</div>

<div>

<label>Condition *</label>

<select
id="condition"
name="condition"
required>

<option value="">Select condition</option>
<option>Injured</option>
<option>Sick</option>
<option>Weak</option>
<option>Aggressive</option>
<option>Dead</option>
<option>Other</option>

</select>

</div>

</div>

<label>Description *</label>

<textarea
id="description"
name="description"
placeholder="Describe the animal..."
required></textarea>

</div>

<!-- Photo -->

<div class="form-card">

<h3>Photo</h3>

<p>Upload a clear photo of the animal.</p>

<div class="upload-box">

<input
type="file"
id="photoUpload"
name="photo"
accept=".jpg,.jpeg,.png"
required>

<p>Click to upload a photo</p>

<small>PNG or JPG up to 10MB</small>

</div>

<div id="previewContainer" class="preview-container"></div>

</div>

<!-- Location -->

<div class="form-card">

<h3>Location</h3>

<p>Where did you find the animal?</p>

<div class="form-grid">

<div>

<label>Building / Area *</label>

<input
type="text"
id="buildingArea"
name="buildingArea"
placeholder="Science Building"
required>

</div>

<div>

<label>Specific Location *</label>

<input
type="text"
id="specificLocation"
name="specificLocation"
placeholder="Near Parking Lot"
required>

</div>

</div>

<div class="map-info">

    <p>
        <strong>Pinpoint the Incident Location:</strong>
        Use your current location or click the map
        to place a marker at the animal's location.
    </p>

</div>

<!-- Device GPS Location -->

<div class="gps-location-section">

    <button
        type="button"
        id="gpsLocationBtn"
        class="gps-location-btn">

        📍 Use My Current Location

    </button>

    <p
        id="gpsLocationStatus"
        class="gps-location-status"
        role="status"
        aria-live="polite">
    </p>

</div>

<!-- Interactive Map -->

<div id="map"></div>

<div class="coordinates-box">

<input
type="text"
id="coordinates"
name="coordinates"
readonly
required>

</div>

</div>

<!-- Reporter -->

<div class="form-card">

<h3>Reporter Information</h3>

<p>

Please provide your contact information. The Veterinary Department may contact you if additional information about the reported incident is needed.

</p>

<div>

<label>Full Name *</label>

<input
type="text"
id="reporterName"
name="reporterName"
placeholder="Juan Dela Cruz"
required>

</div>

<div class="form-grid">

<div>

<label>Email Address *</label>

<input
type="email"
id="email"
name="email"
placeholder="example@email.com"
required>

</div>

<div>

<label>Contact Number *</label>

<input
type="text"
id="phone"
name="phone"
placeholder="09XXXXXXXXX"
required>

</div>

</div>

</div>

<!-- Buttons -->

<div class="form-actions">

<a href="index.php" class="cancel-btn">

Cancel

</a>

<button
type="button"
id="submitBtn"
class="submit-btn">

Submit Report

</button>

</div>

</form>

</main>

<!-- Footer -->

<footer class="footer">

<p>

Campus Animal Care Platform

</p>

<p>

Veterinary Department

</p>

</footer>

<!-- Leaflet -->

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script src="js/report.js?v=<?= filemtime(__DIR__ . '/js/report.js') ?>"></script>

</body>
</html>