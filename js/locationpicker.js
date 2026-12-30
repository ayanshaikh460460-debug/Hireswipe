/* Location picker with a search bar and a pin. Uses Google Maps when googleKey is set,
   otherwise OpenStreetMap (Leaflet). Saves address text plus latitude/longitude into the given inputs.
   LocationPicker({mapEl, searchEl, findBtn, resultsEl, addressEl, latEl, lngEl, coordsEl, googleKey, onPin}) */
function LocationPicker(o) {
  let map = null, marker = null, api = {};
  const setCoords = (la, lo) => {
    o.latEl.value = la.toFixed(6); o.lngEl.value = lo.toFixed(6);
    if (o.coordsEl) o.coordsEl.textContent = 'Pinned at ' + la.toFixed(5) + ', ' + lo.toFixed(5);
    if (o.onPin) o.onPin();
  };
  const saved = () => { const la = parseFloat(o.latEl.value), lo = parseFloat(o.lngEl.value); return (isNaN(la) || isNaN(lo)) ? null : [la, lo]; };

  function initLeaflet() {
    map = L.map(o.mapEl).setView([22.9, 78.9], 5);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap contributors'}).addTo(map);
    const put = (la, lo, label, zoom, skip) => {
      if (marker) marker.setLatLng([la, lo]);
      else { marker = L.marker([la, lo], {draggable: true}).addTo(map); marker.on('dragend', () => { const q = marker.getLatLng(); put(q.lat, q.lng); }); }
      setCoords(la, lo);
      if (zoom) map.setView([la, lo], zoom);
      if (label) { o.addressEl.value = label; return; }
      if (skip) return;
      fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + la + '&lon=' + lo)
        .then(r => r.json()).then(d => { if (d && d.display_name) o.addressEl.value = d.display_name; }).catch(() => {});
    };
    map.on('click', e => put(e.latlng.lat, e.latlng.lng));
    const find = () => {
      const q = (o.searchEl.value || '').trim();
      if (q.length < 3) { o.resultsEl.textContent = 'Type at least 3 characters to search.'; return; }
      o.resultsEl.textContent = 'Searching...';
      fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&q=' + encodeURIComponent(q))
        .then(r => r.json()).then(list => {
          o.resultsEl.innerHTML = '';
          if (!list.length) { o.resultsEl.textContent = 'No places found. Try another search, or click the map.'; return; }
          list.forEach(it => {
            const b = document.createElement('button'); b.type = 'button'; b.className = 'chip'; b.textContent = it.display_name;
            b.onclick = () => { put(parseFloat(it.lat), parseFloat(it.lon), it.display_name, 16); o.resultsEl.innerHTML = ''; };
            o.resultsEl.appendChild(b);
          });
        }).catch(() => { o.resultsEl.textContent = 'Could not search right now. Click the map to pin the place.'; });
    };
    if (o.findBtn) o.findBtn.onclick = find;
    o.searchEl.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); find(); } });
    const s = saved(); if (s) put(s[0], s[1], null, 15, true);
    api.refresh = () => map.invalidateSize();
  }

  function initGoogle() {
    map = new google.maps.Map(o.mapEl, {center: {lat: 22.9, lng: 78.9}, zoom: 5, mapTypeControl: false, streetViewControl: false});
    const geo = new google.maps.Geocoder();
    const put = (la, lo, label, zoom, skip) => {
      const p = {lat: la, lng: lo};
      if (marker) marker.setPosition(p);
      else { marker = new google.maps.Marker({map: map, position: p, draggable: true}); marker.addListener('dragend', () => { const q = marker.getPosition(); put(q.lat(), q.lng()); }); }
      setCoords(la, lo);
      if (zoom) { map.setCenter(p); map.setZoom(zoom); }
      if (label) { o.addressEl.value = label; return; }
      if (skip) return;
      geo.geocode({location: p}, (r, st) => { if (st === 'OK' && r && r[0]) o.addressEl.value = r[0].formatted_address; });
    };
    map.addListener('click', e => put(e.latLng.lat(), e.latLng.lng()));
    const ac = new google.maps.places.Autocomplete(o.searchEl, {fields: ['geometry', 'formatted_address']});
    ac.addListener('place_changed', () => { const p = ac.getPlace(); if (p && p.geometry) put(p.geometry.location.lat(), p.geometry.location.lng(), p.formatted_address, 16); });
    o.searchEl.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
    if (o.findBtn) o.findBtn.style.display = 'none';
    const s = saved(); if (s) put(s[0], s[1], null, 15, true);
    api.refresh = () => google.maps.event.trigger(map, 'resize');
  }

  api.init = () => {
    if (map) return;
    if (!o.googleKey) return initLeaflet();
    if (window.google && google.maps && google.maps.places) return initGoogle();
    window.__gmReady = initGoogle;
    const s = document.createElement('script');
    s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(o.googleKey) + '&libraries=places&callback=__gmReady';
    s.async = true; document.head.appendChild(s);
  };
  api.refresh = api.refresh || function () {};
  return api;
}
