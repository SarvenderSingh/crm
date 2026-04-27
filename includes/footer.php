
</main><!-- /#mainContent -->

<!-- jQuery -->
<!--<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>-->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Bootstrap JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<!-- Custom CRM JS -->
<script src="https://junglesafaribharat.com/crm/assets/js/main.js"></script>
<!-- Summernote JS (depends on jQuery and Bootstrap) -->
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

<!-- Select2 JS (depends on jQuery) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

<!-- Estimate Calculations JS -->
<script src="https://junglesafaribharat.com/crm/assets/js/estimate_calc.js"></script>

<!-- Toast Container -->
<div id="toastContainer" class="toast-container"></div>

<?php if(!empty($extraJS)): ?>
<script>
<?= $extraJS ?>
</script>
<?php endif; ?>

</body>
</html>
