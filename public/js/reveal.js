// Fades sections in as they scroll into view. The CSS only hides .reveal
// elements when JS runs and the visitor allows motion, so nothing stays hidden.
(function () {
    var items = document.querySelectorAll('.reveal');
    if (!('IntersectionObserver' in window)) {
        items.forEach(function (el) { el.classList.add('is-in'); });
        return;
    }
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-in');
                observer.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -10% 0px' });
    items.forEach(function (el) {
        var siblings = el.parentElement.querySelectorAll(':scope > .reveal');
        var index = Array.prototype.indexOf.call(siblings, el);
        if (index > 0) el.style.setProperty('--delay', Math.min(index, 6) * 0.08 + 's');
        observer.observe(el);
    });

    // Touch screens have no hover, so the closing street light turns on when it scrolls into view.
    var closing = document.querySelector('.closing');
    if (closing && window.matchMedia('(hover: none)').matches) {
        var lamp = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) { closing.classList.toggle('is-lit', entry.isIntersecting); });
        }, { threshold: 0.5 });
        lamp.observe(closing);
    }
})();
