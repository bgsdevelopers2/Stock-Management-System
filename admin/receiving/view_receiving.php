<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$rec = $id > 0 ? $conn->fetchOne('SELECT * FROM receiving_list WHERE id = ? LIMIT 1', [$id]) : null;
if ($rec === null) {
    echo '<div class="alert alert-warning">Receiving record not found. <a href="' . e(base_url . 'admin/?page=receiving') . '">Back to list</a></div>';
    return;
}

$po_code = '';
$bo_code = '';
$supplier = '';
$status = 0;

if ((int)$rec['from_order'] === 1) {
    $poRow = $conn->fetchOne('SELECT p.*, s.name AS supplier FROM purchase_order_list p INNER JOIN supplier_list s ON p.supplier_id = s.id WHERE p.id = ? LIMIT 1', [(int)$rec['form_id']]);
    if ($poRow !== null) {
        $po_code = (string)$poRow['po_code'];
        $supplier = (string)$poRow['supplier'];
        $status = (int)$poRow['status'];
    }
} else {
    $boRow = $conn->fetchOne('SELECT b.*, s.name AS supplier, p.po_code FROM back_order_list b INNER JOIN supplier_list s ON b.supplier_id = s.id INNER JOIN purchase_order_list p ON b.po_id = p.id WHERE b.id = ? LIMIT 1', [(int)$rec['form_id']]);
    if ($boRow !== null) {
        $bo_code = (string)$boRow['bo_code'];
        $po_code = (string)$boRow['po_code'];
        $supplier = (string)$boRow['supplier'];
        $status = (int)$boRow['status'];
    }
}

$stockRows = [];
$sids = array_values(array_filter(array_map('intval', explode(',', (string)($rec['stock_ids'] ?? ''))), fn($v) => $v > 0));
if (!empty($sids)) {
    $ph = implode(',', array_fill(0, count($sids), '?'));
    $stockRows = $conn->fetchAll("SELECT s.*, i.name, i.description FROM stock_list s INNER JOIN item_list i ON s.item_id = i.id WHERE s.id IN ({$ph})", $sids);
}
?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h4 class="card-title">Received Order Details - <?php echo e($po_code ?: ('REC-' . $id)) ?></h4>
    </div>
    <div class="card-body" id="print_out">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <label class="control-label text-info">FROM P.O. Code</label>
                    <div><?php echo e($po_code ?: 'N/A') ?></div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="control-label text-info">Supplier</label>
                        <div><?php echo e($supplier ?: 'N/A') ?></div>
                    </div>
                </div>
                <?php if($bo_code !== ''): ?>
                <div class="col-md-6">
                    <label class="control-label text-info">FROM B.O. Code</label>
                    <div><?php echo e($bo_code) ?></div>
                </div>    
                <?php endif; ?>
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
                    foreach($stockRows as $row):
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
                        <th class="text-right py-1 px-2" colspan="4">Discount <?php echo e($rec['discount_perc'] ?? 0) ?>%</th>
                        <th class="text-right py-1 px-2 discount"><?php echo number_format((float)($rec['discount'] ?? 0), 2) ?></th>
                    </tr>
                    <tr>
                        <th class="text-right py-1 px-2" colspan="4">Tax <?php echo e($rec['tax_perc'] ?? 0) ?>%</th>
                        <th class="text-right py-1 px-2 tax"><?php echo number_format((float)($rec['tax'] ?? 0), 2) ?></th>
                    </tr>
                    <tr>
                        <th class="text-right py-1 px-2" colspan="4">Total</th>
                        <th class="text-right py-1 px-2 grand-total"><?php echo number_format((float)($rec['amount'] ?? 0), 2) ?></th>
                    </tr>
                </tfoot>
            </table>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-info control-label">Remarks</label>
                        <p><?php echo e($rec['remarks'] ?: 'N/A') ?></p>
                    </div>
                </div>
                <?php if($status > 0): ?>
                <div class="col-md-6">
                    <span class="text-info"><?php echo ($status === 2) ? 'RECEIVED' : 'PARTIALLY RECEIVED' ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="card-footer py-1 text-center">
        <button class="btn btn-flat btn-success" type="button" id="print">Print</button>
        <a class="btn btn-flat btn-primary" href="<?php echo e(base_url . 'admin/?page=receiving/manage_receiving&id=' . $id) ?>">Edit</a>
        <a class="btn btn-flat btn-dark" href="<?php echo e(base_url . 'admin/?page=receiving') ?>">Back To List</a>
    </div>
</div>
<script>
    $(function(){
        $('#print').click(function(){
            start_loader();
            var _el = $('<div>');
            var _head = $('head').clone();
            _head.find('title').text("Received Order Details - Print View");
            var p = $('#print_out').clone();
            p.find('tr.text-light').removeClass("text-light bg-navy");
            _el.append(_head);
            _el.append('<div class="d-flex justify-content-center">'+
                      '<div class="col-1 text-right">'+
                      '<img src=' + <?php echo json_encode(validate_image($_settings->info('logo'))) ?> + ' width="65px" height="65px" />'+
                      '</div>'+
                      '<div class="col-10">'+
                      '<h4 class="text-center"></h4>'+
                      '<h4 class="text-center">Received Order</h4>'+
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
