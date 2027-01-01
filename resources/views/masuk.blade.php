<!DOCTYPE html>
<html lang="en">
<head>
	@include('head')
	<title>Masuk | Persuratan</title>
</head>

<body>
	<main class="d-flex w-100">
		<div class="container d-flex flex-column">
			<div class="row vh-100">
				<div class="col-sm-10 col-md-8 col-lg-6 col-xl-5 mx-auto d-table h-100">
					<div class="d-table-cell align-middle">
						<form id="myForm">

							<div class="text-center mt-4">
								<h1 class="h2">Selamat Datang!</h1>
								<p class="lead">
									Masukan akun anda untuk melanjutkan
								</p>
							</div>

							<div class="card">
								<div class="card-body">
                        @if(app()->environment('demo'))
                        <div class="alert alert-info mx-3 mt-3">
                            <strong>Akses Cepat Akun Demo</strong>
                            <p class="small mb-2">Data demo direset setiap hari pukul 03.00 WITA.</p>
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-outline-primary demo-login" data-email="admin@surat.ftipd.org">Admin Demo</button>
                                <button type="button" class="btn btn-outline-primary demo-login" data-email="pengguna@surat.ftipd.org">Pengguna Demo</button>
                            </div>
                            <small>Password demo: DemoSurat2027!</small>
                        </div>
                        @endif
									<div class="m-sm-3">
											@if(session('error'))
												<div class="alert alert-danger">
													{{ session('error') }}
												</div>
											@endif                    
		
											<div class="mb-3">
												<label class="form-label">Email</label>
												<input class="form-control form-control-lg" type="email" name="email" id="email" required data-rule-email="true" placeholder="Enter your email" />
											</div>
											<div class="mb-3">
												<label class="form-label">Password</label>
												<input class="form-control form-control-lg" type="password" name="password" id="password" required minlength="8" placeholder="Enter your password" />
											</div>
											<div>
												<div class="form-check align-items-center">
													<input id="customControlInline" type="checkbox" class="form-check-input" value="remember-me" name="remember-me" checked>
													<label class="form-check-label text-small" for="customControlInline">Remember me</label>
												</div>
											</div>
											<div class="d-grid gap-2 mt-3">
												<button type="submit" class="btn btn-lg btn-primary">Masuk</button>
												<div style="text-align: center">- atau -</div>
												<a href="{{ route('google.login') }}" class="btn btn-danger"><i class="fab fa-google"></i> Masuk dengan Google</a>
											</div>
									</div>
								</div>
							</div>
							{{-- <div class="text-center mb-3">
								Tidak punya akun? <a href="{{ route('akun-daftar') }}">Mendaftar</a>
							</div> --}}
						</form>
					</div>
				</div>
			</div>
		</div>
	</main>

<!-- MULAI MODAL -->
<div class="modal fade" id="modal-pilih-akses" role="dialog">
    <div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">PILIH AKSES AKUN</h5>
			</div>
			<div class="modal-body" id="daftar-akses">
			</div>
		</div>
    </div>
</div>
<!-- AKHIR MODAL -->	

	<script src="js/jquery-3.6.3.min.js"></script>
	<script src="admin/adminkit-dev/static/js/app.js"></script>
    <script src="js/jquery-validation-1.19.5/dist/jquery.validate.min.js"></script>
	<script src="js/sweetalert2/dist/sweetalert2.min.js"></script>
	<script src="js/app.js?version=2"></script>
	<script src="js/loading/loading.js"></script>

