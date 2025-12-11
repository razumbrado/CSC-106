<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Student Login - CSU Cabadbaran</title>
  <link rel="stylesheet" href="../CSS/student_login.css">
</head>
<body>

  <header>
    <div class="logo">
      <h1>CSU Cabadbaran Campus</h1>
    </div>
    <nav>
      <a href="student_login.php" class="active">Login</a>
      <a href="student_register.php">Register</a>
    </nav>
  </header>

  <main>
    <div class="login-container">
      <h2>Student Login</h2>
      <form>
        <label for="idNumber">ID Number</label>
        <input type="text" id="idNumber" placeholder="Enter your ID number">

        <label for="password">Password</label>
        <input type="password" id="password" placeholder="Enter your password">

        <div class="options">
          <label><input type="checkbox" id="showPassword"> Show Password</label>
          <a href="#">Forgot Password?</a>
        </div>

        <button type="submit">Login</button>
      </form>
    </div>
  </main>

  <footer>
    <p>© 2025 Caraga State University - Cabadbaran Campus. All Rights Reserved.</p>
  </footer>

  <script src="../JS/student_login.js"></script>

</body>
</html>

