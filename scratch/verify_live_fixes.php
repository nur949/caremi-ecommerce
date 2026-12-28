<?php
function fetch($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['X-Requested-With: XMLHttpRequest'],
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => $res];
}

echo "1. Checking Look Pins on Homepage:\n";
$home = fetch('https://skinrosy.shohojkena.com');
preg_match_all('/<a[^>]+class="look-pin[^"]*"[^>]*style="([^"]+)"[^>]*aria-label="([^"]+)"/s', $home['body'], $matches, PREG_SET_ORDER);
foreach ($matches as $m) {
    echo "  Pin: {$m[2]} => {$m[1]}\n";
}

echo "\n2. Checking Reel #7 Quick View Modal HTML:\n";
$reel = fetch('https://skinrosy.shohojkena.com/reels/7/quick');
echo "  HTTP: {$reel['code']} | Size: " . strlen($reel['body']) . " bytes\n";
if (str_contains($reel['body'], '<video') && str_contains($reel['body'], 'boj-relief-sun.mp4')) {
    echo "  [OK] Renders native <video> with boj-relief-sun.mp4\n";
} else {
    echo "  [WARN] Video tag not found. Snippet:\n" . substr($reel['body'], 0, 500) . "\n";
}

if (str_contains($reel['body'], 'youtube.com')) {
    echo "  [WARN] Still contains youtube.com reference!\n";
} else {
    echo "  [OK] Zero YouTube iframe references\n";
}
