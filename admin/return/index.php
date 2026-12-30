<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">List of Return</h3>
        <div class="card-tools">
			<a href="<?php echo e(base_url) ?>admin/?page=return/manage_return" class="btn btn-flat btn-primary"><span class="fas fa-plus"></span> Create New</a>
		</div>
	</div>
	<div class="card-body">
		<div class="container-fluid">
			<table class="table table-bordered table-stripped">
                    <colgroup>
                        <col width="5%">
                        <col width="15%">
                        <col width="25%">
                        <col width="25%">
                        <col width="15%">
                        <col width="15%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date Created</th>
                            <th>Return Code</th>
                            <th>Supplier</th>
                            <th>Items</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $i = 1;
                        $rows = $conn->fetchAll('SELECT r.*, s.name AS supplier FROM return_list r INNER JOIN supplier_list s ON r.supplier_id = s.id ORDER BY r.date_created DESC, r.id DESC');
                        foreach($rows as $row):
                            $itemsArr = array_filter(array_map('trim', explode(',', (string)($row['stock_ids'] ?? ''))), fn($v) => $v !== '');
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $i++; ?></td>
                                <td><?php echo e(date('Y-m-d H:i', strtotime((string)$row['date_created']))) ?></td>
                                <td><?php echo e($row['return_code']) ?></td>
                                <td><?php echo e($row['supplier']) ?></td>
                                <td class="text-right"><?php echo number_format(count($itemsArr)) ?></td>
                                <td align="center">
                                    <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                                            Action
                                        <span class="sr-only">Toggle Dropdown</span>
                                    </button>
                                    <div class="dropdown-menu" role="menu">
                                        <a class="dropdown-item" href="<?php echo e(base_url . 'admin/?page=return/view_return&id=' . (int)$row['id']) ?>"><span class="fa fa-eye text-dark"></span> View</a>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item" href="<?php echo e(base_url . 'admin/?page=return/manage_return&id=' . (int)$row['id']) ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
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
			_conf("Are you sure to delete this Return Record permanently?","delete_return",[$(this).attr('data-id')]);
		});
		$('.table td,.table th').addClass('py-1 px-2 align-middle');
		$('.table').dataTable();
	});
	function delete_return($id){
		start_loader();
		$.ajax({
			url: _base_url_ + "classes/Master.php?f=delete_return",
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
