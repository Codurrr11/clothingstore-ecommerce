$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path $PSScriptRoot -Parent
$dump = 'C:\xampp\mysql\bin\mysqldump.exe'
$destination = Join-Path $projectRoot 'database\clothingstore_db.sql'
$privateFolder = Join-Path $projectRoot 'database\private'
New-Item -ItemType Directory -Force -Path $privateFolder | Out-Null
if (Test-Path -LiteralPath $destination) {
    Copy-Item -LiteralPath $destination -Destination (Join-Path $privateFolder ('previous-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.sql'))
}
$schema = Join-Path $privateFolder 'deployment-schema.sql'
$data = Join-Path $privateFolder 'deployment-content.sql'
# Explicit content allowlist: no accounts, orders, tokens or integration secrets.
$tables = @(
    'about_banner_section', 'about_pillars', 'about_pillars_section', 'about_story_sections',
    'blogs', 'categories', 'coupons', 'header_offers', 'home_about_section',
    'home_faq_section', 'home_faqs', 'home_hero_slides', 'home_testimonials',
    'home_testimonials_section', 'policies_meta', 'policy_sections', 'product_categories',
    'product_images', 'product_related', 'product_tags', 'products', 'site_settings',
    'store_locations', 'tags'
)
& $dump --user=root --default-character-set=utf8mb4 --single-transaction --skip-comments --no-data "--result-file=$schema" clothingstore
if ($LASTEXITCODE -ne 0) { throw 'Schema export failed' }
& $dump --user=root --default-character-set=utf8mb4 --single-transaction --skip-comments --no-create-info --skip-triggers "--result-file=$data" clothingstore @tables
if ($LASTEXITCODE -ne 0) { throw 'Content export failed' }
$encoding = New-Object System.Text.UTF8Encoding($false)
[IO.File]::WriteAllText($destination, "-- Deployment seed: current schema and public store content only.`n-- Import once into an empty database; never import on automatic code deployments.`n" + [IO.File]::ReadAllText($schema) + "`n" + [IO.File]::ReadAllText($data), $encoding)
Write-Output 'Deployment database exported without private account, order or integration data.'
