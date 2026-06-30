<script setup lang="ts">
// Composant de fond avec grille synthwave animée subtile
</script>

<template>
  <div class="synthwave-background">
    <div class="gradient-overlay"></div>
    <div class="grid-container">
      <div class="grid"></div>
    </div>
    <div class="floating-shapes">
      <div class="shape shape-1"></div>
      <div class="shape shape-2"></div>
      <div class="shape shape-3"></div>
    </div>
  </div>
</template>

<style scoped>
.synthwave-background {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  z-index: var(--z-background);
  overflow: hidden;
}

/* Dégradé de fond pastel */
.gradient-overlay {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: var(--bg-primary);
  z-index: 1;
}

/* Conteneur de la grille */
.grid-container {
  position: absolute;
  bottom: 0;
  left: 0;
  width: 100%;
  height: 60%;
  perspective: 1000px;
  overflow: hidden;
  z-index: 2;
  opacity: 0.4;
}

/* Grille synthwave */
.grid {
  position: absolute;
  bottom: 0;
  left: 50%;
  width: 200%;
  height: 200%;
  transform: translateX(-50%) rotateX(75deg);
  transform-style: preserve-3d;
  background-image:
    repeating-linear-gradient(
      0deg,
      transparent,
      transparent calc(var(--grid-size) - var(--grid-line-width)),
      var(--grid-color) calc(var(--grid-size) - var(--grid-line-width)),
      var(--grid-color) var(--grid-size)
    ),
    repeating-linear-gradient(
      90deg,
      transparent,
      transparent calc(var(--grid-size) - var(--grid-line-width)),
      var(--grid-color) calc(var(--grid-size) - var(--grid-line-width)),
      var(--grid-color) var(--grid-size)
    );
  background-size: var(--grid-size) var(--grid-size);
}

/* Formes flottantes décoratives */
.floating-shapes {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  z-index: 3;
  pointer-events: none;
}

.shape {
  position: absolute;
  border-radius: 50%;
  filter: blur(60px);
  opacity: 0.15;
}

.shape-1 {
  width: 400px;
  height: 400px;
  background: var(--color-rose);
  top: 10%;
  left: 10%;
  animation-delay: 0s;
  animation-duration: 20s;
}

.shape-2 {
  width: 500px;
  height: 500px;
  background: var(--color-lavender);
  top: 50%;
  right: 10%;
  animation-delay: -7s;
  animation-duration: 25s;
}

.shape-3 {
  width: 350px;
  height: 350px;
  background: var(--color-mint);
  bottom: 10%;
  left: 50%;
  animation-delay: -14s;
  animation-duration: 18s;
}

/* Animation de la grille */
@keyframes grid-move {
  0% {
    transform: translateX(-50%) rotateX(75deg) translateZ(0);
  }
  100% {
    transform: translateX(-50%) rotateX(75deg) translateZ(var(--grid-size));
  }
}

/* Animation des formes flottantes */
@keyframes float {
  0%, 100% {
    transform: translate(0, 0);
  }
  25% {
    transform: translate(30px, -30px);
  }
  50% {
    transform: translate(-20px, 20px);
  }
  75% {
    transform: translate(40px, 10px);
  }
}

/* Responsive */
@media (max-width: 768px) {
  .grid-container {
    height: 40%;
  }

  .shape-1,
  .shape-2,
  .shape-3 {
    width: 250px;
    height: 250px;
    filter: blur(40px);
  }
}

/* Réduction de mouvement pour accessibilité */
@media (prefers-reduced-motion: reduce) {
  .grid {
    animation: none;
  }

  .shape {
    animation: none;
  }
}
</style>
