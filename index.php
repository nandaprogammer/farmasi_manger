<?php
function readData() {
    $file = "farmasi.json";

    if (!file_exists($file)) file_put_contents($file, "[]");
    $data = file_get_contents($file);
    return json_decode($data, true) ?? [];
}

function saveData($data) {
    file_put_contents("farmasi.json",
    json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

$errors = [];
if (isset($_POST["simpan"])) {   
 
  $namaobat = $_POST["namaobat"];
  $deskripsi = $_POST["deskripsi"];
  $foto = $_POST["foto"];
  $kategori = $_POST["kategori"];

  // TAMBAHAN (ambil id untuk edit)
  $id = $_POST["id"] ?? null;

if ($namaobat == ""){
    $errors[] = "Nama Obat Wajib Di Isi"; 
}

 if ($deskripsi == "") {
    $errors[] = "Deskripsi Wajib Di Isi";
 }

 // validasi input foto
  if ($foto == "") {
    $errors[] = "URL foto Wajib Diisi.";
  } elseif(!filter_var($foto, FILTER_VALIDATE_URL)) {
    $errors[] = "Format URL tidak valid.";
  } else {
    $allowedExtensions = ["jpg"];
    $ext = strtolower(pathinfo(parse_url($foto, PHP_URL_PATH), PATHINFO_EXTENSION));

    if(!in_array($ext, $allowedExtensions)) {   
      $errors[] = "URL harus berupa file gambar .jpg";
    }
  }

   if (empty($errors)) {
    $data = readData();

    // TAMBAHAN (EDIT)
    if ($id) {
      foreach ($data as &$item) {
        if ($item["id"] == $id) {
          $item["namaobat"] = $namaobat;
          $item["deskripsi"] = $deskripsi;
          $item["foto"] = $foto;
          $item["kategori"] = $kategori;
        }
      }
    } else {
      // KODE LAMA (TIDAK DIUBAH)
      $data[] = [
        "id" => time(),
        "namaobat" => $namaobat,
        "deskripsi" => $deskripsi,
        "foto" => $foto,
        "kategori" => $kategori
      ];
    }

     saveData($data);
    header("location: index.php");
    exit;
  }
}

$data = readData();

// TAMBAHAN (AMBIL DATA EDIT)
$editData = null;
if (isset($_GET["edit"])) {
  $idEdit = $_GET["edit"];
  foreach ($data as $item) {
    if ($item["id"] == $idEdit) {
      $editData = $item;
      break;
    }
  }
}

if (isset($_GET["hapus"])) {
  $id = $_GET["hapus"];
  $data = readData();

  $data = array_filter($data, function($item) use ($id) {
    return $item["id"] != $id;
  });
  saveData(array_values($data));
  header("location: index.php");
  exit;
}
$data = readData(); 
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pharmacy Inventory Manger</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- TAMBAHAN (CSS FILTER AKTIF) -->
    <style>
      .filter-btn.active {
        background-color: #0d6efd;
        color: white;
      }
    </style>

  </head>
  <body>
    
<div class="container py-5">
    <div class="card mb-4">  
<div class="card-body">
    <h1 class="mb-3">Pharmacy Inventory Manger</h1>

<?php if(!empty($errors)) : ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $error) : ?>
        <li><?= $error ?></li>
        <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

<form action="" method="POST">
<input type="hidden" name="id" value="<?= $editData['id'] ?? '' ?>">

<div class="mb-3">
     <input type="text" name="namaobat" class="form-control"
     value="<?= $editData['namaobat'] ?? '' ?>"
     placeholder="Nama Obat">
</div>

<div class="mb-3">
    <textarea name="deskripsi" class="form-control" placeholder="Deskripsi"><?= $editData['deskripsi'] ?? '' ?></textarea>
</div>

<div class="mb-3">
     <input type="text" name="foto" class="form-control"
     value="<?= $editData['foto'] ?? '' ?>"
     placeholder="Link Foto JPG (picsum.jpg)">
</div>

<div class="mb-3">
    <select name="kategori" class="form-select">
      <option value="Sirup"<?= ($editData && $editData['kategori']=="Sirup") ? "selected" : "" ?>>Sirup</option>
      <option value="Kaplet"<?= ($editData && $editData['kategori']=="Kaplet") ? "selected" : "" ?>>Kaplet/Tablet</option>
      <option value="Kapsul"<?= ($editData && $editData['kategori']=="Kapsul") ? "selected" : "" ?>>Kapsul</option>
      <option value="Vitamin"<?= ($editData && $editData['kategori']=="Vitamin") ? "selected" : "" ?>>Vitamin</option>
      <option value="Alat Kesehatan"<?= ($editData && $editData['kategori']=="Alat Kesehatan") ? "selected" : "" ?>>Alat Kesehatan</option>
    </select>
</div>

    <button type="submit" name="simpan" class="btn btn-md btn-success">
      <?= $editData ? "Update Data" : "Simpan Ke Stok Obat" ?>
    </button>
    </form>
            </div>
    </div>


<div class="mb-3 text-center">
  <input type="text" id="searchInput" class="form-control w-50 mx-auto" placeholder="Cari Nama Obat">
</div>

<div class="text-center mb-4">
  <button class="btn btn-outline-primary filter-btn active" data-filter="semua">Semua</button>
  <button class="btn btn-outline-primary filter-btn" data-filter="Sirup">Sirup</button>
  <button class="btn btn-outline-primary filter-btn" data-filter="Kaplet">Kaplet/Tablet</button>
  <button class="btn btn-outline-primary filter-btn" data-filter="Kapsul">Kapsul</button>
  <button class="btn btn-outline-primary filter-btn" data-filter="Vitamin">Vitamin</button>
  <button class="btn btn-outline-primary filter-btn" data-filter="Alat Kesehatan">Alat Kesehatan</button>
</div>

<div class="card-body row mb-3">
  <?php foreach ($data as $item) : ?>
<div class="col-md-4 mb-4 card-item" data-kategori="<?= $item['kategori'] ?>">

  <div class="card h-100 shadow-md mb-3">
<img src="<?= $item["foto"] ?> " style="height: 200px; object-fit: flex;">

<div class="card-body text-center">
  <h5 class="mb-3"> Obat: <?= $item["namaobat"] ?></h5>
  <h5 class="mb-3"><?= $item["deskripsi"] ?></h5>
  <h5 class="text-center mb-3">Tipe: <?= $item["kategori"] ?></h5>

 <div class="d-flex gap-2 justify-content-center">
  <a href="?edit=<?= $item['id'] ?>" class="btn btn-warning w-50">Edit</a>

  <a href="?hapus=<?= $item['id'] ?>" 
     class="btn btn-danger w-50"
     onclick="return confirm('Pastikan Sebelum Menghapus?')">
     Hapus
  </a>
</div>
</div>
  </div>
</div>
    <?php endforeach; ?>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  
<script>
document.querySelectorAll(".filter-btn").forEach((button) => {
  button.addEventListener("click", function () {
    let kategori = this.dataset.filter;

    document.querySelectorAll(".filter-btn").forEach(btn => btn.classList.remove("active"));
    this.classList.add("active");

    document.querySelectorAll(".card-item").forEach((card) => {
      if (kategori === "semua" || card.dataset.kategori.toLowerCase() === kategori.toLowerCase()) {
        card.style.display = "block";
      } else {
        card.style.display = "none";
      }
    });
  });
});


document.getElementById("searchInput").addEventListener("keyup", function () {
  let keyword = this.value.toLowerCase();

  document.querySelectorAll(".card-item").forEach((card) => {
    let nama = card.querySelector("h5").innerText.toLowerCase();

    if (nama.includes(keyword)) {
      card.style.display = "block";
    } else {
      card.style.display = "none";
    }
  });
});
</script>

</body>
</html>