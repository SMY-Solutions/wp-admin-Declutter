# Package the WP Admin Declutter plugin into a ZIP file for installation in WordPress.

$PluginName = "wp-admin-declutter"
$ZipName = "$PluginName.zip"
$DistDir = "dist"

Write-Host "Building $ZipName..."

# Clean up any existing zip or temp dir
if (Test-Path $ZipName) { Remove-Item $ZipName -Force }
if (Test-Path $DistDir) { Remove-Item -Recurse -Force $DistDir }

# Create temp dir structure
New-Item -ItemType Directory -Path "$DistDir/$PluginName" -Force | Out-Null

# Copy files
Copy-Item "wp-admin-declutter.php" -Destination "$DistDir/$PluginName/"
Copy-Item "README.md" -Destination "$DistDir/$PluginName/"
Copy-Item "readme.txt" -Destination "$DistDir/$PluginName/"

# Create Zip
Compress-Archive -Path "$DistDir/$PluginName" -DestinationPath $ZipName -Force

# Clean up
Remove-Item -Recurse -Force $DistDir

Write-Host "Done! Packaged plugin is saved to: $ZipName"
