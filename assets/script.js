/* ============================================================
   BALLIGH+ v1.0 Final — script.js
   Communes AJAX · GPS · Leaflet · Lightbox · Notifications
   ============================================================ */
'use strict';

/* ══════════════════════════════════════════════════════════════
   COMMUNES — Dynamic dropdown via AJAX
   ══════════════════════════════════════════════════════════════ */
function loadCommunes(wilaya) {
  const sel = document.getElementById('communeSelect');
  if (!sel) return;

  if (!wilaya) {
    sel.innerHTML = '<option value="">' +
      (APP_LANG==='fr' ? '— Choisir la wilaya d\'abord —' :
       APP_LANG==='en' ? '— Select wilaya first —' :
                         '— اختر الولاية أولاً —') + '</option>';
    sel.disabled = true;
    return;
  }

  // Loading state
  sel.disabled = true;
  sel.innerHTML = '<option>' +
    (APP_LANG==='fr' ? 'Chargement...' :
     APP_LANG==='en' ? 'Loading...' : 'جاري التحميل...') + '</option>';

  // Simple relative URL — works in all subfolder setups
  fetch('api.php?action=communes&wilaya=' + encodeURIComponent(wilaya) + '&lang=' + APP_LANG)
    .then(function(r) {
      if (!r.ok) throw new Error('HTTP ' + r.status);
      return r.json();
    })
    .then(function(list) {
      sel.innerHTML = '<option value="">' +
        (APP_LANG==='fr' ? '— Sélectionner la commune —' :
         APP_LANG==='en' ? '— Select commune —' :
                           '— اختر البلدية —') + '</option>';
      if (!list || !list.length) {
        sel.innerHTML += '<option disabled>' +
          (APP_LANG==='fr' ? 'Aucune commune trouvée' :
           APP_LANG==='en' ? 'No communes found' : 'لا توجد بلديات') + '</option>';
      } else {
        list.forEach(function(c) {
          const opt = document.createElement('option');
          opt.value = c;
          opt.textContent = c;
          sel.appendChild(opt);
        });
      }
      sel.disabled = false;
    })
    .catch(function(err) {
      console.error('Communes error:', err);
      sel.innerHTML = '<option value="">' +
        (APP_LANG==='fr' ? '❌ Erreur — réessayez' :
         APP_LANG==='en' ? '❌ Error — retry' : '❌ خطأ — أعد المحاولة') + '</option>';
      sel.disabled = false;
    });
}

/* ══════════════════════════════════════════════════════════════
   GPS — Mobile-optimized with fallback
   ══════════════════════════════════════════════════════════════ */
function gpsLocate() {
  if (!navigator.geolocation) {
    showToast(
      APP_LANG==='ar' ? 'GPS غير مدعوم في هذا المتصفح' :
      APP_LANG==='fr' ? 'GPS non supporté par ce navigateur' :
                        'GPS not supported by this browser', 'warning');
    return;
  }

  // HTTPS check (GPS blocked on HTTP on real devices)
  if (location.protocol === 'http:' &&
      location.hostname !== 'localhost' &&
      location.hostname !== '127.0.0.1' &&
      !location.hostname.startsWith('192.168.')) {
    showToast(
      APP_LANG==='ar' ? '⚠️ GPS يحتاج HTTPS على الإنترنت' :
      APP_LANG==='fr' ? '⚠️ GPS nécessite HTTPS en ligne' :
                        '⚠️ GPS requires HTTPS on internet', 'warning');
  }

  const btn = document.getElementById('gpsBtn');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>' + (APP_LANG==='ar'?'جاري...':APP_LANG==='fr'?'...':'...'); }

  showToast(
    APP_LANG==='ar' ? '⏳ جاري تحديد موقعك...' :
    APP_LANG==='fr' ? '⏳ Localisation en cours...' :
                      '⏳ Locating...', 'info');

  // High accuracy first (uses GPS chip on phone)
  navigator.geolocation.getCurrentPosition(
    function(pos) { _gpsSuccess(pos, btn); },
    function(err) {
      // Fallback to low accuracy (WiFi/cell — faster, works indoors)
      if (err.code === 3 || err.code === 2) {
        navigator.geolocation.getCurrentPosition(
          function(pos) { _gpsSuccess(pos, btn, true); },
          function(err2) { _gpsError(err2, btn); },
          { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 }
        );
      } else {
        _gpsError(err, btn);
      }
    },
    { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 }
  );
}

