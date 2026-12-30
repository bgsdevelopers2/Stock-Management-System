<?php
require_once('../../config.php');
require_admin();

$supplier = [];
if(isset($_GET['id']) && (int)$_GET['id'] > 0){
    $supplier = $conn->fetchOne('SELECT * FROM supplier_list WHERE id = ? LIMIT 1', [(int)$_GET['id']]) ?? [];
}
?>
<div class="container-fluid">
	<form action="" id="supplier-form">
		<input type="hidden" name="id" value="<?php echo e($supplier['id'] ?? '') ?>">
		<div class="form-group">
			<label for="name" class="control-label">Name</label>
			<input name="name" id="name" class="form-control rounded-0" value="<?php echo e($supplier['name'] ?? '') ?>" required>
		</div>
		<div class="form-group">
			<label for="address" class="control-label">Address</label>
			<textarea name="address" id="address" cols="30" rows="2" class="form-control form no-resize" required><?php echo e($supplier['address'] ?? '') ?></textarea>
		</div>
		<div class="form-group">
			<label for="cperson" class="control-label">Contact Person</label>
			<input name="cperson" id="cperson" class="form-control rounded-0" value="<?php echo e($supplier['cperson'] ?? '') ?>" required>
		</div>
		<div class="form-group">
			<label for="contact" class="control-label">Contact #</label>
			<input name="contact" id="contact" class="form-control rounded-0" value="<?php echo e($supplier['contact'] ?? '') ?>" required>
		</div>
		<div class="form-group">
			<label for="status" class="control-label">Status</label>
			<select name="status" id="status" class="custom-select selevt">
			<option value="1" <?php echo (!isset($supplier['status']) || (int)$supplier['status'] === 1) ? 'selected' : '' ?>>Active</option>
			<option value="0" <?php echo (isset($supplier['status']) && (int)$supplier['status'] === 0) ? 'selected' : '' ?>>Inactive</option>
			</select>
		</div>
	</form>
</div>
<script>
	$(document).ready(function(){
		$('#supplier-form').submit(function(e){
			e.preventDefault();
            var _this = $(this);
			$('.err-msg').remove();
			start_loader();
			$.ajax({
				url: _base_url_ + "classes/Master.php?f=save_supplier",
				data: new FormData($(this)[0]),
                cache: false,
                contentType: false,
                processData: false,
                method: 'POST',
                type: 'POST',
                dataType: 'json',
				error: function(err){
					console.log(err);
					alert_toast("An error occurred",'error');
					end_loader();
				},
				success: function(resp){
					if(typeof resp === 'object' && resp.status === 'success'){
						location.reload();
					}else if(resp && resp.status === 'failed' && !!resp.msg){
                        var el = $('<div>').addClass("alert alert-danger err-msg").text(resp.msg);
                        _this.prepend(el);
                        el.show('slow');
                        end_loader();
                    }else{
						alert_toast("An error occurred",'error');
						end_loader();
					}
				}
			});
		});
	});
</script>
