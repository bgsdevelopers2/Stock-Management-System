<?php
$rec = [];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$po_id = isset($_GET['po_id']) ? (int)$_GET['po_id'] : 0;
$bo_id = isset($_GET['bo_id']) ? (int)$_GET['bo_id'] : 0;
$po_code = '';
$bo_code = '';
$supplier_id = 0;
$stock_ids = '';
$discount_perc = 0;
$discount = 0;
$tax_perc = 0;
$tax = 0;
$amount = 0;
$remarks = '';

if ($id > 0) {
    $rec = $conn->fetchOne('SELECT * FROM receiving_list WHERE id = ? LIMIT 1', [$id]) ?? [];
    if (!empty($rec)) {
        $stock_ids = (string)($rec['stock_ids'] ?? '');
        $discount_perc = $rec['discount_perc'] ?? 0;
        $discount = $rec['discount'] ?? 0;
        $tax_perc = $rec['tax_perc'] ?? 0;
        $tax = $rec['tax'] ?? 0;
        $amount = $rec['amount'] ?? 0;
        $remarks = $rec['remarks'] ?? '';

        if ((int)$rec['from_order'] === 1) {
            $poRow = $conn->fetchOne('SELECT p.*, s.name AS supplier FROM purchase_order_list p INNER JOIN supplier_list s ON p.supplier_id = s.id WHERE p.id = ? LIMIT 1', [(int)$rec['form_id']]);
            if ($poRow !== null) {
                $po_id = (int)$poRow['id'];
                $po_code = (string)$poRow['po_code'];
                $supplier_id = (int)$poRow['supplier_id'];
            }
        } else {
            $boRow = $conn->fetchOne('SELECT b.*, s.name AS supplier, p.po_code FROM back_order_list b INNER JOIN supplier_list s ON b.supplier_id = s.id INNER JOIN purchase_order_list p ON b.po_id = p.id WHERE b.id = ? LIMIT 1', [(int)$rec['form_id']]);
            if ($boRow !== null) {
                $bo_id = (int)$boRow['id'];
                $bo_code = (string)$boRow['bo_code'];
                $po_id = (int)$boRow['po_id'];
                $po_code = (string)$boRow['po_code'];
                $supplier_id = (int)$boRow['supplier_id'];
            }
        }
    } else {
        $id = 0;
    }
} elseif ($po_id > 0) {
    $poRow = $conn->fetchOne('SELECT p.*, s.name AS supplier FROM purchase_order_list p INNER JOIN supplier_list s ON p.supplier_id = s.id WHERE p.id = ? LIMIT 1', [$po_id]);
    if ($poRow !== null) {
        $po_code = (string)$poRow['po_code'];
        $supplier_id = (int)$poRow['supplier_id'];
        $discount_perc = $poRow['discount_perc'] ?? 0;
        $discount = $poRow['discount'] ?? 0;
        $tax_perc = $poRow['tax_perc'] ?? 0;
        $tax = $poRow['tax'] ?? 0;
        $amount = $poRow['amount'] ?? 0;
        $remarks = $poRow['remarks'] ?? '';
    } else {
        $po_id = 0;
    }
} elseif ($bo_id > 0) {
    $boRow = $conn->fetchOne('SELECT b.*, s.name AS supplier, p.po_code FROM back_order_list b INNER JOIN supplier_list s ON b.supplier_id = s.id INNER JOIN purchase_order_list p ON b.po_id = p.id WHERE b.id = ? LIMIT 1', [$bo_id]);
    if ($boRow !== null) {
        $bo_code = (string)$boRow['bo_code'];
        $po_id = (int)$boRow['po_id'];
        $po_code = (string)$boRow['po_code'];
        $supplier_id = (int)$boRow['supplier_id'];
        $discount_perc = $boRow['discount_perc'] ?? 0;
        $discount = $boRow['discount'] ?? 0;
        $tax_perc = $boRow['tax_perc'] ?? 0;
        $tax = $boRow['tax'] ?? 0;
        $amount = $boRow['amount'] ?? 0;
        $remarks = $boRow['remarks'] ?? '';
    } else {
        $bo_id = 0;
    }
}

if ($po_id === 0 && $bo_id === 0) {
    echo '<div class="alert alert-warning">Order record not found. <a href="' . e(base_url . 'admin/?page=purchase_order') . '">Go to Purchase Orders</a></div>';
    return;
}

$suppliers = $conn->fetchAll('SELECT id, name FROM supplier_list WHERE status = 1 ORDER BY name ASC');
if ($bo_id > 0) {
    $orderItems = $conn->fetchAll('SELECT b.*, i.name, i.description FROM bo_items b INNER JOIN item_list i ON b.item_id = i.id WHERE b.bo_id = ? ORDER BY b.id ASC', [$bo_id]);
} else {
    $orderItems = $conn->fetchAll('SELECT p.*, i.name, i.description FROM po_items p INNER JOIN item_list i ON p.item_id = i.id WHERE p.po_id = ? ORDER BY p.id ASC', [$po_id]);
}