function _gpsSuccess(pos, btn, lowAcc) {
  var lat = pos.coords.latitude;
  var lng = pos.coords.longitude;
  var acc = Math.round(pos.coords.accuracy);
  _setPickerMarker(lat, lng);
  if (btn) {
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-geo-alt-fill me-1"></i>' +
      (APP_LANG==='ar'?'موقعي الحالي':APP_LANG==='fr'?'Ma position':'Use GPS');
  }
  showToast(
    (APP_LANG==='ar' ? '✅ تم تحديد موقعك' :
     APP_LANG==='fr' ? '✅ Position trouvée' : '✅ Location found') +
    (lowAcc ? '' : ' (~' + acc + 'm)'), 'success');
}

function _gpsError(err, btn) {
  if (btn) {
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-geo-alt me-1"></i>' +
      (APP_LANG==='ar'?'موقعي الحالي':APP_LANG==='fr'?'Ma position':'Use GPS');
  }
  var msgs = {
    1: { ar:'❌ رُفض إذن الموقع — فعّل GPS في إعدادات المتصفح',
         fr:'❌ Permission refusée — activez la localisation dans les paramètres',
         en:'❌ Permission denied — enable location in browser settings' },
    2: { ar:'❌ الموقع غير متاح — تأكد من تفعيل GPS في الإعدادات',
         fr:'❌ Position indisponible — vérifiez que le GPS est activé',
         en:'❌ Position unavailable — check GPS is enabled' },
    3: { ar:'⏱ انتهت المهلة — حاول في مكان مفتوح أو اضغط على الخريطة',
         fr:'⏱ Délai dépassé — réessayez en extérieur ou cliquez la carte',
         en:'⏱ Timeout — try outdoors or click the map manually' },
  };
  var msg = (msgs[err.code] || msgs[2])[APP_LANG] || msgs[2].en;
  showToast(msg, 'error');
}

/* ══════════════════════════════════════════════════════════════
   MAP PICKER — create_report.php
   ══════════════════════════════════════════════════════════════ */
var _pickerMap = null, _pickerMarker = null;

function initMapPicker(containerId) {
  if (_pickerMap) return;
  var container = document.getElementById(containerId);
  if (!container) return;

  _pickerMap = L.map(containerId, { zoomControl: true }).setView([36.2, 2.5], 6);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://openstreetmap.org">OpenStreetMap</a>',
    maxZoom: 19
  }).addTo(_pickerMap);

  // Click to place marker
  _pickerMap.on('click', function(e) {
    _setPickerMarker(e.latlng.lat, e.latlng.lng);
  });

  // Restore previous position if editing
  var latIn = document.getElementById('lat');
  var lngIn = document.getElementById('lng');
  if (latIn && lngIn && latIn.value && lngIn.value) {
    _setPickerMarker(parseFloat(latIn.value), parseFloat(lngIn.value));
  }
}

function _setPickerMarker(lat, lng) {
  if (!_pickerMap) return;
  if (_pickerMarker) _pickerMap.removeLayer(_pickerMarker);

  _pickerMarker = L.marker([lat, lng], { draggable: true }).addTo(_pickerMap);
  _pickerMap.setView([lat, lng], 14);
  _updateCoords(lat, lng);

  _pickerMarker.on('dragend', function(e) {
    var ll = e.target.getLatLng();
    _updateCoords(ll.lat, ll.lng);
  });
}

