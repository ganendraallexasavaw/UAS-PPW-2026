<?php
// api/user_profile.php
header("Content-Type: application/json");

require_once 'koneksi.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$postData = json_decode(file_get_contents('php://input'), true);
if (!$postData) {
    $postData = $_POST;
}

if ($action === 'get') {
    $userId = (int)($_GET['user_id'] ?? 0);
    if (!$userId) {
        echo json_encode(['status' => 'error', 'message' => 'User ID diperlukan']);
        exit;
    }

    $sql = "SELECT u.user_id, u.username, u.email, u.total_scans, s.dark_mode, s.auto_detect, s.language 
            FROM users u
            LEFT JOIN user_settings s ON u.user_id = s.user_id
            WHERE u.user_id = $userId";
            
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        echo json_encode(['status' => 'success', 'data' => $data]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User tidak ditemukan']);
    }
} 
elseif ($action === 'update_profile') {
    $userId = (int)($postData['user_id'] ?? 0);
    $username = $conn->real_escape_string($postData['username'] ?? '');
    $email = $conn->real_escape_string($postData['email'] ?? '');
    $password = $postData['password'] ?? ''; // Optional
    
    if (!$userId || empty($username) || empty($email)) {
        echo json_encode(['status' => 'error', 'message' => 'Data profil tidak lengkap']);
        exit;
    }

    $updateSql = "UPDATE users SET username = '$username', email = '$email'";
    
    if (!empty($password)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $updateSql .= ", password = '$hashedPassword'";
    }
    
    $updateSql .= " WHERE user_id = $userId";

    if ($conn->query($updateSql) === TRUE) {
        // Return updated user data
        $userData = [
            'id' => $userId,
            'name' => $username,
            'email' => $email
        ];
        echo json_encode(['status' => 'success', 'message' => 'Profil berhasil diperbarui', 'user' => $userData]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal memperbarui profil: ' . $conn->error]);
    }
}
elseif ($action === 'update_settings') {
    $userId = (int)($postData['user_id'] ?? 0);
    
    // Default values if not set
    $darkMode = isset($postData['dark_mode']) && $postData['dark_mode'] ? 1 : 0;
    $autoDetect = isset($postData['auto_detect']) && $postData['auto_detect'] ? 1 : 0;
    $language = $conn->real_escape_string($postData['language'] ?? 'en');
    
    if (!$userId) {
        echo json_encode(['status' => 'error', 'message' => 'User ID diperlukan']);
        exit;
    }

    $updateSql = "UPDATE user_settings SET dark_mode = $darkMode, auto_detect = $autoDetect, language = '$language' WHERE user_id = $userId";

    if ($conn->query($updateSql) === TRUE) {
        echo json_encode(['status' => 'success', 'message' => 'Pengaturan berhasil diperbarui']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal memperbarui pengaturan: ' . $conn->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Aksi tidak valid!']);
}

$conn->close();
?>