$stockQtyByItem = [];
if ($stock_ids !== '') {
    $sids = array_values(array_filter(array_map('intval', explode(',', $stock_ids)), fn($v) => $v > 0));
    if (!empty($sids)) {
        $ph = implode(',', array_fill(0, count($sids), '?'));
        $sRows = $conn->fetchAll("SELECT item_id, quantity FROM stock_list WHERE id IN ({$ph})", $sids);
        foreach ($sRows as $sr) {
            $stockQtyByItem[(int)$sr['item_id']] = (float)$sr['quantity'];
        }
    }
}
?>
<style>
    select[readonly].select2-hidden-accessible + .select2-container {
        pointer-events: none;
        touch-action: none;
        background: #eee;
        box-shadow: none;
    }
    select[readonly].select2-hidden-accessible + .select2-container .select2-selection {
        background: #eee;
        box-shadow: none;
    }
</style>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h4 class="card-title"><?php echo $id === 0 ? 'Receive Order from ' . e($bo_id > 0 ? $bo_code : $po_code) : 'Update Received Order' ?></h4>
    </div>
    <div class="card-body">
        <form action="" id="receive-form">
            <input type="hidden" name="id" value="<?php echo $id > 0 ? $id : '' ?>">
            <input type="hidden" name="from_order" value="<?php echo $bo_id > 0 ? 2 : 1 ?>">
            <input type="hidden" name="form_id" value="<?php echo $bo_id > 0 ? $bo_id : $po_id ?>">
            <input type="hidden" name="po_id" value="<?php echo $po_id ?>">
            <div class="container-fluid">
                <div class="row">
                    <?php if($bo_id === 0): ?>
                    <div class="col-md-6">
                        <label class="control-label text-info">P.O. Code</label>
                        <input type="text" class="form-control form-control-sm rounded-0" value="<?php echo e($po_code) ?>" readonly>
                    </div>
                    <?php else: ?>
                    <div class="col-md-6">
                        <label class="control-label text-info">B.O. Code</label>
                        <input type="text" class="form-control form-control-sm rounded-0" value="<?php echo e($bo_code) ?>" readonly>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="supplier_id" class="control-label text-info">Supplier</label>
                            <select id="supplier_id" name="supplier_id" class="custom-select select2">
                            <option <?php echo $supplier_id === 0 ? 'selected' : '' ?> disabled value=""></option>
                            <?php foreach($suppliers as $row): ?>
                            <option value="<?php echo (int)$row['id'] ?>" <?php echo $supplier_id === (int)$row['id'] ? 'selected' : '' ?>><?php echo e($row['name']) ?></option>
                            <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <hr>
                <table class="table table-striped table-bordered" id="list">
                    <colgroup>
                        <col width="5%">
                        <col width="10%">
                        <col width="10%">
                        <col width="25%">
                        <col width="25%">
                        <col width="25%">
                    </colgroup>
                    <thead>
                        <tr class="text-light bg-navy">
                            <th class="text-center py-1 px-2"></th>
                            <th class="text-center py-1 px-2">Qty</th>
                            <th class="text-center py-1 px-2">Unit</th>
                            <th class="text-center py-1 px-2">Item</th>
                            <th class="text-center py-1 px-2">Cost</th>
                            <th class="text-center py-1 px-2">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($orderItems as $row):
                            $curQty = $stockQtyByItem[(int)$row['item_id']] ?? (float)$row['quantity'];
                        ?>
                        <tr>
                            <td class="py-1 px-2 text-center">
                                <button class="btn btn-outline-danger btn-sm rem_row" type="button"><i class="fa fa-times"></i></button>
                            </td>
                            <td class="py-1 px-2 text-center qty">
                                <input type="number" step="any" name="qty[]" style="width:70px !important" value="<?php echo e($curQty) ?>" max="<?php echo e($row['quantity']) ?>" min="0">
                                <input type="hidden" name="item_id[]" value="<?php echo (int)$row['item_id'] ?>">
                                <input type="hidden" name="unit[]" value="<?php echo e($row['unit']) ?>">
                                <input type="hidden" name="oqty[]" value="<?php echo e($row['quantity']) ?>">
                                <input type="hidden" name="price[]" value="<?php echo e($row['price']) ?>">
                                <input type="hidden" name="total[]" value="<?php echo e($curQty * (float)$row['price']) ?>">
                            </td>
                            <td class="py-1 px-2 text-center unit"><?php echo e($row['unit']) ?></td>
                            <td class="py-1 px-2 item">
                                <?php echo e($row['name']) ?> <br>
                                <?php echo e($row['description']) ?>
                            </td>
                            <td class="py-1 px-2 text-right cost"><?php echo number_format((float)$row['price'], 2) ?></td>
                            <td class="py-1 px-2 text-right total"><?php echo number_format($curQty * (float)$row['price'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th class="text-right py-1 px-2" colspan="5">Sub Total</th>
                            <th class="text-right py-1 px-2 sub-total">0</th>
                        </tr>
                        <tr>
                            <th class="text-right py-1 px-2" colspan="5">Discount <input style="width:55px !important" name="discount_perc" type="number" step="any" min="0" max="100" value="<?php echo e($discount_perc) ?>">%
                                <input type="hidden" name="discount" value="<?php echo e($discount) ?>">
                            </th>
                            <th class="text-right py-1 px-2 discount"><?php echo number_format((float)$discount, 2) ?></th>
                        </tr>
                        <tr>
                            <th class="text-right py-1 px-2" colspan="5">Tax <input style="width:55px !important" name="tax_perc" type="number" step="any" min="0" max="100" value="<?php echo e($tax_perc) ?>">%
                                <input type="hidden" name="tax" value="<?php echo e($tax) ?>">
                            </th>
                            <th class="text-right py-1 px-2 tax"><?php echo number_format((float)$tax, 2) ?></th>
                        </tr>
                        <tr>
                            <th class="text-right py-1 px-2" colspan="5">Total
                                <input type="hidden" name="amount" value="<?php echo e($amount) ?>">
                            </th>
                            <th class="text-right py-1 px-2 grand-total">0</th>
                        </tr>
                    </tfoot>
                </table>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="remarks" class="text-info control-label">Remarks</label>
                            <textarea name="remarks" id="remarks" rows="3" class="form-control rounded-0"><?php echo e($remarks) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <div class="card-footer py-1 text-center">
        <button class="btn btn-flat btn-primary" type="submit" form="receive-form">Save</button>
        <a class="btn btn-flat btn-dark" href="<?php echo e(base_url . 'admin/?page=receiving') ?>">Cancel</a>
    </div>
</div>
<script>
    $(function(){
        $('.select2').select2({placeholder:"Please select here", width:'100%'});
        $('#receive-form').submit(function(e){
            e.preventDefault();
            var _this = $(this);
            $('.err-msg').remove();
            start_loader();
            $.ajax({
                url: _base_url_ + "classes/Master.php?f=save_receiving",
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
                    if(resp && resp.status === 'success'){
                        location.replace(_base_url_ + "admin/?page=receiving/view_receiving&id=" + resp.id);
                    }else if(resp && resp.status === 'failed' && !!resp.msg){
                        var el = $('<div>').addClass("alert alert-danger err-msg").text(resp.msg);
                        _this.prepend(el);
                        el.show('slow');
                        end_loader();
                    }else{
                        alert_toast("An error occurred",'error');
                        end_loader();
                    }
                    $('html,body').animate({scrollTop:0},'fast');
                }
            });
        });

        calc();
        $('#supplier_id').attr('readonly','readonly');
        $('table#list tbody tr .rem_row').click(function(){ rem($(this)); });
        $('[name="qty[]"],[name="discount_perc"],[name="tax_perc"]').on('input', function(){ calc(); });
    });

    function rem(_this){
        _this.closest('tr').remove();
        calc();
    }

    function calc(){
        var sub_total = 0;
        $('table#list tbody tr').each(function(){
            var qty = parseFloat($(this).find('[name="qty[]"]').val()) || 0;
            var price = parseFloat($(this).find('[name="price[]"]').val()) || 0;
            var total = price * qty;
            $(this).find('[name="total[]"]').val(total);
            $(this).find('.total').text(total.toLocaleString('en-US',{style:'decimal',minimumFractionDigits:2,maximumFractionDigits:2}));
            sub_total += total;
        });
        $('table#list tfoot .sub-total').text(sub_total.toLocaleString('en-US',{style:'decimal',minimumFractionDigits:2,maximumFractionDigits:2}));
        var discPerc = parseFloat($('[name="discount_perc"]').val()) || 0;
        var taxPerc = parseFloat($('[name="tax_perc"]').val()) || 0;
        var discount = sub_total * (discPerc / 100);
        var afterDiscount = sub_total - discount;
        var tax = afterDiscount * (taxPerc / 100);
        var grand_total = afterDiscount + tax;
        $('.discount').text(discount.toLocaleString('en-US',{style:'decimal',minimumFractionDigits:2,maximumFractionDigits:2}));
        $('[name="discount"]').val(discount);
        $('.tax').text(tax.toLocaleString('en-US',{style:'decimal',minimumFractionDigits:2,maximumFractionDigits:2}));
        $('[name="tax"]').val(tax);
        $('table#list tfoot .grand-total').text(grand_total.toLocaleString('en-US',{style:'decimal',minimumFractionDigits:2,maximumFractionDigits:2}));
        $('[name="amount"]').val(grand_total);
    }
</script>
