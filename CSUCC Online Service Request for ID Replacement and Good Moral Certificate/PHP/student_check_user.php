<?php
include "db_connect.php"; // make sure correct file name (connect_db.php)

if (isset($_POST['idNumber'])) {
    $id = $conn->real_escape_string($_POST['idNumber']);
    $sql = "SELECT idNumber FROM students WHERE idNumber = '$id'";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        echo "id_exists";
    } else {
        echo "id_available";
    }
    $result->free();
}

if (isset($_POST['email'])) {
    $email = $conn->real_escape_string($_POST['email']);
    $sql = "SELECT email FROM students WHERE email = '$email'";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        echo "email_exists";
    } else {
        echo "email_available";
    }
    $result->free();
}

$conn->close();
?>
