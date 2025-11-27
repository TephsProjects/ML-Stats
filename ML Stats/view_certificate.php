<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $userId = $_POST['user_id'];

    // Fetch user info
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        die("User not found.");
    }

    // Setup
    $fontPath = 'fonts/OvercameDemoRegular.ttf';
    $fontPath1= 'fonts/arial.ttf';
    $badgePath = 'assets/badge.png';

    if (!file_exists($fontPath)) {
        die("Font file not found at $fontPath");
    }

    // Load background image
    $imagePath = 'assets/certificate_background.jpg';
    $image = imagecreatefromjpeg($imagePath);

    // Check size
    $width = imagesx($image);
    $height = imagesy($image);

    // Colors
    $black = imagecolorallocate($image, 0, 0, 0);
    $gray = imagecolorallocate($image, 100, 100, 100);
    $blue = imagecolorallocate($image, 0, 102, 204);
    $white = imagecolorallocate($image, 255, 255, 255);

    // Border
    //imagesetthickness($image, 8);
    //imagerectangle($image, 20, 20, $width - 20, $height - 20, $black);

    // Title text
    $title = "CERTIFICATE OF PARTICIPATION";
    $titleFontSize = 40;
    $titleBox = imagettfbbox($titleFontSize, 0, $fontPath, $title);
    $titleWidth = $titleBox[2] - $titleBox[0];
    $titleX = ($width / 2) - ($titleWidth / 2) + 65; // Adjusted to give space for badge
    $titleY = 160;

    // Badge (if exists)
    if (file_exists($badgePath)) {
        $badge = imagecreatefrompng($badgePath);
        $badgeWidth = imagesx($badge);
        $badgeHeight = imagesy($badge);
        $badgeTargetHeight = 80;
        $badgeTargetWidth = intval($badgeWidth * ($badgeTargetHeight / $badgeHeight));

        $badgeResized = imagecreatetruecolor($badgeTargetWidth, $badgeTargetHeight);
        imagesavealpha($badgeResized, true);
        imagealphablending($badgeResized, false);
        $transparent = imagecolorallocatealpha($badgeResized, 0, 0, 0, 127);
        imagefill($badgeResized, 0, 0, $transparent);

        imagecopyresampled($badgeResized, $badge, 0, 0, 0, 0, $badgeTargetWidth, $badgeTargetHeight, $badgeWidth, $badgeHeight);

        $badgeX = $titleX - $badgeTargetWidth - 20;
        $badgeY = $titleY - $badgeTargetHeight + 10;
        imagecopy($image, $badgeResized, $badgeX, $badgeY, 0, 0, $badgeTargetWidth, $badgeTargetHeight);

        imagedestroy($badge);
        imagedestroy($badgeResized);
    }

    // Draw title
    imagettftext($image, $titleFontSize, 0, $titleX, $titleY, $white, $fontPath, $title);

    // Username centered
    $username = strtoupper($user['username']);
    $nameFontSize = 28;
    $nameBox = imagettfbbox($nameFontSize, 0, $fontPath, $username);
    $nameWidth = $nameBox[2] - $nameBox[0];
    $nameX = ($width / 2) - ($nameWidth / 2);
    $nameY = 300;
    imagettftext($image, $nameFontSize, 0, $nameX, $nameY, $white, $fontPath, $username);

    // Gratitude message
    $gratitude = "In recognition of your outstanding participation and talent";
    $message = "Thank you for showcasing your skill in the Mobile Legends Recruitment Program";
    $issueLine = "Issued on " . date("F d, Y");

    $messageFontSize = 18;

    $lines = [$gratitude, $message, $issueLine];
    $startY = 370;
    foreach ($lines as $i => $line) {
    $textBox = imagettfbbox($messageFontSize, 0, $fontPath, $line);
    $textWidth = $textBox[2] - $textBox[0];
    $textX = ($width / 2) - ($textWidth / 2);

    // Use Arial only for the issueLine
    $fontToUse = ($i === 2) ? $fontPath1 : $fontPath;

    // Recalculate text box using correct font for centering
    $textBox = imagettfbbox($messageFontSize, 0, $fontToUse, $line);
    $textWidth = $textBox[2] - $textBox[0];
    $textX = ($width / 2) - ($textWidth / 2);
    $textY = $startY + ($i * 40);

    imagettftext($image, $messageFontSize, 0, $textX, $textY, $white, $fontToUse, $line);
}

    // Footer
    $footer = "Mobile Legends Certificate System";
    $footerBox = imagettfbbox(16, 0, $fontPath, $footer);
    $footerWidth = $footerBox[2] - $footerBox[0];
    imagettftext($image, 16, 0, $width - $footerWidth - 40, $height - 40, $white, $fontPath, $footer);

    // Output
    header('Content-Type: image/jpeg');
    header('Content-Disposition: attachment; filename="certificate_' . $username . '.jpg"');
    imagejpeg($image);
    imagedestroy($image);
    exit;
} else {
    echo "Invalid request.";
}
?>
