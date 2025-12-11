<?php
session_start();

// Check if user came from registration
if (!isset($_SESSION['temp_registration_data'])) {
    header("Location: student_register.php");
    exit();
}

// Get temporary registration data
$temp_data = $_SESSION['temp_registration_data'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Security Questions - CSU Cabadbaran</title>
  <link rel="stylesheet" href="../CSS/student_security_questions.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .security-questions-container {
      max-width: 600px;
      margin: 20px auto;
      padding: 20px;
      border-radius: 10px;/* make it wider on large screens */
  background: linear-gradient(145deg, rgba(255, 255, 255, 0.95), rgba(240, 255, 240, 0.9));
  border: 1px solid rgba(5, 90, 48, 0.1);
  backdrop-filter: blur(20px);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08), 
              0 2px 8px rgba(5, 90, 48, 0.1),
              inset 0 1px 0 rgba(255, 255, 255, 0.8);
  position: relative;
  overflow: hidden; 
    }
    
    .security-questions-container::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(90deg, #14572d, #09c35a, #14572d);
  background-size: 200% 100%;
  animation: shimmer 3s ease-in-out infinite;
}

@keyframes shimmer {
  0% { background-position: -200% 0; }
  100% { background-position: 200% 0; }
}

.security-questions-container h2 {
  text-align: center;
  margin-bottom: 18px;
  font-size: 1.6rem;
  letter-spacing: 2px;
  color: #0a3d2a;
  font-weight: 700;
  text-transform: uppercase;
  position: relative;
  padding-bottom: 10px;
}

