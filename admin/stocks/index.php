<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">List of Stocks</h3>
	</div>
	<div class="card-body">
		<div class="container-fluid">
			<table class="table table-bordered table-stripped">
                    <colgroup>
                        <col width="5%">
                        <col width="20%">
                        <col width="20%">
                        <col width="40%">
                        <col width="15%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Item Name</th>
                            <th>Supplier</th>
                            <th>Description</th>
                            <th>Available Stocks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $i = 1;
                        $rows = $conn->fetchAll(
                            "SELECT i.*, s.name AS supplier,
                             (COALESCE(SUM(CASE WHEN st.type = 1 THEN st.quantity ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN st.type = 2 THEN st.quantity ELSE 0 END), 0)) AS available
                             FROM item_list i
                             INNER JOIN supplier_list s ON i.supplier_id = s.id
                             LEFT JOIN stock_list st ON st.item_id = i.id
                             GROUP BY i.id, s.name
                             ORDER BY i.name ASC"
                        );
                        foreach($rows as $row):
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $i++; ?></td>
                                <td><?php echo e($row['name']) ?></td>
                                <td><?php echo e($row['supplier']) ?></td>
                                <td><?php echo e($row['description']) ?></td>
                                <td class="text-right"><?php echo number_format((float)$row['available']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
		</div>
	</div>
</div>
<script>
	$(document).ready(function(){
		$('.table td,.table th').addClass('py-1 px-2 align-middle');
		$('.table').dataTable();
	});
</script>
