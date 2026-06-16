<?php
// api/mood_history.php
header("Content-Type: application/json");

require_once 'koneksi.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$postData = json_decode(file_get_contents('php://input'), true);
if (!$postData) {
    $postData = $_POST;
}

if ($action === 'save') {
    $userId = (int)($postData['user_id'] ?? 0);
    $moodName = $postData['mood_name'] ?? ''; // e.g., 'Calm', 'Energetic'
    $note = $conn->real_escape_string($postData['note'] ?? '');

    if (!$userId || !$moodName) {
        echo json_encode(['status' => 'error', 'message' => 'User ID dan Mood Name diperlukan']);
        exit;
    }

    // Get mood_id
    $moodResult = $conn->query("SELECT mood_id FROM moods WHERE mood_name = '$moodName'");
    if ($moodResult->num_rows > 0) {
        $moodRow = $moodResult->fetch_assoc();
        $moodId = $moodRow['mood_id'];

        $sql = "INSERT INTO mood_history (user_id, mood_id, note) VALUES ($userId, $moodId, '$note')";
        if ($conn->query($sql) === TRUE) {
            echo json_encode(['status' => 'success', 'message' => 'Riwayat berhasil disimpan']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan riwayat: ' . $conn->error]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Mood tidak valid']);
    }
} 
elseif ($action === 'get') {
    $userId = (int)($_GET['user_id'] ?? 0);
    if (!$userId) {
        echo json_encode(['status' => 'error', 'message' => 'User ID diperlukan']);
        exit;
    }

    $sql = "SELECT mh.history_id, mh.scanned_at as date, m.mood_name as mood, m.color_hex as color, mh.note 
            FROM mood_history mh 
            JOIN moods m ON mh.mood_id = m.mood_id 
            WHERE mh.user_id = $userId 
            ORDER BY mh.scanned_at DESC";
            
    $result = $conn->query($sql);
    $history = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
    }
    
    echo json_encode(['status' => 'success', 'data' => $history]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Aksi tidak valid!']);
}

$conn->close();
?>
