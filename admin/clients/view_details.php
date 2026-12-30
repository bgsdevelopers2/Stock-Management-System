<?php
require_once('./../../config.php');
require_admin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userRow = $id > 0 ? $conn->fetchOne("SELECT *, (lastname || ', ' || firstname || ' ' || COALESCE(middlename, '')) AS name FROM users WHERE id = ? LIMIT 1", [$id]) : null;
$meta = [];
if ($userRow !== null) {
    $metaRows = $conn->fetchAll('SELECT meta_field, meta_value FROM user_meta WHERE user_id = ?', [$id]);
    foreach ($metaRows as $m) {
        $meta[$m['meta_field']] = $m['meta_value'];
    }
}
?>
<style>
    #uni_modal .modal-footer{
        display:none;
    }
    img#cimg{
		height: 15vh;
		width: 15vh;
		object-fit: cover;
		border-radius: 100% 100%;
	}
</style>
<div class="container-fluid" id="print_out">
    <div id="transaction-printable-details" class="position-relative">
        <div class="row">
            <fieldset class="w-100">
                <legend class="text-info">Information</legend>
                <div class="col-12">
                    <?php if ($userRow === null): ?>
                        <p class="text-danger">User not found.</p>
                    <?php else: ?>
                    <div class="form-group text-center">
                        <img src="<?php echo e(validate_image($userRow['avatar'] ?? '')) ?>" alt="" id="cimg" class="img-fluid img-thumbnail">
                    </div>
                    <hr class="border-light">
                    <dl>
                        <dt class="text-info">Name:</dt>
                        <dd class="pl-3"><?php echo e($userRow['name']) ?></dd>
                        <dt class="text-info">Gender:</dt>
                        <dd class="pl-3"><?php echo e($meta['gender'] ?? 'N/A') ?></dd>
                        <dt class="text-info">Date of Birth:</dt>
                        <dd class="pl-3"><?php echo !empty($meta['dob']) ? e(date('M d, Y', strtotime((string)$meta['dob']))) : 'N/A' ?></dd>
                        <dt class="text-info">Contact #:</dt>
                        <dd class="pl-3"><?php echo e($meta['contact'] ?? 'N/A') ?></dd>
                        <dt class="text-info">Address:</dt>
                        <dd class="pl-3"><?php echo e($meta['address'] ?? 'N/A') ?></dd>
                        <dt class="text-info">Username:</dt>
                        <dd class="pl-3"><?php echo e($userRow['username'] ?? '') ?></dd>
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
            <button class="btn btn-light btn-flat" type="button" id="cancel" data-dismiss="modal">Close</button>
        </div>
    </div>
</div>
