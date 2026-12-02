// Starts entrance animations as things scroll into view. Every page is complete and
// readable without this file.
(() => {
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

    const items = document.querySelectorAll('.reveal');
    if (calm || !('IntersectionObserver' in window)) {
        items.forEach(el => el.classList.add('in'));
    } else {
        const io = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in');
                    io.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px 12% 0px' });
        items.forEach(el => io.observe(el));
    }

})();
