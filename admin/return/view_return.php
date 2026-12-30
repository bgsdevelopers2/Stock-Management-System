<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ret = $id > 0 ? $conn->fetchOne('SELECT r.*, s.name AS supplier FROM return_list r INNER JOIN supplier_list s ON r.supplier_id = s.id WHERE r.id = ? LIMIT 1', [$id]) : null;
if ($ret === null) {
    echo '<div class="alert alert-warning">Return record not found. <a href="' . e(base_url . 'admin/?page=return') . '">Back to list</a></div>';
    return;
}
$stockRows = [];
$sids = array_values(array_filter(array_map('intval', explode(',', (string)($ret['stock_ids'] ?? ''))), fn($v) => $v > 0));
if (!empty($sids)) {
    $ph = implode(',', array_fill(0, count($sids), '?'));
    $stockRows = $conn->fetchAll("SELECT s.*, i.name, i.description FROM stock_list s INNER JOIN item_list i ON s.item_id = i.id WHERE s.id IN ({$ph})", $sids);
}
?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h4 class="card-title">Return Record - <?php echo e($ret['return_code']) ?></h4>
    </div>
    <div class="card-body" id="print_out">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <label class="control-label text-info">Return Code</label>
                    <div><?php echo e($ret['return_code']) ?></div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="control-label text-info">Supplier</label>
                        <div><?php echo e($ret['supplier']) ?></div>
                    </div>
                </div>
            </div>
            <h4 class="text-info">Items</h4>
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
                    <?php foreach($stockRows as $row): ?>
                    <tr>
                        <td class="py-1 px-2 text-center"><?php echo number_format((float)$row['quantity']) ?></td>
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
                        <th class="text-right py-1 px-2" colspan="4">Total</th>
                        <th class="text-right py-1 px-2 grand-total"><?php echo number_format((float)($ret['amount'] ?? 0), 2) ?></th>
                    </tr>
                </tfoot>
            </table>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="text-info control-label">Remarks</label>
                        <p><?php echo e($ret['remarks'] ?: 'N/A') ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card-footer py-1 text-center">
        <button class="btn btn-flat btn-success" type="button" id="print">Print</button>
        <a class="btn btn-flat btn-primary" href="<?php echo e(base_url . 'admin/?page=return/manage_return&id=' . $id) ?>">Edit</a>
        <a class="btn btn-flat btn-dark" href="<?php echo e(base_url . 'admin/?page=return') ?>">Back To List</a>
    </div>
</div>
<script>
    $(function(){
        $('#print').click(function(){
            start_loader();
            var _el = $('<div>');
            var _head = $('head').clone();
            _head.find('title').text("Return Record - Print View");
            var p = $('#print_out').clone();
            p.find('tr.text-light').removeClass("text-light bg-navy");
            _el.append(_head);
            _el.append('<div class="d-flex justify-content-center">'+
                      '<div class="col-1 text-right">'+
                      '<img src=' + <?php echo json_encode(validate_image($_settings->info('logo'))) ?> + ' width="65px" height="65px" />'+
                      '</div>'+
                      '<div class="col-10">'+
                      '<h4 class="text-center"></h4>'+
                      '<h4 class="text-center">Return Record</h4>'+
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
