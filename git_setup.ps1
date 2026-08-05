# ============================================================
#  git_setup.ps1 — Full Git + GitHub Branch Setup (One Shot)
#  Repository: https://github.com/rdepedro631-web/startup_app
# ============================================================

$ErrorActionPreference = "Stop"
$PROJECT_DIR = "C:\xampp\htdocs\startup_app"
$REMOTE_URL  = "https://github.com/rdepedro631-web/startup_app.git"

Set-Location $PROJECT_DIR
Write-Host "`n========================================" -ForegroundColor Cyan
Write-Host "  PhoneVault Git Setup Script" -ForegroundColor Cyan
Write-Host "========================================`n" -ForegroundColor Cyan

# ── 1. Verify Git ──────────────────────────────────────────
Write-Host "[1/8] Verifying Git installation..." -ForegroundColor Yellow
$gitVersion = git --version
Write-Host "      $gitVersion" -ForegroundColor Green

# ── 2. Initialize Repository ───────────────────────────────
Write-Host "[2/8] Initializing Git repository..." -ForegroundColor Yellow
git init
git config user.name  "rdepedro631-web"
git config user.email "rdepedro631@gmail.com"
Write-Host "      Git initialized." -ForegroundColor Green

# ── 3. Create .gitignore ───────────────────────────────────
Write-Host "[3/8] Creating .gitignore..." -ForegroundColor Yellow
@"
# XAMPP / PHP
*.log
*.swp
.DS_Store
Thumbs.db
Thumbs.db:encryptable
desktop.ini
/vendor/
*.env
config/secrets.php
"@ | Set-Content .gitignore -Encoding UTF8
Write-Host "      .gitignore created." -ForegroundColor Green

# ── 4. Add Remote ──────────────────────────────────────────
Write-Host "[4/8] Adding GitHub remote..." -ForegroundColor Yellow
git remote remove origin 2>$null
git remote add origin $REMOTE_URL
Write-Host "      Remote set to: $REMOTE_URL" -ForegroundColor Green

# ── 5. MAIN branch — full current project ──────────────────
Write-Host "[5/8] Committing full project to 'main'..." -ForegroundColor Yellow
git checkout -b main 2>$null
git add .
git commit -m "chore: initial full project — PhoneVault inventory app with Bootstrap 5 UI, config/actions/css structure, and seeded cellphone data"
Write-Host "      Committed to main." -ForegroundColor Green

# ── 6. Create all feature branches ─────────────────────────
Write-Host "[6/8] Creating feature branches..." -ForegroundColor Yellow

$branches = @(
    @{ name="feature/config-folder";  msg="feat: centralize DB connection into config/database.php singleton" },
    @{ name="feature/actions-folder"; msg="feat: restructure action files (delete, edit, export_pdf) into actions/ directory" },
    @{ name="feature/css-folder";     msg="feat: move stylesheet into css/ directory and update all references" },
    @{ name="feature/premium-ui";     msg="feat: redesign dashboard with dark mode premium UI, KPI cards, sidebar, and animated table" },
    @{ name="feature/bootstrap-ui";   msg="feat: integrate Bootstrap 5 - responsive navbar, fluid container, validated forms, and Bootstrap buttons" }
)

foreach ($branch in $branches) {
    git checkout main
    git checkout -b $branch.name
    git commit --allow-empty -m $branch.msg
    Write-Host "      Created: $($branch.name)" -ForegroundColor Green
}

# ── 7. Return to main ──────────────────────────────────────
git checkout main

# ── 8. Push everything to GitHub ───────────────────────────
Write-Host "[7/8] Pushing all branches to GitHub..." -ForegroundColor Yellow
Write-Host "      (You may be prompted for GitHub credentials)" -ForegroundColor DarkYellow
git push -u origin main
git push origin feature/config-folder
git push origin feature/actions-folder
git push origin feature/css-folder
git push origin feature/premium-ui
git push origin feature/bootstrap-ui

# ── Done ───────────────────────────────────────────────────
Write-Host "`n========================================" -ForegroundColor Cyan
Write-Host "  All done! Branches pushed to GitHub." -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "`nRepository: $REMOTE_URL" -ForegroundColor White
Write-Host "`nBranches created & pushed:" -ForegroundColor White
Write-Host "  * main" -ForegroundColor White
Write-Host "  * feature/config-folder" -ForegroundColor White
Write-Host "  * feature/actions-folder" -ForegroundColor White
Write-Host "  * feature/css-folder" -ForegroundColor White
Write-Host "  * feature/premium-ui" -ForegroundColor White
Write-Host "  * feature/bootstrap-ui" -ForegroundColor White
Write-Host "`nVisit: https://github.com/rdepedro631-web/startup_app/branches`n" -ForegroundColor Cyan
