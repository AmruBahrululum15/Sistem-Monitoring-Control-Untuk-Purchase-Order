<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'function.php';
require 'cek.php';
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <title>Barang keluar</title>
        <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
        <link href="css/styles.css" rel="stylesheet" />
        <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
    <body class="ws-app">
<?php app_open('Barang keluar'); ?>


    <<div class="ws-legacy-layout">

            <div class="ws-legacy-content">
                <main>
                    <div class="container-fluid px-4">
                        <h1 class="mt-4">Barang Keluar</h1>



                        <div class="card mb-4">
                            <div class="card-header">
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#myModal">
                          tambah barang
                         </button>
                         <a href="exportbarangkeluar.php" class="btn btn-info">Export Data</a>
                            </div>

                            <div class="card-body">
                                <table id="datatablesSimple">
                                    <thead>
                                        <tr>



                                            <th>No Po</th>
                                            <th>Tanggal</th>
                                            <th>Nama Barang</th>
                                            <th>Pengirim</th>
                                            <th>Stock</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                    <?php

               $ambilsemuadatanya = mysqli_query($conn, "SELECT * FROM keluar k, stock s WHERE k.id_barang = s.id_barang");
                  while($data=mysqli_fetch_array($ambilsemuadatanya)){

                 $no_po = $data['no_po'];
                 $tanggal=$data['tanggal'];
                 $namabarang = $data['namabarang'] ;
                 $pengirim = $data['pengirim'];
                $qty = $data['qty'];
                $idb = $data['id_barang'];
                $idk = $data['idkeluar'];
               ?>
             <tr>

                 <td><?=$no_po;?></td>
                 <td><?=$tanggal;?></td>
                 <td><?=$namabarang;?></td>
                 <td><?=$pengirim;?></td>
                 <td><?=$qty;?></td>
                 <td>
                        <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#Edit<?=$idk;?>">Edit</button>
                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#Delete<?=$idk;?>">Delete</button>
                </td>
            </tr>  

               <!-- Modal Edit -->
               <div class="modal fade" id="Edit<?=$idk;?>">
                             <div class="modal-dialog">
                       <div class="modal-content">
                             <div class="modal-header">
                            <h4 class="modal-title">Edit Barang</h4>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                      </div>
                                <form method="post">
                               <div class="modal-body">
                                <input type="text" name="no_po"value="<?=$no_po;?>" placeholder="No PO" class="form-control" required>
                                    <br>
                                   <input type="text" name="pengirim"value="<?=$pengirim;?>" placeholder="Pengirim" class="form-control" required>
                                    <br>
                                <input type="number" name="qty" value="<?=$qty;?>" class="form-control" required>
                                    <br>

                                     <input type="hidden" name="idb" value="<?=$idb;?>">
                                        <input type="hidden" name="idk" value="<?=$idk;?>">
                                        <button type="submit" class="btn btn-primary" name="updatebarangkeluar">Submit</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Modal Delete -->
                                    <div class="modal fade" id="Delete<?=$idk;?>">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h4 class="modal-title">Hapus Barang</h4>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="post">
                                                    <div class="modal-body">
                                                        Apakah Anda yakin ingin menghapus <?=$namabarang;?>?
                                                        <br><br>
                                                        <input type="hidden" name="idb" value="<?=$idb;?>">
                                                        <input type="hidden" name="kty" value="<?=$qty;?>">
                                                        <input type="hidden" name="idk" value="<?=$idk;?>">
                                                        <button type="submit" class="btn btn-danger" name="hapusbarangkeluar">Hapus</button>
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
    <div class="modal fade" id="myModal">
  <div class="modal-dialog">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">tambah Barang keluar</h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <!-- Modal body -->
      <form method="post">
      <div class="modal-body">

     <select name="barangnya" class="form-control">
     <?php 
        $ambilsemuadatanya = mysqli_query($conn,"select * from stock");
        while($fetcharray = mysqli_fetch_array($ambilsemuadatanya)){
            $namabarangnya =$fetcharray['namabarang'];
            $idbarangnya = $fetcharray['id_barang'];
            ?>

            <option value="<?=$idbarangnya;?>"><?=$namabarangnya;?></option>
            <?php  


        }
        ?>
     </select>
      <br>
      <input type="text" name="no_po" placeholder="No Po" class="form-control" required>
      <br>
      <input type="text" name="pengirim" placeholder="pengirim" class="form-control" required>
      <br>
        <input type="number" name="qty" class="form-control" placeholder="quantity" required>
        <br>
      <button type="submit" class="btn btn-primary" name="barangkeluar">submit</button>
      </div>
      </form>

    </div>
  </div>
</div>
</html>
