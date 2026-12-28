$ErrorActionPreference = "Stop"
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$sourceDir = "d:\my project\caremi"
$desktopDir = "C:\Users\Nur\Desktop\SkinRosy-Logo-Pack"
$targetZipDesktop1 = Join-Path $desktopDir "SkinRosy-Full-Project-Complete-Database.zip"
$targetZipDesktop2 = Join-Path $desktopDir "SkinRosy-Full-Project.zip"
$targetZipDesktop3 = Join-Path $desktopDir "SkinRosy-Production-Ready.zip"
$targetZipWorkspace = Join-Path $sourceDir "Skin Rosy Project.zip"

if (-not (Test-Path $desktopDir)) {
    New-Item -ItemType Directory -Path $desktopDir -Force | Out-Null
}

# Remove existing zip files if present
foreach ($f in @($targetZipDesktop1, $targetZipDesktop2, $targetZipDesktop3, $targetZipWorkspace)) {
    if (Test-Path $f) { Remove-Item $f -Force }
}

Write-Host "Scanning files in $sourceDir..."
$allFiles = Get-ChildItem -Path $sourceDir -Recurse -File -Force

$filesToZip = [System.Collections.Generic.List[System.IO.FileInfo]]::new()
$excludedCount = 0

foreach ($file in $allFiles) {
    $relPath = $file.FullName.Substring($sourceDir.Length).TrimStart('\', '/')
    $relNorm = $relPath.Replace('\', '/')

    # Avoid zip-inside-zip
    if ($file.Extension -eq '.zip') {
        $excludedCount++
        continue
    }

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

Write-Host "Creating archive: $targetZipDesktop1..."
$archive = [System.IO.Compression.ZipFile]::Open($targetZipDesktop1, [System.IO.Compression.ZipArchiveMode]::Create)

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
$info = Get-Item $targetZipDesktop1
Write-Host "Size: $([math]::Round($info.Length / 1MB, 2)) MB ($($info.Length) bytes)"

# Mirror to all target paths
Copy-Item -Path $targetZipDesktop1 -Destination $targetZipDesktop2 -Force
Write-Host "Mirrored to: $targetZipDesktop2"

Copy-Item -Path $targetZipDesktop1 -Destination $targetZipDesktop3 -Force
Write-Host "Mirrored to: $targetZipDesktop3"

Copy-Item -Path $targetZipDesktop1 -Destination $targetZipWorkspace -Force
Write-Host "Mirrored to: $targetZipWorkspace"

exit 0
