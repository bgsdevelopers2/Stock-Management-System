<?php require_admin(); ?>
<?php if($_settings->chk_flashdata('success')): ?>
<script>
	alert_toast(<?php echo json_encode((string)$_settings->flashdata('success')) ?>,'success');
</script>
<?php endif;?>

<style>
    .img-avatar{
        width:45px;
        height:45px;
        object-fit:cover;
        object-position:center center;
        border-radius:100%;
    }
</style>
<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">List of Staff Users</h3>
	</div>
	<div class="card-body">
		<div class="container-fluid">
			<table class="table table-hover table-striped">
				<thead>
					<tr>
						<th>#</th>
						<th>Date Registered</th>
						<th>Avatar</th>
						<th>Name</th>
						<th>Username</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$rows = $conn->fetchAll("SELECT *, (lastname || ', ' || firstname || ' ' || COALESCE(middlename, '')) AS name FROM users WHERE type = 2 ORDER BY lastname ASC, firstname ASC");
						foreach($rows as $row):
					?>
						<tr>
							<td class="text-center"><?php echo $i++; ?></td>
							<td class="text-right"><?php echo e(date('Y-m-d H:i', strtotime((string)$row['date_added']))) ?></td>
							<td class="text-center"><img src="<?php echo e(validate_image($row['avatar'] ?? '')) ?>" class="img-avatar img-thumbnail p-0 border-2" alt="user_avatar"></td>
							<td><?php echo e(ucwords((string)$row['name'])) ?></td>
							<td><p class="m-0 truncate-1"><?php echo e($row['username']) ?></p></td>
							<td align="center">
								 <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
				                  		Action
				                    <span class="sr-only">Toggle Dropdown</span>
				                  </button>
				                  <div class="dropdown-menu" role="menu">
				                    <a class="dropdown-item view_details" href="javascript:void(0)" data-id="<?php echo (int)$row['id'] ?>"><span class="fa fa-eye text-dark"></span> View</a>
				                    <div class="dropdown-divider"></div>
				                    <a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?php echo (int)$row['id'] ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
				                  </div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<script>
	$(document).ready(function(){
		$('.delete_data').click(function(){
			_conf("Are you sure to delete this User permanently?","delete_user",[$(this).attr('data-id')]);
		});
		$('.view_details').click(function(){
			uni_modal("Staff Details","clients/view_details.php?id="+$(this).attr('data-id'));
		});
		$('.table td,.table th').addClass('py-1 px-2 align-middle');
		$('.table').dataTable();
	});
	function delete_user($id){
		start_loader();
		$.ajax({
			url: _base_url_ + "classes/Users.php?f=delete",
			method: "POST",
			data: {id: $id},
			dataType: "json",
			error: function(err){
				console.log(err);
				alert_toast("An error occurred.",'error');
				end_loader();
			},
			success: function(resp){
				if(typeof resp === 'object' && resp.status === 'success'){
					location.reload();
				}else{
					alert_toast("An error occurred.",'error');
					end_loader();
				}
			}
		});
	}
</script>
