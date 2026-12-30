<?php
require_once('../../config.php');
require_admin();

$item = [];
if(isset($_GET['id']) && (int)$_GET['id'] > 0){
    $item = $conn->fetchOne('SELECT * FROM item_list WHERE id = ? LIMIT 1', [(int)$_GET['id']]) ?? [];
}
$suppliers = $conn->fetchAll('SELECT id, name FROM supplier_list WHERE status = 1 ORDER BY name ASC');
?>
<div class="container-fluid">
	<form action="" id="item-form">
		<input type="hidden" name="id" value="<?php echo e($item['id'] ?? '') ?>">
		<div class="form-group">
			<label for="name" class="control-label">Name</label>
			<input type="text" name="name" id="name" class="form-control rounded-0" value="<?php echo e($item['name'] ?? '') ?>" required>
		</div>
		<div class="form-group">
			<label for="description" class="control-label">Description</label>
			<textarea name="description" id="description" cols="30" rows="2" class="form-control form no-resize" required><?php echo e($item['description'] ?? '') ?></textarea>
		</div>
		<div class="form-group">
			<label for="cost" class="control-label">Cost</label>
			<input type="number" name="cost" id="cost" step="any" min="0" class="form-control rounded-0 text-end" value="<?php echo e($item['cost'] ?? '') ?>" required>
		</div>
		<div class="form-group">
			<label for="supplier_id" class="control-label">Supplier</label>
			<select name="supplier_id" id="supplier_id" class="custom-select select2" required>
			<option <?php echo !isset($item['supplier_id']) ? 'selected' : '' ?> disabled value="">Select Supplier</option>
			<?php foreach($suppliers as $row): ?>
			<option value="<?php echo (int)$row['id'] ?>" <?php echo isset($item['supplier_id']) && (int)$item['supplier_id'] === (int)$row['id'] ? 'selected' : '' ?>><?php echo e($row['name']) ?></option>
			<?php endforeach; ?>
			</select>
		</div>
		<div class="form-group">
			<label for="status" class="control-label">Status</label>
			<select name="status" id="status" class="custom-select selevt">
			<option value="1" <?php echo (!isset($item['status']) || (int)$item['status'] === 1) ? 'selected' : '' ?>>Active</option>
			<option value="0" <?php echo (isset($item['status']) && (int)$item['status'] === 0) ? 'selected' : '' ?>>Inactive</option>
			</select>
		</div>
	</form>
</div>
<script>
	$(document).ready(function(){
        $('.select2').select2({placeholder:"Please select here", width:"100%"});
		$('#item-form').submit(function(e){
			e.preventDefault();
            var _this = $(this);
			$('.err-msg').remove();
			start_loader();
			$.ajax({
				url: _base_url_ + "classes/Master.php?f=save_item",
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
