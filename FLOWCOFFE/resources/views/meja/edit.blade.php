<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>Edit Data Meja - FLOWCOFFE</title>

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
                        <h1 class="h3 mb-0 text-gray-800">Edit Data Meja</h1>
                    </div>

                    <!-- Form Edit Card -->
                    <div class="card shadow mb-4">
                        <div class="card-body">
                            <form action="{{ route('meja.update', $meja->id) }}" method="post">
                                @csrf
                                @method('put')

                                <div class="form-group">
                                    <label for="nomor_meja">Nomor Meja</label>
                                    <input class="form-control" type="text" name="nomor_meja" id="nomor_meja"
                                        value="{{ $meja->nomor_meja }}">
                                </div>
                                <div class="form-group">
                                    <label for="okupasi">Okupasi</label>
                                    <input class="form-control" type="text" name="okupasi" id="okupasi"
                                        value="{{ $meja->okupasi }}">
                                </div>

                                <div class="form-group">
                                    <label for="tipe">Tipe</label>
                                    <select class="form-control" name="tipe" id="tipe">
                                        <option value="">Pilih Tipe</option>
                                        <option value="Indoor" {{ $meja->tipe == 'Indoor' ? 'selected' : '' }}>Indoor
                                        </option>
                                        <option value="Outdoor" {{ $meja->tipe == 'Outdoor' ? 'selected' : '' }}>Outdoor
                                        </option>
                                    </select>
                                </div>
                                <br>

                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-save fa-sm text-white-50"></i> Simpan
                                </button>
                                <a href="{{ route('meja.index') }}" class="btn btn-secondary shadow-sm">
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
