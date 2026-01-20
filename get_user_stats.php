<?php
require_once 'config.php';

header('Content-Type: application/json');

requireLogin();

try {
    $user_id = $_SESSION['user_id'];
    $conn = getDB();
    
    // Get user uploads count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as uploads_count,
               SUM(downloads) as total_downloads,
               COALESCE(AVG(rating), 0) as avg_rating
        FROM materials 
        WHERE uploader_id = ?
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
    
    // Get recent uploads
    $stmt = $conn->prepare("
        SELECT * FROM materials 
        WHERE uploader_id = ? 
        ORDER BY uploaded_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$user_id]);
    $recent_uploads = $stmt->fetchAll();
    
    // Format recent uploads
    foreach ($recent_uploads as &$upload) {
        $upload['file_icon'] = getFileIcon($upload['file_type']);
        $upload['uploaded_at_formatted'] = date('M d, Y', strtotime($upload['uploaded_at']));
    }
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'uploads' => $stats['uploads_count'] ?? 0,
            'total_downloads' => $stats['total_downloads'] ?? 0,
            'avg_rating' => round($stats['avg_rating'] ?? 0, 1)
        ],
        'recent_uploads' => $recent_uploads
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>