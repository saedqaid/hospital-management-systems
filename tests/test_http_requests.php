<?php
/**
 * Test HTTP request to HMS routes via cURL
 */

function testRoute($url, $cookieFile) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $httpCode, 'body' => $response];
}

$cookieFile = tempnam(sys_get_temp_dir(), 'hms_cookie');

// 1. Get login page to fetch CSRF token
$loginPage = testRoute('http://localhost/hms/login', $cookieFile);
preg_match('/name="csrf_token" value="([^"]+)"/', $loginPage['body'], $matches);
$csrfToken = $matches[1] ?? '';

// 2. Perform Login POST
$ch = curl_init('http://localhost/hms/login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'email' => 'admin@hms.local',
    'password' => 'Admin@123',
    'csrf_token' => $csrfToken
]));
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_exec($ch);
curl_close($ch);

// 3. Test /emergency, /surgeries, /insurance
$routes = [
    '/emergency' => 'قسم الطوارئ والفرز',
    '/surgeries' => 'جدول غرف العمليات الجراحية',
    '/insurance' => 'إدارة مطالبات التأمين الصحي'
];

$allPassed = true;
foreach ($routes as $route => $expectedText) {
    $res = testRoute('http://localhost/hms' . $route, $cookieFile);
    $containsText = mb_strpos($res['body'], $expectedText) !== false;
    $noFatal = mb_strpos($res['body'], 'Fatal error') === false;

    if ($res['code'] === 200 && $containsText && $noFatal) {
        echo "  ✅ HTTP 200 OK: {$route} (Rendered perfectly without errors)\n";
    } else {
        echo "  ❌ FAILED: {$route} (HTTP {$res['code']})\n";
        echo "Snippet: " . substr(strip_tags($res['body']), 0, 300) . "\n\n";
        $allPassed = false;
    }
}

@unlink($cookieFile);

if ($allPassed) {
    echo "\nAll tested routes rendered successfully in browser environment!\n";
    exit(0);
}
exit(1);
