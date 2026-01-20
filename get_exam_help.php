<?php
require_once 'config.php';

header('Content-Type: application/json');

try {
    $conn = getDB();
    
    $semester = $_GET['semester'] ?? '';
    $subject = $_GET['subject'] ?? '';
    
    $where = [];
    $params = [];
    
    if (!empty($semester) && $semester !== 'all') {
        $where[] = "semester = ?";
        $params[] = $semester;
    }
    
    if (!empty($subject) && $subject !== 'all') {
        $where[] = "subject = ?";
        $params[] = $subject;
    }
    
    $where_clause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
    
    $stmt = $conn->prepare("SELECT * FROM exam_help $where_clause ORDER BY semester, subject");
    $stmt->execute($params);
    $exam_help = $stmt->fetchAll();
    
    // Group by semester
    $grouped = [];
    foreach ($exam_help as $item) {
        $semester = $item['semester'];
        if (!isset($grouped[$semester])) {
            $grouped[$semester] = [];
        }
        $grouped[$semester][] = $item;
    }
    
    echo json_encode([
        'success' => true,
        'exam_help' => $grouped,
        'count' => count($exam_help)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>