<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">List of Back Orders</h3>
	</div>
	<div class="card-body">
		<div class="container-fluid">
			<table class="table table-bordered table-stripped">
                    <colgroup>
                        <col width="5%">
                        <col width="15%">
                        <col width="20%">
                        <col width="20%">
                        <col width="10%">
                        <col width="15%">
                        <col width="15%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date Created</th>
                            <th>BO Code</th>
                            <th>Supplier</th>
                            <th>Items</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $i = 1;
                        $rows = $conn->fetchAll('SELECT p.*, s.name AS supplier, (SELECT COUNT(item_id) FROM bo_items WHERE bo_id = p.id) AS items FROM back_order_list p INNER JOIN supplier_list s ON p.supplier_id = s.id ORDER BY p.date_created DESC, p.id DESC');
                        foreach($rows as $row):
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $i++; ?></td>
                                <td><?php echo e(date('Y-m-d H:i', strtotime((string)$row['date_created']))) ?></td>
                                <td><?php echo e($row['bo_code']) ?></td>
                                <td><?php echo e($row['supplier']) ?></td>
                                <td class="text-right"><?php echo number_format((int)$row['items']) ?></td>
                                <td class="text-center">
                                    <?php if((int)$row['status'] === 0): ?>
                                        <span class="badge badge-primary rounded-pill">Pending</span>
                                    <?php elseif((int)$row['status'] === 1): ?>
                                        <span class="badge badge-warning rounded-pill">Partially received</span>
                                    <?php elseif((int)$row['status'] === 2): ?>
                                        <span class="badge badge-success rounded-pill">Received</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger rounded-pill">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td align="center">
                                    <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                                            Action
                                        <span class="sr-only">Toggle Dropdown</span>
                                    </button>
                                    <div class="dropdown-menu" role="menu">
                                    <?php if((int)$row['status'] === 0): ?>
                                        <a class="dropdown-item" href="<?php echo e(base_url . 'admin/?page=receiving/manage_receiving&bo_id=' . (int)$row['id']) ?>"><span class="fa fa-boxes text-dark"></span> Receive</a>
                                        <div class="dropdown-divider"></div>
                                    <?php endif; ?>
                                        <a class="dropdown-item" href="<?php echo e(base_url . 'admin/?page=back_order/view_bo&id=' . (int)$row['id']) ?>"><span class="fa fa-eye text-dark"></span> View</a>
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
			_conf("Are you sure to delete this Back Order permanently?","delete_bo",[$(this).attr('data-id')]);
		});
		$('.table td,.table th').addClass('py-1 px-2 align-middle');
		$('.table').dataTable();
	});
	function delete_bo($id){
		start_loader();
		$.ajax({
			url: _base_url_ + "classes/Master.php?f=delete_bo",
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
