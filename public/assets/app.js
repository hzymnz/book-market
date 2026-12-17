document.addEventListener('DOMContentLoaded', function () {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('.alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var box = btn.closest('.alert');
            box.classList.add('is-hiding');
            setTimeout(function () { box.remove(); }, 250);
        });
    });

    document.querySelectorAll('.table-wrap table').forEach(function (table) {
        var heads = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
        table.querySelectorAll('tbody tr').forEach(function (tr) {
            Array.prototype.forEach.call(tr.children, function (td, i) { if (heads[i]) td.setAttribute('data-label', heads[i]); });
        });
        table.classList.add('stack');
    });

    var topbar = document.querySelector('.has-hero .topbar');
    if (topbar) {
        var onScroll = function () { topbar.classList.toggle('is-solid', window.scrollY > 40); };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    var items = document.querySelectorAll('.reveal');
    if (items.length) {
        if (reduce || !('IntersectionObserver' in window)) {
            items.forEach(function (el) { el.classList.add('is-visible'); });
        } else {
            document.documentElement.classList.add('js');
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); }
                });
            }, { threshold: 0.12 });
            items.forEach(function (el) { io.observe(el); });
        }
    }

    var hero = document.querySelector('[data-slider]');
    if (hero) {
        var slides = hero.querySelectorAll('.slide');
        var dots = hero.querySelectorAll('.hero-dots button');
        var current = 0;
        var delay = 2000;
        var timer = null;
        hero.style.setProperty('--slide-ms', delay + 'ms');

        function show(n) {
            current = (n + slides.length) % slides.length;
            slides.forEach(function (s, i) {
                s.classList.toggle('is-active', i === current);
                s.setAttribute('aria-hidden', i === current ? 'false' : 'true');
            });
            dots.forEach(function (d, i) {
                d.classList.remove('is-active');
                if (i === current) { void d.offsetWidth; d.classList.add('is-active'); }
            });
        }
        function play() {
            clearInterval(timer);
            timer = setInterval(function () { show(current + 1); }, delay);
        }

        hero.querySelector('.hero-arrow.next').addEventListener('click', function () { show(current + 1); play(); });
        hero.querySelector('.hero-arrow.prev').addEventListener('click', function () { show(current - 1); play(); });
        dots.forEach(function (d, i) { d.addEventListener('click', function () { show(i); play(); }); });

        var startX = null;
        hero.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
        hero.addEventListener('touchend', function (e) {
            if (startX === null) return;
            var dx = e.changedTouches[0].clientX - startX;
            if (Math.abs(dx) > 50) { show(current + (dx < 0 ? 1 : -1)); play(); }
            startX = null;
        });

        play();
    }
});
