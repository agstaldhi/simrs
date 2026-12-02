/**
 * SIMRS & Public Portal - Navigation Drawer & Responsive Menu Handler
 */
(function () {
  "use strict";

  // 1. SIMRS Internal Sidebar Toggle (Mobile Drawer + Desktop Collapse)
  const mobileMenuToggle = document.getElementById("mobileMenuToggle");
  const desktopSidebarToggle = document.getElementById("desktopSidebarToggle");
  const mobileMenuClose = document.getElementById("mobileMenuClose");
  const sidebar = document.getElementById("sidebar");
  const overlay = document.getElementById("mobileMenuOverlay");

  function openMobileSidebar() {
    if (!sidebar || !overlay) return;
    sidebar.classList.add("mobile-open");
    overlay.classList.add("active");
    if (mobileMenuToggle) mobileMenuToggle.setAttribute("aria-expanded", "true");
    document.body.style.overflow = "hidden";
  }

  function closeMobileSidebar() {
    if (!sidebar || !overlay) return;
    sidebar.classList.remove("mobile-open");
    overlay.classList.remove("active");
    if (mobileMenuToggle) mobileMenuToggle.setAttribute("aria-expanded", "false");
    document.body.style.overflow = "";
  }

  if (mobileMenuToggle && sidebar) {
    mobileMenuToggle.addEventListener("click", function () {
      if (sidebar.classList.contains("mobile-open")) {
        closeMobileSidebar();
      } else {
        openMobileSidebar();
      }
    });
  }

  if (desktopSidebarToggle && sidebar) {
    desktopSidebarToggle.addEventListener("click", function () {
      const collapsed = sidebar.classList.toggle("collapsed");
      desktopSidebarToggle.setAttribute("aria-expanded", collapsed ? "false" : "true");
    });
  }

  if (mobileMenuClose) {
    mobileMenuClose.addEventListener("click", closeMobileSidebar);
  }

  if (overlay) {
    overlay.addEventListener("click", closeMobileSidebar);
  }

  if (sidebar) {
    sidebar.querySelectorAll(".nav-link").forEach(function (link) {
      link.addEventListener("click", function () {
        if (window.innerWidth < 992) {
          closeMobileSidebar();
        }
      });
    });

    sidebar.addEventListener("keydown", function (e) {
      if (e.key === "Tab" && sidebar.classList.contains("mobile-open")) {
        const focusable = sidebar.querySelectorAll(
          'button, a, input, select, textarea, [tabindex]:not([tabindex="-1"])'
        );
        if (!focusable.length) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          last.focus();
          e.preventDefault();
        } else if (!e.shiftKey && document.activeElement === last) {
          first.focus();
          e.preventDefault();
        }
      }
    });
  }

  // 2. Public Hospital Portal Mobile Drawer
  const pubToggle = document.getElementById("pubMobileToggle");
  const pubDrawer = document.getElementById("pubMobileDrawer");

  function setPubDrawer(open) {
    if (!pubToggle || !pubDrawer) return;
    pubDrawer.classList.toggle("open", open);
    pubToggle.setAttribute("aria-expanded", open ? "true" : "false");
  }

  if (pubToggle && pubDrawer) {
    pubToggle.addEventListener("click", function () {
      setPubDrawer(!pubDrawer.classList.contains("open"));
    });
  }

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      if (sidebar && sidebar.classList.contains("mobile-open")) {
        closeMobileSidebar();
        if (mobileMenuToggle) mobileMenuToggle.focus();
      }
      if (pubDrawer && pubDrawer.classList.contains("open")) {
        setPubDrawer(false);
        if (pubToggle) pubToggle.focus();
      }
    }
  });

  let resizeTimer;
  window.addEventListener("resize", function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function () {
      if (window.innerWidth >= 992) {
        closeMobileSidebar();
        setPubDrawer(false);
      }
    }, 150);
  });
})();
