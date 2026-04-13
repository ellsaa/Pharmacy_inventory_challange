<?php
// ===============================
// BAGIAN 1: FUNCTION BACA DATA
// ===============================
function readData()
{
  $file = "inventory.json"; 
  // ini nama file tempat nyimpen data
  // ibaratnya ini kayak "buku catatan" kita

  if (!file_exists($file)) {
    // kalau file belum ada (misalnya pertama kali buka web)
    // kita buat dulu file nya biar ga error nanti

    file_put_contents($file, json_encode([]));
    // isi awalnya array kosong []
    // biar file nya ga bener-bener kosong
    // jadi nanti aman pas dibaca
  }

  $data = file_get_contents($file);
  // ambil isi file inventory.json
  // tapi masih bentuk teks (string panjang)

  return json_decode($data, true);
  // ubah teks JSON jadi array PHP
  // true = supaya hasilnya array, bukan object
  // jadi gampang dipakai kayak $data[0], $data[1], dll
}

// ===============================
// BAGIAN 2: FUNCTION SIMPAN DATA
// ===============================
function saveData($data)
{
  file_put_contents(
    "inventory.json",
    json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
  );
  // json_encode = ubah array jadi format JSON lagi
  // JSON_PRETTY_PRINT = biar rapih (enak dilihat)
  // JSON_UNESCAPED_SLASHES = biar link ga jadi aneh kayak \/ 
}

// ===============================
// BAGIAN 3: VALIDASI & INPUT DATA
// ===============================
$errors = []; 
// ini tempat nampung error
// kalau user salah isi form → masuk ke sini

if (isset($_POST["tambah"])) {
  // cek apakah tombol "Simpan ke Stok Obat" ditekan

  $namaobat = $_POST["namaobat"];
  $foto = $_POST["foto"];
  $kategori = $_POST["kategori"];
  $status = $_POST["status"];
  $deskripsi = $_POST["deskripsi"];
  // ambil semua input dari form

  // -------------------------------
  // VALIDASI NAMA OBAT
  // -------------------------------
  if ($namaobat == "") {
    // kalau kosong
    $errors[] = "nama obat wajib diisi.";
    // masukin pesan error
  }

  // -------------------------------
  // VALIDASI FOTO (URL)
  // -------------------------------
  if ($foto == "") {
    // kalau kosong
    $errors[] = "URL foto wajib diisi.";
  } 
  elseif (!filter_var($foto, FILTER_VALIDATE_URL)) {
    // kalau diisi tapi bukan URL valid
    // filter_var ini kayak alat cek otomatis
    $errors[] = "Format URL tidak valid.";
  } 
  else {
    // kalau URL udah valid, lanjut cek format file

    $allowedExtensions = ["jpg"];
    // cuma boleh jpg

    $ext = strtolower(
      pathinfo(
        parse_url($foto, PHP_URL_PATH), 
        // ambil bagian path dari URL
        // contoh: https://abc.com/gambar.jpg → ambil /gambar.jpg

        PATHINFO_EXTENSION 
        // ambil ekstensi → jpg
      )
    );

    if (!in_array($ext, $allowedExtensions)) {
      // kalau bukan jpg
      $errors[] = "URL harus berupa file gambar (jpg)";
    }
  }

  if ($deskripsi == "") {
  $errors[] = "Deskripsi wajib diisi.";
}

  // -------------------------------
  // SIMPAN DATA (KALAU AMAN)
  // -------------------------------
  if (empty($errors)) {
    // kalau tidak ada error sama sekali

    $data = readData(); 
    // ambil data lama

    $data[] = [
      "id" => time(),   
      // bikin id unik pakai waktu sekarang
      // biar tiap data beda

      "namaobat" => $namaobat,
      "foto" => $foto,
      "kategori" => $kategori,
      "status" => $status,
      "deskripsi" => $deskripsi
    ];
    // tambahin data baru ke list

    saveData($data); 
    // simpan semua data ke file

    header("Location: index.php"); 
    // refresh halaman biar data langsung muncul

    exit; 
    // hentikan proses biar ga lanjut ke bawah
  }
}

