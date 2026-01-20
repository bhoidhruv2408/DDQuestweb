<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    try {
        requireLogin();
        
        // Validate form data
        $title = sanitize($_POST['title'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $semester = intval($_POST['semester'] ?? 0);
        $subject = sanitize($_POST['subject'] ?? '');
        $type = sanitize($_POST['type'] ?? 'notes');
        
        if (empty($title) || empty($semester) || empty($subject) || empty($type)) {
            throw new Exception('All required fields must be filled');
        }
        
        // Handle file upload
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Please select a valid file');
        }
        
        $file = $_FILES['file'];
        
        // Validate file size
        if ($file['size'] > MAX_FILE_SIZE) {
            throw new Exception('File size must be less than ' . formatFileSize(MAX_FILE_SIZE));
        }
        
        // Validate file type
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($file_ext, ALLOWED_TYPES)) {
            throw new Exception('Allowed file types: ' . implode(', ', ALLOWED_TYPES));
        }
        
        // Create upload directory if not exists
        $upload_dir = UPLOAD_DIR;
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Generate unique filename
        $unique_name = uniqid() . '_' . time() . '.' . $file_ext;
        $file_path = $upload_dir . $unique_name;
        $file_name = basename($file['name']);
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $file_path)) {
            throw new Exception('Failed to upload file. Please try again.');
        }
        
        // Insert into database
        $conn = getDB();
        $stmt = $conn->prepare("INSERT INTO materials 
            (title, description, file_path, file_name, file_type, file_size, semester, subject, type, uploader_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $title,
            $description,
            $file_path,
            $file_name,
            $file_ext,
            $file['size'],
            $semester,
            $subject,
            $type,
            $_SESSION['user_id']
        ]);
        
        $material_id = $conn->lastInsertId();
        
        $response['success'] = true;
        $response['message'] = 'Material uploaded successfully!';
        $response['material_id'] = $material_id;
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}
?>