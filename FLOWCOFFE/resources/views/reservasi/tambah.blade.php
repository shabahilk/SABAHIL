<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>Tambah Data Reservasi Meja - FLOWCOFFE</title>

    <!-- Custom fonts for this template-->
    <link href="{{ asset('sbadmin/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

    <!-- Custom styles for this template-->
    <link href="{{ asset('sbadmin/css/sb-admin-2.min.css') }}" rel="stylesheet">
</head>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->
        @include('layout.sidebar')

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                @include('layout.topbar')

                <!-- Begin Page Content -->
                <div class="container-fluid">

                    <!-- Page Heading -->
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Tambah Data Reservasi Meja</h1>
                    </div>

                    <!-- Form Tambah Card -->
                    <div class="card shadow mb-4">
                        <div class="card-body">
                            <form action="{{ route('reservasi.simpan') }}" method="post">
                                @csrf

                                <div class="form-group">
                                    <label for="user_id">User_ID</label>
                                    <input class="form-control" type="text" name="user_id" id="user_id"
                                        placeholder="Masukkan user_id" required>
                                </div>

                                <div class="form-group">
                                    <label for="meja_id">Meja_ID</label>
                                    <input class="form-control" type="text" name="meja_id" id="meja_id"
                                        placeholder="Masukkan meja_id" required>
                                </div>

                                <div class="form-group">
                                    <label for="tanggal_reservasi">Tanggal Reservasi</label>
                                    <input class="form-control" type="date" name="tanggal_reservasi"
                                        id="tanggal_reservasi" required>
                                </div>

                                <div class="form-group">
                                    <label for="jam_reservasi">Jam Reservasi</label>
                                    <input class="form-control" type="time" name="jam_reservasi" id="jam_reservasi"
                                        required>
                                </div>

                                <div class="form-group">
                                    <label for="okupasi">Okupasi</label>
                                    <input class="form-control" type="number" name="okupasi" id="okupasi"
                                        placeholder="Masukkan jumlah kursi" required>
                                </div>
                                <br>

                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-plus fa-sm text-white-50"></i> Simpan
                                </button>
                                <a href="{{ route('reservasi.index') }}" class="btn btn-secondary shadow-sm">
                                    <i class="fas fa-arrow-left fa-sm text-white-50"></i> Kembali
                                </a>
                            </form>
                        </div>
                    </div>

                </div>
                <!-- /.container-fluid -->

            </div>
            <!-- End of Main Content -->

            <!-- Footer -->
            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>Made with ❤️ &copy; FLOWCOFFE 2026</span>
                    </div>
                </div>
            </footer>

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Bootstrap core JavaScript-->
    <script src="{{ asset('sbadmin/vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('sbadmin/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

    <!-- Core plugin JavaScript-->
    <script src="{{ asset('sbadmin/vendor/jquery-easing/jquery.easing.min.js') }}"></script>

    <!-- Custom scripts for all pages-->
    <script src="{{ asset('sbadmin/js/sb-admin-2.min.js') }}"></script>

</body>

</html>
