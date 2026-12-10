// Interaksi umum EventIn (JavaScript biasa, tanpa library).

// 1. Filter kategori pada kartu event (landing)
(function () {
  var chips = document.querySelectorAll(".chip");
  var cards = document.querySelectorAll(".event-card");

  chips.forEach(function (chip) {
    chip.addEventListener("click", function () {
      var filter = chip.getAttribute("data-filter");

      chips.forEach(function (c) {
        c.classList.toggle("is-active", c === chip);
      });

      cards.forEach(function (card) {
        var match =
          filter === "Semua" || card.getAttribute("data-category") === filter;
        card.hidden = !match;
      });
    });
  });
})();

// 2. Dropdown menu akun (Edit Profil & Logout)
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

// 3. Pilih metode pembayaran & tampilkan QRIS (halaman pembayaran)

(function () {
  var options = document.querySelectorAll(".method-option");
  var qrisBox = document.getElementById("qris-box");
  var rekBox = document.getElementById("rek-box");
  var uploadBukti = document.getElementById("upload-bukti");
  var fileInput = document.getElementById("bukti");
  var form = document.getElementById("form-pembayaran");

  var  qrisImage = document.getElementById("qris-image");
  var qrisLoading = document.getElementById("qris-loading");
  var qrisError = document.getElementById("qris-error");
  var orderInput = document.getElementById("order_id");
  var submitButton = document.getElementById("btn-bayar");

  if (!options.length) return;

  var qrisLoaded = false;
  var qrisRequest = null;
  function cekStatusQris() {
    var formData = new FormData();
    formData.append("order_id", orderInput.value);
    fetch("?page=cek_status_qris", {
      method: "POST",
      body: formData,
    })
      .then(function (response) {
        if (!response.ok) {
          throw new Error("Gagal mengecek status pembayaran.");
        }

        return response.json();
      })
      .then(function (result) {
        if (result.success && result.paid) {
          window.location.href = "?page=tiket";
          return;
        }

        setTimeout(cekStatusQris, 3000);
      })
      .catch(function () {
        setTimeout(cekStatusQris, 3000);
      });
  }

  function buatQris() {
    if (qrisLoaded || qrisRequest) return qrisRequest;

    qrisBox.hidden = false;
    qrisLoading.hidden = false;
    qrisLoading.textContent = "Membuat QRIS...";
    qrisImage.hidden = true;
    qrisError.hidden = true;

    var formData = new FormData();
    formData.append("id_event", form.querySelector('[name="id_event"]').value);

    qrisRequest = fetch("?page=buat_qris", {
      method: "POST",
      body: formData,
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (result) {
        if (!result.success) {
          throw new Error(result.message || "Gagal membuat QRIS.");
        }

        qrisImage.src = result.qr_code_url;
        orderInput.value = result.order_id;

        qrisImage.hidden = false;
        qrisLoading.hidden = true;

        qrisLoaded = true;
        cekStatusQris();
      })
      .catch(function (error) {
        qrisLoading.hidden = true;
        qrisError.textContent = error.message;
        qrisError.hidden = false;
      })
      .finally(function () {
        qrisRequest = null;
      });

    return qrisRequest;
  }

  function updateMetode() {
    var selected = document.querySelector(".method-radio:checked");

    if (!selected) return;

    var isQris = selected.value === "qris";

    options.forEach(function (option) {
      var radio = option.querySelector(".method-radio");
      option.classList.toggle("is-selected", radio.checked);
    });

    if (qrisBox) qrisBox.hidden = !isQris;

    if (rekBox) rekBox.hidden = isQris;
    if (uploadBukti) uploadBukti.hidden = isQris;

    if (fileInput) fileInput.required = !isQris;

    // Mencegah QRIS masuk ke route konfirmasi lama.
    if (submitButton) {
      submitButton.disabled = isQris;
      submitButton.textContent = isQris
        ? "Menunggu Pembayaran QRIS"
        : "Bayar Sekarang";
    }

    if (isQris) {
      buatQris();
    }
  }

  options.forEach(function (option) {
    var radio = option.querySelector(".method-radio");
    radio.addEventListener("change", updateMetode);
  });

  updateMetode();
})();

// 4. Preview nama file bukti pembayaran (halaman pembayaran)
(function () {
  var fileInput = document.getElementById("bukti");
  var fileLabel = document.getElementById("file-label-text");

  if (!fileInput || !fileLabel) {
    return;
  }

  fileInput.addEventListener("change", function () {
    fileLabel.textContent =
      fileInput.files.length > 0 ? fileInput.files[0].name : "Upload File";
  });
})();

// 5. Tiket saya: buka/tutup detail & salin kode tiket
(function () {
  document.querySelectorAll("[data-toggle-ticket]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var cardId = btn.getAttribute("data-toggle-ticket");
      var card = document.getElementById(cardId);

      if (!card) {
        return;
      }

      var detail = card.querySelector(".ticket-detail");
      var textSpan = btn.querySelector(".toggle-text");
      var chevronSpan = btn.querySelector(".toggle-chevron");
      var isHidden = detail.hasAttribute("hidden");

      if (isHidden) {
        detail.removeAttribute("hidden");
        card.classList.add("is-open");
        textSpan.textContent = "Sembunyikan Detail";
        chevronSpan.innerHTML =
          '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 15 6-6 6 6"></path></svg>';
      } else {
        detail.setAttribute("hidden", "");
        card.classList.remove("is-open");
        textSpan.textContent = "Lihat Detail";
        chevronSpan.innerHTML =
          '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>';
      }
    });
  });

  document.querySelectorAll("[data-copy]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var code = btn.getAttribute("data-copy");

      if (navigator.clipboard) {
        navigator.clipboard.writeText(code);
        var original = btn.innerHTML;
        btn.innerHTML = "&#10003;";
        setTimeout(function () {
          btn.innerHTML = original;
        }, 1200);
      }
    });
  });
})();

