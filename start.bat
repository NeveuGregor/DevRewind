@echo off
REM DevRewind - Script de démarrage pour Windows
REM Lance automatiquement le backend PHP et le frontend Vue.js

echo.
echo ========================================
echo   DevRewind - Demarrage
echo ========================================
echo.

REM Vérifier que PHP est installé
where php >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo [ERREUR] PHP n'est pas installe ou n'est pas dans le PATH
    echo Veuillez installer PHP 8.1+ et l'ajouter au PATH
    pause
    exit /b 1
)

REM Vérifier que Node.js est installé
where node >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo [ERREUR] Node.js n'est pas installe ou n'est pas dans le PATH
    echo Veuillez installer Node.js 18+ et l'ajouter au PATH
    pause
    exit /b 1
)

REM Vérifier que npm est installé
where npm >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo [ERREUR] npm n'est pas installe ou n'est pas dans le PATH
    pause
    exit /b 1
)

REM Vérifier si les dépendances frontend sont installées
if not exist "frontend\node_modules" (
    echo [INFO] Installation des dependances frontend...
    cd frontend
    call npm install
    cd ..
    echo.
)

REM Créer le répertoire database s'il n'existe pas
if not exist "backend\database" (
    mkdir backend\database
)

echo [OK] Prerequis verifies
echo.

REM Démarrer le backend PHP dans une nouvelle fenêtre
echo [INFO] Demarrage du backend PHP sur le port 8000...
start "DevRewind Backend" cmd /k "cd backend && php -S localhost:8000"

REM Attendre que le serveur PHP démarre
timeout /t 3 /nobreak >nul

echo [OK] Backend PHP demarre
echo.

REM Démarrer le frontend Vite dans une nouvelle fenêtre
echo [INFO] Demarrage du frontend Vue.js sur le port 5173...
start "DevRewind Frontend" cmd /k "cd frontend && npm run dev"

REM Attendre que Vite démarre
timeout /t 5 /nobreak >nul

echo.
echo ========================================
echo   DevRewind est demarre !
echo ========================================
echo.
echo [URL] Application : http://localhost:5173
echo [URL] API Backend : http://localhost:8000
echo.
echo Fermez les fenetres du backend et frontend pour arreter l'application
echo.

pause
