<style>
	.adm-footer { border-top: 1px solid #e2e8f0; margin-top: 24px; background: transparent; }
    .adm-footer-inner { max-width: 1100px; width: 92%; margin: 0 auto; padding: 16px 0; text-align: center; }
    .adm-footer .copyright { color: #64748b; font-size: 13px; }
</style>
<footer class="adm-footer">
    <div class="adm-footer-inner">
      <div class="copyright">&copy; <?php echo date('Y'); ?> ClubGo. All rights reserved.</div>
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
