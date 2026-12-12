// Interaksi dashboard admin EventIn (JavaScript biasa, tanpa library).

// Toggle sidebar (hamburger) pada tampilan mobile.
(function () {
  var sidebar = document.getElementById("sidebar");
  var toggle = document.querySelector(".navbar-toggle");
  var overlay = document.querySelector(".sidebar-overlay");

  if (!sidebar || !toggle || !overlay) {
    return;
  }

  function setOpen(open) {
    sidebar.classList.toggle("is-open", open);
    overlay.classList.toggle("is-open", open);
    toggle.setAttribute("aria-expanded", open ? "true" : "false");
    toggle.setAttribute("aria-label", open ? "Tutup menu" : "Buka menu");
  }

  toggle.addEventListener("click", function () {
    setOpen(!sidebar.classList.contains("is-open"));
  });

  overlay.addEventListener("click", function () {
    setOpen(false);
  });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      setOpen(false);
    }
  });

  sidebar.querySelectorAll(".menu-item").forEach(function (link) {
    link.addEventListener("click", function () {
      setOpen(false);
    });
  });
})();

// Dropdown menu akun (Edit Profil & Logout)
(function () {
  var btn = document.querySelector(".user-menu-btn");
  var menu = document.querySelector(".user-menu-dropdown");

  if (!btn || !menu) {
    return;
  }

  btn.addEventListener("click", function (e) {
    e.stopPropagation();
    var open = menu.hidden;
    menu.hidden = !open;
    btn.setAttribute("aria-expanded", open ? "true" : "false");
  });

  document.addEventListener("click", function () {
    menu.hidden = true;
    btn.setAttribute("aria-expanded", "false");
  });
})();

// QR Code Scanner
(function () {
  var reader = document.getElementById("reader");

  if (!reader || typeof Html5Qrcode === "undefined") {
    return;
  }

  var scanner = new Html5Qrcode("reader");
  var sudahScan = false;
  Html5Qrcode.getCameras()
    .then(function (cameras) {
      if (cameras.length === 0) {
        alert("Kamera tidak ditemukan.");
        return;
      }

      console.log("Daftar kamera:", cameras);

      // Prioritaskan kamera belakang.
      var kamera = cameras.find(function (camera) {
        return /back|rear|environment|belakang/i.test(camera.label);
      });

      // Jika tidak ditemukan, pilih kamera fisik pertama.
      if (!kamera) {
        kamera = cameras.find(function (camera) {
          return !/virtual|obs/i.test(camera.label);
        });
      }

      if (!kamera) {
        alert("Kamera tidak ditemukan.");
        return;
      }

      console.log("Kamera dipilih:", kamera);

      scanner
        .start(
          kamera.id,
          {
            fps: 10,
            experimentalFeatures: {
              useBarCodeDetectorIfSupported: false,
            },
          },
          async function (decodedText) {
            if (sudahScan) return;
            sudahScan = true;
            try {
              // Ambil video yang dibuat html5-qrcode.
              var video = reader.querySelector("video");
              // Hentikan scanner dan tunggu stream ditutup.
              await scanner.stop();
              // Pastikan elemen video tidak lagi menggunakan stream.
              if (video) {
                video.pause();
                video.srcObject = null;
              }
              // Baru kirim form.
              var inputKode = document.getElementById("kode-qr");
              var formScan = document.getElementById("form-scan");

              if (!inputKode || !formScan) {
                throw new Error("Form scan tidak ditemukan.");
              }
              inputKode.value = decodedText;
              formScan.submit();
            } catch (error) {
              console.error("Gagal menghentikan kamera:", error);
              sudahScan = false;
            }
          },
          function (errorMessage) {
            // QR belum terbaca.
          },
        )
        .then(function () {
          console.log("Scanner berhasil dijalankan.");
        })
        .catch(function (error) {
          console.error("Kamera gagal dibuka:", error);
        });
    })
    .catch(function (error) {
      console.error("Gagal mendeteksi kamera:", error);
      alert("Gagal mendeteksi kamera:", error);
    });
})();

// Aktifkan/nonaktifkan admin UKM (halaman Kelola Admin) — visual saja.
(function () {
  var links = document.querySelectorAll("[data-set-admin]");

  if (!links.length) {
    return;
  }

  links.forEach(function (link) {
    link.addEventListener("click", function (e) {
      e.preventDefault();
      var row = link.closest("[data-admin-row]");
      var badge = row ? row.querySelector("[data-admin-status]") : null;
      var jadiAktif = link.getAttribute("data-set-admin") === "1";

      if (badge) {
        badge.textContent = jadiAktif ? "Aktif" : "Nonaktif";
        badge.classList.toggle("badge-success", jadiAktif);
        badge.classList.toggle("badge-danger", !jadiAktif);
      }

      if (row) {
        var linkAktif = row.querySelector('[data-set-admin="1"]');
        var linkNonaktif = row.querySelector('[data-set-admin="0"]');

        if (linkAktif) {
          linkAktif.className = jadiAktif ? "actions-detail" : "actions-verify";
        }
        if (linkNonaktif) {
          linkNonaktif.className = jadiAktif
            ? "actions-verify"
            : "actions-detail";
        }
      }
    });
  });
})();

// Toggle detail event (halaman Kelola Event).
(function () {
  var buttons = document.querySelectorAll("[data-event-toggle]");

  if (!buttons.length) {
    return;
  }

  buttons.forEach(function (button) {
    button.addEventListener("click", function (e) {
      e.preventDefault();

      var index = button.getAttribute("data-event-toggle");
      var detail = document.getElementById("event-detail-" + index);

      if (!detail) {
        return;
      }

      var sedangTerbuka = !detail.hidden;

      detail.hidden = sedangTerbuka;
      button.setAttribute("aria-expanded", sedangTerbuka ? "false" : "true");
    });
  });
})();


