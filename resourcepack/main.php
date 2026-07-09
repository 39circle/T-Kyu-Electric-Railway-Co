<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['audio_files'])) {
    $uploadDir = __DIR__ . '/uploads/';
    $outputDir = __DIR__ . '/output/';
    $zipFile = __DIR__ . '/converted_files.zip';

    // ディレクトリ作成
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    if (!is_dir($outputDir)) mkdir($outputDir, 0777, true);

    $files = $_FILES['audio_files'];
    $convertedFiles = [];

    foreach ($files['tmp_name'] as $index => $tmpName) {
        if ($files['error'][$index] !== UPLOAD_ERR_OK) continue;

        $originalName = pathinfo($files['name'][$index], PATHINFO_FILENAME);
        $uploadedFile = $uploadDir . $files['name'][$index];
        $outputFile = $outputDir . $originalName . '.ogg';

        // ファイルを保存
        move_uploaded_file($tmpName, $uploadedFile);

        // ffmpegで音量を正規化し、ステレオ→モノラル変換
        $cmd = "ffmpeg -i " . escapeshellarg($uploadedFile) . 
               " -af \"loudnorm=I=-16:LRA=11:TP=-1.5\" -ac 1 " . 
               escapeshellarg($outputFile);
        exec($cmd);

        if (file_exists($outputFile)) {
            $convertedFiles[] = $outputFile;
        }
    }

    // ZIP作成
    $zip = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        foreach ($convertedFiles as $file) {
            $zip->addFile($file, basename($file));
        }
        $zip->close();
    }

    // ZIPファイルをダウンロード
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="converted_files.zip"');
    header('Content-Length: ' . filesize($zipFile));
    readfile($zipFile);

    // 一時ファイル削除
    array_map('unlink', $convertedFiles);
    unlink($zipFile);
    exit;
}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>音楽ファイルをOGGに変換（音量調整）</title>
</head>
<body>
    <h2>音楽ファイルをOGGに変換（音量調整 & ステレオ→モノラル）</h2>
    <form action="" method="post" enctype="multipart/form-data">
        <input type="file" name="audio_files[]" multiple required>
        <button type="submit">変換してダウンロード</button>
    </form>
</body>
</html>
