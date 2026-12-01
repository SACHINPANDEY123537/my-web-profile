  </div><!-- /.admin-content -->
</div><!-- /.admin-main -->

<script>
  (function () {
    var btn = document.getElementById('menu-btn');
    var side = document.getElementById('sidebar');
    if (btn && side) {
      btn.addEventListener('click', function () {
        side.classList.toggle('open');
      });
    }

    // Confirm destructive actions
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
      el.addEventListener('click', function (e) {
        if (!window.confirm(el.getAttribute('data-confirm'))) {
          e.preventDefault();
        }
      });
    });

    // Live preview for image inputs
    document.querySelectorAll('[data-preview]').forEach(function (input) {
      input.addEventListener('change', function () {
        var target = document.querySelector(input.getAttribute('data-preview'));
        if (target && input.files && input.files[0]) {
          target.src = URL.createObjectURL(input.files[0]);
        }
      });
    });
    // Light / dark theme — remembered per browser
    var themeBtn = document.getElementById('theme-btn');
    var stored = null;
    try { stored = localStorage.getItem('sp-admin-theme'); } catch (err) { stored = null; }
    if (stored === 'light' || stored === 'dark') {
      document.documentElement.setAttribute('data-theme', stored);
    }
    if (themeBtn) {
      themeBtn.addEventListener('click', function () {
        var next = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', next);
        try { localStorage.setItem('sp-admin-theme', next); } catch (err) {}
      });
    }
  })();
</script>
</body>
</html>
