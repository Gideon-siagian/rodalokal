import L from 'leaflet';

const TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
const BRAND = '#16324F';

function baseMap(el, lat, lng, zoom, options = {}) {
    const map = L.map(el, { scrollWheelZoom: false, ...options }).setView([lat, lng], zoom);
    L.tileLayer(TILE_URL, { maxZoom: 19, attribution: TILE_ATTR }).addTo(map);
    return map;
}

function htmlIcon(html) {
    return L.divIcon({ className: 'map-icon', html, iconSize: null });
}

function escapeHtml(text) {
    return String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function centerMarker(map, center) {
    L.circleMarker([center.lat, center.lng], { radius: 5, color: '#18222C', weight: 2, fillColor: '#fff', fillOpacity: 1 })
        .addTo(map)
        .bindTooltip(escapeHtml(center.label), { direction: 'top' });
}

export function registerMaps(Alpine) {
    // Halaman cari: label harga per rental, klik untuk menyorot kartu.
    Alpine.data('searchMap', (cfg) => {
        // Objek Leaflet disimpan di luar state reaktif Alpine (proxy merusak Leaflet).
        let map = null;
        let area = null;
        let points = [];
        const markers = {};

        return {
            selected: null,
            init() {
                map = baseMap(this.$refs.map, cfg.center.lat, cfg.center.lng, 12, { zoomControl: false });
                L.control.zoom({ position: 'topright', zoomInTitle: 'Perbesar peta', zoomOutTitle: 'Perkecil peta' }).addTo(map);
                centerMarker(map, cfg.center);
                points = [[cfg.center.lat, cfg.center.lng]];
                cfg.pins.forEach((pin) => {
                    const marker = L.marker([pin.lat, pin.lng], { icon: this.pinIcon(pin, false), title: pin.name }).addTo(map);
                    marker.on('click', () => this.select(pin.partnerId));
                    markers[pin.partnerId] = { marker, pin };
                    points.push([pin.lat, pin.lng]);
                });
                if (points.length > 1) map.fitBounds(points, { padding: [40, 40], maxZoom: 14 });
            },
            // Label ringkas: harga per hari ("Rp150rb/hr"), atau "mulai Rp150rb/hr · 3" bila rental punya beberapa kendaraan.
            pinText(pin) {
                const price = `Rp${String(pin.label).replace(/^mulai\s+/, '')}/hr`;
                return pin.count > 1 ? `mulai ${price} · ${pin.count}` : price;
            },
            pinIcon(pin, active) {
                return htmlIcon(`<span class="map-pill${active ? ' is-active' : ''}">${escapeHtml(this.pinText(pin))}</span>`);
            },
            select(id) {
                this.selected = this.selected === id ? null : id;
                Object.values(markers).forEach(({ marker, pin }) => marker.setIcon(this.pinIcon(pin, pin.partnerId === this.selected)));
                // Lingkaran perkiraan jingga putus-putus untuk rental yang dipilih (titiknya sudah dikaburkan server).
                if (area) {
                    area.remove();
                    area = null;
                }
                const m = markers[this.selected];
                if (m) {
                    area = L.circle([m.pin.lat, m.pin.lng], { radius: 400, color: '#F26B1D', weight: 1.5, dashArray: '4 4', fillColor: '#F26B1D', fillOpacity: 0.14, interactive: false }).addTo(map);
                }
                this.$dispatch('rental-selected', { id: this.selected });
            },
            selectedText() {
                const m = markers[this.selected];
                return m ? `${m.pin.name} · ${m.pin.count} kendaraan · ${m.pin.distance} dari ${cfg.center.label}` : '';
            },
            resize() {
                this.$nextTick(() => {
                    map.invalidateSize();
                    if (points.length > 1) map.fitBounds(points, { padding: [40, 40], maxZoom: 14 });
                });
            },
        };
    });

    // Halaman detail & pesanan: lingkaran perkiraan area, atau pin persis setelah dikonfirmasi.
    Alpine.data('areaMap', (cfg) => ({
        init() {
            const map = baseMap(this.$refs.map, cfg.lat, cfg.lng, cfg.exact ? 15 : 14);
            if (cfg.exact) {
                L.marker([cfg.lat, cfg.lng], { icon: htmlIcon('<span class="map-letter">R</span>'), title: cfg.label || 'Rental' }).addTo(map);
            } else {
                L.circle([cfg.lat, cfg.lng], { radius: 600, color: BRAND, weight: 1.5, fillColor: BRAND, fillOpacity: 0.15 }).addTo(map);
            }
            if (cfg.center) centerMarker(map, cfg.center);
        },
    }));

    // Halaman bandingkan: pin huruf A/B/C.
    Alpine.data('compareMap', (cfg) => ({
        init() {
            const map = baseMap(this.$refs.map, cfg.center.lat, cfg.center.lng, 12);
            centerMarker(map, cfg.center);
            const points = [[cfg.center.lat, cfg.center.lng]];
            cfg.pins.forEach((p) => {
                const html = `<span class="map-letter" style="margin-left:${(Number(p.offset) || 0) * 28}px">${escapeHtml(p.letter)}</span>`;
                L.marker([p.lat, p.lng], { icon: htmlIcon(html), title: p.name }).addTo(map);
                points.push([p.lat, p.lng]);
            });
            map.fitBounds(points, { padding: [40, 40], maxZoom: 14 });
        },
    }));

    // Dashboard mitra: posisi armada, diperbarui tiap 5 detik.
    Alpine.data('trackMap', (cfg) => {
        // Objek Leaflet dan timer di luar state reaktif Alpine.
        let map = null;
        const layers = {};
        let timer = null;

        return {
            vehicles: {},
            init() {
                map = baseMap(this.$refs.map, cfg.garage.lat, cfg.garage.lng, 12);
                L.rectangle(cfg.zone, { color: BRAND, weight: 1.5, dashArray: '6 5', fill: false })
                    .addTo(map)
                    .bindTooltip(escapeHtml(cfg.zoneLabel));
                L.marker([cfg.garage.lat, cfg.garage.lng], { icon: htmlIcon('<span class="map-garage">G</span>'), title: 'Garasi' }).addTo(map);
                this.apply(cfg.initial.vehicles);
                const points = cfg.initial.vehicles.map((v) => [v.lat, v.lng]);
                points.push([cfg.garage.lat, cfg.garage.lng]);
                map.fitBounds(points, { padding: [50, 50], maxZoom: 14 });
                timer = setInterval(() => this.refresh(), 5000);
            },
            destroy() {
                clearInterval(timer);
            },
            async refresh() {
                try {
                    const res = await fetch(cfg.dataUrl, { headers: { Accept: 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    // Daftar peringatan dirender server; muat ulang bila ada yang berubah.
                    if (data.alertsSignature !== cfg.initial.alertsSignature) {
                        const k = 'rl-reload-' + cfg.dataUrl;
                        let allowed = true;
                        try {
                            const last = Number(sessionStorage.getItem(k)) || 0;
                            if (Date.now() - last > 15000) sessionStorage.setItem(k, String(Date.now()));
                            else allowed = false;
                        } catch (e) {
                            // Storage tidak tersedia: tetap muat ulang.
                        }
                        if (allowed) window.location.reload();
                        return;
                    }
                    this.apply(data.vehicles);
                } catch (e) {
                    // Jaringan putus sesaat: coba lagi di putaran berikutnya.
                }
            },
            apply(list) {
                list.forEach((v) => {
                    this.vehicles[v.id] = v;
                    const label = v.moving ? `<b>${escapeHtml(v.plate)}</b>` : '';
                    const icon = htmlIcon(`<span class="map-veh is-${escapeHtml(v.state)}">${label}</span>`);
                    const layer = layers[v.id];
                    if (!layer) {
                        layers[v.id] = {
                            marker: L.marker([v.lat, v.lng], { icon, title: `${v.model} ${v.plate}` }).addTo(map),
                            trail: L.polyline(v.trail, { color: BRAND, weight: 2, opacity: 0.5, dashArray: '2 4' }).addTo(map),
                        };
                    } else {
                        layer.marker.setLatLng([v.lat, v.lng]);
                        layer.marker.setIcon(icon);
                        layer.trail.setLatLngs(v.trail);
                    }
                });
            },
            info(id) {
                const v = this.vehicles[id];
                if (!v) return '';
                if (v.state === 'lost') return `Sinyal hilang · terakhir ${v.updated}`;
                if (!v.moving) return v.updated;
                return `${v.speed > 0 ? v.speed + ' km/j' : 'Berhenti'} · ${v.updated}`;
            },
        };
    });

    // Form mitra: pilih titik lokasi rental dengan menggeser pin, klik peta, atau GPS perangkat.
    Alpine.data('locationPicker', (cfg) => {
        let map = null;
        let marker = null;

        return {
            lat: Number(cfg.lat),
            lng: Number(cfg.lng),
            error: '',
            init() {
                map = baseMap(this.$refs.map, this.lat, this.lng, cfg.zoom || 14);
                marker = L.marker([this.lat, this.lng], {
                    draggable: true,
                    icon: htmlIcon('<span class="map-letter">R</span>'),
                    title: 'Lokasi rental',
                }).addTo(map);
                marker.on('dragend', () => {
                    const p = marker.getLatLng();
                    this.set(p.lat, p.lng);
                });
                map.on('click', (e) => this.set(e.latlng.lat, e.latlng.lng));
            },
            set(lat, lng) {
                this.lat = Math.round(lat * 1e6) / 1e6;
                this.lng = Math.round(lng * 1e6) / 1e6;
                marker.setLatLng([this.lat, this.lng]);
                this.error = '';
            },
            recenter(lat, lng) {
                this.set(Number(lat), Number(lng));
                map.setView([this.lat, this.lng], 13);
            },
            useMyLocation() {
                const fail = () => { this.error = 'Lokasi tidak bisa dibaca. Geser pin secara manual.'; };
                if (!navigator.geolocation) {
                    fail();
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.set(pos.coords.latitude, pos.coords.longitude);
                        map.setView([this.lat, this.lng], 16);
                    },
                    fail,
                    { enableHighAccuracy: true, timeout: 10000 },
                );
            },
        };
    });
}
