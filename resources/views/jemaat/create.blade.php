{{-- parent layout --}}
@extends('layouts.1')

{{-- header page dan breadcrumb --}}
@section('page_header')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Mahasiswa</h1>
                </div><!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item active"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item active"><a href="{{ route('mahasiswa.index') }}">Daftar Mahasiswa</a></li>
                    </ol>
                </div><!-- /.col -->
            </div><!-- /.row -->
        </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->
@endsection


{{-- main content --}}
@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title mt-1">Detail Mahasiswa</h3>
            <div class="card-tools">
                <a href="{{ route('mahasiswa.index') }}" role="button" class="btn btn-secondary btn-sm"><i
                        class="fa fa-arrow-circle-left"></i> Kembali</a>
            </div>
        </div>

        <form action="{{ route('mahasiswa.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <!-- FORM -->
                <div class="form-group">
                    <label for="nrp">NRP *</label>
                    <input class="form-control" type="text" name="nrp" id="nrp" required>
                </div>
                <div class="form-group">
                    <label for="nama">Nama *</label>
                    <input class="form-control" type="text" name="nama" id="nama" required>
                </div>
                <div class="form-group">
                    <label for="prodi">Program Studi *</label>
                    <select class="form-control" name="prodi" id="prodi" style="width: 100%;" required>
                        <option value="">--Pilih Program Studi--</option>
                        @foreach ($prodi as $r)
                            <option value="{{ encrypt($r->id) }}">{{ $r->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group row">
                    <div class="col-sm-11">
						<div class="form-group">
                            <label for="mitra_industri">Mitra Industri *</label>
                            <select class="form-control" name="mitra_industri" id="mitra_industri" required></select>
                        </div>
					</div>
					<div class="col-sm-1">
                        <label> &nbsp; </label>
                        <button type="button" class="btn btn-secondary btn-block" data-toggle="modal"
                            data-target="#mitra-form-industri-modal"><i class="fa fa-plus"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>

    <!-- Modal Mitra -->
    <div class="modal fade" id="mitra-form-modal" tabindex="-1" role="dialog"
        aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLongTitle">Tambah Mitra</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form action="" method="post" id="mitra-form">
                        <div class="form-group">
                            <label for="jenis">Jenis* :</label>
                            <select class="form-control" name="is_dosen" id="jenis" required>
                                <option value="">--Pilih Jenis--</option>
								<option value="1" id="dosen">Dosen</option>
                                <option value="0" id="profesional">Profesional</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="gdepan">Gelar Depan :</label>
                            <input type="text" class="form-control" name="gelar_depan" id="gdepan"
                                placeholder="Gelar Depan">
                        </div>
                        <div class="form-group">
                            <label for="nama">Nama* :</label>
                            <input type="text" class="form-control" name="nama" id="nama" placeholder="Nama"
                                required>
                        </div>
                        <div class="form-group">
                            <label for="gbelakang">Gelar Belakang :</label>
                            <input type="text" class="form-control" name="gelar_belakang" id="gbelakang"
                                placeholder="Gelar Belakang">
                        </div>
                        <div class="form-group">
                            <label for="negara">Negara* :</label>
                            <select class="form-control" name="negara_id" id="negara" placeholder=""
                                required></select>
                        </div>
                        <div class="form-group d-none">
                            <label for="asal">Institusi / Organisasi* :</label>
                            <input type="text" class="form-control profesional tipe_m" name="asal" id="asal"
                                placeholder="" required>
                        </div>
                        <div class="form-group">
                            <label for="institusi">Institusi* :</label>
                            <select class="form-control dosen tipe_m" name="perguruan_tinggi_id" id="institusi"
                                placeholder="" required></select>
                        </div>
                        <div class="form-group">
                            <label for="nidn">NIDN* :</label>
                            <input type="text" class="form-control dosen tipe_m" name="nidn" id="nidn"
                                placeholder="NIDN" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" form="mitra-form">Save changes</button>
                </div>
            </div>
        </div>
    </div>

    {{-- modal mitra industri --}}
    <div class="modal fade" id="mitra-form-industri-modal" tabindex="-1" role="dialog"
        aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLongTitle">Tambah Mitra</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form action="" method="post" id="mitra-form-industri">
                        <div class="form-group">
                            <label for="jenis_id">Jenis* :</label>
                            <select class="form-control" name="jenis_id" id="jenis_id" required>
                                <option value="">--Pilih Jenis--</option>
                                <option value="1" id="individu_internal">Individu Internal</option>
                                <option value="2" id="individu_external">Individu External</option>
                                <option value="3" id="kelompok">Institusi/Kelompok</option>
                                <option value="4" id="perguruan_tinggi">Perguruan Tinggi</option>
                                <option value="5" id="industri">Industri</option>
                                <option value="6" id="pemerintah">Pemerintah</option>
                            </select>
                        </div>
                        <div class="form-group d-none">
                            <label for="nama">Pilih Pegawai* :</label>
                            <select class="form-control individu_internal intern" name="data_pegawai" id="data_pegawai"
                                placeholder="" required></select>
                        </div>
                        <div class="form-group d-none">
                            <label for="nama">Nama Lengkap* :</label>
                            <input type="text" class="form-control individu_external external" name="nama_lengkap"
                                id="nama_lengkap" placeholder="Nama Lengkap" required>
                        </div>
                        <div class="form-group d-none">
                            <label for="nama">Nama Mitra* :</label>
                            <input type="text" class="form-control industri pemerintah kelompok institut"
                                name="nama_mitra" id="nama_mitra" placeholder="Nama Mitra" required>
                        </div>
                        <div class="form-group d-none">
                            <label for="institusi">Institusi* :</label>
                            <select class="form-control perguruan_tinggi tipe_mi" name="perguruan_tinggi_id"
                                id="institusi2" placeholder="" required></select>
                        </div>
                        <div class="form-group d-none">
                            <label for="kontak_person" class="col-form-label">Kontak :</label>
                            <div
                                class="border rounded p-2 mb-3 industri pemerintah kelompok individu_external perguruan_tinggi external">
                                <div class="form-group d-none">
                                    <label for="nama">Nama Kontak* :</label>
                                    <input type="text"
                                        class="form-control industri pemerintah kelompok perguruan_tinggi external"
                                        name="nama_kontak" id="nama_kontak" placeholder="Nama Kontak" required>
                                </div>
                                <div class="form-group">
                                    <label for="no_handphone">No. Handphone :</label>
                                    <input type="text"
                                        class="form-control industri pemerintah kelompok individu_external perguruan_tinggi external"
                                        name="no_handphone" id="no_handphone" placeholder="No. Handphone">
                                </div>
                                <div class="form-group">
                                    <label for="email">Email :</label>
                                    <input type="text"
                                        class="form-control industri pemerintah kelompok individu_external perguruan_tinggi external"
                                        name="email" id="email" placeholder="Email">
                                </div>
                                <div class="form-group">
                                    <label for="alamat">Alamat :</label>
                                    <input type="text"
                                        class="form-control industri pemerintah kelompok individu_external perguruan_tinggi external"
                                        name="alamat" id="alamat" placeholder="Alamat">
                                </div>
                            </div>
                        </div>
                        <div class="form-group d-none">
                            <label for="negara">Negara* :</label>
                            <select
                                class="form-control industri pemerintah kelompok individu_external perguruan_tinggi external"
                                name="negara_id" id="negara2" placeholder="" required></select>
                        </div>
                        <div class="form-group d-none">
                            <label for="asal">Institusi / Organisasi* :</label>
                            <input type="text" class="form-control individu_external tipe_mi" name="asal"
                                id="asal" placeholder="Institusi / Organisasi" required>
                        </div>
                        <div class="form-group d-none">
                            <label for="nidn">NIDN :</label>
                            <input type="text" class="form-control perguruan_tinggi dosen" name="nidn_industri"
                                id="nidn_industri" placeholder="NIDN">
                        </div>
                        <input type="hidden" class="form-control" name="mitra_created" id="mitra_created"
                            value="{{ Auth::user()->user_kode->kode }}">

                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" id="mitra_close" class="btn btn-secondary"
                        data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" form="mitra-form-industri">Save changes</button>
                </div>
            </div>
        </div>
    </div>

	<!-- JAVASCRIPT -->
@endsection

@push('scripts')
<script>
    // Tampilan pilih dropdown buat mitra industri
    $("select#jenis_id").change(function(e) {
        $(".institut").parent().addClass("d-none");
        $(".institut").prop("disabled", true);
        $(".institut").removeAttr("required", false);
        $(".tipe_mi").parent().addClass("d-none");
        $(".tipe_mi").prop("disabled", true);
        $(".tipe_mi").removeAttr("required", false);
        $(".dosen").parent().addClass("d-none");
        $(".dosen").prop("disabled", true);
        $(".dosen").removeAttr("required", false);
        $(".intern").parent().addClass("d-none");
        $(".intern").prop("disabled", true);
        $(".intern").removeAttr("required", false);
        $(".external").parent().addClass("d-none");
        $(".external").prop("disabled", true);
        $(".external").removeAttr("required", false);
        $("." + $(this).find(":selected").attr('id')).parent().removeClass("d-none");
        $("." + $(this).find(":selected").attr('id')).prop("disabled", false);
        $("." + $(this).find(":selected").attr('id')).attr("required", true);
        document.getElementById("nidn_industri").required = false;
        document.getElementById("no_handphone").required = false;
        document.getElementById("email").required = false;
        document.getElementById("alamat").required = false;
    });
    // Select data pegawai (untuk tabel mitra industri)
    $("#data_pegawai").select2({
        placeholder: "Pilih Pegawai",
        theme: "bootstrap4",
        ajax: {
            url: "{{ route('pegawai.search') }}",
            data: function(params) {
                var query = {
                    q: params.q,
                    q: params.term,
                    page: params.page,
                    except: selected_peg,
                }
                return query;
            },
            dataType: "json"
        },
        dropdownParent: $("#mitra-form-industri-modal")
    });
    // Select data negara (Mitra Industri)
    $("#negara2").select2({
        placeholder: "Pilih Negara",
        theme: "bootstrap4",
        ajax: {
            url: "{{ route('negara.search') }}",
            data: function(params) {
                var query = {
                    q: params.q,
                    q: params.term,
                    page: params.page,
                }
                return query;
            },
            dataType: "json"
        },
        dropdownParent: $("#mitra-form-industri-modal")
    });
    // Select data institusi (Mitra Industri)
    $("#institusi2").select2({
        placeholder: "Pilih Institusi",
        theme: "bootstrap4",
        ajax: {
            url: "{{ route('pt.search') }}",
            data: function(params) {
                var query = {
                    q: params.q,
                    q: params.term,
                    page: params.page,
                }
                return query;
            },
            dataType: "json"
        },
        dropdownParent: $("#mitra-form-industri-modal")
    });
    // Pengecekan sebelum submit "Mitra Industri"
    $("#mitra-form-industri").submit(function(event) {
        var message = '',
            error = 0,
            jenis = document.getElementById("jenis_id");
        if (jenis.options[jenis.selectedIndex].value != 1) {
            // cek no handphone
            var nohp = document.getElementById("no_handphone").value;
            if (nohp) {
                const regex = /(\()?(\+62|62|0)(\d{2,3})?\)?[ .-]?\d{2,4}[ .-]?\d{2,4}[ .-]?\d{2,4}/;
                var result = regex.test(nohp);

                if (result == false) {
                    tell('Format pengisian nomor handphone salah\n');
                    event.preventDefault();
                }
            }

            // cek email
            var email = document.getElementById("email").value;
            if (email) {
                const regexemail =
                    /^(([^<>()[\]\\.,;:\s@\"]+(\.[^<>()[\]\\.,;:\s@\"]+)*)|(\".+\"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
                var result = regexemail.test(email);

                if (result == false) {
                    tell('Format pengisian email salah\n');
                    event.preventDefault();
                }
            }
        }
    });
</script>
@endpush
