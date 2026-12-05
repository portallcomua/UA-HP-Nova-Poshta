(function () {
  function init() {
    var cfg = window.UAHPNP || {};
    var modal = document.getElementById('ua-hpnp-modal');
    if (!modal) return;
    var form = document.getElementById('ua-hpnp-form');
    var city = document.getElementById('ua-hpnp-city');
    var cityRef = document.getElementById('ua-hpnp-city-ref');
    var settlementRef = document.getElementById('ua-hpnp-settlement-ref');
    var cityName = document.getElementById('ua-hpnp-city-name');
    var cityList = document.getElementById('ua-hpnp-city-list');
    var wh = document.getElementById('ua-hpnp-wh');
    var whRef = document.getElementById('ua-hpnp-wh-value');
    var whList = document.getElementById('ua-hpnp-wh-list');
    var street = document.getElementById('ua-hpnp-street');
    var streetRef = document.getElementById('ua-hpnp-street-ref');
    var streetList = document.getElementById('ua-hpnp-street-list');
    var delivery = document.getElementById('ua-hpnp-delivery-type');
    var whWrap = document.getElementById('ua-hpnp-wh-wrap');
    var addressWrap = document.getElementById('ua-hpnp-address-wrap');
    var msg = document.getElementById('ua-hpnp-msg');
    var submit = document.getElementById('ua-hpnp-submit');
    var warehouses = [], cityTimer, whTimer, streetTimer;

    function message(text) { msg.style.display = 'block'; msg.style.background = '#fde8e8'; msg.textContent = text || cfg.texts.error; }
    function request(action, values, freshNonce) {
      function send(nonce) {
        var fd = new FormData(); fd.append('action', action);
        if (nonce) fd.append('nonce', nonce);
        Object.keys(values || {}).forEach(function (key) { fd.append(key, values[key]); });
        return fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', cache: 'no-store', body: fd })
          .then(function (response) {
            return response.text().then(function (body) {
              var data;
              try { data = JSON.parse(body); } catch (e) { throw new Error('Сервер повернув некоректну відповідь (' + response.status + ').'); }
              if (!response.ok) throw new Error(data && data.data ? data.data : 'HTTP ' + response.status);
              return data;
            });
          });
      }
      if (!freshNonce) return send('');
      var fd = new FormData(); fd.append('action', 'ua_hpnp_nonce');
      return fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', cache: 'no-store', body: fd })
        .then(function (r) { return r.text().then(function (t) { var j; try { j = JSON.parse(t); } catch (e) { throw new Error('Не вдалося оновити захисний токен.'); } if (!r.ok || !j.success || !j.data || !j.data.nonce) throw new Error(j.data || 'Не вдалося оновити захисний токен.'); return send(j.data.nonce); }); });
    }
    function fillList(el, items, label, choose) {
      el.innerHTML = '';
      (items || []).forEach(function (item) {
        var li = document.createElement('li'); li.textContent = label(item); li.tabIndex = 0; li.setAttribute('role', 'option');
        li.addEventListener('click', function () { choose(item); });
        li.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choose(item); } });
        el.appendChild(li);
      });
      el.style.display = items && items.length ? 'block' : 'none';
    }
    function loadWarehouses(query) {
      if (!cityRef.value) return;
      whList.style.display = 'block'; whList.innerHTML = '<li>' + cfg.texts.loading + '</li>';
      request('ua_hpnp_warehouses', { city_ref: cityRef.value, query: query || '', delivery_type: delivery.value }, false)
        .then(function (r) { if (!r.success) throw new Error(r.data || cfg.texts.error); warehouses = Array.isArray(r.data) ? r.data : []; wh.disabled = false; wh.placeholder = warehouses.length ? cfg.texts.warehousePlaceholder : cfg.texts.noWarehouses; fillList(whList, warehouses, function (x) { return x.Description; }, function (x) { wh.value = x.Description; whRef.value = x.Ref; whList.style.display = 'none'; }); })
        .catch(function (e) { warehouses = []; whList.style.display = 'none'; message(e.message); });
    }
    function updateType() {
      var address = delivery.value === 'address';
      whWrap.style.display = address ? 'none' : 'block'; addressWrap.style.display = address ? 'block' : 'none';
      street.required = address; street.disabled = !address;
      document.getElementById('ua-hpnp-building').required = address;
      document.getElementById('ua-hpnp-building').disabled = !address;
      if (address) { wh.value = ''; whRef.value = ''; wh.disabled = true; }
      else { street.value = ''; streetRef.value = ''; if (cityRef.value) loadWarehouses(wh.value.trim()); }
    }

    document.addEventListener('click', function (e) {
      var open = e.target.closest('[data-ua-hpnp-open]');
      if (open) { e.preventDefault(); modal.classList.add('is-open'); modal.setAttribute('aria-hidden', 'false'); }
      if (e.target.closest('[data-ua-hpnp-close]')) { modal.classList.remove('is-open'); modal.setAttribute('aria-hidden', 'true'); }
      if (!city.contains(e.target) && !cityList.contains(e.target)) cityList.style.display = 'none';
      if (!wh.contains(e.target) && !whList.contains(e.target)) whList.style.display = 'none';
      if (!street.contains(e.target) && !streetList.contains(e.target)) streetList.style.display = 'none';
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') modal.classList.remove('is-open'); });
    delivery.addEventListener('change', updateType); updateType();

    city.addEventListener('input', function () {
      clearTimeout(cityTimer); cityRef.value = ''; settlementRef.value = ''; cityName.value = ''; wh.value = ''; whRef.value = ''; street.value = ''; streetRef.value = ''; wh.disabled = true; warehouses = [];
      if (city.value.trim().length < 2) { cityList.style.display = 'none'; return; }
      cityTimer = setTimeout(function () {
        request('ua_hpnp_cities', { query: city.value.trim() }, false).then(function (r) {
          if (!r.success) throw new Error(r.data || cfg.texts.error);
          fillList(cityList, r.data, function (x) { return x.Present || x.MainDescription; }, function (x) {
            city.value = x.Present || x.MainDescription; cityName.value = city.value; cityRef.value = x.DeliveryCity || ''; settlementRef.value = x.Ref || ''; cityList.style.display = 'none';
            if (!cityRef.value) { message(cfg.texts.error); return; }
            wh.disabled = false; loadWarehouses('');
          });
        }).catch(function (e) { cityList.style.display = 'none'; message(e.message); });
      }, 300);
    });
    wh.addEventListener('focus', function () { if (cityRef.value) loadWarehouses(wh.value.trim()); });
    wh.addEventListener('input', function () { whRef.value = ''; clearTimeout(whTimer); whTimer = setTimeout(function () { loadWarehouses(wh.value.trim()); }, 250); });
    street.addEventListener('input', function () {
      clearTimeout(streetTimer); streetRef.value = '';
      if (street.value.trim().length < 2 || !settlementRef.value) { streetList.style.display = 'none'; return; }
      streetTimer = setTimeout(function () {
        request('ua_hpnp_streets', { settlement_ref: settlementRef.value, query: street.value.trim() }, false).then(function (r) {
          if (!r.success) throw new Error(r.data || cfg.texts.error);
          fillList(streetList, r.data, function (x) { return x.Present || x.Description || x.StreetName; }, function (x) { street.value = x.Present || x.Description || x.StreetName; streetRef.value = x.Ref; streetList.style.display = 'none'; });
        }).catch(function (e) { streetList.style.display = 'none'; message(e.message); });
      }, 300);
    });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var isAddress = delivery.value === 'address';
      if (!cityRef.value || (isAddress ? !streetRef.value : !whRef.value)) { message(cfg.texts.select); return; }
      submit.disabled = true; submit.textContent = cfg.texts.processing; msg.style.display = 'none';
      var values = {}; new FormData(form).forEach(function (v, k) { values[k] = v; });
      request('ua_hpnp_submit', values, true).then(function (r) {
        msg.style.display = 'block'; msg.style.background = r.success ? '#e3f5e8' : '#fde8e8'; msg.textContent = r.data || cfg.texts.error;
        if (r.success) { form.reset(); warehouses = []; cityRef.value = ''; settlementRef.value = ''; cityName.value = ''; wh.disabled = true; updateType(); submit.style.display = 'none'; }
        else { submit.disabled = false; submit.textContent = cfg.texts.confirm; }
      }).catch(function (err) { message(err.message); submit.disabled = false; submit.textContent = cfg.texts.confirm; });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true }); else init();
})();