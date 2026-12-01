(function () {
    'use strict';

    const desktop = document.getElementById('main-search-input');
    const mobile = document.getElementById('mobile-search-input');
    if (!desktop && !mobile) {
        return;
    }

    const searchUrl = desktop?.dataset.searchUrl || mobile?.dataset.searchUrl || '/api/search';
    const shopUrl = desktop?.dataset.shopUrl || '/collections';
    const boxes = {
        'main-search-input': document.getElementById('search-results'),
        'mobile-search-input': document.getElementById('mobile-search-results'),
    };
    const clearBtn = document.getElementById('clear-search');
    let timer = 0;
    let request = 0;

    function categoryValue() {
        const select = document.getElementById('search-category');
        return select && select.value && select.value !== 'all' ? select.value : '';
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (char) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char];
        });
    }

    function hideResults() {
        Object.keys(boxes).forEach(function (key) {
            const box = boxes[key];
            if (!box) return;
            box.classList.add('hidden');
            box.innerHTML = '';
        });
    }

    function paint(box, products, query) {
        if (!box) return;
        box.classList.remove('hidden');
        if (!products.length) {
            box.innerHTML = '<p class="qb-search-empty">No products found for “' + escapeHtml(query) + '”.</p>';
            return;
        }
        box.innerHTML = products.map(function (product) {
            return '<a class="qb-search-hit" href="' + escapeHtml(product.url) + '">'
                + '<img src="' + escapeHtml(product.image) + '" alt="" width="44" height="44">'
                + '<span><strong>' + escapeHtml(product.name) + '</strong>'
                + '<small>' + escapeHtml(product.price) + (product.category ? ' · ' + escapeHtml(product.category) : '') + '</small></span></a>';
        }).join('');
    }

    function sync(source, value) {
        [desktop, mobile].forEach(function (input) {
            if (input && input !== source && input.value !== value) {
                input.value = value;
            }
        });
        if (clearBtn) {
            clearBtn.classList.toggle('hidden', value.trim() === '');
        }
    }

    function go(query) {
        const term = query.trim();
        if (term.length < 2) {
            const active = document.activeElement === mobile ? mobile : desktop;
            active?.focus();
            return;
        }
        const url = new URL(shopUrl, window.location.origin);
        url.searchParams.set('q', term);
        const cat = categoryValue();
        if (cat) url.searchParams.set('cat', cat);
        window.location.assign(url.toString());
    }

    function suggest(input) {
        const query = input.value.trim();
        sync(input, input.value);
        window.clearTimeout(timer);
        if (query.length < 2) {
            hideResults();
            return;
        }
        timer = window.setTimeout(function () {
            const ticket = ++request;
            const url = new URL(searchUrl, window.location.origin);
            url.searchParams.set('q', query);
            const cat = categoryValue();
            if (cat) url.searchParams.set('cat', cat);
            fetch(url.toString(), { headers: { Accept: 'application/json' } })
                .then(function (response) { return response.ok ? response.json() : { products: [] }; })
                .then(function (payload) {
                    if (ticket !== request) return;
                    const products = Array.isArray(payload.products) ? payload.products : [];
                    hideResults();
                    paint(boxes[input.id], products, query);
                })
                .catch(function () {
                    if (ticket !== request) return;
                    hideResults();
                });
        }, 180);
    }

    function bind(input) {
        if (!input) return;
        input.addEventListener('input', function () { suggest(input); });
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                go(input.value);
            } else if (event.key === 'Escape') {
                hideResults();
            }
        });
        const bar = input.closest('.qb-search');
        const button = bar ? bar.querySelector('.qb-search-go') : null;
        if (button) {
            button.addEventListener('click', function () { go(input.value); });
        }
    }

    const params = new URLSearchParams(window.location.search);
    const initial = params.get('q') || '';
    if (initial) {
        if (desktop) desktop.value = initial;
        if (mobile) mobile.value = initial;
        if (clearBtn) clearBtn.classList.remove('hidden');
    }

    bind(desktop);
    bind(mobile);

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            if (desktop) desktop.value = '';
            if (mobile) mobile.value = '';
            clearBtn.classList.add('hidden');
            hideResults();
            desktop?.focus();
        });
    }

    document.addEventListener('click', function (event) {
        const target = event.target;
        if (!(target instanceof Element)) return;
        if (target.closest('.qb-search') || target.closest('#search-results') || target.closest('#mobile-search-results')) {
            return;
        }
        hideResults();
    });
})();
