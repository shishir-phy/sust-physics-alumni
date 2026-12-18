// Members-only map on the directory page. Data comes from the page (no extra request).
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('member-map');
    const dataEl = document.getElementById('member-map-data');
    if (!el || !dataEl || !window.L) return;
    const points = JSON.parse(dataEl.textContent || '[]');
    const css = getComputedStyle(document.documentElement);
    const accent = css.getPropertyValue('--accent').trim() || '#d4a537';
    const brand = css.getPropertyValue('--brand').trim() || '#0d4a2f';

    const map = L.map(el, { scrollWheelZoom: false, worldCopyJump: true, minZoom: 2 });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 10,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const bounds = [];
    points.forEach((p) => {
        const r = Math.min(30, 7 + Math.sqrt(p.count) * 4);
        const m = L.circleMarker([p.lat, p.lng], { radius: r, color: brand, weight: 2, fillColor: accent, fillOpacity: 0.85 }).addTo(map);
        m.bindTooltip(`${esc(p.label)}: ${p.count}`, { direction: 'top' });
        const list = p.people.map((x) => `<li><a href="${esc(x.url)}" data-member="${Number(x.id) || ''}">${esc(x.name)}</a> <span>${esc(x.session || '')}</span></li>`).join('');
        const more = p.count > p.people.length ? `<p>and ${p.count - p.people.length} more</p>` : '';
        m.bindPopup(`<strong>${esc(p.label)}</strong><span class="map-count">${p.count} alum${p.count === 1 ? 'nus' : 'ni'}</span><ul class="map-people">${list}</ul>${more}`, { maxWidth: 260 });
        bounds.push([p.lat, p.lng]);
    });
    if (bounds.length > 1) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 6 });
    else map.setView(bounds[0] || [23.8, 90.4], 5);
    el.addEventListener('click', () => map.scrollWheelZoom.enable(), { once: true });
});
