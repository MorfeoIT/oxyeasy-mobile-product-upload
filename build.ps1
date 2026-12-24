# Costruisce lo zip installabile da Plugin -> Aggiungi nuovo -> Carica plugin.
#
# Lo zip deve contenere una cartella wp-easy/ al primo livello: WordPress la
# scompatta cosi' com'e' dentro wp-content/plugins/.
#
# Le voci si scrivono a mano invece di usare Compress-Archive perche' quello,
# su Windows PowerShell, salva i percorsi con la barra rovesciata: su un server
# Linux ne uscirebbero file chiamati "wp-easy\readme.txt" invece della cartella.

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$root    = $PSScriptRoot
$version = (Select-String -Path (Join-Path $root 'oxyeasy-mobile-product-upload.php') -Pattern '^\s*\*\s*Version:\s*(.+)$').Matches[0].Groups[1].Value.Trim()
$zipPath = Join-Path $root "oxyeasy-mobile-product-upload-$version.zip"

# Solo quello che serve al plugin: fuori README.md, build.ps1, dev-mock.html.
$include = @('oxyeasy-mobile-product-upload.php', 'uninstall.php', 'readme.txt', 'includes', 'templates', 'assets', 'languages')

$files = foreach ($item in $include) {
    $path = Join-Path $root $item
    if (Test-Path $path -PathType Container) {
        Get-ChildItem -Path $path -Recurse -File
    } else {
        Get-Item -Path $path
    }
}

if (Test-Path $zipPath) { Remove-Item $zipPath -Force }

$zip = [System.IO.Compression.ZipFile]::Open($zipPath, 'Create')
try {
    foreach ($file in $files) {
        $relative = $file.FullName.Substring($root.Length).TrimStart('\', '/').Replace('\', '/')
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
            $zip, $file.FullName, "oxyeasy-mobile-product-upload/$relative", 'Optimal') | Out-Null
    }
} finally {
    $zip.Dispose()
}

Write-Output "Creato: $zipPath ($([math]::Round((Get-Item $zipPath).Length / 1KB)) KB)"
