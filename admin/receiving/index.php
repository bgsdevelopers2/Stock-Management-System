<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">List of Received Orders</h3>
	</div>
	<div class="card-body">
		<div class="container-fluid">
			<table class="table table-bordered table-stripped">
                    <colgroup>
                        <col width="5%">
                        <col width="25%">
                        <col width="25%">
                        <col width="25%">
                        <col width="20%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date Created</th>
                            <th>From</th>
                            <th>Items</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $i = 1;
                        $rows = $conn->fetchAll('SELECT * FROM receiving_list ORDER BY date_created DESC, id DESC');
                        foreach($rows as $row):
                            $itemsArr = array_filter(array_map('trim', explode(',', (string)($row['stock_ids'] ?? ''))), fn($v) => $v !== '');
                            if ((int)$row['from_order'] === 1) {
                                $src = $conn->fetchOne('SELECT po_code AS code FROM purchase_order_list WHERE id = ? LIMIT 1', [(int)$row['form_id']]);
                            } else {
                                $src = $conn->fetchOne('SELECT bo_code AS code FROM back_order_list WHERE id = ? LIMIT 1', [(int)$row['form_id']]);
                            }
                            $code = $src['code'] ?? 'N/A';
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $i++; ?></td>
                                <td><?php echo e(date('Y-m-d H:i', strtotime((string)$row['date_created']))) ?></td>
                                <td><?php echo e($code) ?></td>
                                <td class="text-right"><?php echo number_format(count($itemsArr)) ?></td>
                                <td align="center">
                                    <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                                            Action
                                        <span class="sr-only">Toggle Dropdown</span>
                                    </button>
                                    <div class="dropdown-menu" role="menu">
                                        <a class="dropdown-item" href="<?php echo e(base_url . 'admin/?page=receiving/view_receiving&id=' . (int)$row['id']) ?>"><span class="fa fa-eye text-dark"></span> View</a>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item" href="<?php echo e(base_url . 'admin/?page=receiving/manage_receiving&id=' . (int)$row['id']) ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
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
			_conf("Are you sure to delete this Received Order permanently?","delete_receiving",[$(this).attr('data-id')]);
		});
		$('.table td,.table th').addClass('py-1 px-2 align-middle');
		$('.table').dataTable();
	});
	function delete_receiving($id){
		start_loader();
		$.ajax({
			url: _base_url_ + "classes/Master.php?f=delete_receiving",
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
