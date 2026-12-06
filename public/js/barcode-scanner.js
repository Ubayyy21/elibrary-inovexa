/**
 * Pemindai barcode kamera untuk Inovexa Library.
 *
 * Dipakai oleh tombol "Scan Barcode" di topbar admin (lihat dashboard.blade.php).
 * Butuh HTTPS atau localhost — browser memblokir kamera di origin tidak aman.
 *
 * Dekoder: pakai BarcodeDetector bawaan browser bila ada, kalau tidak fallback
 * ke ZXing (dimuat dari CDN di layout). Bila keduanya tidak tersedia, modal
 * tetap terbuka dan petugas bisa mengetik kode secara manual.
 */
(function () {
  'use strict';

  // Tujuan hasil pindai: katalog.
  //
  // Semua bentuk kode diarahkan ke sini karena hanya panel katalog yang sudah
  // menyaring ?q= (lihat DashboardController::show). Panel Koleksi dan Anggota
  // masih berisi contoh statis di branch ini, jadi mengirim kode ke sana akan
  // mendarat di tabel yang tidak bereaksi. Begitu panel itu memakai data nyata,
  // pecah kembali SHAPES menjadi tujuan per bentuk kode.
  var CATALOG = { key: 'katalog', label: 'Katalog Koleksi', route: '/dashboard/cat' };

  // Bentuk kode yang dikenali — dipakai untuk memberi tahu petugas kode apa
  // yang terbaca (ISBN, kode eksemplar, nomor kartu, transaksi, reservasi).
  var SHAPES = [
    { label: 'ISBN buku', test: function (c) { return /^(97[89])\d{10}$/.test(c) || /^97[89][- ]?[\d- ]{9,}$/.test(c); } },
    { label: 'kode eksemplar', test: function (c) { return /^BUK-/.test(c); } },
    { label: 'nomor kartu anggota', test: function (c) { return /^INX-/.test(c) || /^[0-9]{6,}$/.test(c); } },
    { label: 'nomor transaksi', test: function (c) { return /^(TR|TRX)-/.test(c); } },
    { label: 'kode reservasi', test: function (c) { return /^RES-/.test(c); } }
  ];

  var api = {
    // Dipakai tombol topbar.
    open: open,
    close: close,
    toggleTorch: toggleTorch,
    switchCamera: switchCamera,
    detectTarget: detectTarget
  };
  window.BarcodeScanner = api;

  var modal = null;
  var video = null;
  var canvas = null;
  var ctx = null;
  var input = null;
  var note = null;
  var hint = null;
  var form = null;
  var targetSelect = null;

  var stream = null;
  var reader = null;
  var nativeDetector = null;
  var rafId = null;
  var running = false;
  var torchOn = false;
  var videoDevices = [];
  var deviceIndex = 0;
  var lastText = '';
  var lastAt = 0;
  var submitTimer = null;

  // ---------- util ----------

  function el(id) { return document.getElementById(id); }

  function setHint(text, tone) {
    if (!hint) return;
    hint.textContent = text;
    hint.className = 'barcode-scan-hint' + (tone ? ' ' + tone : '');
  }

  function beep() {
    try {
      var Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return;
      var ac = new Ctx();
      var osc = ac.createOscillator();
      var gain = ac.createGain();
      osc.frequency.value = 1180;
      gain.gain.value = 0.06;
      osc.connect(gain).connect(ac.destination);
      osc.start();
      setTimeout(function () { osc.stop(); ac.close(); }, 90);
    } catch (e) { /* audio bukan hal kritis */ }
  }

  /** Normalisasi hasil pindai: buang spasi, samakan huruf jadi kapital. */
  function normalize(raw) {
    return String(raw || '').replace(/\s+/g, '').toUpperCase();
  }

  /** Mode otomatis = opsi "Otomatis" yang terpilih (nilainya kosong). */
  function autoMode() {
    return !targetSelect || targetSelect.value === '';
  }

  /** Kenali bentuk kode; null bila polanya tidak dikenali. */
  function detectShape(code) {
    var c = normalize(code);
    for (var i = 0; i < SHAPES.length; i++) {
      if (SHAPES[i].test(c)) return SHAPES[i];
    }
    return null;
  }

  /** Panel tujuan — selalu katalog selama hanya panel itu yang menyaring ?q=. */
  function detectTarget() {
    return CATALOG;
  }

  // ---------- modal ----------

  function cache() {
    modal = el('barcode-scan-modal');
    if (!modal) return false;
    video = el('barcode-scan-video');
    canvas = el('barcode-scan-canvas');
    input = el('barcode-scan-input');
    note = el('barcode-scan-target-note');
    hint = el('barcode-scan-hint');
    form = el('barcode-scan-form');
    targetSelect = el('barcode-scan-target');
    if (canvas) ctx = canvas.getContext('2d', { willReadFrequently: true });
    return true;
  }

  function open() {
    if (!modal && !cache()) {
      alert('Pemindai belum siap: elemen modal tidak ditemukan di halaman ini.');
      return;
    }
    modal.style.display = 'grid';
    if (input) { input.value = ''; setTimeout(function () { input.focus(); }, 60); }
    updateTargetNote('');
    start();
  }

  function close() {
    stop();
    if (modal) modal.style.display = 'none';
  }

  // ---------- kamera ----------

  function start() {
    if (running) return;

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      setHint('Kamera tidak tersedia di browser ini. Ketik kode secara manual.', 'warn');
      if (input) input.focus();
      return;
    }

    setHint('Meminta izin kamera…');

    var constraints = {
      audio: false,
      video: {
        facingMode: { ideal: 'environment' },
        width: { ideal: 1280 },
        height: { ideal: 720 }
      }
    };

    navigator.mediaDevices.getUserMedia(constraints)
      .then(function (s) {
        stream = s;
        video.srcObject = s;
        video.setAttribute('playsinline', 'true');
        return video.play();
      })
      .then(function () {
        running = true;
        setHint('Arahkan kamera ke barcode…');
        prepareDecoder();
        listCameras();
        loop();
      })
      .catch(function (err) {
        var name = (err && err.name) || '';
        if (name === 'NotAllowedError' || name === 'SecurityError') {
          setHint('Izin kamera ditolak. Aktifkan izin kamera di address bar, atau ketik kode manual.', 'warn');
        } else if (name === 'NotFoundError' || name === 'OverconstrainedError') {
          setHint('Tidak ada kamera yang terdeteksi. Ketik kode secara manual.', 'warn');
        } else if (!window.isSecureContext) {
          setHint('Kamera butuh HTTPS atau localhost. Akses aplikasi via localhost, atau ketik manual.', 'warn');
        } else {
          setHint('Kamera gagal dibuka: ' + (err && err.message ? err.message : name) + '. Ketik kode manual.', 'warn');
        }
        if (input) input.focus();
      });
  }

  function stop() {
    running = false;
    if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
    if (submitTimer) { clearTimeout(submitTimer); submitTimer = null; }
    if (stream) {
      stream.getTracks().forEach(function (t) { try { t.stop(); } catch (e) {} });
      stream = null;
    }
    if (video) { try { video.srcObject = null; } catch (e) {} }
  }

  function prepareDecoder() {
    // Prioritas 1: BarcodeDetector bawaan (jauh lebih hemat baterai).
    if ('BarcodeDetector' in window) {
      try {
        nativeDetector = new window.BarcodeDetector({
          formats: ['code_128', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_39', 'qr_code']
        });
        return;
      } catch (e) { nativeDetector = null; }
    }
    // Prioritas 2: ZXing (dimuat dari CDN di layout).
    if (window.ZXing && !reader) {
      try {
        reader = new window.ZXing.MultiFormatReader();
        var hints = new Map();
        hints.set(window.ZXing.DecodeHintType.POSSIBLE_FORMATS, [
          window.ZXing.BarcodeFormat.CODE_128,
          window.ZXing.BarcodeFormat.EAN_13,
          window.ZXing.BarcodeFormat.EAN_8,
          window.ZXing.BarcodeFormat.UPC_A,
          window.ZXing.BarcodeFormat.CODE_39,
          window.ZXing.BarcodeFormat.QR_CODE
        ]);
        hints.set(window.ZXing.DecodeHintType.TRY_HARDER, true);
        reader.setHints(hints);
      } catch (e) { reader = null; }
    }
  }

  function loop() {
    if (!running) return;
    rafId = requestAnimationFrame(loop);

    // Batasi ~8 pindai/detik; cukup responsif dan tidak membebani CPU.
    if (Date.now() - lastAt < 120) return;
    if (!video || video.readyState !== video.HAVE_ENOUGH_DATA) return;

    if (nativeDetector) {
      nativeDetector.detect(video)
        .then(function (codes) {
          if (codes && codes.length) onDetect(codes[0].rawValue);
        })
        .catch(function () { /* frame gagal dibaca — lanjut saja */ });
      return;
    }

    if (!reader || !ctx) return;
    try {
      var w = video.videoWidth;
      var h = video.videoHeight;
      if (!w || !h) return;
      canvas.width = w;
      canvas.height = h;
      ctx.drawImage(video, 0, 0, w, h);
      var source = new window.ZXing.HTMLCanvasElementLuminanceSource(canvas);
      var bitmap = new window.ZXing.BinaryBitmap(new window.ZXing.HybridBinarizer(source));
      var result = reader.decode(bitmap);
      if (result) onDetect(result.getText());
    } catch (e) {
      // ZXing melempar NotFoundException tiap frame tanpa barcode — normal.
    }
  }

  function onDetect(raw) {
    if (!raw) return;
    var code = normalize(raw);
    if (!code) return;

    // Tahan pemindaian berulang atas kode yang sama dalam 2 detik.
    if (code === lastText && Date.now() - lastAt < 2000) return;
    lastText = code;
    lastAt = Date.now();

    beep();
    if (input) input.value = code;
    updateTargetNote(code);
    var shape = detectShape(code);
    setHint('Terbaca: ' + code + (shape ? ' (' + shape.label + ')' : '') + ' — membuka katalog…', 'ok');

    // Hasil pindai langsung diarahkan ke katalog dengan kata kunci terisi.
    if (autoMode()) {
      if (submitTimer) clearTimeout(submitTimer);
      submitTimer = setTimeout(function () { go(CATALOG.route, code); }, 550);
    }
  }

  function updateTargetNote(code) {
    if (!note) return;
    if (!autoMode()) {
      note.textContent = 'Tujuan dipilih manual: ' + targetSelect.options[targetSelect.selectedIndex].text + '.';
      note.dataset.target = targetSelect.value;
      return;
    }
    if (!code) {
      note.textContent = 'Hasil pindai dibuka di katalog koleksi.';
      note.dataset.target = CATALOG.route;
      return;
    }
    var shape = detectShape(code);
    note.textContent = shape
      ? 'Terbaca sebagai ' + shape.label + ' — dibuka di katalog.'
      : 'Pola kode belum dikenali — tetap dibuka di katalog sebagai kata kunci.';
    note.dataset.target = CATALOG.route;
  }

  /** Navigasi ke panel tujuan dengan kata kunci terisi. */
  function go(route, code) {
    var q = encodeURIComponent(code || (input ? input.value : ''));
    window.location.href = route + '?q=' + q + '&scan=1';
  }

  // ---------- kontrol tambahan ----------

  function listCameras() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return;
    navigator.mediaDevices.enumerateDevices().then(function (devices) {
      videoDevices = devices.filter(function (d) { return d.kind === 'videoinput'; });
      var btn = el('barcode-scan-switch');
      if (btn) btn.hidden = videoDevices.length < 2;

      // Senter hanya masuk akal kalau perangkat melaporkannya.
      var track = stream && stream.getVideoTracks()[0];
      var caps = track && track.getCapabilities ? track.getCapabilities() : null;
      var torchBtn = el('barcode-scan-torch');
      if (torchBtn) torchBtn.hidden = !(caps && caps.torch);
    }).catch(function () {});
  }

  function toggleTorch() {
    var track = stream && stream.getVideoTracks()[0];
    if (!track || !track.getCapabilities || !track.getCapabilities().torch) return;
    torchOn = !torchOn;
    track.applyConstraints({ advanced: [{ torch: torchOn }] }).catch(function () {});
    var btn = el('barcode-scan-torch');
    if (btn) btn.classList.toggle('on', torchOn);
  }

  function switchCamera() {
    if (videoDevices.length < 2) return;
    deviceIndex = (deviceIndex + 1) % videoDevices.length;
    var id = videoDevices[deviceIndex].deviceId;
    stop();
    running = false;
    setHint('Beralih ke kamera lain…');
    navigator.mediaDevices.getUserMedia({
      audio: false,
      video: { deviceId: { exact: id }, width: { ideal: 1280 }, height: { ideal: 720 } }
    }).then(function (s) {
      stream = s;
      video.srcObject = s;
      return video.play();
    }).then(function () {
      running = true;
      setHint('Arahkan kamera ke barcode…');
      loop();
    }).catch(function () { setHint('Gagal beralih kamera.', 'warn'); });
  }

  // ---------- pemasangan ----------

  document.addEventListener('DOMContentLoaded', function () {
    if (!cache()) return;

    // Tombol tutup / klik latar sudah memanggil close() lewat atribut; ini jaring pengaman.
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modal && modal.style.display === 'grid') close();
    });

    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var code = input ? normalize(input.value) : '';
        if (!code) { setHint('Isi kode dulu, atau arahkan kamera ke barcode.', 'warn'); return; }
        var route = autoMode() ? CATALOG.route : targetSelect.value;
        go(route, code);
      });
    }

    if (input) {
      input.addEventListener('input', function () { updateTargetNote(normalize(input.value)); });
    }

    if (targetSelect) {
      targetSelect.addEventListener('change', function () { updateTargetNote(normalize(input ? input.value : '')); });
    }
  });
})();
