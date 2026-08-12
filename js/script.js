document.addEventListener("DOMContentLoaded", () => {
  // ================================
  // MOBILE MENU
  // ================================

  const menuButton = document.querySelector(".menu-toggle");
  const navbar = document.querySelector(".navbar");
  const navLinks = document.querySelectorAll(".nav-links a");

  if (menuButton && navbar) {
    menuButton.addEventListener("click", () => {
      const isOpen = navbar.classList.toggle("menu-open");

      menuButton.setAttribute(
        "aria-expanded",
        isOpen ? "true" : "false"
      );
    });
  }

  // Fermer le menu après avoir cliqué sur un lien
  navLinks.forEach((link) => {
    link.addEventListener("click", () => {
      navbar?.classList.remove("menu-open");

      menuButton?.setAttribute(
        "aria-expanded",
        "false"
      );
    });
  });


  // ================================
  // COPYRIGHT YEAR
  // ================================

  const yearElement = document.querySelector("#year");

  if (yearElement) {
    yearElement.textContent = new Date().getFullYear();
  }


  // ================================
  // 3D HOVER EFFECT
  // ================================

  const visualCards = document.querySelectorAll(".visual-card");

  visualCards.forEach((card) => {

    card.addEventListener("pointermove", (event) => {

      // Désactiver l'effet sur mobile/tablette
      if (window.innerWidth < 900) return;

      const rect = card.getBoundingClientRect();

      const x =
        (event.clientX - rect.left) /
        rect.width -
        0.5;

      const y =
        (event.clientY - rect.top) /
        rect.height -
        0.5;

      const rotateX = y * -3;
      const rotateY = x * 3;

      card.style.transform = `
        perspective(700px)
        rotateX(${rotateX}deg)
        rotateY(${rotateY}deg)
        translateY(-2px)
      `;
    });


    // Réinitialiser la carte lorsque la souris sort
    card.addEventListener("pointerleave", () => {
      card.style.transform = "";
    });

  });


  // ================================
  // PAGE LOAD ANIMATION
  // ================================

  window.addEventListener("load", () => {
    document.body.classList.add("page-loaded");
  });


  // ================================
  // SMOOTH SCROLL
  // ================================

  document.querySelectorAll('a[href^="#"]').forEach((link) => {

    link.addEventListener("click", (event) => {

      const targetId = link.getAttribute("href");

      if (!targetId || targetId === "#") return;

      const target = document.querySelector(targetId);

      if (!target) return;

      event.preventDefault();

      target.scrollIntoView({
        behavior: "smooth",
        block: "start"
      });

    });

  });

});