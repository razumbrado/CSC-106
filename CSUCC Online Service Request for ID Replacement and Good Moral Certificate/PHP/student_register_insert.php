<?php
include "db_connect.php"; // make sure this file sets up $conn properly

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $idNumber = $conn->real_escape_string($_POST['idNumber']);
    $fname = $conn->real_escape_string($_POST['fname']);
    $lname = $conn->real_escape_string($_POST['lname']);
    $mname = $conn->real_escape_string($_POST['mname']);
    $sex = $conn->real_escape_string($_POST['sex']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password']; // don't escape raw password
    $address = $conn->real_escape_string($_POST['address']);

    // Hash the password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO students (idNumber, firstName, lastName, middleName, sex, email, password, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $idNumber, $fname, $lname, $mname, $sex, $email, $hashedPassword, $address);

    if ($stmt->execute()) {
        echo "success";
    } else {
        echo "error";
    }

    $stmt->close();
    $conn->close();
}
?>
