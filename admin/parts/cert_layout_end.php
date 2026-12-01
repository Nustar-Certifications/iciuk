    </section>
  </div>
  <?php require_once __DIR__ . '/footer.php'; ?>
</div>
<script src="<?php echo base_url;?>assets/admin/js/jquery.validate.js"></script>
<script src="<?php echo base_url;?>assets/admin/bootstrap/js/bootstrap.min.js"></script>
<script src="<?php echo base_url;?>assets/admin/js/app.min.js"></script>
<script src="<?php echo base_url;?>assets/admin/js/validator.js"></script>
<script>window.ICIUK_BASE_URL = <?php echo json_encode(base_url, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;</script>
<script src="<?php echo base_url;?>assets/admin/js/main.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script>
<script>
(function () {
  function normalizeDdMmYyyyInput(value) {
    var digits = (value || '').replace(/\D/g, '').slice(0, 8);
    if (digits.length <= 2) return digits;
    if (digits.length <= 4) return digits.slice(0, 2) + '/' + digits.slice(2);
    return digits.slice(0, 2) + '/' + digits.slice(2, 4) + '/' + digits.slice(4);
  }
  document.addEventListener('input', function (e) {
    var el = e.target;
    if (!el || !el.classList || !el.classList.contains('icv-date-ddmmyyyy')) return;
    var formatted = normalizeDdMmYyyyInput(el.value);
    if (formatted !== el.value) el.value = formatted;
  });
})();
(function ($) {
  if (!$ || !$.fn.datepicker) return;
  function initIcvDatePicker(scope) {
    var $inputs = scope
      ? $(scope).find('.icv-date-ddmmyyyy').addBack('.icv-date-ddmmyyyy')
      : $('.icv-date-ddmmyyyy');
    $inputs.each(function () {
      var $input = $(this);
      if ($input.data('datepicker')) return;
      $input.datepicker({
        format: 'dd/mm/yyyy',
        autoclose: true,
        todayHighlight: true,
        orientation: 'bottom auto',
        container: 'body',
        zIndexOffset: 2000
      });
    });
  }
  window.initIcvDatePicker = initIcvDatePicker;
  $(function () { initIcvDatePicker(); });
})(window.jQuery);
</script>
<style>
.datepicker.dropdown-menu { z-index: 2050 !important; }
</style>
</body>
</html>
