<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Student Registration - CSU Cabadbaran</title>
  <link rel="stylesheet" href="../CSS/student_register.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

  <header>
    <div class="logo">
      <h1>CSU Cabadbaran Campus</h1>
    </div>
    <nav>
      <a href="student_login.php">Login</a>
      <a href="student_register.php" class="active">Register</a>
    </nav>
  </header>

  <main>
    <div class="register-container">
      <h2>Student Registration</h2>
      <form action="" method="post">
        <div class="form-grid">
          <div>
            <label for="idNumber">ID Number</label>
            <input type="text" id="idNumber" name="idNumber">
          </div>
          <div>
            <label for="fname">First Name</label>
            <input type="text" id="fname" name="fname">
          </div>
          <div>
            <label for="lname">Last Name</label>
            <input type="text" id="lname" name="lname">
          </div>
          <div>
            <label for="mname">Middle Name (optional)</label>
            <input type="text" id="mname" name="mname">
          </div>
          <div>
            <label for="sex">Sex</label>
            <select id="sex" name="sex">
              <option value="">-- Select --</option>
              <option value="Male">Male</option>
              <option value="Female">Female</option>
            </select>
          </div>
          <div>
            <label for="email">Email</label>
            <input type="text" id="email" name="email">
          </div>
          <div>
          <label for="password">Password</label>
            <div class="password-container">
              <input type="password" id="password" name="password" placeholder="Password">
              <i class="fa-solid fa-eye" id="togglePassword"></i>
            </div>
            </div>
            <div>
            <label for="confirmPassword">Confirm Password</label>
            <div class="password-container">
              <input type="password" id="confirmPassword" placeholder="Confirm Password">
              <i class="fa-solid fa-eye" id="toggleConfirmPassword"></i>
            </div>
            </div>
          <div>
            <label for="address">Address</label>
            <input type="text" id="address" name="address">
          </div>
        </div>
        <button type="submit">Register</button>
      </form>
    </div>
  </main>

  <footer>
    <p>© 2025 Caraga State University - Cabadbaran Campus. All Rights Reserved.</p>
  </footer>

  <script src="../JS/student_register.js"></script>

</body>
</html>

