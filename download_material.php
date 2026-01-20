<?php
require_once 'config.php';

if (isset($_GET['id'])) {
    $material_id = intval($_GET['id']);
    
    try {
        $conn = getDB();
        
        // Get material details
        $stmt = $conn->prepare("
            SELECT m.*, u.username as uploader_name 
            FROM materials m 
            LEFT JOIN users u ON m.uploader_id = u.id 
            WHERE m.id = ? AND m.status = 'approved'
        ");
        $stmt->execute([$material_id]);
        $material = $stmt->fetch();
        
        if (!$material) {
            die('Material not found or not approved');
        }
        
        $file_path = $material['file_path'];
        
        // Check if file exists
        if (!file_exists($file_path)) {
            die('File not found on server');
        }
        
        // Increment download count
        $conn->prepare("UPDATE materials SET downloads = downloads + 1 WHERE id = ?")
             ->execute([$material_id]);
        
        // Record download if user is logged in
        if (isLoggedIn()) {
            $conn->prepare("INSERT INTO downloads (material_id, user_id) VALUES (?, ?)")
                 ->execute([$material_id, $_SESSION['user_id']]);
        }
        
        // Set headers for download
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($material['file_name']) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($file_path));
        
        // Clear output buffer
        ob_clean();
        flush();
        
        // Read file
        readfile($file_path);
        exit;
        
    } catch (Exception $e) {
        die('Download failed: ' . $e->getMessage());
    }
} else {
    die('Invalid request');
}
?>