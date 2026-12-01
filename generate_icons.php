<?php
$sizes = [192, 512];
foreach ($sizes as $size) {
    $img = imagecreatetruecolor($size, $size);
    $bg = imagecolorallocate($img, 19, 27, 42); // #131B2A
    $fg = imagecolorallocate($img, 245, 158, 11); // #F59E0B (Amber)
    imagefill($img, 0, 0, $bg);
    
    // Draw a simple 'K' or store icon representation
    // Just a basic text or circle
    $centerX = $size / 2;
    $centerY = $size / 2;
    $radius = $size * 0.3;
    imagefilledellipse($img, $centerX, $centerY, $radius * 2, $radius * 2, $fg);
    
    imagepng($img, 'icon-' . $size . '.png');
    imagedestroy($img);
}
echo 'Icons generated.';
?>
