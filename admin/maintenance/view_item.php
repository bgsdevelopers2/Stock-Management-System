<?php
require_once('./../../config.php');
require_admin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$row = $id > 0 ? $conn->fetchOne('SELECT i.*, s.name AS supplier FROM item_list i INNER JOIN supplier_list s ON i.supplier_id = s.id WHERE i.id = ? LIMIT 1', [$id]) : null;
?>
<style>
    #uni_modal .modal-footer{
        display:none;
    }
</style> 
<div class="container-fluid" id="print_out">
    <div id="transaction-printable-details" class="position-relative">
        <div class="row">
            <fieldset class="w-100">
                <div class="col-12">
                    <?php if ($row === null): ?>
                        <p class="text-danger">Item not found.</p>
                    <?php else: ?>
                    <dl>
                        <dt class="text-info">Item Name:</dt>
                        <dd class="pl-3"><?php echo e($row['name']) ?></dd>
                        <dt class="text-info">Description:</dt>
                        <dd class="pl-3"><?php echo e($row['description'] ?? '') ?></dd>
                        <dt class="text-info">Cost:</dt>
                        <dd class="pl-3"><?php echo number_format((float)$row['cost'], 2) ?></dd>
                        <dt class="text-info">Supplier:</dt>
                        <dd class="pl-3"><?php echo e($row['supplier'] ?? '') ?></dd>
                        <dt class="text-info">Status:</dt>
                        <dd class="pl-3">
                            <?php if((int)$row['status'] === 1): ?>
                                <span class="badge badge-success rounded-pill">Active</span>
                            <?php else: ?>
                                <span class="badge badge-danger rounded-pill">Inactive</span>
                            <?php endif; ?>
                        </dd>
                    </dl>
                    <?php endif; ?>
                </div>
            </fieldset>
        </div>
    </div>
</div>
<div class="form-group">
    <div class="col-12">
        <div class="d-flex justify-content-end align-items-center">
            <button class="btn btn-dark btn-flat" type="button" id="cancel" data-dismiss="modal">Close</button>
        </div>
    </div>
</div>
