<script setup lang="ts">
// Logo DevRewind avec cassette VHS/icône rewind
</script>

<template>
  <div class="logo-container">
    <div class="cassette-icon">
      <!-- Corps de la cassette -->
      <div class="cassette-body">
        <!-- Fenêtre de la cassette -->
        <div class="cassette-window">
          <div class="cassette-reel left-reel"></div>
          <div class="cassette-reel right-reel"></div>
          <div class="cassette-tape"></div>
        </div>
        <!-- Détails de la cassette -->
        <div class="cassette-label"></div>
        <div class="cassette-screws">
          <div class="screw"></div>
          <div class="screw"></div>
        </div>
      </div>
      <!-- Symbole rewind -->
      <div class="rewind-symbol">
        <svg viewBox="0 0 24 24" fill="currentColor">
          <path d="M11 18V6l-8.5 6 8.5 6zm.5-6l8.5 6V6l-8.5 6z"/>
        </svg>
      </div>
    </div>
    <div class="logo-text">
      <h1 class="logo-title">
        <span class="gradient-text">Dev</span><span class="gradient-text-sunset">Rewind</span>
      </h1>
      <p class="logo-subtitle">Suivi d'activité professionnelle</p>
    </div>
  </div>
</template>

<style scoped>
.logo-container {
  display: flex;
  align-items: center;
  gap: var(--spacing-lg);
}

/* === Cassette Icon === */
.cassette-icon {
  position: relative;
  width: 60px;
  height: 60px;
  flex-shrink: 0;
}

.cassette-body {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: var(--gradient-dream);
  border-radius: var(--radius-sm);
  padding: 8px;
  box-shadow: var(--shadow-medium), var(--shadow-glow-lavender);
  border: 2px solid rgba(255, 255, 255, 0.5);
  backdrop-filter: blur(10px);
}

.cassette-window {
  position: relative;
  width: 100%;
  height: 60%;
  background: rgba(255, 255, 255, 0.3);
  border-radius: 4px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 4px;
  overflow: hidden;
}

.cassette-reel {
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background: var(--color-rose);
  border: 2px solid rgba(255, 255, 255, 0.8);
  position: relative;
  z-index: 2;
}

.left-reel {
}

.right-reel {
}

.cassette-tape {
  position: absolute;
  bottom: 2px;
  left: 14px;
  right: 14px;
  height: 2px;
  background: rgba(74, 74, 94, 0.3);
}

.cassette-label {
  margin-top: 4px;
  width: 100%;
  height: 8px;
  background: rgba(255, 255, 255, 0.4);
  border-radius: 2px;
}

.cassette-screws {
  position: absolute;
  top: 4px;
  left: 4px;
  right: 4px;
  display: flex;
  justify-content: space-between;
}

.screw {
  width: 4px;
  height: 4px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.6);
}

.rewind-symbol {
  position: absolute;
  bottom: -8px;
  right: -8px;
  width: 24px;
  height: 24px;
  background: var(--gradient-sunset);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  box-shadow: var(--shadow-soft);
  border: 2px solid white;
}

.rewind-symbol svg {
  width: 14px;
  height: 14px;
}

/* === Logo Text === */
.logo-text {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-xs);
}

.logo-title {
  margin: 0;
  font-size: var(--font-size-4xl);
  font-weight: var(--font-weight-bold);
  font-family: var(--font-retro);
  line-height: var(--line-height-tight);
  display: flex;
  gap: 0.25rem;
  text-shadow: 0 2px 10px rgba(180, 167, 255, 0.3);
}

.logo-subtitle {
  margin: 0;
  font-size: var(--font-size-base);
  color: var(--text-secondary);
  font-weight: var(--font-weight-medium);
  font-family: var(--font-primary);
}



/* === Responsive === */
@media (max-width: 768px) {
  .logo-container {
    gap: var(--spacing-md);
  }

  .cassette-icon {
    width: 50px;
    height: 50px;
  }

  .rewind-symbol {
    width: 20px;
    height: 20px;
  }

  .rewind-symbol svg {
    width: 12px;
    height: 12px;
  }

  .logo-title {
    font-size: var(--font-size-3xl);
  }

  .logo-subtitle {
    font-size: var(--font-size-sm);
  }
}

@media (max-width: 480px) {
  .logo-container {
    gap: var(--spacing-sm);
  }

  .cassette-icon {
    width: 40px;
    height: 40px;
  }

  .logo-title {
    font-size: var(--font-size-2xl);
  }
}

/* === Accessibilité === */
@media (prefers-reduced-motion: reduce) {
  .logo-container {
    animation: none;
  }

  .left-reel,
  .right-reel {
    animation: none;
  }

  .rewind-symbol {
    animation: none;
  }
}
</style>
