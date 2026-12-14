(() => {
    'use strict';
    const root = document.querySelector('[data-apple-map]');
    if (!root) return;

    const canvas = root.querySelector('[data-apple-canvas]');
    const status = root.querySelector('[data-map-status]');
    const fallback = root.querySelector('iframe[data-src]');
    const section = root.closest('.park-location');
    const link = section.querySelector('[data-map-link]');
    const label = section.querySelector('[data-map-link-label]');
    let map;
    let failed = false;
    let started = false;
    let initialized = false;
    let timeout;

    const useGoogle = () => {
        if (failed) return;
        failed = true;
        clearTimeout(timeout);
        if (map) {
            try { map.destroy(); } catch {}
        }
        canvas.hidden = true;
        status.hidden = true;
        fallback.src = fallback.dataset.src;
        fallback.hidden = false;
        link.href = 'https://www.google.com/maps/search/?api=1&query=43.192368%2C3.094156';
        label.textContent = 'Voir sur Google Maps';
    };

    const init = () => {
        if (failed) return;
        try {
            const mk = window.mapkit;
            if (!mk) return useGoogle();
            mk.addEventListener('error', useGoogle);
            mk.addEventListener('configuration-change', (event) => {
                if (failed || initialized || event.status !== 'Initialized') return;
                initialized = true;
                try {
                    const point = new mk.Coordinate(43.192368, 3.094156);
                    map = new mk.Map(canvas, {
                        colorScheme: root.dataset.theme,
                        showsMapTypeControl: false,
                        showsUserLocationControl: false,
                        isRotationEnabled: false,
                        region: new mk.CoordinateRegion(point, new mk.CoordinateSpan(0.055, 0.075))
                    });
                    map.addAnnotation(new mk.MarkerAnnotation(point, {
                        title: 'Solaris',
                        subtitle: 'Emplacement envisagé',
                        color: '#BB5A39',
                        glyphText: 'S'
                    }));
                    clearTimeout(timeout);
                    status.hidden = true;
                } catch {
                    useGoogle();
                }
            });
            mk.init({
                language: 'fr',
                authorizationCallback: (done) => done(root.dataset.token)
            });
        } catch {
            useGoogle();
        }
    };

    const load = () => {
        if (started) return;
        started = true;
        timeout = setTimeout(useGoogle, 12000);
        const script = document.createElement('script');
        script.src = 'https://cdn.apple-mapkit.com/mk/5.x.x/mapkit.js';
        script.async = true;
        script.onload = init;
        script.onerror = useGoogle;
        document.head.appendChild(script);
    };

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                observer.disconnect();
                load();
            }
        }, { rootMargin: '250px' });
        observer.observe(root);
    } else {
        load();
    }
})();
