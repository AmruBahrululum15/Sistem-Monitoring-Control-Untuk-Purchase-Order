<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'function.php';
require 'cek.php';
?>

<!DOCTYPE html>
<div lang="en">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <title>Stock Barang</title>
        <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
        <link href="css/styles.css" rel="stylesheet" />
        <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.4/jquery-confirm.min.js" integrity="sha512-zP5W8791v1A6FToy+viyoyUUyjCzx+4K8XZCKzW28AnCoepPNIXecxh9mvGuy3Rt78OzEsU+VCvcObwAMvBAww==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
    <body class="ws-app">
<?php app_open('Stock Barang'); ?>


    <div class="ws-legacy-layout">


            <div class="ws-legacy-content">
                <main>
                    <div class="container-fluid px-4">
                        <h1 class="mt-4">Data PO Barang </h1>

                        <div class="card mb-4">
                            <div class="card-header">

                         <div class="card-header d-flex justify-content-between">
         <div>
        <!-- Tombol Tambah Barang -->
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#myModal">
            Tambah Barang
        </button>
    </div>
    <?php
   // Mulai session dan output buffering

  ob_start();
    ?>
     <div class="d-flex">
        <!-- Tombol Upload Dokumen -->

        <form action="" method="POST" enctype="multipart/form-data" class="me-2">
            <input type="file" name="NamaFile" class="form-control form-control-sm" style="display: inline-block; width: auto;">
            <input type="submit" name="proses" value="Upload" class="btn btn-secondary btn-sm">
        </form>
        <?php
  $conn = auth_db(false);

  if (isset($_POST['proses'])) {

    $direktori = "PO Masuk/";
    $file_name = $_FILES['NamaFile']['name'];

    // Cek apakah file berhasil diunggah
    if (move_uploaded_file($_FILES['NamaFile']['tmp_name'], $direktori . $file_name)) {
        // Simpan pesan keberhasilan di session
        $_SESSION['pesan'] = "File berhasil diunggah.";

        // Masukkan data ke dalam database
        $upload = mysqli_query($conn, "INSERT INTO upload (namafile) VALUES ('$file_name')");
        if ($upload) {
            // Jika sukses, redirect dan tampilkan pesan
            header("Location: " . $_SERVER['PHP_SELF']);
            exit(); // Hentikan eksekusi script setelah redirect
        } else {
            echo "Kesalahan saat mengunggah ke database: " . mysqli_error($conn);
        }
    } else {
        echo "Gagal mengunggah file.";
    }
}

// Tampilkan pesan jika ada
if (isset($_SESSION['pesan'])) {
    echo "<b>" . $_SESSION['pesan'] . "</b>";
    unset($_SESSION['pesan']); // Hapus pesan setelah ditampilkan
 }

// Kirim output buffer ke browser
 ob_end_flush();
 ?>
        <!-- Tombol Export Data -->
        <a href="export.php" class="btn btn-info btn-sm">Export Data</a>
    </div>
</div>




                            <div class="card-body">
                                <table id="datatablesSimple">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>No PO</th>
                                            <th>Nama Barang</th>
                                            <th>Perusahaan</th>
                                            <th>Stock</th>
                                            <th>Aksi</th>

                                        </tr>
                                    </thead>

                                    <tbody>

                  <?php

              $ambilsemuadatanya = mysqli_query($conn,"select * from stock");
              $i = 1;
                 while($data=mysqli_fetch_array($ambilsemuadatanya)){
                $no_po = $data['no_po'];
                $namabarang = $data['namabarang'];
               $nama_perusahaan = $data['nama_perusahaan'];
               $stok = $data['stok'];
               $idb = $data['id_barang'];
              ?>
            <tr>
                <td><?=$i++;?></td>
                <td><?=$no_po;?></td>
                <td><?=$namabarang;?></td>
                <td><?=$nama_perusahaan;?></td>
                <td><?=$stok;?></td>
                <td>
                     <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#Edit<?=$idb;?>">
                     Edit
                     </button>

                     <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#Delete<?=$idb;?>">
                      Delete
                </td>
           </tr>  
         <!--edit modal -->

           <div class="modal fade" id="Edit<?=$idb;?>">
  <div class="modal-dialog">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">Edit Barang</h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>


      <!-- Modal body -->
<form method="post">
    <div class="modal-body">
        <input type="text" name="no_po"value="<?=$no_po;?>" class="form-control" required>
        <br>
        <input type="text" name="nama_barang" value="<?=$namabarang;?>" class="form-control" required>
        <br>
        <input type="text" name="nama_perusahaan" value="<?=$nama_perusahaan;?>" class="form-control" required>
        <br>
        <input type="number" name="stok" value="<?=$stok;?>" class="form-control" required>
        <br>
        <input type="hidden" name="idb" value="<?=$idb;?>">
        <button type="submit" class="btn btn-primary" name="updatebarang">Submit</button>
    </div>
    </form>


    </div>
  </div>
    </div>

          <!--delete modal -->
          <div class="modal fade" id="Delete<?=$idb;?>">
  <div class="modal-dialog">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">Hapus Barang </h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>


      <!-- Modal body -->
<form method="post">
    <div class="modal-body">

       apakah anda yakin ingin menghapus <?=$namabarang;?>?
        <br>
        <br>
        <input type="hidden" name="idb" value="<?=$idb;?>">
        <button type="submit" class="btn btn-danger" name="hapusbarang">Hapus</button>
    </div>
    </form>


    </div>
  </div>
    </div>
               <?php 
               };
             ?>
                         </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </main>

            </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.min.js" crossorigin="anonymous"></script>
        <script src="assets/demo/chart-area-demo.js"></script>
        <script src="assets/demo/chart-bar-demo.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/umd/simple-datatables.min.js" crossorigin="anonymous"></script>
        <script src="js/datatables-simple-demo.js"></script>
    <?php app_close(); ?>
</body>
<!-- The Modal -->
<div class="modal fade" id="myModal">
  <div class="modal-dialog">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">Tambah Barang</h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <!-- Modal body -->
<form method="post">
    <div class="modal-body">
        <input type="text" name="no_po" placeholder="no po" class="form-control" required>
        <br>
        <input type="text" name="nama_barang" placeholder="nama barang" class="form-control" required>
        <br>
        <input type="text" name="nama_perusahaan" placeholder="nama perusahaan" class="form-control" required>
        <br>
        <input type="number" name="stok" class="form-control" placeholder="stok" required>
        <br>
        <button type="submit" class="btn btn-primary" name="addnewbarang">Submit</button>
    </div>
    </form>


    </div>
  </div>
</div>

</html>
