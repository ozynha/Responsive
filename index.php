<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>

<main class="nq-root" id="nq-app">
  <section class="nq-loading" id="nq-loading">
    <div class="nq-logo-wrap" aria-label="Carregando portfolio">
      <span class="nq-logo nq-logo-base">Nuno Quinhoes</span>
      <span class="nq-logo nq-logo-fill">Nuno Quinhoes</span>
    </div>
  </section>

  <section class="nq-window-wrap" id="nq-window-wrap" aria-label="Janela do portfolio">
    <div class="nq-window">
      <header class="nq-titlebar">
        <strong>Portfolio de Artista</strong>
        <div class="nq-win-actions">
          <a class="nq-btn" href="https://drive.google.com" target="_blank" rel="noopener noreferrer" aria-label="Abrir Google Drive">↗</a>
          <button type="button" class="nq-btn" id="nq-minimize-btn" aria-label="Minimizar janela">_</button>
        </div>
      </header>
      <div class="nq-content-frame">
        <aside class="nq-sidebar" aria-label="Menu de navegacao">
          <h2 class="nq-brand">Nuno Quinhoes</h2>
          <div class="nq-rule"></div>
          <ul class="nq-nav">
            <li>
              <button type="button" data-action="toggle-oil">▼ pinturas a oleo</button>
              <ul class="nq-sub is-open" id="nq-years-oil"></ul>
            </li>
            <li>
              <button type="button" data-action="toggle-watercolor">► aquarelas</button>
              <ul class="nq-sub" id="nq-years-watercolor"></ul>
            </li>
            <li>
              <button type="button" data-action="toggle-courses">► cursos</button>
              <ul class="nq-sub" id="nq-course-list"></ul>
            </li>
            <li><button type="button" data-filter="about">► sobre</button></li>
            <li><button type="button" data-filter="contact">► contato</button></li>
          </ul>
        </aside>
        <section class="nq-main" id="nq-main-content" aria-live="polite"></section>
      </div>
    </div>
  </section>

  <footer class="nq-taskbar" aria-label="Barra de tarefas">
    <button type="button" class="nq-btn nq-start">Inicio</button>
    <div class="nq-task-center">
      <button type="button" class="nq-btn nq-task-window is-active" id="nq-restore-btn">Portfolio de Artista</button>
      <button type="button" class="nq-btn nq-task-window" id="nq-image-tab" hidden>obra.bmp</button>
    </div>
  </footer>

  <section class="nq-modal" id="nq-modal" aria-label="Visualizacao de obra">
    <article class="nq-modal-window">
      <header class="nq-titlebar">
        <strong id="nq-modal-title">obra.bmp</strong>
        <button type="button" class="nq-btn" id="nq-modal-close">X</button>
      </header>
      <div class="nq-modal-body">
        <img src="" alt="" id="nq-modal-image">
      </div>
      <div class="nq-modal-info">
        <div>
          <strong id="nq-modal-name"></strong><br>
          <span id="nq-modal-medium"></span>
        </div>
        <button type="button" class="nq-btn" id="nq-interest-btn">Tenho Interesse</button>
      </div>
    </article>
  </section>
</main>

<?php get_footer(); ?>