.security-question-container h2::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 50%;
  transform: translateX(-50%);
  width: 60px;
  height: 3px;
  background: linear-gradient(90deg, #14572d, #09c35a);
  border-radius: 2px;
}

   .security-questions-container p {
    text-align: center;
    color: #2b542dff;
    margin-bottom: 10px;
    font-size: 0.9rem;
   }
    
    .question-group {
      margin-bottom: 15px;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 15px;
      align-items: start;
    }
    
    .question-group label {
      display: block;
      margin-bottom: 5px;
      font-weight: 500;
      color: #333;
    }
    
    .question-group .question-column {
      display: flex;
      flex-direction: column;
    }
    
    .question-group .answer-column {
      display: flex;
      flex-direction: column;
    }
    
    .password-wrapper {
      position: relative;
      display: block;
      width: 100%;
    }
    
    .password-wrapper input {
      width: 100%;
      padding: 12px 40px 8px 8px;
      font-size: 16px;
      box-sizing: border-box;
      color: #333;
    }
    
    .toggle-password {
      position: absolute;
      right: 10px;
      top: 1%;
      background: none;
      border: none;
      cursor: pointer;
      color: #455f3d;
      font-size: 16px;
      padding: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 10;
      width: 30px;
      height: 1px;
    }
    
    .question-group select,
    .question-group input {
      width: 100%;
      padding: 8px;
      border: 1px solid #20680aff;
      border-radius: 8px;
      font-size: 16px;
      box-sizing: border-box;
      color: #333;
    }
    
    .question-group select:focus,
    .question-group input:focus {
      outline: none;
      border-color: #4caf50;
    }
    
    .btn-container {
      display: flex;
      gap: 15px;
      margin-top: 20px;
    }

    
    .btn {
      flex: 1;
      padding: 10px 16px;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      cursor: pointer;
      transition: background-color 0.3s;
    }

    .btn-submit {
      background: linear-gradient(135deg, #14572d, #09c35a);
      color: white;
      transition: all 0.3s ease;
    }
    
    .btn-submit:hover {
      background: linear-gradient(135deg, #09c35a, #14572d);
      box-shadow: 0 0 15px rgba(0,255,100,0.4);
      transform: scale(1.03);
    }
    
    .btn-back {
      background: #f44336;
      color: white;
    }
    
    .btn-back:hover {
      background: #da190b;
    }
    
    .info-text {
      text-align: center;
      color: #666;
      margin-bottom: 20px;
      font-style: italic;
    }
    
    .error-message {
      color: #f44336;
      font-size: 15px;
      margin-top: 1px;
      display: none;
    }

    footer {
      margin-top: auto;
      background: rgba(5, 65, 30, 0.959);
      text-align: center;
      padding: 15px;
      font-size: 0.9rem;
      box-shadow: 0 -2px 8px rgba(0,0,0,0.3);
}
  </style>
</head>
<body>

  <header>
    <div class="logo">
      <h1>CSUCC Online Service Request</h1>
    </div>
    <nav>
      <a href="student_login.php">Login</a>
      <a href="student_register.php" class="active">Register</a>
    </nav>
  </header>

  <main>
    <?php if (isset($_GET['error'])): ?>
      <div class="error-container" style="background: #ffebee; color: #c62828; padding: 15px; margin: 20px auto; max-width: 600px; border-radius: 5px; border-left: 4px solid #c62828;">
        <?php if ($_GET['error'] === 'duplicate_id'): ?>
          <strong>Registration Error:</strong><br>
          This ID number is already registered. Please use a different ID number or contact support.
        <?php elseif ($_GET['error'] === 'database_error'): ?>
          <strong>Registration Error:</strong><br>
          A database error occurred. Please try again later or contact support.
        <?php else: ?>
          <strong>Registration Error:</strong><br>
          An error occurred during registration. Please try again.
        <?php endif; ?>
      </div>
    <?php endif; ?>
    
    <div class="security-questions-container">
      <h2><i class="fas fa-shield-alt"></i> Security Questions Setup</h2>
      
      <p class="info-text">
        Please answer three security questions. These will be used to verify your identity if you forget your password.
      </p>

      <form id="securityQuestionsForm" method="POST" action="student_register_insert.php">
        <!-- Hidden fields with registration data -->
        <input type="hidden" name="idNumber" value="<?php echo htmlspecialchars($temp_data['idNumber']); ?>">
        <input type="hidden" name="fname" value="<?php echo htmlspecialchars($temp_data['fname']); ?>">
        <input type="hidden" name="lname" value="<?php echo htmlspecialchars($temp_data['lname']); ?>">
        <input type="hidden" name="mname" value="<?php echo htmlspecialchars($temp_data['mname']); ?>">
        <input type="hidden" name="sex" value="<?php echo htmlspecialchars($temp_data['sex']); ?>">
        <input type="hidden" name="email" value="<?php echo htmlspecialchars($temp_data['email']); ?>">
        <input type="hidden" name="password" value="<?php echo htmlspecialchars($temp_data['password']); ?>">
        <input type="hidden" name="address" value="<?php echo htmlspecialchars($temp_data['address']); ?>">

        <div class="question-group">
          <div class="question-column">
            <label for="question1">Security Question 1 *</label>
            <select name="question1" id="question1" required>
              <option value="">Select a security question</option>
              <option value="What was your first pet's name?">What was your first pet's name?</option>
              <option value="What is your mother's maiden name?">What is your mother's maiden name?</option>
              <option value="What elementary school did you attend?">What elementary school did you attend?</option>
            </select>
          </div>
          <div class="answer-column">
            <label for="answer1">Answer 1 *</label>
            <div class="password-wrapper">
              <input type="password" name="answer1" id="answer1" required>
              <button type="button" class="toggle-password" onclick="togglePassword('answer1')">
                <i class="fas fa-eye"></i>
              </button>
            </div>
            <div class="error-message" id="answer1-error">Please provide an answer</div>
          </div>
        </div>

        <div class="question-group">
          <div class="question-column">
            <label for="question2">Security Question 2 *</label>
            <select name="question2" id="question2" required>
              <option value="">Select a security question</option>
              <option value="What is your favorite teacher's name?">What is your favorite teacher's name?</option>
              <option value="What is your best friend's name?">What is your best friend's name?</option>
              <option value="What was your first car?">What was your first car?</option>
            </select>
          </div>
          <div class="answer-column">
            <label for="answer2">Answer 2 *</label>
            <div class="password-wrapper">
              <input type="password" name="answer2" id="answer2" required>
              <button type="button" class="toggle-password" onclick="togglePassword('answer2')">
                <i class="fas fa-eye"></i>
              </button>
            </div>
            <div class="error-message" id="answer2-error">Please provide an answer</div>
          </div>
        </div>

        <div class="question-group">
          <div class="question-column">
            <label for="question3">Security Question 3 *</label>
            <select name="question3" id="question3" required>
              <option value="">Select a security question</option>
              <option value="What is your favorite movie?">What is your favorite movie?</option>
              <option value="What is your favorite book?">What is your favorite book?</option>
              <option value="What is your favorite sport?">What is your favorite sport?</option>
            </select>
          </div>
          <div class="answer-column">
            <label for="answer3">Answer 3 *</label>
            <div class="password-wrapper">
              <input type="password" name="answer3" id="answer3" required>
              <button type="button" class="toggle-password" onclick="togglePassword('answer3')">
                <i class="fas fa-eye"></i>
              </button>
            </div>
            <div class="error-message" id="answer3-error">Please provide an answer</div>
          </div>
        </div>

        <div class="btn-container">
          <button type="button" class="btn btn-back" onclick="goBack()">
            Back to Registration
          </button>
          <button type="submit" class="btn btn-submit">
            Complete Registration
          </button>
        </div>
      </form>
    </div>
  </main>

    <footer>
    <p> 2025 Caraga State University - Cabadbaran Campus. All Rights Reserved.</p>
  </footer>

  <script>
    function goBack() {
      if (confirm('Are you sure you want to go back? Your registration data will be lost.')) {
        window.location.href = 'student_register.php';
      }
    }

    function togglePassword(fieldId) {
      const input = document.getElementById(fieldId);
      const icon = input.nextElementSibling.querySelector('i');
      
      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
      } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
      }
    }

    // Prevent duplicate question selection and handle form submission via AJAX
    document.getElementById('securityQuestionsForm').addEventListener('submit', function(e) {
      e.preventDefault(); // Prevent default form submission
      
      const question1 = document.getElementById('question1').value;
      const question2 = document.getElementById('question2').value;
      const question3 = document.getElementById('question3').value;
      
      // Check for duplicate questions
      if (question1 === question2 || question1 === question3 || question2 === question3) {
        alert('Please select different security questions for each field.');
        return false;
      }
      
      // Check if all answers are provided
      const answer1 = document.getElementById('answer1').value.trim();
      const answer2 = document.getElementById('answer2').value.trim();
      const answer3 = document.getElementById('answer3').value.trim();
      
      if (!answer1 || !answer2 || !answer3) {
        alert('Please provide answers for all security questions.');
        return false;
      }
      
      // Submit form via AJAX
      const formData = new FormData(this);
      
      fetch('student_register_insert.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.text())
      .then(data => {
        // Show success alert
        alert('Registration successful! Please login with your credentials');
        // Redirect to login page after alert
        window.location.href = 'student_login.php';
      })
      .catch(error => {
        console.error('Error:', error);
        alert('Registration failed. Please try again.');
      });
      
      return false;
    });
  </script>

</body>
</html>