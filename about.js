/* About page: smooth in-page links and scroll reveal. Respects prefers-reduced-motion. */
(function () {
    var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.documentElement.classList.add('js');

    var heroVideo = document.querySelector('.ab-hero-video');
    if (calm && heroVideo) {
        heroVideo.pause();
        heroVideo.removeAttribute('autoplay');
    }

    document.querySelectorAll('a[href^="#"]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            var id = link.getAttribute('href');
            if (id.length < 2) return;

            var target = document.querySelector(id);
            if (!target) return;

            event.preventDefault();
            target.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'start' });
            history.replaceState(null, '', id);
            target.setAttribute('tabindex', '-1');
            target.focus({ preventScroll: true });
        });
    });

    var elements = document.querySelectorAll('.rv');
    if (calm || !('IntersectionObserver' in window)) {
        elements.forEach(function (element) {
            element.classList.add('in');
        });
        return;
    }

    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('in');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15 });

    elements.forEach(function (element, index) {
        element.style.transitionDelay = (index % 4) * 80 + 'ms';
        observer.observe(element);
    });
})();
