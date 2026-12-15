(() => {
    const form = document.querySelector('#catalogue-filters');
    if (!form) return;
    const results = document.querySelector('#catalogue-results');
    const message = document.querySelector('#catalogue-message');
    const sort = document.querySelector('#sort');
    const min = document.querySelector('#min-price');
    const max = document.querySelector('#max-price');
    let activeRequest;

    function valid() {
        max.setCustomValidity('');
        if (min.value !== '' && max.value !== '' && Number(min.value) > Number(max.value)) {
            max.setCustomValidity('Maximum price must be at least the minimum price.');
        }
        return form.reportValidity();
    }

    async function load(page = 1, scrollToResults = false) {
        if (!valid()) return;
        activeRequest?.abort();
        const controller = new AbortController();
        activeRequest = controller;
        const params = new URLSearchParams(new FormData(form));
        params.set('page', String(page));
        message.className = '';
        message.textContent = 'Loading products…';
        results.setAttribute('aria-busy', 'true');
        results.classList.add('is-loading');   // fades the old results and shows the loading bar (motion.css)
        try {
            const response = await fetch(form.dataset.endpoint + '?' + params, {
                signal: controller.signal,
                headers: { Accept: 'application/json' }
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Unable to load products.');
            // HTML is rendered by our own endpoint using M8's escape helper.
            results.innerHTML = data.html;
            params.set('page', String(data.page));
            history.replaceState(null, '', form.action + '?' + params);
            message.textContent = '';
            if (scrollToResults) {
                results.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            message.className = 'alert alert-warning';
            message.textContent = error.message || 'Unable to load products.';
        } finally {
            if (activeRequest === controller) {
                results.removeAttribute('aria-busy');
                results.classList.remove('is-loading');
            }
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        load();
    });
    sort.addEventListener('change', () => load());
    form.addEventListener('input', () => max.setCustomValidity(''));
    results.addEventListener('click', event => {
        const link = event.target.closest('[data-page]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        load(Number(link.dataset.page), true);
    });
})();

