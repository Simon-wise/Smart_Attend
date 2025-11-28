<?php
// test_qr.php - Test QR code generation
echo "<h1>QR Code Test</h1>";

$test_url = "http://localhost/qr-attendance-system/scan.php?token=test123";

// Test different QR code services
$services = [
    "QR Server" => "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($test_url),
    "QuickChart" => "https://quickchart.io/qr?size=200&text=" . urlencode($test_url),
    "Google Charts" => "https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=" . urlencode($test_url)
];

foreach ($services as $name => $url) {
    echo "<h3>$name</h3>";
    echo "<img src='$url' alt='$name QR Code' style='border: 1px solid #ccc; padding: 10px; margin: 10px;'>";
    echo "<p>URL: $url</p>";
    echo "<hr>";
}
?>