// 6. Daftar tiket: filter pencarian, kategori, & tab status
(function () {
  var cards = document.querySelectorAll(".ticket-card[data-nama]");
  var search = document.querySelector("[data-ticket-search]");
  var cat = document.querySelector("[data-ticket-cat]");
  var tabs = document.querySelectorAll("[data-status-tab]");

  if (!cards.length) {
    return;
  }

  var status = document.querySelector("[data-status-tab].is-active");

  function applyFilter() {
    var q = search ? search.value.trim().toLowerCase() : "";
    var kategori = cat ? cat.value : "";
    var stat = status ? status.getAttribute("data-status-tab") : "";

    cards.forEach(function (card) {
      var matchNama =
        q === "" || card.getAttribute("data-nama").indexOf(q) !== -1;
      var matchKat =
        kategori === "" || card.getAttribute("data-kategori") === kategori;
      var matchStatus =
        stat === "" || card.getAttribute("data-status") === stat;
      card.hidden = !(matchNama && matchKat && matchStatus);
    });
  }

  if (search) {
    search.addEventListener("input", applyFilter);
  }
  if (cat) {
    cat.addEventListener("change", applyFilter);
  }

  tabs.forEach(function (tab) {
    tab.addEventListener("click", function () {
      tabs.forEach(function (t) {
        t.classList.remove("is-active");
      });
      tab.classList.add("is-active");
      status = tab;
      applyFilter();
    });
  });

  applyFilter();
})();

// 7. Jelajah event beranda: filter pill kategori & pencarian judul
(function () {
  var pills = document.querySelectorAll("[data-filter-cat]");
  var cards = document.querySelectorAll(".catalog-card");

  if (!cards.length) {
    return;
  }

  var search = document.getElementById("explore-search");
  var activeCat = "ALL";

  function applyFilter() {
    var keyword = search ? search.value.trim().toLowerCase() : "";

    cards.forEach(function (card) {
      var cat = card.getAttribute("data-category");
      var titleEl = card.querySelector(".catalog-title");
      var title = titleEl ? titleEl.textContent.toLowerCase() : "";
      var matchCat = activeCat === "ALL" || cat === activeCat;
      var matchKey = keyword === "" || title.indexOf(keyword) !== -1;
      card.style.display = matchCat && matchKey ? "" : "none";
    });
  }

  pills.forEach(function (pill) {
    pill.addEventListener("click", function () {
      pills.forEach(function (p) {
        p.classList.remove("is-active");
      });
      pill.classList.add("is-active");
      activeCat = pill.getAttribute("data-filter-cat");
      applyFilter();
    });
  });

  if (search) {
    search.addEventListener("input", applyFilter);
  }
})();

// 8. Accordion FAQ beranda
(function () {
  var questions = document.querySelectorAll(".faq-question");

  if (!questions.length) {
    return;
  }

  questions.forEach(function (btn) {
    btn.addEventListener("click", function () {
      var answer = btn.nextElementSibling;

      if (!answer) {
        return;
      }

      var isOpen = !answer.hasAttribute("hidden");
      if (isOpen) {
        answer.setAttribute("hidden", "");
        btn.setAttribute("aria-expanded", "false");
      } else {
        answer.removeAttribute("hidden");
        btn.setAttribute("aria-expanded", "true");
      }
    });
  });
})();

// 9. Scrollspy navbar beranda: highlight menu sesuai section yang tampil
(function () {
  var sections = document.querySelectorAll(".scroll-section");

  if (!sections.length) {
    return;
  }

  var links = [];
  sections.forEach(function (sec) {
    var link = document.querySelector('.user-nav-link[href="#' + sec.id + '"]');
    if (link) {
      links.push({ link: link, section: sec });
    }
  });

  if (!links.length) {
    return;
  }

  var OFFSET = 80;

  function updateActive() {
    var pos = window.scrollY + OFFSET;
    var current = links[0];

    links.forEach(function (item) {
      if (item.section.offsetTop <= pos) {
        current = item;
      }
    });

    links.forEach(function (item) {
      item.link.classList.toggle("is-active", item === current);
    });
  }

  var ticking = false;
  window.addEventListener("scroll", function () {
    if (ticking) {
      return;
    }
    ticking = true;
    window.requestAnimationFrame(function () {
      updateActive();
      ticking = false;
    });
  });

  window.addEventListener("hashchange", updateActive);
  updateActive();
})();

// 10. Tampilkan/sembunyikan kata sandi (tombol mata)
(function () {
  var toggles = document.querySelectorAll(
    ".password-toggle[data-toggle-password]",
  );

  if (!toggles.length) {
    return;
  }

  toggles.forEach(function (btn) {
    var input = document.getElementById(
      btn.getAttribute("data-toggle-password"),
    );

    if (!input) {
      return;
    }

    var eyeOn = btn.querySelector(".password-icon");
    var eyeOff = btn.querySelector(".password-icon--off");

    btn.addEventListener("click", function () {
      var show = input.type === "password";

      input.type = show ? "text" : "password";
      btn.classList.toggle("is-visible", show);
      btn.setAttribute("aria-pressed", show ? "true" : "false");
      btn.setAttribute(
        "aria-label",
        show ? "Sembunyikan kata sandi" : "Tampilkan kata sandi",
      );

      if (eyeOn) {
        eyeOn.hidden = show;
      }
      if (eyeOff) {
        eyeOff.hidden = !show;
      }
    });
  });
})();
