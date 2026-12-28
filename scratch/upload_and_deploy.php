<?php
$token = 'skinrosy_deploy_secret_2026';
$endpoint = 'https://skinrosy.shohojkena.com/upload_receiver.php';

function uploadFile($filePath, $target, $endpoint, $token) {
    echo "Uploading $target: $filePath (" . filesize($filePath) . " bytes)...\n";
    $fileHandle = fopen($filePath, 'rb');
    $chunkSize = 2 * 1024 * 1024; // 2MB chunk
    $offset = 0;

    while (!feof($fileHandle)) {
        $chunk = fread($fileHandle, $chunkSize);
        if ($chunk === false || strlen($chunk) === 0) break;
        
        $postData = [
            'token' => $token,
            'action' => 'upload',
            'target' => $target,
            'offset' => $offset,
            'chunk' => base64_encode($chunk),
        ];

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 60,
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $offset += strlen($chunk);
        echo "  Sent " . number_format($offset) . " / " . number_format(filesize($filePath)) . " bytes... Status: $code ($res)\n";
    }
    fclose($fileHandle);
}

function postAction($action, $target, $endpoint, $token) {
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'token' => $token,
            'action' => $action,
            'target' => $target,
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 60,
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    echo "Action [$action $target]: HTTP $code | $res\n";
    return $res;
}

// 1. Upload & Extract Code
uploadFile('d:/my project/caremi/scratch/skinrosy_code.zip', 'code', $endpoint, $token);
postAction('extract', 'code', $endpoint, $token);

// 2. Upload & Extract Public
uploadFile('d:/my project/caremi/scratch/skinrosy_public.zip', 'public', $endpoint, $token);
postAction('extract', 'public', $endpoint, $token);

// 3. Finalize
postAction('finalize', '', $endpoint, $token);
echo "Deployment complete!\n";
