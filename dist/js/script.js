function hide_preloader_immediate() {
	var el = document.getElementById('preloader');
	if (el && el.parentNode) {
		el.parentNode.removeChild(el);
	}
}

function start_loader(){
	if (window.jQuery && $('body').length) {
		if ($('#preloader').length === 0) {
			$('body').append('<div id="preloader"><div class="loader-holder"><div></div><div></div><div></div><div></div></div></div>');
		}
	}
}

function end_loader(){
	if (window.jQuery && $('#preloader').length) {
		$('#preloader').fadeOut('fast', function() {
			$('#preloader').remove();
		});
	} else {
		hide_preloader_immediate();
	}
}

// Pure vanilla JS preloader auto-hide fallback so the spinner never gets stuck
document.addEventListener('DOMContentLoaded', function() {
	setTimeout(hide_preloader_immediate, 1500);
});
window.addEventListener('load', function() {
	hide_preloader_immediate();
});

window.alert_toast = function($msg = 'TEST', $bg = 'success', $pos = '') {
	var Toast = Swal.mixin({
		toast: true,
		position: $pos || 'top-end',
		showConfirmButton: false,
		timer: 5000
	});
	Toast.fire({
		icon: $bg,
		title: $msg
	});
};

$(document).ready(function(){
	// Admin/Staff Login
	$('#login-frm').submit(function(e){
		e.preventDefault();
		start_loader();
		if($('.err_msg').length > 0)
			$('.err_msg').remove();
		$.ajax({
			url: _base_url_ + 'classes/Login.php?f=login',
			method: 'POST',
			data: $(this).serialize(),
			error: function(err){
				console.log(err);
				var _frm = $('#login-frm');
				_frm.prepend("<div class='alert alert-danger text-white err_msg'><i class='fa fa-exclamation-triangle'></i> Unable to sign in right now. Please try again.</div>");
				end_loader();
			},
			success: function(resp){
				if(resp){
					var data = typeof resp === 'object' ? resp : JSON.parse(resp);
					if(data.status === 'success'){
						location.replace(_base_url_ + 'admin/');
					}else{
						var _frm = $('#login-frm');
						var _msg = "<div class='alert alert-danger text-white err_msg'><i class='fa fa-exclamation-triangle'></i> Incorrect username or password</div>";
						_frm.prepend(_msg);
						_frm.find('input').addClass('is-invalid');
						$('[name="username"]').focus();
						end_loader();
					}
				} else {
					end_loader();
				}
			}
		});
	});

	// System Info
	$('#system-frm').submit(function(e){
		e.preventDefault();
		start_loader();
		if($('.err_msg').length > 0)
			$('.err_msg').remove();
		$.ajax({
			url: _base_url_ + 'classes/SystemSettings.php?f=update_settings',
			data: new FormData($(this)[0]),
			cache: false,
			contentType: false,
			processData: false,
			method: 'POST',
			type: 'POST',
			error: function(err){
				console.log(err);
				$('#msg').html('<div class="alert alert-danger err_msg">An error occurred while saving settings.</div>');
				end_loader();
			},
			success: function(resp){
				if(resp == 1){
					location.reload();
				}else{
					$('#msg').html('<div class="alert alert-danger err_msg">An error occurred.</div>');
					end_loader();
				}
			}
		});
	});
});
