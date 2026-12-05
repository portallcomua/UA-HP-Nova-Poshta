(function () {
  'use strict';

  function parseJsonSafe(text) {
    if (!text) return null;
    try {
      return JSON.parse(text);
    } catch (e) {
      var idx = text.indexOf('{');
      if (idx > 0) {
        try {
          return JSON.parse(text.slice(idx));
        } catch (e2) {
          return null;
        }
      }
      return null;
    }
  }

  function init() {
    var cfg = window.UAHPNP || {};
    if (!cfg.ajax) return;

    // 1. Place / deduplicate order button on listing pages.
    var modal = document.getElementById('ua-hpnp-modal');
    var allButtons = Array.prototype.slice.call(document.querySelectorAll('[data-ua-hpnp-open]'));
    var floating = document.querySelector('.ua-hpnp-floating-order');
    if (allButtons.length > 1 && floating && floating.parentNode) {
      floating.parentNode.removeChild(floating);
    } else if (floating) {
      var targets = Array.prototype.slice.call(
        document.querySelectorAll('h1,h2,h3,h4,div,section,span,a,button')
      ).filter(function (el) {
        return el.children.length < 4 && /Відповісти на оголошення|Reply to listing/i.test((el.textContent || '').trim());
      });
      var anchor = targets[0] || null;
      var placed = false;
      if (anchor) {
        var box = anchor.closest('.hp-listing__action,.hp-listing__actions,.hp-listing__action--message,.hp-block') || anchor.parentElement;
        if (box && box.parentNode) {
          box.parentNode.insertBefore(floating, box.nextSibling);
          placed = true;
        }
      }
      if (!placed) {
        var selectors = ['.hp-listing__actions', '.hp-listing__sidebar', '.hp-page__sidebar', '.hp-listing__details', '.hp-listing__content', '.hp-listing'];
        for (var i = 0; i < selectors.length; i++) {
          var slot = document.querySelector(selectors[i]);
          if (slot) {
            slot.appendChild(floating);
            placed = true;
            break;
          }
        }
      }
      if (!placed) {
        var article = document.querySelector('article.hp-listing,article.hentry,main article,main');
        if (article) {
          var h1 = article.querySelector('h1');
          if (h1 && h1.parentNode) h1.parentNode.insertBefore(floating, h1.nextSibling);
          else article.insertBefore(floating, article.firstChild);
        }
      }
      floating.style.display = 'block';
    }

    function postAjax(action, extra) {
      var fd = new FormData();
      fd.append('action', action);
      if (extra) {
        Object.keys(extra).forEach(function (k) {
          fd.append(k, extra[k] === undefined || extra[k] === null ? '' : extra[k]);
        });
      }
      return fetch(cfg.ajax, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        body: fd
      })
        .then(function (r) {
          return r.text().then(function (txt) {
            var json = parseJsonSafe(txt);
            if (!json) {
              return { success: false, data: { message: (cfg.texts && cfg.texts.error) || 'Error' } };
            }
            return json;
          });
        })
        .catch(function () {
          return { success: false, data: { message: (cfg.texts && cfg.texts.networkError) || (cfg.texts && cfg.texts.error) || 'Network error' } };
        });
    }

    function extractMessage(data) {
      if (!data) return (cfg.texts && cfg.texts.error) || 'Error';
      if (typeof data === 'string') return data;
      if (typeof data.message === 'string') return data.message;
      return (cfg.texts && cfg.texts.error) || 'Error';
    }

    // 2. Refresh tracking buttons in seller/buyer cabinets.
    document.addEventListener('click', function (e) {
      var refreshBtn = e.target.closest ? e.target.closest('[data-ua-hpnp-refresh]') : null;
      if (refreshBtn) {
        e.preventDefault();
        var orderId = refreshBtn.getAttribute('data-ua-hpnp-refresh');
        var nonce = refreshBtn.getAttribute('data-nonce') || cfg.nonce || '';
        var origText = refreshBtn.textContent;
        refreshBtn.disabled = true;
        refreshBtn.textContent = (cfg.texts && cfg.texts.loading) || '...';
        postAjax('ua_hpnp_refresh_tracking', { order_id: orderId, nonce: nonce }).then(function (r) {
          refreshBtn.disabled = false;
          refreshBtn.textContent = origText;
          if (r && r.success && r.data && r.data.status) {
            var statusEl = document.getElementById('ua-hpnp-status-' + orderId);
            if (statusEl) statusEl.textContent = r.data.status;
          } else {
            var errEl = document.getElementById('ua-hpnp-status-' + orderId);
            if (errEl && r && r.data) {
              errEl.title = extractMessage(r.data);
            }
          }
        });
        return;
      }

      if (!modal) return;
      var openBtn = e.target.closest ? e.target.closest('[data-ua-hpnp-open]') : null;
      if (openBtn) {
        e.preventDefault();
        var subBtn = document.getElementById('ua-hpnp-submit');
        var msgBox = document.getElementById('ua-hpnp-msg');
        if (subBtn) {
          subBtn.style.display = '';
          subBtn.disabled = false;
          if (cfg.texts && cfg.texts.confirm) subBtn.textContent = cfg.texts.confirm;
        }
        if (msgBox && msgBox.classList.contains('is-success')) {
          msgBox.className = 'ua-hpnp-message';
          msgBox.textContent = '';
          msgBox.style.display = 'none';
        }
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        return;
      }
      var closeBtn = e.target.closest ? e.target.closest('[data-ua-hpnp-close]') : null;
      if (closeBtn || e.target === modal) {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
      }
    });

    if (!modal) return;

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modal.classList.contains('is-open')) {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
      }
    });

    var form = document.getElementById('ua-hpnp-form');
    var city = document.getElementById('ua-hpnp-city');
    var cityRef = document.getElementById('ua-hpnp-city-ref');
    var settlementRef = document.getElementById('ua-hpnp-settlement-ref');
    var cityName = document.getElementById('ua-hpnp-city-name');
    var cityList = document.getElementById('ua-hpnp-city-list');
    var cityHint = document.getElementById('ua-hpnp-city-hint');
    var wh = document.getElementById('ua-hpnp-wh');
    var whValue = document.getElementById('ua-hpnp-wh-value');
    var whList = document.getElementById('ua-hpnp-wh-list');
    var whHint = document.getElementById('ua-hpnp-wh-hint');
    var street = document.getElementById('ua-hpnp-street');
    var streetRef = document.getElementById('ua-hpnp-street-ref');
    var streetList = document.getElementById('ua-hpnp-street-list');
    var building = document.getElementById('ua-hpnp-building');
    var deliveryType = document.getElementById('ua-hpnp-delivery-type');
    var whWrap = document.getElementById('ua-hpnp-wh-wrap');
    var addressWrap = document.getElementById('ua-hpnp-address-wrap');
    var msg = document.getElementById('ua-hpnp-msg');
    var submit = document.getElementById('ua-hpnp-submit');

    var warehouses = [];
    var cityItems = [];
    var streetItems = [];
    var cityTimer = null;
    var streetTimer = null;

    function setMsg(text, isSuccess) {
      if (!msg) return;
      if (!text) {
        msg.className = 'ua-hpnp-message';
        msg.textContent = '';
        msg.style.display = 'none';
        return;
      }
      msg.className = 'ua-hpnp-message ' + (isSuccess ? 'is-success' : 'is-error');
      msg.textContent = text;
      msg.style.display = 'block';
    }

    function setHint(el, text, isError) {
      if (!el) return;
      el.textContent = text || '';
      el.className = 'ua-hpnp-hint' + (isError ? ' is-error' : '');
    }

    function renderList(el, items, labelFn, onPick) {
      el.innerHTML = '';
      if (!items || !items.length) {
        el.style.display = 'none';
        return;
      }
      items.forEach(function (item) {
        var li = document.createElement('li');
        li.textContent = labelFn(item);
        li.addEventListener('mousedown', function (ev) {
          ev.preventDefault();
          onPick(item);
        });
        el.appendChild(li);
      });
      el.style.display = 'block';
    }

    function isPostomatItem(x) {
      var cat = (x.CategoryOfWarehouse || '').toLowerCase();
      var desc = (x.Description || '').toLowerCase();
      return cat.indexOf('postomat') !== -1 || cat.indexOf('поштомат') !== -1 || desc.indexOf('поштомат') !== -1;
    }

    function filteredWarehouses() {
      var q = (wh.value || '').trim().toLowerCase();
      var type = deliveryType ? deliveryType.value : 'branch';
      var list = warehouses.filter(function (x) {
        var postomat = isPostomatItem(x);
        if (type === 'postomat' ? !postomat : postomat) return false;
        if (!q) return true;
        var desc = (x.Description || '').toLowerCase();
        var addr = (x.ShortAddress || '').toLowerCase();
        var num = String(x.Number || '').toLowerCase();
        return desc.indexOf(q) !== -1 || addr.indexOf(q) !== -1 || num === q;
      });
      if (q) {
        list.sort(function (a, b) {
          var aExact = String(a.Number || '').toLowerCase() === q ? 0 : 1;
          var bExact = String(b.Number || '').toLowerCase() === q ? 0 : 1;
          if (aExact !== bExact) return aExact - bExact;
          return (parseInt(a.Number, 10) || 999999) - (parseInt(b.Number, 10) || 999999);
        });
      }
      return list.slice(0, 80);
    }

    function pickWarehouse(x) {
      wh.value = x.Description;
      whValue.value = x.Ref;
      whList.style.display = 'none';
      setHint(whHint, '', false);
    }

    function showWarehouses() {
      if (wh.disabled) return;
      var items = filteredWarehouses();
      renderList(whList, items, function (x) { return x.Description; }, pickWarehouse);
      if (!items.length && warehouses.length) {
        setHint(whHint, (cfg.texts && cfg.texts.noWarehousesForType) || cfg.texts.noWarehouses, true);
      } else {
        setHint(whHint, '', false);
      }
    }

    function updateType() {
      var isAddress = deliveryType && deliveryType.value === 'address';
      if (whWrap) whWrap.style.display = isAddress ? 'none' : 'block';
      if (addressWrap) addressWrap.style.display = isAddress ? 'block' : 'none';
      if (street) {
        street.disabled = !isAddress;
        street.required = isAddress;
      }
      if (building) {
        building.disabled = !isAddress;
        building.required = isAddress;
      }
      if (wh) {
        wh.required = !isAddress;
      }
      if (isAddress) {
        if (wh) {
          wh.value = '';
          wh.disabled = true;
        }
        if (whValue) whValue.value = '';
        if (whList) whList.style.display = 'none';
        setHint(whHint, '', false);
      } else {
        if (street) street.value = '';
        if (streetRef) streetRef.value = '';
        if (building) building.value = '';
        if (whValue) whValue.value = '';
        if (wh) wh.value = '';
        if (cityRef && cityRef.value && warehouses.length) {
          wh.disabled = false;
          showWarehouses();
        }
      }
    }

    if (deliveryType) {
      deliveryType.addEventListener('change', updateType);
      updateType();
    }

    function pickCity(x) {
      city.value = x.Present || x.MainDescription || '';
      cityName.value = city.value;
      cityRef.value = x.DeliveryCity || '';
      settlementRef.value = x.Ref || '';
      cityList.style.display = 'none';
      wh.value = '';
      whValue.value = '';
      whList.style.display = 'none';
      warehouses = [];
      setHint(cityHint, '', false);
      setHint(whHint, '', false);
      setMsg('', false);

      if (deliveryType && deliveryType.value === 'address') {
        return;
      }

      if (!cityRef.value) {
        wh.disabled = true;
        wh.placeholder = cfg.texts.noWarehouses;
        setHint(whHint, (cfg.texts && cfg.texts.noCityWarehouses) || cfg.texts.noWarehouses, true);
        return;
      }

      wh.disabled = true;
      wh.placeholder = cfg.texts.loading;
      postAjax('ua_hpnp_warehouses', { city_ref: cityRef.value }).then(function (w) {
        if (!w || !w.success) {
          warehouses = [];
          wh.disabled = true;
          wh.placeholder = cfg.texts.noWarehouses;
          setHint(whHint, extractMessage(w && w.data), true);
          return;
        }
        warehouses = Array.isArray(w.data) ? w.data : [];
        if (!warehouses.length) {
          wh.disabled = true;
          wh.placeholder = cfg.texts.noWarehouses;
          setHint(whHint, (cfg.texts && cfg.texts.noCityWarehouses) || cfg.texts.noWarehouses, true);
          return;
        }
        wh.disabled = false;
        wh.placeholder = cfg.texts.warehousePlaceholder;
        showWarehouses();
        wh.focus();
      });
    }

    if (city) {
      city.addEventListener('input', function () {
        clearTimeout(cityTimer);
        cityRef.value = '';
        settlementRef.value = '';
        cityName.value = '';
        cityItems = [];
        wh.value = '';
        whValue.value = '';
        whList.style.display = 'none';
        wh.disabled = true;
        wh.placeholder = cfg.texts.chooseCityFirst || cfg.texts.warehousePlaceholder;
        warehouses = [];
        if (street) street.value = '';
        if (streetRef) streetRef.value = '';
        setHint(cityHint, '', false);
        setHint(whHint, '', false);

        var q = city.value.trim();
        if (q.length < 2) {
          cityList.style.display = 'none';
          return;
        }
        cityTimer = setTimeout(function () {
          postAjax('ua_hpnp_cities', { query: q }).then(function (r) {
            if (!r || !r.success) {
              cityList.style.display = 'none';
              setHint(cityHint, extractMessage(r && r.data), true);
              return;
            }
            cityItems = Array.isArray(r.data) ? r.data : [];
            if (!cityItems.length) {
              cityList.style.display = 'none';
              setHint(cityHint, (cfg.texts && cfg.texts.noCitiesFound) || '', true);
              return;
            }
            renderList(cityList, cityItems, function (x) { return x.Present || x.MainDescription; }, pickCity);
          });
        }, 260);
      });

      city.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && cityList.style.display === 'block' && cityItems.length) {
          e.preventDefault();
          pickCity(cityItems[0]);
        }
      });
    }

    if (wh) {
      wh.addEventListener('focus', showWarehouses);
      wh.addEventListener('input', function () {
        whValue.value = '';
        showWarehouses();
      });
      wh.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          var items = filteredWarehouses();
          if (items.length) {
            e.preventDefault();
            pickWarehouse(items[0]);
          }
        }
      });
    }

    if (street) {
      street.addEventListener('input', function () {
        clearTimeout(streetTimer);
        streetRef.value = '';
        streetItems = [];
        var q = street.value.trim();
        if (q.length < 2 || !settlementRef.value) {
          streetList.style.display = 'none';
          return;
        }
        streetTimer = setTimeout(function () {
          postAjax('ua_hpnp_streets', { settlement_ref: settlementRef.value, query: q }).then(function (r) {
            if (!r || !r.success) {
              streetList.style.display = 'none';
              return;
            }
            streetItems = Array.isArray(r.data) ? r.data : [];
            renderList(streetList, streetItems, function (x) { return x.Present || x.Description || x.StreetName; }, function (x) {
              street.value = x.Present || x.Description || x.StreetName;
              streetRef.value = x.Ref || '';
              streetList.style.display = 'none';
            });
          });
        }, 260);
      });

      street.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && streetList.style.display === 'block' && streetItems.length) {
          e.preventDefault();
          var x = streetItems[0];
          street.value = x.Present || x.Description || x.StreetName;
          streetRef.value = x.Ref || '';
          streetList.style.display = 'none';
        }
      });
    }

    document.addEventListener('click', function (e) {
      if (city && cityList && !city.contains(e.target) && !cityList.contains(e.target)) cityList.style.display = 'none';
      if (wh && whList && !wh.contains(e.target) && !whList.contains(e.target)) whList.style.display = 'none';
      if (street && streetList && !street.contains(e.target) && !streetList.contains(e.target)) streetList.style.display = 'none';
    });

    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        setMsg('', false);

        var isAddress = deliveryType && deliveryType.value === 'address';

        if (!cityRef.value && cityItems.length === 1) {
          pickCity(cityItems[0]);
        }

        if (!cityRef.value && !settlementRef.value) {
          setMsg((cfg.texts && cfg.texts.selectCity) || cfg.texts.select, false);
          if (city) city.focus();
          return;
        }

        if (!isAddress && !whValue.value && warehouses.length) {
          var matches = filteredWarehouses();
          if (matches.length === 1) {
            pickWarehouse(matches[0]);
          }
        }

        if (isAddress) {
          if (!streetRef.value && streetItems.length === 1) {
            street.value = streetItems[0].Present || streetItems[0].Description || streetItems[0].StreetName;
            streetRef.value = streetItems[0].Ref || '';
          }
          if (!settlementRef.value || !streetRef.value) {
            setMsg((cfg.texts && cfg.texts.selectStreet) || cfg.texts.select, false);
            if (street) street.focus();
            return;
          }
        } else {
          if (!cityRef.value || !whValue.value) {
            setMsg((cfg.texts && cfg.texts.select) || 'Please select a branch', false);
            if (wh && !wh.disabled) {
              wh.focus();
              showWarehouses();
            } else if (city) {
              city.focus();
            }
            return;
          }
        }

        submit.disabled = true;
        submit.textContent = cfg.texts.processing;

        var data = { nonce: cfg.nonce || '' };
        new FormData(form).forEach(function (v, k) {
          data[k] = v;
        });

        function handleSubmitResponse(r) {
          if (r && r.success) {
            setMsg(extractMessage(r.data), true);
            form.reset();
            warehouses = [];
            cityItems = [];
            streetItems = [];
            cityRef.value = '';
            settlementRef.value = '';
            cityName.value = '';
            whValue.value = '';
            wh.disabled = true;
            updateType();
            submit.style.display = 'none';
            return;
          }
          submit.disabled = false;
          submit.textContent = cfg.texts.confirm;
          setMsg(extractMessage(r && r.data), false);
          if (msg) msg.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        postAjax('ua_hpnp_submit', data).then(function (r) {
          if (r && !r.success && r.data && r.data.code === 'bad_nonce') {
            return postAjax('ua_hpnp_nonce', {}).then(function (nr) {
              if (nr && nr.success && nr.data && nr.data.nonce) {
                cfg.nonce = nr.data.nonce;
                data.nonce = nr.data.nonce;
                return postAjax('ua_hpnp_submit', data).then(handleSubmitResponse);
              }
              handleSubmitResponse(r);
            });
          }
          handleSubmitResponse(r);
        });
      });
    }
  }

  if (document.readyState !== 'loading') {
    init();
  } else {
    document.addEventListener('DOMContentLoaded', init);
  }
})();
