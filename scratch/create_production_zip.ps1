$ErrorActionPreference = "Stop"
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$sourceDir = "d:\my project\caremi"
$destDir = "C:\Users\Nur\Desktop\SkinRosy-Logo-Pack"
$destZip1 = Join-Path $destDir "SkinRosy-Production-Ready.zip"
$destZip2 = Join-Path $destDir "SkinRosy-Full-Project.zip"

if (-not (Test-Path $destDir)) {
    New-Item -ItemType Directory -Path $destDir -Force | Out-Null
}

# Remove existing zip files if present
if (Test-Path $destZip1) { Remove-Item $destZip1 -Force }
if (Test-Path $destZip2) { Remove-Item $destZip2 -Force }

Write-Host "Scanning files in $sourceDir..."
$allFiles = Get-ChildItem -Path $sourceDir -Recurse -File -Force

$filesToZip = [System.Collections.Generic.List[System.IO.FileInfo]]::new()
$excludedCount = 0

foreach ($file in $allFiles) {
    $relPath = $file.FullName.Substring($sourceDir.Length).TrimStart('\', '/')
    $relNorm = $relPath.Replace('\', '/')

    # Check excluded root dirs
    if ($relNorm -match '^\.git(/|$)' -or $relNorm -match '^scratch(/|$)' -or $relNorm -match '^node_modules(/|$)') {
        $excludedCount++
        continue
    }

    # Check cache / session / views files except .gitignore
    if ($relNorm -match '^storage/framework/cache/data/' -and $file.Name -ne '.gitignore') {
        $excludedCount++
        continue
    }
    if ($relNorm -match '^storage/framework/sessions/' -and $file.Name -ne '.gitignore') {
        $excludedCount++
        continue
    }
    if ($relNorm -match '^storage/framework/views/' -and $file.Name -ne '.gitignore') {
        $excludedCount++
        continue
    }
    if ($relNorm -match '^storage/logs/' -and $file.Name -like '*.log') {
        $excludedCount++
        continue
    }

    # Exclude temp cache / OS files
    if ($file.Name -eq '.phpunit.result.cache' -or $file.Name -eq 'Thumbs.db' -or $file.Name -eq '.DS_Store') {
        $excludedCount++
        continue
    }

    $filesToZip.Add($file)
}

Write-Host "Total files found: $($allFiles.Count)"
Write-Host "Excluded files: $excludedCount"
Write-Host "Files to archive: $($filesToZip.Count)"

Write-Host "Creating archive: $destZip1..."
$archive = [System.IO.Compression.ZipFile]::Open($destZip1, [System.IO.Compression.ZipArchiveMode]::Create)

$counter = 0
$total = $filesToZip.Count

foreach ($file in $filesToZip) {
    $relPath = $file.FullName.Substring($sourceDir.Length).TrimStart('\', '/')
    $entryName = $relPath.Replace('\', '/')
    
    [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $file.FullName, $entryName, [System.IO.Compression.CompressionLevel]::Fastest) | Out-Null
    
    $counter++
    if ($counter % 1000 -eq 0 -or $counter -eq $total) {
        Write-Host "Archived $counter / $total files..."
    }
}

$archive.Dispose()
[System.GC]::Collect()
[System.GC]::WaitForPendingFinalizers()
Write-Host "Archive created successfully."

$zip1Info = Get-Item $destZip1
Write-Host "Size: $([math]::Round($zip1Info.Length / 1MB, 2)) MB ($($zip1Info.Length) bytes)"

# Mirror copy to SkinRosy-Full-Project.zip
Copy-Item -Path $destZip1 -Destination $destZip2 -Force
Write-Host "Mirrored to: $destZip2"
exit 0
