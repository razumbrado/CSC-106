<?php
session_start();
if (isset($_SESSION['role'])) {
    header("Location: " . strtolower($_SESSION['role']) . "_dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | Online Service Request</title>
  <style>
    /* =====================================
       🌿 COLOR PALETTE & BASE VARIABLES
    ===================================== */
    :root {
      --green-light: #e8f5e9;
      --green-soft: #c8e6c9;
      --green-main: #43a047;
      --green-dark: #2e7d32;
      --green-accent: #66bb6a;
      --white: #ffffff;
      --text-dark: #1b1b1b;
      --border-color: #dcdcdc;
    }

    /* =====================================
       🌿 GLOBAL STYLES
    ===================================== */
    * {
      box-sizing: border-box;
    }

    body {
      font-family: "Poppins", sans-serif;
      background: var(--green-light);
      margin: 0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    header {
      background: rgba(5, 65, 30, 0.959);
      color: var(--white);
      text-align: center;
      padding: 15px 0;
      font-size: 1.6em;
      font-weight: 600;
      letter-spacing: 0.5px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    footer {
      background: rgba(5, 65, 30, 0.959);
      color: var(--white);
      text-align: center;
      padding: 12px 0;
      font-size: 0.9em;
      margin-top: auto;
      box-shadow: 0 -2px 8px rgba(0, 0, 0, 0.1);
    }

    /* =====================================
       🌿 LOGIN SECTION
    ===================================== */
    .login-container {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      background-color: rgba(204, 231, 215, 0.64);
    }

    .login-box {
      width: 100%;
      max-width: 360px;
      box-shadow: 0 10px 25px rgba(19, 77, 36, 0.29);
      display: flex;
      flex-direction: column;
      align-items: center;
      transition: all 0.3s ease;
      border-radius: 15px;
    }

    .login-box:hover {
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.18);
    }

    h2 {
      color: var(--green-dark);
      margin-bottom: 10px;
      font-weight: 600;
      text-align: center;
    }

    /* =====================================
       🌿 FORM FIELDS
    ===================================== */
    form {
      width: 100%;
      display: flex;
      flex-direction: column;
      gap: 15px;
      padding: 10px 40px 35px 40px;
      background: rgba(205, 247, 218, 0.46);         
      border-radius: 15px;
      border: 1px solid rgba(7, 54, 22, 0.46);
      box-shadow: 0 5px 10px rgba(91, 168, 120, 0.38);
    }

    input, select {
      padding: 12px 14px;
      font-size: 0.95em;
      border: 1px solid rgba(97, 141, 111, 0.46);
      border-radius: 8px;
      outline: none;
      width: 100%;
      transition: all 0.3s ease;
      background-color: rgba(180, 209, 189, 0.46);
      backdrop-filter: blur(10px);
    }

    input:focus, select:focus {
      border-color: var(--green-main);
      background-color: rgba(180, 209, 189, 0.46);
      box-shadow: 0 0 6px rgba(67, 160, 71, 0.3);
    }

    button {
      padding: 12px;
      background: linear-gradient(135deg, #09c35a, #14572d);
      color: var(--white);
      border: none;
      border-radius: 8px;
      font-size: 1em;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    button:hover {
      background: linear-gradient(135deg, #14572d, #09c35a);
      box-shadow: 0 0 15px rgba(0,255,100,0.4);
      transform: scale(1.03);
    }

    /* =====================================
       🌿 ERROR MESSAGE
    ===================================== */
    .error {
      color: #d32f2f;
      text-align: center;
      margin-bottom: 5px;
      background: #ffebee;
      border: 1px solid #ef9a9a;
      border-radius: 8px;
      padding: 8px;
      width: 100%;
      animation: fadeIn 0.4s ease-in-out;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-5px); }
      to { opacity: 1; transform: translateY(0); }
    }
  </style>
</head>
<body>
  <header>
    Online Service Request System
  </header>

  <div class="login-container">
    <div class="login-box">

      <form method="POST" action="personnel_login_process.php">
      <h2>Login</h2>
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <select name="role" required>
          <option value="" disabled selected>Select Role</option>
          <option value="Osas">Osas</option>
          <option value="Cashier">Cashier</option>
          <option value="ID_Production">ID_Production</option>
          <option value="Admin">Admin</option>
        </select>
        <button type="submit">Login</button>
        <?php if (isset($_GET['error'])): ?>
        <p class="error" id="error-msg"><?php echo htmlspecialchars($_GET['error']); ?></p>
      <?php endif; ?>
      </form>
    </div>
  </div>

  <footer>
    © <?php echo date("Y"); ?> Online Service Request System. All Rights Reserved.
  </footer>

  <script>
    // 🔹 Remove ?error=... from URL without reloading
    if (window.location.search.includes('error')) {
      const url = new URL(window.location.href);
      url.searchParams.delete('error');
      window.history.replaceState({}, document.title, url.pathname);
    }

  </script>
</body>
</html>
