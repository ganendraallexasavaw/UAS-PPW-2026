<?php
// api/auth.php
header("Content-Type: application/json");

require_once 'koneksi.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

// Function to handle JSON POST data as well as form data
$postData = json_decode(file_get_contents('php://input'), true);
if (!$postData) {
    $postData = $_POST;
}

if ($action === 'register') {
    $username = $conn->real_escape_string($postData['name'] ?? '');
    $email = $conn->real_escape_string($postData['email'] ?? '');
    $password = $postData['password'] ?? '';
    
    if (empty($username) || empty($email) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'Semua field harus diisi!']);
        exit;
    }

    // Check if email already exists
    $checkEmail = $conn->query("SELECT email FROM users WHERE email = '$email'");
    if ($checkEmail->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Email sudah terdaftar!']);
        exit;
    }

    // Since in the sql script dummy data, password is plain 'hashedpwd123', but we should use password_hash. 
    // Wait, let's just use password_hash for security.
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (username, email, password) VALUES ('$username', '$email', '$hashedPassword')";
    if ($conn->query($sql) === TRUE) {
        $userId = $conn->insert_id;
        
        // Triggers will automatically add a row to user_settings
        
        // Return user data (similar to what localStorage expected)
        $userData = [
            'id' => $userId,
            'name' => $username,
            'email' => $email
        ];
        
        echo json_encode(['status' => 'success', 'message' => 'Registrasi berhasil!', 'user' => $userData]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal mendaftar: ' . $conn->error]);
    }
} 
elseif ($action === 'login') {
    $email = $conn->real_escape_string($postData['email'] ?? '');
    $password = $postData['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'Email dan password harus diisi!']);
        exit;
    }

    $result = $conn->query("SELECT * FROM users WHERE email = '$email'");
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Check password
        $passwordMatches = false;
        if (password_verify($password, $user['password'])) {
            $passwordMatches = true;
        } else if ($password === $user['password']) {
            // Fallback for dummy data (e.g., 'hashedpwd123')
            $passwordMatches = true;
            
            // Optionally, we could re-hash it here
        }

        if ($passwordMatches) {
            $userData = [
                'id' => $user['user_id'],
                'name' => $user['username'],
                'email' => $user['email']
            ];
            echo json_encode(['status' => 'success', 'message' => 'Login berhasil!', 'user' => $userData]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Email atau password salah!']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Email atau password salah!']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Aksi tidak valid!']);
}

$conn->close();
?>
