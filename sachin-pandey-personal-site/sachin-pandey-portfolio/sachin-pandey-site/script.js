/* ==========================================================================
   SACHIN PANDEY — site behaviour
   No dependencies, no build step.
   Sections: theme · header · mobile nav · scroll progress · active nav
             reveal · canvas background · contact form · misc
   ========================================================================== */

(function () {
  "use strict";

  var root = document.documentElement;
  var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ------------------------------------------------------------------ THEME */
  var THEME_KEY = "sp-theme";
  var themeBtn = document.querySelector(".theme-toggle");

  function applyTheme(theme) {
    root.setAttribute("data-theme", theme);
    if (themeBtn) {
      themeBtn.setAttribute("aria-pressed", String(theme === "dark"));
      themeBtn.setAttribute(
        "aria-label",
        theme === "dark" ? "Switch to light theme" : "Switch to dark theme"
      );
    }
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute("content", theme === "dark" ? "#060a14" : "#f6f8fd");
  }

  var saved = null;
  try { saved = localStorage.getItem(THEME_KEY); } catch (e) { /* storage blocked */ }

  var systemLight = window.matchMedia("(prefers-color-scheme: light)").matches;
  applyTheme(saved || (systemLight ? "light" : "dark"));

  if (themeBtn) {
    themeBtn.addEventListener("click", function () {
      var next = root.getAttribute("data-theme") === "dark" ? "light" : "dark";
      applyTheme(next);
      try { localStorage.setItem(THEME_KEY, next); } catch (e) { /* ignore */ }
    });
  }

  /* ----------------------------------------------------------------- HEADER */
  var header = document.getElementById("site-header");
  var progress = document.getElementById("scroll-progress");
  var toTop = document.querySelector(".to-top");

  function onScroll() {
    var y = window.scrollY || window.pageYOffset;

    if (header) header.classList.toggle("scrolled", y > 12);
    if (toTop) toTop.classList.toggle("show", y > 640);

    if (progress) {
      var doc = document.documentElement;
      var max = doc.scrollHeight - window.innerHeight;
      progress.style.width = (max > 0 ? (y / max) * 100 : 0) + "%";
    }
  }

  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  /* ------------------------------------------------------------- MOBILE NAV */
  var menuBtn = document.querySelector(".menu-toggle");
  var mobileNav = document.getElementById("mobile-nav");

  function setMenu(open) {
    if (!menuBtn || !mobileNav) return;
    mobileNav.hidden = !open;
    menuBtn.setAttribute("aria-expanded", String(open));
    menuBtn.setAttribute("aria-label", open ? "Close menu" : "Open menu");
  }

  if (menuBtn && mobileNav) {
    menuBtn.addEventListener("click", function () {
      setMenu(mobileNav.hidden);
    });

    mobileNav.addEventListener("click", function (e) {
      if (e.target.closest("a")) setMenu(false);
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape") setMenu(false);
    });

    window.addEventListener("resize", function () {
      if (window.innerWidth > 1024) setMenu(false);
    });
  }

  /* ------------------------------------------------------------- ACTIVE NAV */
  var navLinks = Array.prototype.slice.call(document.querySelectorAll(".nav a[href^='#']"));
  var sections = navLinks
    .map(function (a) { return document.querySelector(a.getAttribute("href")); })
    .filter(Boolean);

  if ("IntersectionObserver" in window && sections.length) {
    var navObserver = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          navLinks.forEach(function (a) {
            a.classList.toggle("active", a.getAttribute("href") === "#" + entry.target.id);
          });
        });
      },
      { rootMargin: "-45% 0px -50% 0px", threshold: 0 }
    );
    sections.forEach(function (s) { navObserver.observe(s); });
  }

  /* ----------------------------------------------------------- SCROLL REVEAL */
  var revealSelectors = [
    ".section-head",
    ".glass",
    ".skill-card",
    ".creative-tile",
    ".biz-card",
    ".project-card",
    ".exp-card",
    ".interest",
    ".lang-card",
    ".edu-card",
    ".callout",
    ".hero-facts"
  ];

  var revealEls = document.querySelectorAll(revealSelectors.join(","));

  if (!reduceMotion && "IntersectionObserver" in window) {
    var revealObserver = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          entry.target.classList.add("in");
          revealObserver.unobserve(entry.target);
        });
      },
      { rootMargin: "0px 0px -6% 0px", threshold: 0.06 }
    );

    revealEls.forEach(function (el, i) {
      // don't double-animate nested elements
      if (el.parentElement && el.parentElement.closest(".reveal")) return;
      el.classList.add("reveal");
      el.style.transitionDelay = Math.min(i % 5, 4) * 55 + "ms";
      revealObserver.observe(el);
    });
  }

  /* -------------------------------------------------- ANIMATED BACKGROUND */
  (function background() {
    var canvas = document.getElementById("bg-canvas");
    if (!canvas || reduceMotion) return;

    var ctx = canvas.getContext("2d");
    if (!ctx) return;

    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    var w = 0, h = 0;
    var nodes = [];
    var pointer = { x: -9999, y: -9999 };
    var rafId = null;

    function dotColor() {
      var styles = getComputedStyle(root);
      return styles.getPropertyValue("--canvas-dot").trim() || "rgba(120,170,255,0.55)";
    }
    var color = dotColor();

    function resize() {
      w = canvas.clientWidth;
      h = canvas.clientHeight;
      canvas.width = Math.floor(w * dpr);
      canvas.height = Math.floor(h * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

      var count = Math.round(Math.min(Math.max((w * h) / 26000, 26), 78));
      nodes = [];
      for (var i = 0; i < count; i++) {
        nodes.push({
          x: Math.random() * w,
          y: Math.random() * h,
          vx: (Math.random() - 0.5) * 0.22,
          vy: (Math.random() - 0.5) * 0.22,
          r: Math.random() * 1.5 + 0.7
        });
      }
    }

    function draw() {
      ctx.clearRect(0, 0, w, h);

      var linkDist = 132;

      for (var i = 0; i < nodes.length; i++) {
        var n = nodes[i];
        n.x += n.vx;
        n.y += n.vy;

        if (n.x < -20) n.x = w + 20;
        if (n.x > w + 20) n.x = -20;
        if (n.y < -20) n.y = h + 20;
        if (n.y > h + 20) n.y = -20;

        // gentle pointer attraction
        var pdx = pointer.x - n.x;
        var pdy = pointer.y - n.y;
        var pd = Math.sqrt(pdx * pdx + pdy * pdy);
        if (pd < 170 && pd > 0.5) {
          n.x += (pdx / pd) * 0.28;
          n.y += (pdy / pd) * 0.28;
        }

        ctx.beginPath();
        ctx.arc(n.x, n.y, n.r, 0, Math.PI * 2);
        ctx.fillStyle = color;
        ctx.fill();

        for (var j = i + 1; j < nodes.length; j++) {
          var m = nodes[j];
          var dx = n.x - m.x;
          var dy = n.y - m.y;
          var dist = Math.sqrt(dx * dx + dy * dy);
          if (dist < linkDist) {
            ctx.beginPath();
            ctx.moveTo(n.x, n.y);
            ctx.lineTo(m.x, m.y);
            ctx.strokeStyle = color;
            ctx.globalAlpha = (1 - dist / linkDist) * 0.22;
            ctx.lineWidth = 0.7;
            ctx.stroke();
            ctx.globalAlpha = 1;
          }
        }
      }

      rafId = requestAnimationFrame(draw);
    }

    function start() {
      if (rafId === null) rafId = requestAnimationFrame(draw);
    }
    function stop() {
      if (rafId !== null) { cancelAnimationFrame(rafId); rafId = null; }
    }

    resize();
    start();

    var resizeTimer;
    window.addEventListener("resize", function () {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(function () { resize(); color = dotColor(); }, 180);
    });

    window.addEventListener("pointermove", function (e) {
      pointer.x = e.clientX;
      pointer.y = e.clientY;
    }, { passive: true });

    window.addEventListener("pointerleave", function () {
      pointer.x = -9999; pointer.y = -9999;
    });

    document.addEventListener("visibilitychange", function () {
      if (document.hidden) stop(); else start();
    });

    // re-read colour when the theme changes
    if (themeBtn) {
      themeBtn.addEventListener("click", function () {
        setTimeout(function () { color = dotColor(); }, 60);
      });
    }
  })();

  /* --------------------------------------------------------- CONTACT FORM */
  var form = document.getElementById("contact-form");
  var status = document.getElementById("form-status");
  var submitBtn = document.getElementById("submit-btn");

  function setStatus(kind, message) {
    if (!status) return;
    status.className = "form-status show " + kind;
    status.textContent = message;
  }

  function clearStatus() {
    if (!status) return;
    status.className = "form-status";
    status.textContent = "";
  }

  if (form) {
    var fallbackEmail = form.getAttribute("data-fallback-email") || "";
    var action = form.getAttribute("action") || "";
    // The form now posts to contact.php, which stores the message in MySQL.
    var configured = action.length > 0;

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      clearStatus();

      var name = form.elements.name;
      var email = form.elements.email;
      var message = form.elements.message;
      var fields = [name, email, message];
      var ok = true;

      fields.forEach(function (f) {
        var value = (f.value || "").trim();
        var bad = !value || (f.type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value));
        f.setAttribute("aria-invalid", String(bad));
        if (bad) ok = false;
      });

      if (!ok) {
        setStatus("err", "Please add your name, a valid email address and a message.");
        var firstBad = form.querySelector('[aria-invalid="true"]');
        if (firstBad) firstBad.focus();
        return;
      }

      /* ---- Not configured yet: be honest, hand off to email ---- */
      if (!configured) {
        var subject = encodeURIComponent(
          "Website enquiry" + (form.elements.subject.value ? ": " + form.elements.subject.value : "")
        );
        var body = encodeURIComponent(
          (message.value || "").trim() +
            "\n\n— " + (name.value || "").trim() +
            " (" + (email.value || "").trim() + ")"
        );
        window.location.href =
          "mailto:" + fallbackEmail + "?subject=" + subject + "&body=" + body;

        setStatus(
          "info",
          "The form service isn't connected yet, so your email app has been opened with the message pre-filled. Send it from there and it will reach Sachin."
        );
        return;
      }

      /* ---- Configured: POST to Formspree ---- */
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = "Sending…";
      }

      fetch(action, {
        method: "POST",
        headers: { Accept: "application/json" },
        body: new FormData(form)
      })
        .then(function (res) {
          if (res.ok) {
            setStatus("ok", "Thanks — your message has been sent. Sachin will reply by email.");
            form.reset();
            fields.forEach(function (f) { f.removeAttribute("aria-invalid"); });
          } else {
            return res.json().then(function (data) {
              var msg =
                data && data.errors && data.errors.length
                  ? data.errors.map(function (x) { return x.message; }).join(", ")
                  : "Something went wrong. Please try again or email directly.";
              throw new Error(msg);
            });
          }
        })
        .catch(function (err) {
          setStatus(
            "err",
            (err && err.message ? err.message : "Could not send the message.") +
              " You can also email " + fallbackEmail + " directly."
          );
        })
        .then(function () {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML =
              'Send message <svg class="ico" aria-hidden="true"><use href="#i-arrow-right"/></svg>';
          }
        });
    });

    // clear the error state as soon as the visitor types
    form.addEventListener("input", function (e) {
      if (e.target && e.target.getAttribute) e.target.removeAttribute("aria-invalid");
    });
  }

  /* ------------------------------------------------------------- PLACEHOLDERS */
  // Mark any link still pointing at a placeholder so it's obvious in the UI.
  var placeholders = document.querySelectorAll("[data-placeholder]");
  placeholders.forEach(function (el) {
    var label = el.getAttribute("data-placeholder");
    if (!el.getAttribute("title")) {
      el.setAttribute("title", "Placeholder — replace with your real " + label);
    }
    el.addEventListener("click", function (e) {
      var href = el.getAttribute("href") || "";
      if (href === "#" || href.indexOf("your-") > -1) {
        e.preventDefault();
        console.info(
          "[Sachin Pandey site] Placeholder link (" + label + "). " +
          "Replace this href in index.html with your real URL."
        );
      }
    });
  });

  /* -------------------------------------------------------------------- MISC */
  var year = document.getElementById("year");
  if (year) year.textContent = String(new Date().getFullYear());
})();