// ===============================
// BAGIAN 4: HAPUS DATA
// ===============================
if (isset($_GET["hapus"])) {
  // cek apakah ada permintaan hapus di URL

  $id = $_GET["hapus"]; 
  // ambil id yang mau dihapus

  $data = readData(); 
  // ambil semua data

  $data = array_filter($data, function ($item) use ($id) {
    // array_filter = nyaring data
    // kita buang data yang id nya sama

    return $item["id"] != $id;
    // kalau id beda → tetap disimpan
    // kalau sama → dibuang
  });

  saveData(array_values($data)); 
  // simpan ulang data
  // array_values = rapihin index biar urut lagi

  header("Location: index.php"); 
  // refresh halaman

  exit;
}

// ambil data buat ditampilkan
$data = readData();
// ini nanti dipakai di HTML
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8"> <!-- biar tulisan normal -->
  <meta name="viewport" content="width=device-width, initial-scale=1"> <!-- biar responsif -->
  <title>Pharmacy Inventory Manager</title>

  <!-- Import Bootstrap biar tampilannya bagus -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
  <div class="container py-5"> <!-- pembungkus utama biar ada jarak -->
    <h1 class="mb-4 fw-bold">Pharmacy Inventory Manager</h1>

    <!-- Card form input -->
    <div class="card mb-4">
      <div class="card-body">

        <!-- Tampilkan error kalau ada -->
        <?php if (!empty($errors)) : ?>
          <!-- kalau ada error -->
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $error) : ?>
                <!-- looping semua error -->
                <li><?= $error ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <!-- Form input -->
        <form action="" method="POST">
          <!-- action kosong = kirim ke halaman ini lagi -->

          <!-- Input nama obat -->
          <div class="mb-3">
            <input
              type="text" 
              name="namaobat"
              class="form-control"
              placeholder="Nama Obat (Paracetamol)" />
          </div>

          <!-- Input link foto -->
          <div class="mb-3">
            <input
              type="text"
              name="foto"
              class="form-control"
              placeholder="Link Foto JPG (piscum.photos)" />
          </div>

          <!-- Dropdown kategori & status -->
          <div class="row mb-3">

            <!-- Kategori -->
            <div class="col-md-6">
              <select name="kategori" class="form-select">
                <option value="Tablet">Tablet</option>
                <option value="Sirup">Sirup</option>
                <option value="Vitamin">Vitamin</option>
                <option value="AlatKesehatan">Alat Kesehatan</option>
              </select>
            </div>

            <!-- Status -->
            <div class="col-md-6">
              <select name="status" class="form-select">
                <option value="Tersedia">Tersedia</option>
                <option value="Habis">Habis</option>
              </select>
            </div>

          </div>

          <div class="mb-3">
            <textarea name="deskripsi" class="form-control" placeholder="Deskripsi singkat obat"></textarea>
          </div>

          <!-- Tombol simpan -->
          <button
            type="submit"
            name="tambah"
            class="btn btn-md bg-success text-white w-100">
            Simpan ke Stok Obat
          </button>

        </form>
      </div>
    </div>

    <!-- Search Bar -->
    <div class="mb-3">
      <!-- ini kotak input buat ngetik kata yang mau dicari -->
      <!-- misalnya user ngetik: "para" nanti bakal nyari Paracetamol -->
      <input 
        type="text" 
        id="searchInput" 
        class="form-control" 
        placeholder="Cari nama obat...">
    </div>

    <!-- Tombol filter -->
    <div class="mb-4">
       <div class="mb-4">
      <!-- tombol filter berdasarkan kategori -->
      <button class="btn btn-primary filter-btn" data-filter="Semua">Semua</button>
      <button class="btn btn-primary filter-btn" data-filter="Tablet">Tablet</button>
      <button class="btn btn-primary filter-btn" data-filter="Sirup">Sirup</button>
      <button class="btn btn-primary filter-btn" data-filter="Vitamin">Vitamin</button>
      <button class="btn btn-primary filter-btn" data-filter="AlatKesehatan">AlatKesehatan</button>
    </div>

    <!-- Tampilan data -->
    <div class="row">
      <?php foreach ($data as $item) : ?>
        <!-- looping semua data -->

        <div class="col-md-4 mb-4 card-item" data-kategori="<?= $item['kategori'] ?>">
          <div class="card h-100 shadow-md">

            <!-- Gambar -->
            <img
              src="<?= $item["foto"] ?>"
              style="height: 200px; object-fit: cover;" />
              <!-- ambil gambar dari link -->

            <div class="card-body text-center">
              <h5 class="card-title"><?= $item["namaobat"] ?></h5>

              <p class="btn btn-sm btn-warning text-white"><?= $item["kategori"] ?></p>
              <p class="text-body-secondary"><?= $item["status"] ?></p>
              <p class="small"><?= $item["deskripsi"] ?></p>

              <!-- Tombol hapus -->
              <a href="?hapus=<?= $item['id'] ?>"
                class="btn btn-sm btn-danger"
                onclick="return confirm('Yakin ingin menghapus?')">
                Hapus
              </a>
              <!-- klik → kirim id ke URL -->
            </div>
          </div>

        </div>
      <?php endforeach; ?>
    </div>

  </div>

  <!-- Script Bootstrap -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

  <script>

    // ambil semua tombol filter
    let filterButtons = document.querySelectorAll(".filter-btn");
    // ini ngambil semua tombol yang punya class "filter-btn"

    let cards = document.querySelectorAll(".card-item");
    // ini ngambil semua card data obat

    let searchInput = document.getElementById("searchInput");
    // ini ambil kotak input search

    let currentFilter = "Semua";
    // ini nyimpen filter yang lagi dipilih
    // awalnya "Semua" (belum difilter)

    // =======================
    // FILTER BUTTON
    // =======================
    filterButtons.forEach((button) => {
      // ulang satu-satu semua tombol

      button.addEventListener("click", function () {
        // kalau tombol diklik

        currentFilter = this.dataset.filter;
        // ambil isi data-filter dari tombol
        // misalnya "Tablet", "Sirup", dll

        applyFilterAndSearch();
        // jalankan fungsi utama (biar langsung update tampilan)
      });
    });

    // =======================
    // SEARCH INPUT
    // =======================
    searchInput.addEventListener("keyup", function () {
      // keyup = setiap user ngetik

      applyFilterAndSearch();
      // langsung cek lagi semua data
    });

    // =======================
    // FUNCTION GABUNGAN
    // =======================
    function applyFilterAndSearch() {

      let keyword = searchInput.value.toLowerCase();
      // ambil teks yang diketik user
      // toLowerCase = biar ga peduli huruf besar/kecil

      cards.forEach((card) => {
        // cek satu-satu semua card

        let kategori = card.dataset.kategori;
        // ambil kategori dari data-kategori

        let nama = card.querySelector(".card-title").innerText.toLowerCase();
        // ambil nama obat dari card
        // terus dijadiin huruf kecil biar gampang dibandingin

        let cocokKategori = (currentFilter === "Semua" || kategori === currentFilter);
        // cek:
        // kalau filter = Semua → semua lolos
        // kalau bukan → harus sama kategorinya

        let cocokSearch = nama.includes(keyword);
        // cek apakah nama obat mengandung kata yang diketik
        // contoh: "paracetamol".includes("para") → true

        if (cocokKategori && cocokSearch) {
          // kalau dua-duanya cocok

          card.style.display = "";
          // tampilkan card
        } else {
          card.style.display = "none";
          // sembunyikan card
        }
      });
    }

  </script>

</body>
</html>