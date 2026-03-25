(function () {
  "use strict";

  var BOOT = window.nqThemeData || {};
  var SITE = BOOT.site || {};
  var ABOUT = BOOT.about || { bio: [] };
  var ARTWORKS = Array.isArray(BOOT.artworks) ? BOOT.artworks : [];
  var COURSES = Array.isArray(BOOT.courses) ? BOOT.courses : [];
  var CONTACT = BOOT.contact || {};

  var state = {
    category: "oil",
    year: null,
    selectedCourseId: null,
    selectedArtwork: null,
    minimized: false
  };

  var main = document.getElementById("nq-main-content");
  var modal = document.getElementById("nq-modal");
  var modalImage = document.getElementById("nq-modal-image");
  var modalTitle = document.getElementById("nq-modal-title");
  var modalName = document.getElementById("nq-modal-name");
  var modalMedium = document.getElementById("nq-modal-medium");
  var imageTab = document.getElementById("nq-image-tab");
  var windowWrap = document.getElementById("nq-window-wrap");
  var restoreBtn = document.getElementById("nq-restore-btn");
  var loading = document.getElementById("nq-loading");

  function normalizeText(value) {
    if (value === null || value === undefined) return "";
    return String(value);
  }

  function escapeHtml(value) {
    return normalizeText(value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function safeUrl(value) {
    var raw = normalizeText(value).trim();
    if (!raw) return "#";
    if (/^https?:\/\//i.test(raw)) return raw;
    if (raw.charAt(0) === "/") return raw;
    return "#";
  }

  function yearsByCategory(category) {
    var seen = {};
    return ARTWORKS.filter(function (a) { return a.category === category; })
      .map(function (a) { return a.year; })
      .filter(function (y) {
        if (seen[y]) return false;
        seen[y] = true;
        return true;
      })
      .sort(function (a, b) { return Number(b) - Number(a); });
  }

  function footerHtml() {
    return '<footer class="nq-footer">' + escapeHtml(SITE.copyright || "") + ' — <a href="' + safeUrl(SITE.footerDevLink || "#") + '" target="_blank" rel="noreferrer">' + escapeHtml(SITE.footerDev || "") + "</a></footer>";
  }

  function renderYearMenu() {
    var oilWrap = document.getElementById("nq-years-oil");
    var waterWrap = document.getElementById("nq-years-watercolor");
    if (!oilWrap || !waterWrap) return;
    oilWrap.innerHTML = yearsByCategory("oil").map(function (year) {
      return '<li><button type="button" data-filter="oil" data-year="' + escapeHtml(year) + '">• ' + escapeHtml(year) + "</button></li>";
    }).join("");
    waterWrap.innerHTML = yearsByCategory("watercolor").map(function (year) {
      return '<li><button type="button" data-filter="watercolor" data-year="' + escapeHtml(year) + '">• ' + escapeHtml(year) + "</button></li>";
    }).join("");
  }

  function renderCourseMenu() {
    var wrap = document.getElementById("nq-course-list");
    if (!wrap) return;
    wrap.innerHTML = COURSES.map(function (course) {
      return '<li><button type="button" data-filter="course" data-course-id="' + escapeHtml(course.id) + '">• ' + escapeHtml(course.title) + "</button></li>";
    }).join("");
  }

  function renderAbout() {
    main.innerHTML = '' +
      '<header class="nq-header"><h1>Sobre o Artista</h1><div class="line"></div><div class="line"></div></header>' +
      '<section class="nq-section"><article class="nq-box"><h2>' + escapeHtml(ABOUT.title || "") + '</h2><p><strong>' + escapeHtml(ABOUT.name || "") + "</strong></p>" +
      (ABOUT.bio || []).map(function (line) { return "<p>" + escapeHtml(line) + "</p>"; }).join("") +
      "</article>" + footerHtml() + "</section>";
  }

  function renderContact(prefill) {
    main.innerHTML = '' +
      '<header class="nq-header"><h1>Fale Conosco</h1><div class="line"></div><div class="line"></div></header>' +
      '<section class="nq-section"><article class="nq-box">' +
      '<form id="nq-contact-form">' +
      '<p><label>Nome<br><input type="text" name="name" required style="width:100%"></label></p>' +
      '<p><label>E-mail<br><input type="email" name="email" required style="width:100%"></label></p>' +
      '<p><label>Mensagem<br><textarea name="message" rows="6" required style="width:100%">' + escapeHtml(prefill || "") + "</textarea></label></p>" +
      '<p><button type="submit" class="nq-btn" id="nq-contact-submit">Enviar</button> <span id="nq-contact-feedback"></span></p>' +
      "</form></article>" + footerHtml() + "</section>";
    var form = document.getElementById("nq-contact-form");
    if (form) form.addEventListener("submit", handleContactSubmit);
  }

  function renderCourse(id) {
    var course = COURSES.find(function (item) { return Number(item.id) === Number(id); });
    if (!course) return;
    var schedule = Array.isArray(course.schedule) ? course.schedule : ["Horario a combinar."];
    main.innerHTML = '' +
      '<header class="nq-header"><h1>' + escapeHtml(course.title) + '</h1><div class="line"></div><div class="line"></div></header>' +
      '<section class="nq-section"><article class="nq-box"><p>' + escapeHtml(course.description || "") + "</p>" +
      "<h3>Horarios Disponiveis</h3><ul>" + schedule.map(function (s) { return "<li>" + escapeHtml(s) + "</li>"; }).join("") + "</ul>" +
      '<p><button type="button" class="nq-btn" id="nq-go-contact">Entrar em Contato</button></p></article>' + footerHtml() + "</section>";
    var go = document.getElementById("nq-go-contact");
    if (go) go.addEventListener("click", function () { state.category = "contact"; render(); });
  }

  function renderGallery() {
    var list = ARTWORKS.filter(function (a) {
      if (a.category !== state.category) return false;
      if (state.year && a.year !== state.year) return false;
      return !!a.imageUrl;
    });
    main.innerHTML = '' +
      '<header class="nq-header"><h1>' + escapeHtml((state.category === "watercolor" ? "Aquarelas" : "Pinturas a Oleo") + (state.year ? ": " + state.year : "")) + '</h1><div class="line"></div><div class="line"></div></header>' +
      (list.length ? '<section class="nq-grid">' + list.map(function (a) {
        return '<article class="nq-card"><button type="button" data-open-art="' + escapeHtml(a.id) + '"><img src="' + encodeURI(normalizeText(a.imageUrl)) + '" alt="' + escapeHtml(a.title) + '"></button><div class="nq-meta"><h3>' + escapeHtml(a.title) + ", " + escapeHtml(a.year) + "</h3><p>" + escapeHtml(a.medium) + "</p></div></article>";
      }).join("") + "</section>" : '<p class="nq-empty">Nenhuma imagem encontrada para esta selecao.</p>') +
      footerHtml();
  }

  function render() {
    if (!main) return;
    if (state.category === "about") return renderAbout();
    if (state.category === "contact") return renderContact();
    if (state.category === "course" && state.selectedCourseId) return renderCourse(state.selectedCourseId);
    renderGallery();
  }

  function openArtwork(id) {
    var art = ARTWORKS.find(function (a) { return Number(a.id) === Number(id); });
    if (!art || !modal) return;
    state.selectedArtwork = art;
    modalImage.src = encodeURI(art.imageUrl);
    modalImage.alt = art.title;
    modalTitle.textContent = art.title + ".bmp";
    modalName.textContent = art.title;
    modalMedium.textContent = art.medium + ", " + art.year;
    modal.classList.add("is-open");
    if (imageTab) { imageTab.hidden = false; imageTab.textContent = art.title + ".bmp"; }
  }

  function closeArtwork() {
    if (!modal) return;
    modal.classList.remove("is-open");
    state.selectedArtwork = null;
    if (imageTab) imageTab.hidden = true;
  }

  function handleContactSubmit(event) {
    event.preventDefault();
    var form = event.currentTarget;
    if (!(form instanceof HTMLFormElement)) return;
    var feedback = document.getElementById("nq-contact-feedback");
    var submit = document.getElementById("nq-contact-submit");
    if (submit) submit.setAttribute("disabled", "disabled");
    if (feedback) feedback.textContent = "Enviando...";
    var fd = new FormData(form);
    fd.append("action", "nq_contact_submit");
    fd.append("nonce", CONTACT.nonce || "");
    if (!CONTACT.ajaxUrl) {
      if (feedback) feedback.textContent = "Canal de envio indisponivel.";
      if (submit) submit.removeAttribute("disabled");
      return;
    }
    fetch(CONTACT.ajaxUrl, { method: "POST", body: fd })
      .then(function (r) { return r.json(); })
      .then(function (payload) {
        if (payload && payload.success) {
          if (feedback) feedback.textContent = payload.data && payload.data.message ? payload.data.message : "Mensagem enviada.";
          form.reset();
        } else {
          if (feedback) feedback.textContent = payload && payload.data && payload.data.message ? payload.data.message : "Falha ao enviar.";
        }
      })
      .catch(function () {
        if (feedback) feedback.textContent = "Erro inesperado.";
      })
      .finally(function () {
        if (submit) submit.removeAttribute("disabled");
      });
  }

  function updateMinimizeView() {
    if (!windowWrap || !restoreBtn) return;
    windowWrap.style.display = state.minimized ? "none" : "block";
    restoreBtn.classList.toggle("is-active", !state.minimized && !state.selectedArtwork);
  }

  document.addEventListener("click", function (event) {
    var target = event.target;
    if (!(target instanceof HTMLElement)) return;

    var openArtButton = target.closest("[data-open-art]");
    if (openArtButton instanceof HTMLElement) {
      openArtwork(openArtButton.getAttribute("data-open-art"));
      return;
    }

    var filterButton = target.closest("[data-filter]");
    if (filterButton instanceof HTMLElement) {
      var cat = filterButton.getAttribute("data-filter");
      var year = filterButton.getAttribute("data-year");
      var courseId = filterButton.getAttribute("data-course-id");
      if (!cat) return;
      state.category = cat;
      state.year = year || null;
      state.selectedCourseId = courseId || null;
      render();
      return;
    }

    var oilToggle = target.closest("[data-action='toggle-oil']");
    if (oilToggle) {
      var oilSub = document.getElementById("nq-years-oil");
      if (!oilSub) return;
      var openOil = oilSub.classList.toggle("is-open");
      oilToggle.textContent = (openOil ? "▼ " : "► ") + "pinturas a oleo";
      return;
    }

    var waterToggle = target.closest("[data-action='toggle-watercolor']");
    if (waterToggle) {
      var waterSub = document.getElementById("nq-years-watercolor");
      if (!waterSub) return;
      var openWater = waterSub.classList.toggle("is-open");
      waterToggle.textContent = (openWater ? "▼ " : "► ") + "aquarelas";
      return;
    }

    var courseToggle = target.closest("[data-action='toggle-courses']");
    if (courseToggle) {
      var courseSub = document.getElementById("nq-course-list");
      if (!courseSub) return;
      var openCourse = courseSub.classList.toggle("is-open");
      courseToggle.textContent = (openCourse ? "▼ " : "► ") + "cursos";
    }
  });

  var closeBtn = document.getElementById("nq-modal-close");
  if (closeBtn) closeBtn.addEventListener("click", closeArtwork);
  if (modal) modal.addEventListener("click", function (e) { if (e.target === modal) closeArtwork(); });

  var interestBtn = document.getElementById("nq-interest-btn");
  if (interestBtn) {
    interestBtn.addEventListener("click", function () {
      var art = state.selectedArtwork;
      if (!art) return;
      closeArtwork();
      state.category = "contact";
      renderContact('Ola, tenho interesse na obra "' + art.title + '" (' + art.year + ").");
    });
  }

  var minimizeBtn = document.getElementById("nq-minimize-btn");
  if (minimizeBtn) minimizeBtn.addEventListener("click", function () { state.minimized = true; updateMinimizeView(); });
  if (restoreBtn) restoreBtn.addEventListener("click", function () { state.minimized = !state.minimized; updateMinimizeView(); });
  if (imageTab) {
    imageTab.addEventListener("click", function () {
      if (state.selectedArtwork && modal) modal.classList.add("is-open");
      if (state.minimized) {
        state.minimized = false;
        updateMinimizeView();
      }
    });
  }

  window.setTimeout(function () { if (loading) loading.style.display = "none"; }, 2200);

  renderYearMenu();
  renderCourseMenu();
  render();
  updateMinimizeView();
})();
