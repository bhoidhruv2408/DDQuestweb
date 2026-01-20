<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    try {
        requireLogin();
        
        $material_id = intval($_POST['material_id']);
        
        $conn = getDB();
        
        // Check if user owns the material or is admin
        $stmt = $conn->prepare("SELECT * FROM materials WHERE id = ?");
        $stmt->execute([$material_id]);
        $material = $stmt->fetch();
        
        if (!$material) {
            throw new Exception('Material not found');
        }
        
        if ($material['uploader_id'] != $_SESSION['user_id'] && $_SESSION['role'] !== 'admin') {
            throw new Exception('You are not authorized to delete this material');
        }
        
        // Delete file
        if (file_exists($material['file_path'])) {
            unlink($material['file_path']);
        }
        
        // Delete from database
        $stmt = $conn->prepare("DELETE FROM materials WHERE id = ?");
        $stmt->execute([$material_id]);
        
        $response['success'] = true;
        $response['message'] = 'Material deleted successfully';
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}
?>