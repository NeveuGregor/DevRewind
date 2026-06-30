#!/bin/bash

# DevRewind - Script de démarrage
# Lance automatiquement le backend PHP et le frontend Vue.js

echo "🚀 Démarrage de DevRewind..."
echo ""

# Vérifier que PHP est installé
if ! command -v php &> /dev/null; then
    echo "❌ PHP n'est pas installé. Veuillez installer PHP 8.1+ pour continuer."
    exit 1
fi

# Vérifier que Node.js est installé
if ! command -v node &> /dev/null; then
    echo "❌ Node.js n'est pas installé. Veuillez installer Node.js 18+ pour continuer."
    exit 1
fi

# Vérifier que npm est installé
if ! command -v npm &> /dev/null; then
    echo "❌ npm n'est pas installé. Veuillez installer npm pour continuer."
    exit 1
fi

# Vérifier si les dépendances frontend sont installées
if [ ! -d "frontend/node_modules" ]; then
    echo "📦 Installation des dépendances frontend..."
    cd frontend
    npm install
    cd ..
    echo ""
fi

# Créer le répertoire database s'il n'existe pas
if [ ! -d "backend/database" ]; then
    mkdir -p backend/database
    chmod 755 backend/database
fi

echo "✅ Prérequis vérifiés"
echo ""

# Fonction pour tuer les processus à la sortie
cleanup() {
    echo ""
    echo "🛑 Arrêt de DevRewind..."
    kill $PHP_PID $NPM_PID 2>/dev/null
    exit 0
}

trap cleanup EXIT INT TERM

# Démarrer le backend PHP
echo "🔧 Démarrage du backend PHP (port 8000)..."
cd backend
php -S localhost:8000 > /dev/null 2>&1 &
PHP_PID=$!
cd ..

# Attendre que le serveur PHP démarre
sleep 2

# Vérifier que le serveur PHP est démarré
if ! kill -0 $PHP_PID 2>/dev/null; then
    echo "❌ Erreur lors du démarrage du serveur PHP"
    exit 1
fi

echo "✅ Backend PHP démarré (PID: $PHP_PID)"

# Démarrer le frontend Vite
echo "🎨 Démarrage du frontend Vue.js (port 5173)..."
cd frontend
npm run dev &
NPM_PID=$!
cd ..

# Attendre que Vite démarre
sleep 3

echo ""
echo "✅ DevRewind est démarré !"
echo ""
echo "📍 Accédez à l'application : http://localhost:5173"
echo "📍 API backend disponible sur : http://localhost:8000"
echo ""
echo "Appuyez sur Ctrl+C pour arrêter l'application"
echo ""

# Attendre indéfiniment
wait
