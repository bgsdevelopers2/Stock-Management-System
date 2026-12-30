<?php
$poCount = (int)($conn->fetchOne('SELECT COUNT(*) AS cnt FROM purchase_order_list')['cnt'] ?? 0);
$recCount = (int)($conn->fetchOne('SELECT COUNT(*) AS cnt FROM receiving_list')['cnt'] ?? 0);
$boCount = (int)($conn->fetchOne('SELECT COUNT(*) AS cnt FROM back_order_list')['cnt'] ?? 0);
$retCount = (int)($conn->fetchOne('SELECT COUNT(*) AS cnt FROM return_list')['cnt'] ?? 0);
$salesCount = (int)($conn->fetchOne('SELECT COUNT(*) AS cnt FROM sales_list')['cnt'] ?? 0);
$suppCount = (int)($conn->fetchOne('SELECT COUNT(*) AS cnt FROM supplier_list WHERE status = 1')['cnt'] ?? 0);
$itemCount = (int)($conn->fetchOne('SELECT COUNT(*) AS cnt FROM item_list WHERE status = 1')['cnt'] ?? 0);
$userCount = (int)($conn->fetchOne('SELECT COUNT(*) AS cnt FROM users WHERE id != 1')['cnt'] ?? 0);
?>
<h1 class="">Welcome to <?php echo e($_settings->info('name')) ?></h1>
<hr>
<div class="row">
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-info elevation-1"><i class="fas fa-th-list"></i></span>
            <div class="info-box-content">
            <span class="info-box-text">PO Records</span>
            <span class="info-box-number text-right"><?php echo number_format($poCount) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-boxes"></i></span>
            <div class="info-box-content">
            <span class="info-box-text">Receiving Records</span>
            <span class="info-box-number text-right"><?php echo number_format($recCount) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-exchange-alt"></i></span>
            <div class="info-box-content">
            <span class="info-box-text">BO Records</span>
            <span class="info-box-number text-right"><?php echo number_format($boCount) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-undo"></i></span>
            <div class="info-box-content">
            <span class="info-box-text">Return Records</span>
            <span class="info-box-number text-right"><?php echo number_format($retCount) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-success elevation-1"><i class="fas fa-file-invoice-dollar"></i></span>
            <div class="info-box-content">
            <span class="info-box-text">Sales Records</span>
            <span class="info-box-number text-right"><?php echo number_format($salesCount) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-navy elevation-1"><i class="fas fa-truck-loading"></i></span>
            <div class="info-box-content">
            <span class="info-box-text">Suppliers</span>
            <span class="info-box-number text-right"><?php echo number_format($suppCount) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-lightblue elevation-1"><i class="fas fa-th-list"></i></span>
            <div class="info-box-content">
            <span class="info-box-text">Items</span>
            <span class="info-box-number text-right"><?php echo number_format($itemCount) ?></span>
            </div>
        </div>
    </div>
    <?php if((int)$_settings->userdata('type') === 1): ?>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box bg-light shadow">
            <span class="info-box-icon bg-teal elevation-1"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
            <span class="info-box-text">Users</span>
            <span class="info-box-number text-right"><?php echo number_format($userCount) ?></span>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
