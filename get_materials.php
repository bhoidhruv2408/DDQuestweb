<?php
require_once 'config.php';

header('Content-Type: application/json');

try {
    $conn = getDB();
    
    // Get parameters
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = intval($_GET['limit'] ?? 12);
    $offset = ($page - 1) * $limit;
    
    $semester = $_GET['semester'] ?? '';
    $subject = $_GET['subject'] ?? '';
    $type = $_GET['type'] ?? '';
    $search = $_GET['search'] ?? '';
    $sort = $_GET['sort'] ?? 'newest';
    
    // Build query
    $where = ["m.status = 'approved'"];
    $params = [];
    
    if (!empty($semester) && $semester !== 'all') {
        $where[] = "m.semester = ?";
        $params[] = $semester;
    }
    
    if (!empty($subject) && $subject !== 'all') {
        $where[] = "m.subject = ?";
        $params[] = $subject;
    }
    
    if (!empty($type) && $type !== 'all') {
        $where[] = "m.type = ?";
        $params[] = $type;
    }
    
    if (!empty($search)) {
        $where[] = "(m.title LIKE ? OR m.description LIKE ? OR m.subject LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    $where_clause = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
    
    // Build sort order
    $sort_orders = [
        'newest' => 'm.uploaded_at DESC',
        'oldest' => 'm.uploaded_at ASC',
        'popular' => 'm.downloads DESC',
        'rating' => 'm.rating DESC'
    ];
    $order_by = $sort_orders[$sort] ?? 'm.uploaded_at DESC';
    
    // Count total materials
    $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM materials m $where_clause");
    $count_stmt->execute($params);
    $total_count = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_count / $limit);
    
    // Get materials
    $sql = "
        SELECT m.*, 
               u.username as uploader_name,
               COALESCE(AVG(c.rating), 0) as avg_rating,
               COUNT(DISTINCT c.id) as rating_count,
               COUNT(DISTINCT d.id) as download_count
        FROM materials m
        LEFT JOIN users u ON m.uploader_id = u.id
        LEFT JOIN comments c ON m.id = c.material_id
        LEFT JOIN downloads d ON m.id = d.material_id
        $where_clause
        GROUP BY m.id
        ORDER BY $order_by
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $materials = $stmt->fetchAll();
    
    // Format response
    foreach ($materials as &$material) {
        $material['file_size_formatted'] = formatFileSize($material['file_size']);
        $material['file_icon'] = getFileIcon($material['file_type']);
        $material['uploaded_at_formatted'] = date('M d, Y', strtotime($material['uploaded_at']));
        $material['avg_rating'] = round($material['avg_rating'], 1);
        $material['download_url'] = "download_material.php?id=" . $material['id'];
        
        // Truncate description
        if (strlen($material['description']) > 150) {
            $material['description'] = substr($material['description'], 0, 150) . '...';
        }
    }
    
    echo json_encode([
        'success' => true,
        'materials' => $materials,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_items' => $total_count,
            'items_per_page' => $limit
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>