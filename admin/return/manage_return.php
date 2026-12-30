<?php
$ret = [];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $ret = $conn->fetchOne('SELECT r.*, s.name AS supplier FROM return_list r INNER JOIN supplier_list s ON r.supplier_id = s.id WHERE r.id = ? LIMIT 1', [$id]) ?? [];
    if (empty($ret)) {
        $id = 0;
    }
}
$suppliers = $conn->fetchAll('SELECT id, name FROM supplier_list WHERE status = 1 ORDER BY name ASC');
$itemsRows = $conn->fetchAll('SELECT * FROM item_list WHERE status = 1 ORDER BY name ASC');
$item_arr = [];
$cost_arr = [];
foreach ($itemsRows as $row) {
    $item_arr[(string)$row['supplier_id']][(string)$row['id']] = $row;
    $cost_arr[(string)$row['id']] = (float)$row['cost'];
}

$stockRows = [];
if ($id > 0 && !empty($ret['stock_ids'])) {
    $sids = array_values(array_filter(array_map('intval', explode(',', (string)$ret['stock_ids'])), fn($v) => $v > 0));
    if (!empty($sids)) {
        $ph = implode(',', array_fill(0, count($sids), '?'));
        $stockRows = $conn->fetchAll("SELECT s.*, i.name, i.description FROM stock_list s INNER JOIN item_list i ON s.item_id = i.id WHERE s.id IN ({$ph})", $sids);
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
        <h4 class="card-title"><?php echo $id > 0 ? 'Return Details - ' . e($ret['return_code']) : 'Create New Return Record' ?></h4>
    </div>
    <div class="card-body">
        <form action="" id="return-form">
            <input type="hidden" name="id" value="<?php echo $id > 0 ? $id : '' ?>">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-6">
                        <label class="control-label text-info">Return Code</label>
                        <input type="text" class="form-control form-control-sm rounded-0" value="<?php echo e($ret['return_code'] ?? '') ?>" placeholder="Auto-generated" readonly>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="supplier_id" class="control-label text-info">Supplier</label>
                            <select name="supplier_id" id="supplier_id" class="custom-select select2">
                            <option <?php echo empty($ret['supplier_id']) ? 'selected' : '' ?> disabled value=""></option>
                            <?php foreach($suppliers as $row): ?>
                            <option value="<?php echo (int)$row['id'] ?>" <?php echo isset($ret['supplier_id']) && (int)$ret['supplier_id'] === (int)$row['id'] ? 'selected' : '' ?>><?php echo e($row['name']) ?></option>
                            <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <hr>
                <fieldset>
                    <legend class="text-info">Item Form</legend>
                    <div class="row justify-content-center align-items-end">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="item_id" class="control-label">Item</label>
                                <select id="item_id" class="custom-select">
                                    <option disabled selected value=""></option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="unit" class="control-label">Unit</label>
                                <input type="text" class="form-control rounded-0" id="unit" placeholder="e.g. pcs, Boxes">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="qty" class="control-label">Qty</label>
                                <input type="number" step="any" min="0.01" class="form-control rounded-0" id="qty">
                            </div>
                        </div>
                        <div class="col-md-2 text-center">
                            <div class="form-group">
                                <button type="button" class="btn btn-flat btn-sm btn-primary" id="add_to_list">Add to List</button>
                            </div>
                        </div>
                    </div>
                </fieldset>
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
                        <?php foreach($stockRows as $row): ?>
                        <tr data-id="<?php echo (int)$row['item_id'] ?>">
                            <td class="py-1 px-2 text-center">
                                <button class="btn btn-outline-danger btn-sm rem_row" type="button"><i class="fa fa-times"></i></button>
                            </td>
                            <td class="py-1 px-2 text-center qty">
                                <span class="visible"><?php echo number_format((float)$row['quantity']); ?></span>
                                <input type="hidden" name="item_id[]" value="<?php echo (int)$row['item_id']; ?>">
                                <input type="hidden" name="unit[]" value="<?php echo e($row['unit']); ?>">
                                <input type="hidden" name="qty[]" value="<?php echo e($row['quantity']); ?>">
                                <input type="hidden" name="price[]" value="<?php echo e($row['price']); ?>">
                                <input type="hidden" name="total[]" value="<?php echo e($row['total']); ?>">
                            </td>
                            <td class="py-1 px-2 text-center unit"><?php echo e($row['unit']); ?></td>
                            <td class="py-1 px-2 item">
                                <?php echo e($row['name']); ?> <br>
                                <?php echo e($row['description']); ?>
                            </td>
                            <td class="py-1 px-2 text-right cost"><?php echo number_format((float)$row['price'], 2); ?></td>
                            <td class="py-1 px-2 text-right total"><?php echo number_format((float)$row['total'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th class="text-right py-1 px-2" colspan="5">Total
                                <input type="hidden" name="amount" value="<?php echo e($ret['amount'] ?? 0) ?>">
                            </th>
                            <th class="text-right py-1 px-2 grand-total">0</th>
                        </tr>
                    </tfoot>
                </table>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="remarks" class="text-info control-label">Remarks</label>
                            <textarea name="remarks" id="remarks" rows="3" class="form-control rounded-0"><?php echo e($ret['remarks'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <div class="card-footer py-1 text-center">
        <button class="btn btn-flat btn-primary" type="submit" form="return-form">Save</button>
        <a class="btn btn-flat btn-dark" href="<?php echo e(base_url . 'admin/?page=return') ?>">Cancel</a>
    </div>
</div>
<table id="clone_list" class="d-none">
    <tr>
        <td class="py-1 px-2 text-center">
            <button class="btn btn-outline-danger btn-sm rem_row" type="button"><i class="fa fa-times"></i></button>
        </td>
        <td class="py-1 px-2 text-center qty">
            <span class="visible"></span>
            <input type="hidden" name="item_id[]">
            <input type="hidden" name="unit[]">
            <input type="hidden" name="qty[]">
            <input type="hidden" name="price[]">
            <input type="hidden" name="total[]">
        </td>
        <td class="py-1 px-2 text-center unit"></td>
        <td class="py-1 px-2 item"></td>
        <td class="py-1 px-2 text-right cost"></td>
        <td class="py-1 px-2 text-right total"></td>
    </tr>
</table>
<script>
    var items = <?php echo json_encode($item_arr, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    var costs = <?php echo json_encode($cost_arr, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    function populateSupplierItems(supplier_id){
        if ($('#item_id').hasClass('select2-hidden-accessible')) {
            $('#item_id').select2('destroy');
        }
        $('#item_id').html('<option disabled selected value=""></option>');
        if (supplier_id && items[supplier_id]) {
            Object.keys(items[supplier_id]).forEach(function(k){
                var row = items[supplier_id][k];
                var opt = $('<option>').attr('value', row.id).text(row.name);
                $('#item_id').append(opt);
            });
            $('#item_id').select2({placeholder:"Please select item here", width:'100%'});
        } else {
            $('#item_id').select2({placeholder:"No Items Listed yet", width:'100%'});
        }
    }

    $(function(){
        $('.select2').select2({placeholder:"Please select here", width:'100%'});
        $('#item_id').select2({placeholder:"Please select supplier first", width:'100%'});

        $('#supplier_id').change(function(){
            populateSupplierItems($(this).val());
        });

        $('#add_to_list').click(function(){
            var supplier = $('#supplier_id').val();
            var item = $('#item_id').val();
            var qty = parseFloat($('#qty').val()) > 0 ? parseFloat($('#qty').val()) : 0;
            var unit = $.trim($('#unit').val());
            if(!supplier || !item || qty <= 0 || unit === ''){
                alert_toast('Supplier, item, unit, and positive quantity are required.','warning');
                return false;
            }
            if($('table#list tbody').find('tr[data-id="'+item+'"]').length > 0){
                alert_toast('Item already exists on the list.','error');
                return false;
            }
            var price = parseFloat(costs[item] || 0);
            var total = qty * price;
            var itemObj = (items[supplier] && items[supplier][item]) ? items[supplier][item] : {name:'N/A', description:''};
            var tr = $('#clone_list tr').clone();
            tr.find('[name="item_id[]"]').val(item);
            tr.find('[name="unit[]"]').val(unit);
            tr.find('[name="qty[]"]').val(qty);
            tr.find('[name="price[]"]').val(price);
            tr.find('[name="total[]"]').val(total);
            tr.attr('data-id', item);
            tr.find('.qty .visible').text(qty);
            tr.find('.unit').text(unit);
            tr.find('.item').text(itemObj.name).append('<br/>').append($('<small>').text(itemObj.description || ''));
            tr.find('.cost').text(price.toLocaleString('en-US',{minimumFractionDigits:2, maximumFractionDigits:2}));
            tr.find('.total').text(total.toLocaleString('en-US',{minimumFractionDigits:2, maximumFractionDigits:2}));
            $('table#list tbody').append(tr);
            calc();
            $('#item_id').val('').trigger('change');
            $('#qty').val('');
            $('#unit').val('');
            tr.find('.rem_row').click(function(){ rem($(this)); });
            $('#supplier_id').attr('readonly','readonly');
        });

        $('#return-form').submit(function(e){
            e.preventDefault();
            var _this = $(this);
            $('.err-msg').remove();
            start_loader();
            $.ajax({
                url: _base_url_ + "classes/Master.php?f=save_return",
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
                        location.replace(_base_url_ + "admin/?page=return/view_return&id=" + resp.id);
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

        if(<?php echo $id > 0 ? 'true' : 'false' ?>){
            calc();
            populateSupplierItems($('#supplier_id').val());
            $('#supplier_id').attr('readonly','readonly');
            $('table#list tbody tr .rem_row').click(function(){ rem($(this)); });
        }
    });

    function rem(_this){
        _this.closest('tr').remove();
        calc();
        if($('table#list tbody tr').length <= 0){
            $('#supplier_id').removeAttr('readonly');
        }
    }

    function calc(){
        var grand_total = 0;
        $('table#list tbody input[name="total[]"]').each(function(){
            grand_total += parseFloat($(this).val()) || 0;
        });
        $('table#list tfoot .grand-total').text(grand_total.toLocaleString('en-US',{style:'decimal',minimumFractionDigits:2,maximumFractionDigits:2}));
        $('[name="amount"]').val(grand_total);
    }
</script>