function _updateCoords(lat, lng) {
  var latIn = document.getElementById('lat');
  var lngIn = document.getElementById('lng');
  var info  = document.getElementById('mapInfo');
  if (latIn) latIn.value = lat.toFixed(6);
  if (lngIn) lngIn.value = lng.toFixed(6);
  if (info) {
    info.innerHTML =
      '<i class="bi bi-geo-alt-fill text-primary me-1"></i>' +
      '✅ ' + lat.toFixed(5) + ', ' + lng.toFixed(5) +
      ' &nbsp;<small class="text-muted">' +
      (APP_LANG==='ar' ? '(اسحب العلامة لضبط الموقع)' :
       APP_LANG==='fr' ? '(faites glisser pour ajuster)' :
                         '(drag to adjust)') + '</small>';
  }
}

/* ══════════════════════════════════════════════════════════════
   MAP VIEW — report_detail.php
   ══════════════════════════════════════════════════════════════ */
var _viewMap = null;

function initMapView(containerId, lat, lng, title) {
  if (_viewMap) { _viewMap.remove(); _viewMap = null; }
  _viewMap = L.map(containerId).setView([lat, lng], 15);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap', maxZoom: 19
  }).addTo(_viewMap);
  L.marker([lat, lng]).addTo(_viewMap)
    .bindPopup('<b>' + title + '</b>').openPopup();
}

/* ══════════════════════════════════════════════════════════════
   MAP ALL — map.php (with clustering)
   ══════════════════════════════════════════════════════════════ */
function initMapAll(containerId, reports) {
  var statusColors = { pending:'#F59E0B', processing:'#3B82F6', resolved:'#10B981' };
  var map = L.map(containerId).setView([36.2, 2.5], 6);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap', maxZoom: 19
  }).addTo(map);

  var cluster = L.markerClusterGroup({
    maxClusterRadius: 60, spiderfyOnMaxZoom: true, showCoverageOnHover: false,
    iconCreateFunction: function(c) {
      var n = c.getChildCount(), sz = n < 10 ? 36 : n < 50 ? 42 : 48;
      return L.divIcon({
        html: '<div style="background:#1C6EF2;color:white;width:'+sz+'px;height:'+sz+'px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;border:3px solid white;box-shadow:0 4px 12px rgba(28,110,242,.4);">'+n+'</div>',
        iconSize:[sz,sz], iconAnchor:[sz/2,sz/2], className:''
      });
    }
  });

  reports.forEach(function(r) {
    var col  = statusColors[r.status] || '#888';
    var icon = L.divIcon({
      html: '<div style="background:'+col+';width:38px;height:38px;border-radius:50%;border:3px solid white;display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:0 3px 10px rgba(0,0,0,.25);">'+r.icon+'</div>',
      iconSize:[38,38], iconAnchor:[19,19], className:''
    });
    var popup = '<div style="font-family:inherit;min-width:190px;padding:4px 0;">' +
      '<div style="font-weight:700;font-size:14px;margin-bottom:5px;">' + r.title + '</div>' +
      '<div style="font-size:12px;color:#666;margin-bottom:8px;">📍 '+r.wilaya+' – '+r.commune+'</div>' +
      (r.ref_num ? '<div style="font-size:10px;font-family:monospace;color:#94A3B8;margin-bottom:8px;">#'+r.ref_num+'</div>' : '') +
      '<a href="report_detail.php?id='+r.id+'&lang='+APP_LANG+'" style="display:inline-block;background:#1C6EF2;color:white;padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;">' +
      (APP_LANG==='ar'?'عرض التفاصيل':APP_LANG==='fr'?'Voir détails':'View details') + ' →</a></div>';
    cluster.addLayer(L.marker([r.lat, r.lng], { icon: icon }).bindPopup(popup));
  });
  map.addLayer(cluster);
  return map;
}

/* ══════════════════════════════════════════════════════════════
   LIGHTBOX
   ══════════════════════════════════════════════════════════════ */
var _lbImgs = [], _lbIdx = 0;

