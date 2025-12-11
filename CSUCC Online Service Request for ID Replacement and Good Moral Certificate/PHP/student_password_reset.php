<?php
session_start();

// Check if student data is available from forgot password process
if (!isset($_SESSION['reset_student_data'])) {
    // Check if data is coming from sessionStorage (fallback)
    echo '<script>
        const studentData = sessionStorage.getItem("resetStudentData");
        if (!studentData) {
            window.location.href = "student_login.php";
        }
    </script>';
    $studentData = null;
} else {
    $studentData = $_SESSION['reset_student_data'];
    // NOTE: Do NOT clear session data here so questions persist across refresh.
    // unset($_SESSION['reset_student_data']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Security Questions Verification - CSU Cabadbaran</title>
  <link rel="stylesheet" href="../CSS/student_login.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .reset-container {
      max-width: 490px;
      margin: 1px auto;
      padding: 15px 25px;
      background: linear-gradient(135deg, rgba(166, 196, 174, 0.95), rgba(144, 238, 144, 0.95));
      border-radius: 12px;
      border: 2px solid rgba(5, 90, 48, 0.8);
      backdrop-filter: blur(8px);
      box-shadow: 0 0 20px rgba(0,0,0,0.25);
    }
    
    .reset-container h2 {
      text-align: center;
      color: #064909;
      margin-bottom: 5px;
      font-size: 1.2rem;
    }

    .reset-container .student-info {
      text-align: center;
      color: #2b542d;
      margin-bottom: 10px;
      font-size: 0.85rem;
      background: rgba(255, 255, 255, 0.3);
      padding: 4px;
      border-radius: 6px;
    }

    .instruction-text {
      text-align: center;
      color: #064909;
      margin-bottom: 0;
      font-size: 0.85rem;
      font-weight: 600;
      background: rgba(255, 255, 200, 0.4);
      padding: 5px;
      border-radius: 6px;
      border: 1px solid rgba(5, 90, 48, 0.2);
      transition: opacity 0.3s ease;
    }
    
    .question-group {
      margin-bottom: 1px;
    }
    
    .question-group label {
      display: block;
      margin-bottom: 1px;
      font-weight: 600;
      color: #064909;
    }
    
    .password-wrapper {
      position: relative;
      display: block;
      width: 100%;
    }
    
    .password-wrapper input {
      width: 100%;
      padding: 34px 40px 6px 10px;
      border: 2px solid rgba(5, 90, 48, 0.3);
      border-radius: 6px;
      font-size: 13px;
      box-sizing: border-box;
      background: rgba(255, 255, 255, 0.9);
      transition: border-color 0.3s;
      height: 35px;
    }
    
    .password-wrapper input:focus {
      outline: none;
      border-color: #4caf50;
      box-shadow: 0 0 8px rgba(76, 175, 80, 0.3);
    }
    
    .toggle-password {
      position: absolute;
      right: 12px;
      top: 0;
      bottom: 0;
      margin: auto;
      background: none;
      border: none;
      cursor: pointer;
      color: #455f3d;
      font-size: 16px;
      padding: 0;
      z-index: 10;
      height: 40px;
      width: 16px;
    }
    
    .error-message {
      color: #f44336;
      font-size: 15px;
      margin-top: 1px;
      display: none;
    }

    .btn-container {
      display: flex;
      gap: 15px;
      margin-top: 0;
    }

    .btn {
      flex: 1;
      padding: 6px 14px;
      border: none;
      border-radius: 6px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      height: 35px;
    }

    .btn-submit {
      background: linear-gradient(135deg, #14572d, #09c35a);
      color: white;
    }
    
    .btn-submit:hover {
      background: linear-gradient(135deg, #09c35a, #14572d);
      box-shadow: 0 0 15px rgba(0,255,100,0.4);
      transform: translateY(-2px);
    }
    
    .btn-submit:disabled {
      background: #ccc;
      cursor: not-allowed;
      transform: none;
      box-shadow: none;
    }
    
    .btn-cancel {
      background: #f44336;
      color: white;
    }
    
    .btn-cancel:hover {
      background: #da190b;
    }

    .success-message {
      background: #4caf50;
      color: white;
      padding: 8px;
      border-radius: 6px;
      margin-bottom: 12px;
      text-align: center;
      display: none;
    }

    .password-reset-section {
      display: none;
      margin-top: 12px;
      padding-top: 12px;
      border-top: 2px solid rgba(5, 90, 48, 0.3);
    }

    .password-reset-section h3 {
      color: #064909;
      margin-bottom: 10px;
      text-align: center;
    }
  </style>
</head>
<body>
  <header>
    <div class="logo">
      <h1>CSUCC Online Service Request</h1>
    </div>
    <nav>
      <a href="student_login.php" class="active">Login</a>
      <a href="student_register.php">Register</a>
    </nav>
  </header>

  <main>
    <div class="reset-container">
      <h2><i class="fas fa-shield-alt"></i> Verify Your Identity</h2>
      
      <div class="student-info" id="studentInfo">
        Loading student information...
      </div>

      <div class="success-message" id="successMessage">
        Security questions verified! Please set your new password.
      </div>

      <form id="securityQuestionsForm">
        <div id="questionsContainer">
          <!-- Questions will be loaded here -->
        </div>

        <div class="instruction-text">
          <strong>Answer at least 2 correct answers to proceed</strong>
        </div>

        <div class="btn-container">
          <button type="button" class="btn btn-cancel" id="cancelBtn">Cancel</button>
          <button type="submit" class="btn btn-submit" id="verifyBtn">Verify Answers</button>
        </div>
      </form>

      <div class="password-reset-section" id="passwordResetSection">
        <h3><i class="fas fa-key"></i> Set New Password</h3>
        <form id="passwordResetForm">
          <label for="newPassword">New Password:</label>
          <div class="password-wrapper">
            <input type="password" id="newPassword" name="newPassword" required minlength="8">
            <button type="button" class="toggle-password" onclick="togglePassword('newPassword')">
              <i class="fas fa-eye"></i>
            </button>
          </div>
          <div class="error-message" id="newPasswordError"></div>

          <label for="confirmPassword">Confirm New Password:</label>
          <div class="password-wrapper">
            <input type="password" id="confirmPassword" name="confirmPassword" required minlength="8">
            <button type="button" class="toggle-password" onclick="togglePassword('confirmPassword')">
              <i class="fas fa-eye"></i>
            </button>
          </div>
          <div class="error-message" id="confirmPasswordError"></div>

          <div class="btn-container">
            <button type="submit" class="btn btn-submit" id="resetBtn">Reset Password</button>
          </div>
        </form>
      </div>
    </div>
  </main>

  <footer>
    <p>© 2025 Caraga State University - Cabadbaran Campus. All Rights Reserved.</p>
  </footer>

  <script>
    let studentData = null;
    let correctAnswers = [];

    // Load student data
    function loadStudentData() {
      // Try session data first
      <?php if ($studentData): ?>
        studentData = <?php echo json_encode($studentData); ?>;
      <?php else: ?>
        // Fallback to sessionStorage
        const sessionData = sessionStorage.getItem("resetStudentData");
        if (sessionData) {
          studentData = JSON.parse(sessionData);
          // Do NOT remove sessionStorage here so refresh still works
          // sessionStorage.removeItem("resetStudentData");
        } else {
          window.location.href = "student_login.php";
          return;
        }
      <?php endif; ?>

      if (studentData) {
        displayStudentInfo();
        loadSecurityQuestions();
      }
    }

    function displayStudentInfo() {
      const infoDiv = document.getElementById('studentInfo');
      infoDiv.innerHTML = `
        <strong>Name:</strong> ${studentData.fname} ${studentData.lname}<br>
        <strong>ID:</strong> ${studentData.idNumber || studentData.id || ''}<br>
        <strong>Email:</strong> ${studentData.email}
      `;
    }

    function loadSecurityQuestions() {
      const container = document.getElementById('questionsContainer');
      correctAnswers = studentData.answers || [];
      
      (studentData.questions || []).forEach((question, index) => {
        const questionDiv = document.createElement('div');
        questionDiv.className = 'question-group';
        questionDiv.innerHTML = `
          <label for="answer${index + 1}">Security Question ${index + 1}: ${question}</label>
          <div class="password-wrapper">
            <input type="password" id="answer${index + 1}" name="answer${index + 1}" required>
            <button type="button" class="toggle-password" onclick="togglePassword('answer${index + 1}')">
              <i class="fas fa-eye"></i>
            </button>
          </div>
          <div class="error-message" id="answer${index + 1}Error"></div>
        `;
        container.appendChild(questionDiv);
      });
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

    function showFieldError(input, msg) {
      const errorId = input.id + 'Error';
      const errorBox = document.getElementById(errorId);
      if (errorBox) {
        errorBox.textContent = msg;
        errorBox.style.display = 'block';
      }
    }

    function hideFieldError(input) {
      const errorId = input.id + 'Error';
      const errorBox = document.getElementById(errorId);
      if (errorBox) {
        errorBox.style.display = 'none';
      }
    }

    // Handle security questions verification
    document.getElementById('securityQuestionsForm').addEventListener('submit', async (e) => {
      e.preventDefault();

      const answers = [];
      let hasError = false;

      // determine number of questions loaded
      const questionInputs = document.querySelectorAll('#questionsContainer input');

      questionInputs.forEach(input => {
        const ans = input.value.trim();
        if (!ans) {
          showFieldError(input, 'This field is required');
          hasError = true;
        } else {
          hideFieldError(input);
          answers.push(ans);
        }
      });

      if (hasError) return;

      const verifyBtn = document.getElementById('verifyBtn');
      verifyBtn.disabled = true;
      verifyBtn.textContent = 'Verifying...';

      // Send answers to server to verify (server-side verification is required for hashed answers)
      try {
        const response = await fetch('verify_security_answers.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ 
            studentId: studentData.id || studentData.idNumber || studentData.idNumber,
            answers: answers
          }),
        });

        const data = await response.json();

        if (data.success) {
          document.getElementById('successMessage').style.display = 'block';
          document.getElementById('passwordResetSection').style.display = 'block';
          document.getElementById('securityQuestionsForm').style.display = 'none';
        } else {
          // Clear any existing error messages first
          document.querySelectorAll('#questionsContainer .error-message').forEach(el => {
            el.textContent = '';
            el.style.display = 'none';
          });
          
          // Show error message below each incorrect answer
          if (data.incorrectAnswers && Array.isArray(data.incorrectAnswers)) {
            data.incorrectAnswers.forEach(index => {
              const input = document.getElementById(`answer${index + 1}`);
              if (input) {
                showFieldError(input, 'Incorrect answer');
              }
            });
          } else {
            // Fallback: show generic error on first input
            const firstInput = document.querySelector('#questionsContainer input');
            if (firstInput) showFieldError(firstInput, data.message || 'One or more answers are incorrect. Please try again.');
          }
        }
      } catch (err) {
        console.error('Verification error:', err);
        const firstInput = document.querySelector('#questionsContainer input');
        if (firstInput) showFieldError(firstInput, 'Verification failed. Please try again later.');
      } finally {
        verifyBtn.disabled = false;
        verifyBtn.textContent = 'Verify Answers';
      }
    });

    // Handle password reset
    document.getElementById('passwordResetForm').addEventListener('submit', async (e) => {
      e.preventDefault();

      const newPassword = document.getElementById('newPassword').value.trim();
      const confirmPassword = document.getElementById('confirmPassword').value.trim();

      let hasError = false;

      if (newPassword.length < 8) {
        showFieldError(document.getElementById('newPassword'), 'Password must be at least 8 characters long');
        hasError = true;
      } else {
        hideFieldError(document.getElementById('newPassword'));
      }

      if (confirmPassword !== newPassword) {
        showFieldError(document.getElementById('confirmPassword'), 'Passwords do not match');
        hasError = true;
      } else {
        hideFieldError(document.getElementById('confirmPassword'));
      }

      if (hasError) return;

      const resetBtn = document.getElementById('resetBtn');
      resetBtn.disabled = true;
      resetBtn.textContent = 'Resetting...';

      try {
        const response = await fetch('password_reset_process.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ 
            studentId: studentData.id || studentData.idNumber || studentData.idNumber, 
            newPassword: newPassword 
          }),
        });

        const data = await response.json();

        if (data.success) {
          // Clear session and optionally sessionStorage now that reset succeeded
          try { await fetch('clear_reset_session.php'); } catch(e) { /* non-blocking */ }

          alert('Password reset successful! Please login with your new password.');
          window.location.href = 'student_login.php';
        } else {
          alert('Password reset failed: ' + data.message);
        }
      } catch (err) {
        console.error('Password reset error:', err);
        alert('Something went wrong. Please try again.');
      } finally {
        resetBtn.disabled = false;
        resetBtn.textContent = 'Reset Password';
      }
    });

    // Cancel button
    document.getElementById('cancelBtn').addEventListener('click', () => {
      if (confirm('Are you sure you want to cancel? You will need to start over.')) {
        window.location.href = 'student_login.php';
      }
    });

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', loadStudentData);
  </script>
</body>
</html>