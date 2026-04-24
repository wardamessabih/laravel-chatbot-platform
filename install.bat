@echo off
echo ========================================
echo   INSTALLATION DU PROJET LARAVEL
echo ========================================
cd C:\xampp2027\htdocs

echo.
echo [1/5] Installation de Laravel...
composer create-project laravel/laravel chatbot-app --quiet

cd chatbot-app

echo [2/5] Copie des fichiers...
xcopy /E /Q "C:\xampp2027\htdocs\chatbot\app\Models\*" "app\Models\" 2>nul
xcopy /E /Q "C:\xampp2027\htdocs\chatbot\app\Services\*" "app\Services\" 2>nul
xcopy /E /Q "C:\xampp2027\htdocs\chatbot\app\Http\Controllers\*" "app\Http\Controllers\" 2>nul

echo [3/5] Generation de la cle...
php artisan key:generate

echo [4/5] Configuration Base de donnees...
php artisan config:clear

echo.
echo [5/5] Demarrage du serveur...
start http://127.0.0.1:8000
php artisan serve

echo.
echo ========================================
echo   TERMINE!
echo   Ouvrez: http://127.0.0.1:8000
echo ========================================
pause