function lbOpen(imgs, idx) {
  _lbImgs = Array.isArray(imgs) ? imgs : [imgs];
  _lbIdx  = idx || 0;
  var box = document.getElementById('lightboxOverlay');
  if (!box) {
    box = document.createElement('div');
    box.id = 'lightboxOverlay';
    box.className = 'lightbox-overlay';
    box.innerHTML =
      '<button class="lightbox-close" onclick="lbClose()"><i class="bi bi-x-lg"></i></button>' +
      '<img id="lbMainImg" src="" alt="">' +
      '<div style="display:flex;gap:14px;align-items:center;">' +
        '<button onclick="lbStep(-1)" style="background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);color:white;width:48px;height:48px;border-radius:50%;font-size:20px;cursor:pointer;display:flex;align-items:center;justify-content:center;"><i class="bi bi-chevron-left"></i></button>' +
        '<span id="lbCounter" style="color:rgba(255,255,255,.65);font-size:14px;min-width:55px;text-align:center;"></span>' +
        '<button onclick="lbStep(1)"  style="background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);color:white;width:48px;height:48px;border-radius:50%;font-size:20px;cursor:pointer;display:flex;align-items:center;justify-content:center;"><i class="bi bi-chevron-right"></i></button>' +
      '</div>' +
      '<div id="lbThumbs" class="lightbox-thumbs"></div>';
    box.addEventListener('click', function(e) { if (e.target === box) lbClose(); });
    document.body.appendChild(box);
  }
  box.classList.add('active');
  document.body.style.overflow = 'hidden';
  _lbRender();
}
function _lbRender() {
  document.getElementById('lbMainImg').src = _lbImgs[_lbIdx];
  document.getElementById('lbCounter').textContent = (_lbIdx+1) + ' / ' + _lbImgs.length;
  document.getElementById('lbThumbs').innerHTML = _lbImgs.map(function(s,i) {
    return '<img src="'+s+'" class="'+(i===_lbIdx?'active':'')+'" onclick="lbGoto('+i+')" alt="">';
  }).join('');
}
function lbStep(d) { _lbIdx = (_lbIdx+d+_lbImgs.length)%_lbImgs.length; _lbRender(); }
function lbGoto(i) { _lbIdx = i; _lbRender(); }
function lbClose() {
  var box = document.getElementById('lightboxOverlay');
  if (box) box.classList.remove('active');
  document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e) {
  if (!document.getElementById('lightboxOverlay')?.classList.contains('active')) return;
  if (e.key==='ArrowLeft')  lbStep(-1);
  if (e.key==='ArrowRight') lbStep(1);
  if (e.key==='Escape')     lbClose();
});

/* ══════════════════════════════════════════════════════════════
   IMAGE UPLOAD PREVIEW
   ══════════════════════════════════════════════════════════════ */
var _pickedFiles = [];

function initUploadZone(zoneId, inputId, previewId) {
  var zone  = document.getElementById(zoneId);
  var input = document.getElementById(inputId);
  var prev  = document.getElementById(previewId);
  if (!zone || !input || !prev) return;

  zone.addEventListener('click', function() { input.click(); });
  zone.addEventListener('dragover',  function(e) { e.preventDefault(); zone.classList.add('drag'); });
  zone.addEventListener('dragleave', function()  { zone.classList.remove('drag'); });
  zone.addEventListener('drop', function(e) {
    e.preventDefault(); zone.classList.remove('drag');
    _addFiles(e.dataTransfer.files, input, prev);
  });
  input.addEventListener('change', function() { _addFiles(input.files, input, prev); });
}

function _addFiles(files, input, prev) {
  for (var i = 0; i < files.length; i++) {
    if (_pickedFiles.length >= 6) break;
    _pickedFiles.push(files[i]);
  }
  _renderPreviews(input, prev);
}

function removeFile(idx, inputId, previewId) {
  _pickedFiles.splice(idx, 1);
  var input = document.getElementById(inputId);
  var prev  = document.getElementById(previewId);
  _renderPreviews(input, prev);
}