<script>
    var csrfToken = $('meta[name="csrf-token"]').attr('content');
	var vBaseUrl = "{{ url('/') }}";
	var access_token=localStorage.getItem('access_token');

	if (access_token) {
        $.ajax({
            type: 'POST',
            url: '{{ route("akun-set-session") }}',
            headers: {'X-CSRF-TOKEN': csrfToken},
            data: {access_token: access_token},
            success: function() { window.location.replace(vBaseUrl + '/akun-dashboard'); },
            error: function() { localStorage.clear(); }
        });
    }

	$(document).ready(function() {

		$(document).ajaxStart(function() {
			$('button[type="submit"], input[type="submit"]').prop('disabled', true);
		}).ajaxStop(function() {
			$('button[type="submit"], input[type="submit"]').prop('disabled', false);
		});

		var myModalAkses = new bootstrap.Modal(document.getElementById('modal-pilih-akses'), {
			backdrop: 'static',
			keyboard: false       
		});

        $('.demo-login').on('click', function() {
            $('#email').val($(this).data('email'));
            $('#password').val('DemoSurat2027!');
            login(document.getElementById('myForm'));
        });

        $("#myForm").validate({
			messages: {
				email: "Please enter a valid email address.",
				password: {
					required: "Password cannot be empty.",
					minlength: "Password must be at least 8 characters."
				}
			},
			submitHandler: function(form) {
				// disableForm();
				login(form)
			}
		});

		function setSession(param){
            $.ajax({
                type: 'POST',
                url: '{{ route("akun-set-session") }}',
                headers: {'X-CSRF-TOKEN': csrfToken},
                data: {access_token: param.access_token},
                success: function(response) {
                    param.hakakses = response.hakakses;
                    param.akses = response.hakakses[0]?.grup_id;
                    finishSession(param);
                },
                error: function() {
                    localStorage.clear();
                    appShowNotification(false, ['Sesi tidak valid. Silakan masuk kembali.']);
                }
            });
        }

        function finishSession(param){
			// console.log(param)
			localStorage.setItem('access_token', param.access_token);
			localStorage.setItem('akses', param.akses);
			localStorage.setItem('email', param.akun.email);
			localStorage.setItem('foto', param.foto);
			localStorage.setItem('hakakses', JSON.stringify(param.hakakses));
			localStorage.setItem('id', param.akun.id);
			localStorage.setItem('nama', param.akun.name);
			showModalAkses();
		}	

		function showModalAkses() {
			$('#daftar-akses').html('');
			var daftar_akses = localStorage.getItem('hakakses');
			var nama = localStorage.getItem('nama');
			daftar_akses = JSON.parse(daftar_akses);
			// console.log(daftar_akses);
			if (daftar_akses && daftar_akses.length > 1) {
				showAkses();
				myModalAkses.show();
			}else{
				window.location.replace(vBaseUrl+'/akun-dashboard');
			}
		}	
		
		function login(form) {
			$('#daftar-hakakses').html('');
			$.ajax({
				type: 'POST',
				url: '{{ route("auth-login") }}',
				data: $(form).serialize(),
				success: function(response) {
					// console.log(response);
					if (response.success) {
						setSession(response.data);		
					} else {
						disableForm(false);
						appShowNotification(false,[response.message]);
					}
				},
				error: function(xhr, status, error) {
					disableForm(false);
					appShowNotification(false,['Something went wrong. Please try again later.']);
				}
			});
		}
					
		function goDashboard(){
			let timerInterval;
			Swal.fire({
			title: 'Login Berhasil!',
			html: 'Anda akan di arahkan secara otomatis dalam <b></b> milliseconds, silahkan menunggu',
			timer: 2000,
			icon: 'success',
			allowOutsideClick: false,
			timerProgressBar: true,
			didOpen: () => {
				Swal.showLoading()
				const b = Swal.getHtmlContainer().querySelector('b')
				timerInterval = setInterval(() => {
				b.textContent = Swal.getTimerLeft()
				}, 100)
			},
			willClose: () => {
				clearInterval(timerInterval)
			}
			}).then((result) => {
				if (result.dismiss === Swal.DismissReason.timer) {
					if(response.hakakses.length>1){
						pilihAkses(response.hakakses_html);
					}else{
						location.href = '{{ route("akun-dashboard") }}';
					}
				}
			})
		}

		@if(session('respon_google_login'))
			const response = @json(session('respon_google_login'));
			if (response.success) {
				setSession(response.data);
			}
		@endif


	});
	</script>


	</body>

</html>
