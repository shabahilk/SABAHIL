<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>Edit Data Reservasi Meja - FLOWCOFFE</title>

    <!-- Custom fonts for this template-->
    <link href="{{ asset('sbadmin/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

    <!-- Custom styles for this template-->
    <link href="{{ asset('sbadmin/css/sb-admin-2.min.css') }}" rel="stylesheet">
</head>

<body class="bg-gradient-primary">
    <!-- Page Wrapper -->
    <div id="wrapper">
        @include('layout.sidebar')

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">
            @include('layout.topbar')

            <!-- Main Content -->
            <div id="content">
                <div class="container-fluid">

                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Edit Data Reservasi Meja</h1>
                    </div>

                    <!-- Form Edit Card -->
                    <div class="card shadow mb-4">
                        <div class="card-body">
                            <form action="{{ route('reservasi.update', $reservasi->id) }}" method="post">
                                @csrf
                                @method('put')

                                <div class="form-group">
                                    <label for="user_id">User ID</label>
                                    <input class="form-control" type="text" name="user_id" id="user_id"
                                        value="{{ $reservasi->user_id }}">
                                </div>

                                <div class="form-group">
                                    <label for="meja_id">Meja ID</label>
                                    <input class="form-control" type="text" name="meja_id" id="meja_id"
                                        value="{{ $reservasi->meja_id }}">
                                </div>

                                <div class="form-group">
                                    <label for="tanggal_reservasi">Tanggal</label>
                                    <input class="form-control" type="date" name="tanggal_reservasi"
                                        id="tanggal_reservasi" value="{{ $reservasi->tanggal_reservasi }}">
                                </div>

                                <div class="form-group">
                                    <label for="jam_reservasi">Jam Reservasi</label>
                                    <input class="form-control" type="time" name="jam_reservasi" id="jam_reservasi"
                                        value="{{ $reservasi->jam_reservasi }}">
                                </div>
                                <br>
                                <div class="form-group">
                                    <label for="okupasi">Okupasi</label>
                                    <input class="form-control" type="text" name="okupasi" id="okupasi"
                                        value="{{ $reservasi->okupasi }}">
                                </div>

                                <br>


                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-save fa-sm text-white-50"></i> Simpan
                                </button>
                                <a href="{{ route('reservasi.index') }}" class="btn btn-secondary shadow-sm">
                                    <i class="fas fa-arrow-left fa-sm text-white-50"></i> Kembali
                                </a>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
            <!-- End of Main Content -->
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
