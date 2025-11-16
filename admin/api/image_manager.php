<?php
require_once '../../config/config.php';

// Check if user is admin
if (!is_admin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'delete_gallery_image':
            $car_id = (int)($_POST['car_id'] ?? 0);
            $image_url = $_POST['image_url'] ?? '';
            
            if (!$car_id || !$image_url) {
                throw new Exception('Missing required parameters');
            }
            
            // Get current car data
            $query = "SELECT gallery FROM cars WHERE id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$car_id]);
            $car = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$car) {
                throw new Exception('Car not found');
            }
            
            // Parse gallery
            $gallery = json_decode($car['gallery'], true) ?: [];
            
            // Remove image from gallery
            $updated_gallery = array_filter($gallery, function($img) use ($image_url) {
                return $img['url'] !== $image_url;
            });
            
            // Update database
            $update_query = "UPDATE cars SET gallery = ? WHERE id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([json_encode(array_values($updated_gallery)), $car_id]);
            
            // Delete physical file
            $file_path = '../../' . $image_url;
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Image deleted successfully'
            ]);
            break;
            
        case 'reorder_gallery':
            $car_id = (int)($_POST['car_id'] ?? 0);
            $image_order = $_POST['image_order'] ?? [];
            
            if (!$car_id || !is_array($image_order)) {
                throw new Exception('Missing required parameters');
            }
            
            // Get current car data
            $query = "SELECT gallery FROM cars WHERE id = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$car_id]);
            $car = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$car) {
                throw new Exception('Car not found');
            }
            
            // Parse gallery
            $gallery = json_decode($car['gallery'], true) ?: [];
            
            // Reorder gallery based on provided order
            $reordered_gallery = [];
            foreach ($image_order as $url) {
                foreach ($gallery as $img) {
                    if ($img['url'] === $url) {
                        $reordered_gallery[] = $img;
                        break;
                    }
                }
            }
            
            // Update database
            $update_query = "UPDATE cars SET gallery = ? WHERE id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([json_encode($reordered_gallery), $car_id]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Gallery reordered successfully'
            ]);
            break;
            
        case 'get_image_info':
            $image_url = $_POST['image_url'] ?? '';
            
            if (!$image_url) {
                throw new Exception('Image URL required');
            }
            
            $file_path = '../../' . $image_url;
            
            if (!file_exists($file_path)) {
                throw new Exception('Image file not found');
            }
            
            $file_size = filesize($file_path);
            $image_info = getimagesize($file_path);
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'size' => $file_size,
                    'size_formatted' => formatBytes($file_size),
                    'width' => $image_info[0] ?? 0,
                    'height' => $image_info[1] ?? 0,
                    'mime_type' => $image_info['mime'] ?? 'unknown'
                ]
            ]);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function formatBytes($size, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
        $size /= 1024;
    }
    
    return round($size, $precision) . ' ' . $units[$i];
}
?>