function _renderPreviews(input, prev) {
  prev.innerHTML = '';
  _pickedFiles.forEach(function(f, i) {
    var r = new FileReader();
    r.onload = function(e) {
      var d = document.createElement('div');
      d.className = 'preview-item';
      d.innerHTML = '<img src="'+e.target.result+'" alt="">'+
        '<button class="preview-remove" type="button" onclick="removeFile('+i+',' +
        '\''+input.id+'\',\''+prev.id+'\')">✕</button>';
      prev.appendChild(d);
    };
    r.readAsDataURL(f);
  });
  try {
    var dt = new DataTransfer();
    _pickedFiles.forEach(function(f) { dt.items.add(f); });
    input.files = dt.files;
  } catch(e) { /* Safari fallback */ }
}

/* ══════════════════════════════════════════════════════════════
   CATEGORY RADIO HIGHLIGHT
   ══════════════════════════════════════════════════════════════ */
var _catColors = {
  road:'#FF6B35', lighting:'#F5A623', waste:'#4CAF50', water:'#2196F3', other:'#9C27B0'
};

function initCatRadios() {
  document.querySelectorAll('.cat-radio-label').forEach(function(lbl) {
    var cat = lbl.dataset.cat;
    var col = _catColors[cat] || '#888';
    var inp = document.getElementById(lbl.htmlFor);
    _setCatStyle(lbl, col, inp && inp.checked);
    lbl.addEventListener('click', function() {
      document.querySelectorAll('.cat-radio-label').forEach(function(l) {
        _setCatStyle(l, _catColors[l.dataset.cat]||'#888', false);
      });
      _setCatStyle(lbl, col, true);
    });
  });
}

function _setCatStyle(lbl, col, selected) {
  lbl.style.background   = selected ? col : col+'18';
  lbl.style.color        = selected ? 'white' : col;
  lbl.style.borderColor  = selected ? col : col+'40';
}

/* ══════════════════════════════════════════════════════════════
   TOAST
   ══════════════════════════════════════════════════════════════ */
function showToast(msg, type) {
  type = type || 'success';
  var bgs    = {success:'#ECFDF5',error:'#FEF2F2',info:'#EFF6FF',warning:'#FFFBEB'};
  var colors = {success:'#065F46',error:'#991B1B',info:'#1E40AF',warning:'#92400E'};
  var icons  = {success:'✅',error:'❌',info:'ℹ️',warning:'⚠️'};

  var el = document.getElementById('liveToast');
  if (!el) {
    el = document.createElement('div');
    el.id = 'liveToast';
    document.body.appendChild(el);
  }
  el.innerHTML = '<div style="background:'+bgs[type]+';color:'+colors[type]+';border:1px solid '+colors[type]+'30;'+
    'border-radius:12px;padding:13px 20px;font-weight:600;font-size:14px;'+
    'display:flex;align-items:center;gap:10px;box-shadow:0 6px 24px rgba(0,0,0,.15);'+
    'min-width:240px;max-width:340px;font-family:inherit;animation:fadeUp .3s ease both;">'+
    icons[type]+' '+msg+'</div>';
  clearTimeout(el._timer);
  el._timer = setTimeout(function() { el.innerHTML = ''; }, 4000);
}

/* ══════════════════════════════════════════════════════════════
   DOM READY
   ══════════════════════════════════════════════════════════════ */
document.addEventListener('DOMContentLoaded', function() {
  initCatRadios();

  // Scroll-to-top button
  var stBtn = document.getElementById('scrollTop');
  if (stBtn) {
    window.addEventListener('scroll', function() {
      stBtn.style.display = window.scrollY > 300 ? 'flex' : 'none';
    });
  }

  // Scroll reveal for .reveal elements
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function(entries) {
      entries.forEach(function(e) {
        if (e.isIntersecting) {
          e.target.style.opacity = '1';
          e.target.style.transform = 'translateY(0)';
          io.unobserve(e.target);
        }
      });
    }, { threshold: .1, rootMargin: '0px 0px -40px 0px' });
    document.querySelectorAll('.reveal').forEach(function(el) {
      el.style.opacity = '0';
      el.style.transform = 'translateY(16px)';
      el.style.transition = 'opacity .45s ease, transform .45s ease';
      io.observe(el);
    });
  }
});
