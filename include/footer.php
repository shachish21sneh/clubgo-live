<style>
	.container { width: min(1100px, 92vw); margin: 0 auto; }
	footer { border-top: 1px solid #e5e7eb; margin-top: 32px; }
    .foot { padding: 22px 0; display: grid; gap: 10px; text-align: center; }
    .copyright { color: var(--muted); font-size: 14px; }
</style>
<footer>
    <div class="container foot">
      <div class="copyright">© <?php echo date('Y'); ?> ClubGo. All rights reserved.</div>
    </div>
</footer>

<!-- Core Cacheable Admin Scripts (replaces 13 sequential uncached sync XHR calls) -->
<script src="vendor/global/global.min.js"></script>
<script src="vendor/toastr/js/toastr.min.js"></script>
<script src="js/custom.min.js"></script>
<script src="js/deznav-init.js"></script>

<?php if (!empty($_adminNeedDataTables)): ?>
<script src="vendor/datatables/js/jquery.dataTables.min.js"></script>
<?php endif; ?>
<?php if (!empty($_adminNeedSelect2)): ?>
<script src="vendor/select2/select2.min.js"></script>
<?php endif; ?>
<?php if (!empty($_adminNeedSummernote)): ?>
<script src="vendor/summernote/summernote-bs4.min.js"></script>
<?php endif; ?>
<?php if (!empty($_adminNeedTagsInput)): ?>
<script src="vendor/bootstrap-tagsinput/bootstrap-tagsinput.min.js"></script>
<?php endif; ?>

<script src="js/admin-core.js?v=<?php echo $_assetVer ?? '20261207'; ?>"></script>
