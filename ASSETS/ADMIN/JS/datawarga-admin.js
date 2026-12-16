// =========================================================
// DATA WARGA - JAVASCRIPT
// =========================================================

document.addEventListener("DOMContentLoaded", function () {
  // =====================================================
  // SIDEBAR MOBILE
  // =====================================================

  const menuToggle = document.getElementById("menuToggle");
  const sidebar = document.getElementById("sidebar");
  const overlay = document.getElementById("overlay");

  if (menuToggle && sidebar && overlay) {
    menuToggle.addEventListener("click", function () {
      sidebar.classList.toggle("open");
      overlay.classList.toggle("show");
    });

    overlay.addEventListener("click", function () {
      sidebar.classList.remove("open");
      overlay.classList.remove("show");
    });
  }

  // =====================================================
  // FILTER PENCARIAN & BLOK
  // =====================================================

  const searchInput = document.getElementById("searchWarga");
  const filterBlok = document.getElementById("filterBlok");
  const rows = document.querySelectorAll("#tabelWarga tbody tr");
  const emptyState = document.getElementById("emptyState");

  function applyFilter() {
    if (!searchInput || !filterBlok) return;

    const keyword = searchInput.value.toLowerCase().trim();
    const blok = filterBlok.value;
    let visibleCount = 0;

    rows.forEach(function (row) {
      const dataSearch = (row.dataset.search || "").toLowerCase();
      const dataBlok = row.dataset.blok || "";

      const show = dataSearch.includes(keyword) && (!blok || dataBlok === blok);

      row.style.display = show ? "" : "none";

      if (show) visibleCount++;
    });

    if (emptyState) {
      emptyState.style.display = visibleCount === 0 ? "block" : "none";
    }
  }

  if (searchInput) {
    searchInput.addEventListener("input", applyFilter);
  }

  if (filterBlok) {
    filterBlok.addEventListener("change", applyFilter);
  }

  // =====================================================
  // MODAL TAMBAH / EDIT
  // =====================================================

  const modalOverlay = document.getElementById("modalOverlay");
  const modalTitle = document.getElementById("modalTitle");
  const fAksi = document.getElementById("fAksi");
  const fId = document.getElementById("fId");
  const fNoKk = document.getElementById("fNoKk");
  const fAlamat = document.getElementById("fAlamat");
  const fBlok = document.getElementById("fBlok");
  const anggotaList = document.getElementById("anggotaList");

  function openModal() {
    if (modalOverlay) {
      modalOverlay.classList.add("show");
    }
  }

  function closeModal() {
    if (modalOverlay) {
      modalOverlay.classList.remove("show");
    }
  }

  // =====================================================
  // TAMBAH BARIS ANGGOTA
  // =====================================================

  function tambahAnggota(nama = "", idx = "", akun = false) {
    if (!anggotaList) return null;

    const row = document.createElement("div");
    row.className = "anggota-row";

    const input = document.createElement("input");
    input.type = "text";
    input.name = "anggota[]";
    input.value = nama;
    input.placeholder = "Nama lengkap anggota";

    const hidden = document.createElement("input");
    hidden.type = "hidden";
    hidden.name = "idx[]";
    hidden.value = idx;

    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "icon-btn icon-delete";
    btn.textContent = "✕";

    if (akun) {
      btn.disabled = true;
      btn.title = "Sudah punya akun, tidak dapat dihapus";
    } else {
      btn.title = "Hapus anggota";

      btn.addEventListener("click", function () {
        if (anggotaList.children.length > 1) {
          row.remove();
        }
      });
    }

    row.append(input, hidden, btn);
    anggotaList.appendChild(row);

    return input;
  }

  // =====================================================
  // ISI FORM
  // =====================================================

  function isiForm(d) {
    d = d || {};

    if (fAksi) fAksi.value = d.aksi || "tambah";
    if (fId) fId.value = d.id || "";
    if (fNoKk) fNoKk.value = d.no_kk || "";
    if (fBlok) fBlok.value = d.blok || "";
    if (fAlamat) fAlamat.value = d.alamat || "";

    if (anggotaList) {
      anggotaList.innerHTML = "";

      const daftarAnggota = d.anggota && d.anggota.length ? d.anggota : [{}];

      daftarAnggota.forEach(function (a) {
        tambahAnggota(a.nama || "", a.idx || "", a.akun || false);
      });
    }

    if (modalTitle) {
      modalTitle.textContent =
        fAksi && fAksi.value === "edit"
          ? "Edit Data KK & Anggota"
          : "Tambah Warga";
    }

    openModal();
  }

  // =====================================================
  // TOMBOL TAMBAH
  // =====================================================

  const btnTambah = document.getElementById("btnTambah");

  if (btnTambah) {
    btnTambah.addEventListener("click", function () {
      isiForm({
        aksi: "tambah",
        id: "",
        no_kk: "",
        alamat: "",
        blok: "",
        anggota: [],
      });
    });
  }

  // =====================================================
  // TAMBAH ANGGOTA
  // =====================================================

  const btnTambahAnggota = document.getElementById("btnTambahAnggota");

  if (btnTambahAnggota) {
    btnTambahAnggota.addEventListener("click", function () {
      const input = tambahAnggota();

      if (input) {
        input.focus();
        anggotaList.scrollTop = anggotaList.scrollHeight;
      }
    });
  }

  // =====================================================
  // CLOSE MODAL
  // =====================================================

  const modalClose = document.getElementById("modalClose");
  const btnBatal = document.getElementById("btnBatal");

  if (modalClose) {
    modalClose.addEventListener("click", closeModal);
  }

  if (btnBatal) {
    btnBatal.addEventListener("click", closeModal);
  }

  if (modalOverlay) {
    modalOverlay.addEventListener("click", function (e) {
      if (e.target === modalOverlay) {
        closeModal();
      }
    });
  }

  // =====================================================
  // TOMBOL EDIT
  // =====================================================

  document.querySelectorAll(".btn-edit-warga").forEach(function (btn) {
    btn.addEventListener("click", function () {
      try {
        const data = JSON.parse(btn.dataset.kk);
        isiForm(data);
      } catch (error) {
        console.error("Data KK tidak valid:", error);
        alert("Data warga tidak dapat dibuka.");
      }
    });
  });

  // =====================================================
  // BUKA KEMBALI MODAL JIKA VALIDASI GAGAL
  // =====================================================

  if (window.oldWargaData && typeof window.oldWargaData === "object") {
    isiForm(window.oldWargaData);
  }

  // =====================================================
  // HAPUS KK
  // =====================================================

  const formHapus = document.getElementById("formHapus");
  const hapusId = document.getElementById("hapusId");

  document.querySelectorAll(".btn-hapus-warga").forEach(function (btn) {
    btn.addEventListener("click", function () {
      const nama = btn.dataset.nama || "ini";
      const jumlah = btn.dataset.jumlah || "0";

      const pesan =
        'Hapus KK "' +
        nama +
        '" beserta ' +
        jumlah +
        " anggotanya? " +
        "Tindakan ini tidak dapat dibatalkan.";

      if (confirm(pesan)) {
        if (hapusId) {
          hapusId.value = btn.dataset.id;
        }

        if (formHapus) {
          formHapus.submit();
        }
      }
    });
  });
});
