<?php
/**
 * Handle Design Saving and Print Validation
 */

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$designData = isset($_POST['design']) ? $_POST['design'] : '';

if (empty($designData)) {
    echo json_encode(['success' => false, 'message' => 'No design data received']);
    exit;
}

// 1. Basic Security: Remove data URL prefix
$designData = str_replace('data:image/png;base64,', '', $designData);
$designData = str_replace(' ', '+', $designData);
$decodedData = base64_decode($designData);

if (!$decodedData) {
    echo json_encode(['success' => false, 'message' => 'Failed to decode design data']);
    exit;
}

// 2. Create Uploads Directory if it doesn't exist
$uploadDir = __DIR__ . '/uploads/designs/';
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        throw new \RuntimeException(sprintf('Directory "%s" was not created', $uploadDir));
    }
}

// 3. Generate unique filename
$filename = 'tshirt_' . uniqid('', true) . '_' . time() . '.png';
$filepath = $uploadDir . $filename;

// 4. Save High-Res File
if (file_put_contents($filepath, $decodedData)) {
    
    // 5. Backend Image Processing with Imagick (if available)
    if (extension_loaded('imagick')) {
        try {
            $imagick = new Imagick($filepath);
            // Example: Trim whitespace, sharpen, or convert colorspace
            $imagick->trimImage(0);
            $imagick->setImageFormat('png');
            $imagick->writeImage($filepath);
        } catch (Exception $e) {
            // Log error but proceed
        }
    }
    
    // 6. Backend DPI / Resolution Validation (Server Side)
    // We use getimagesize to check the pixel dimensions
    $imageInfo = getimagesize($filepath);
    $width = $imageInfo[0];
    $height = $imageInfo[1];
    
    // Minimum requirement: e.g. 2400px width for a 20cm print at 300 DPI
    $minWidth = 1500; 
    
    if ($width < $minWidth) {
        // We still save it but could flag it for manual review
        $status = 'saved_low_res';
    } else {
        $status = 'saved_ready';
    }

    echo json_encode([
        'success' => true,
        'message' => 'Design saved successfully',
        'file' => $filename,
        'status' => $status,
        'dimensions' => ['w' => $width, 'h' => $height]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to write file to disk']);
}
