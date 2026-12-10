<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Login</title>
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
      <a href="report.php">Report Animal</a>
    </nav>

  </header>


  <!-- LOGIN -->
  <div class="login-page">

    <div class="login-card">

      <div class="login-logo">❤</div>

      <h1>Admin Login</h1>

      <p>Veterinary Department Access Only</p>


      <!-- LOGIN FORM -->
      <form
        class="login-form"
        action="php/login_process.php"
        method="POST"
      >

        <div>

          <label>Username</label>

          <input
            type="text"
            name="username"
            placeholder="Enter username"
            required
          >

        </div>


        <div>

          <label>Password</label>

          <input
            type="password"
            name="password"
            placeholder="Enter password"
            required
          >

        </div>


        <button
          type="submit"
          class="login-btn"
        >
          Login
        </button>


        
          <?php

          $error = $_GET["error"] ?? "";

          if ($error === "1") {

              echo '<div class="error-message">
                  Invalid username or password.
              </div>';

          } elseif ($error === "2") {

              $retry = (int) ($_GET["retry"] ?? 900);

              $minutes = max(
                  1,
                  ceil($retry / 60)
              );

              echo '<div class="error-message">
                  Too many login attempts.
                  Please try again in approximately ' .
                  $minutes .
                  ' minute(s).
              </div>';

          } elseif ($error === "3") {

              echo '<div class="error-message">
                  Login service temporarily unavailable.
                  Please try again later.
              </div>';

          }

          ?>


      </form>


      <!-- LOGIN NOTE -->
      <div class="login-note">

        <small>
          Prototype Admin Access for Campus Animal Care Platform
        </small>

      </div>

    </div>

  </div>

</body>
</html>