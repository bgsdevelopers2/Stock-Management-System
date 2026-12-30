<?php
require_once('../config.php');
require_once('inc/sess_auth.php');

$requestedPage = isset($_GET['page']) ? trim((string)$_GET['page'], "/ \t\n\r") : 'home';
if ($requestedPage === '') {
    $requestedPage = 'home';
}
$allowlist = allowed_admin_pages();
$route = $allowlist[$requestedPage] ?? null;

$isMissing = ($route === null || !is_file(__DIR__ . '/' . $route['file']));
$isForbidden = (!$isMissing && $route['admin_only'] && !is_admin_user());

if ($isMissing) {
    http_response_code(404);
} elseif ($isForbidden) {
    http_response_code(403);
}
?>
<!DOCTYPE html>
<html lang="en" style="height: auto;">
<?php require_once('inc/header.php') ?>
  <body class="sidebar-mini layout-fixed control-sidebar-slide-open layout-navbar-fixed sidebar-mini-md sidebar-mini-xs" style="height: auto;">
    <div class="wrapper">
     <?php require_once('inc/topBarNav.php') ?>
     <?php require_once('inc/navigation.php') ?>
     <?php if($_settings->chk_flashdata('success')): ?>
      <script>
        alert_toast(<?php echo json_encode((string)$_settings->flashdata('success')) ?>, 'success');
      </script>
      <?php endif; ?>
      <!-- Content Wrapper. Contains page content -->
      <div class="content-wrapper pt-3" style="min-height: 567.854px;">
        <!-- Main content -->
        <section class="content">
          <div class="container-fluid">
            <?php
              if ($isMissing) {
                  include __DIR__ . '/404.html';
              } elseif ($isForbidden) {
                  echo '<div class="alert alert-danger"><h4>Access Denied</h4><p>Administrator privileges are required to view this page.</p></div>';
              } else {
                  include __DIR__ . '/' . $route['file'];
              }
            ?>
          </div>
        </section>
        <!-- /.content -->
  <div class="modal fade" id="confirm_modal" role="dialog">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
        <h5 class="modal-title">Confirmation</h5>
      </div>
      <div class="modal-body">
        <div id="delete_content"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="confirm" onclick="">Continue</button>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
      </div>
    </div>
  </div>
  <div class="modal fade" id="uni_modal" role="dialog">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
        <h5 class="modal-title"></h5>
      </div>
      <div class="modal-body">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="submit" onclick="$('#uni_modal form').submit()">Save</button>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
      </div>
      </div>
    </div>
  </div>
  <div class="modal fade" id="uni_modal_right" role="dialog">
    <div class="modal-dialog modal-full-height modal-md" role="document">
      <div class="modal-content">
        <div class="modal-header">
        <h5 class="modal-title"></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span class="fa fa-arrow-right"></span>
        </button>
      </div>
      <div class="modal-body">
      </div>
      </div>
    </div>
  </div>
  <div class="modal fade" id="viewer_modal" role="dialog">
    <div class="modal-dialog modal-md" role="document">
      <div class="modal-content">
              <button type="button" class="btn-close" data-dismiss="modal"><span class="fa fa-times"></span></button>
              <img src="" alt="">
      </div>
    </div>
  </div>
      </div>
      <!-- /.content-wrapper -->
      <?php require_once('inc/footer.php') ?>
  </body>
</html>
