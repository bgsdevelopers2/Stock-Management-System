<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$bo = $id > 0 ? $conn->fetchOne('SELECT b.*, s.name AS supplier, p.po_code FROM back_order_list b INNER JOIN supplier_list s ON b.supplier_id = s.id INNER JOIN purchase_order_list p ON b.po_id = p.id WHERE b.id = ? LIMIT 1', [$id]) : null;
if ($bo === null) {
    echo '<div class="alert alert-warning">Back Order not found. <a href="' . e(base_url . 'admin/?page=back_order') . '">Back to list</a></div>';
    return;
}
$boItems = $conn->fetchAll('SELECT b.*, i.name, i.description FROM bo_items b INNER JOIN item_list i ON b.item_id = i.id WHERE b.bo_id = ? ORDER BY b.id ASC', [$id]);
?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h4 class="card-title">Back Order Details - <?php echo e($bo['bo_code']) ?></h4>
    </div>
    <div class="card-body" id="print_out">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <label class="control-label text-info">From P.O. Code</label>
                    <div><?php echo e($bo['po_code']) ?></div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="control-label text-info">Supplier</label>
                        <div><?php echo e($bo['supplier']) ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="control-label text-info">B.O. Code</label>
                    <div><?php echo e($bo['bo_code']) ?></div>
                </div>
            </div>
            <h4 class="text-info">Orders</h4>
            <table class="table table-striped table-bordered" id="list">
                <colgroup>
                    <col width="10%">
                    <col width="10%">
                    <col width="30%">
                    <col width="25%">
                    <col width="25%">
                </colgroup>
                <thead>
                    <tr class="text-light bg-navy">
                        <th class="text-center py-1 px-2">Qty</th>
                        <th class="text-center py-1 px-2">Unit</th>
                        <th class="text-center py-1 px-2">Item</th>
                        <th class="text-center py-1 px-2">Cost</th>
                        <th class="text-center py-1 px-2">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total = 0;
                    foreach($boItems as $row):
                        $total += (float)$row['total'];
                    ?>
                    <tr>
                        <td class="py-1 px-2 text-center"><?php echo number_format((float)$row['quantity'], 2) ?></td>
                        <td class="py-1 px-2 text-center"><?php echo e($row['unit']) ?></td>
                        <td class="py-1 px-2">
                            <?php echo e($row['name']) ?> <br>
                            <?php echo e($row['description']) ?>
                        </td>
                        <td class="py-1 px-2 text-right"><?php echo number_format((float)$row['price'], 2) ?></td>
                        <td class="py-1 px-2 text-right"><?php echo number_format((float)$row['total'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th class="text-right py-1 px-2" colspan="4">Sub Total</th>
                        <th class="text-right py-1 px-2 sub-total"><?php echo number_format($total, 2) ?></th>
                    </tr>
                    <tr>
                        <th class="text-right py-1 px-2" colspan="4">Discount <?php echo e($bo['discount_perc'] ?? 0) ?>%</th>
                        <th class="text-right py-1 px-2 discount"><?php echo number_format((float)($bo['discount'] ?? 0), 2) ?></th>
                    </tr>
                    <tr>
                        <th class="text-right py-1 px-2" colspan="4">Tax <?php echo e($bo['tax_perc'] ?? 0) ?>%</th>
                        <th class="text-right py-1 px-2 tax"><?php echo number_format((float)($bo['tax'] ?? 0), 2) ?></th>
                    </tr>
                    <tr>
                        <th class="text-right py-1 px-2" colspan="4">Total</th>
                        <th class="text-right py-1 px-2 grand-total"><?php echo number_format((float)($bo['amount'] ?? 0), 2) ?></th>
                    </tr>
                </tfoot>
            </table>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-info control-label">Remarks</label>
                        <p><?php echo e($bo['remarks'] ?: 'N/A') ?></p>
                    </div>
                </div>
                <?php if((int)$bo['status'] > 0): ?>
                <div class="col-md-6">
                    <span class="text-info"><?php echo ((int)$bo['status'] === 2) ? 'RECEIVED' : 'PARTIALLY RECEIVED' ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="card-footer py-1 text-center">
        <button class="btn btn-flat btn-success" type="button" id="print">Print</button>
        <a class="btn btn-flat btn-dark" href="<?php echo e(base_url . 'admin/?page=back_order') ?>">Back To List</a>
    </div>
</div>
<script>
    $(function(){
        $('#print').click(function(){
            start_loader();
            var _el = $('<div>');
            var _head = $('head').clone();
            _head.find('title').text("Back Order Details - Print View");
            var p = $('#print_out').clone();
            p.find('tr.text-light').removeClass("text-light bg-navy");
            _el.append(_head);
            _el.append('<div class="d-flex justify-content-center">'+
                      '<div class="col-1 text-right">'+
                      '<img src=' + <?php echo json_encode(validate_image($_settings->info('logo'))) ?> + ' width="65px" height="65px" />'+
                      '</div>'+
                      '<div class="col-10">'+
                      '<h4 class="text-center"></h4>'+
                      '<h4 class="text-center">Back Order</h4>'+
                      '</div>'+
                      '<div class="col-1 text-right"></div>'+
                      '</div><hr/>');
            _el.find('h4.text-center').first().text(<?php echo json_encode((string)$_settings->info('name')) ?>);
            _el.append(p.html());
            var nw = window.open("","","width=1200,height=900,left=250,location=no,titlebar=yes");
            nw.document.write(_el.html());
            nw.document.close();
            setTimeout(function(){
                nw.print();
                setTimeout(function(){
                    nw.close();
                    end_loader();
                }, 200);
            }, 500);
        });
    });
</script>
