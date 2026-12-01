<?php
$pageTitle = 'ICI-UK | ISO Certificates';
require_once __DIR__ . '/includes/cert_bootstrap.php';
$msg = '';

if (isset($_POST['del'])) {
    $id = (int) $_POST['id'];
    if (trash_soft_delete($link, 'certification', $id)) {
        $msg = "<p style='color:orange;'>Moved to Trash Bin. <a href='trash.php?type=certification'>View Trash</a></p>";
    }
}

if (isset($_POST['bulk_del']) && !empty($_POST['bulk_ids']) && is_array($_POST['bulk_ids'])) {
    $bulkIds = array_values(array_filter(array_map('intval', $_POST['bulk_ids'])));
    if (!empty($bulkIds)) {
        $deletedCount = trash_soft_delete_bulk($link, 'certification', $bulkIds);
        if ($deletedCount > 0) {
            $msg = "<p style='color:orange;'>$deletedCount certificate(s) moved to Trash Bin. <a href='trash.php?type=certification'>View Trash</a></p>";
        }
    }
}

error_reporting(0);
ini_set('display_errors', '0');

$limit = 50;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;
$sortCol = isset($_GET['sort_col']) ? (string) $_GET['sort_col'] : '';
$sortDir = isset($_GET['sort_dir']) ? (string) $_GET['sort_dir'] : '';
$sortParams = cert_normalize_sort_params($sortCol, $sortDir);

$activeWhere = trash_where_active();
$totalResult = mysqli_query($link, "SELECT COUNT(*) as total FROM r_certification WHERE $activeWhere");
$totalRow = mysqli_fetch_assoc($totalResult);
$total = $totalRow['total'];
$totalPages = ceil($total / $limit);

$orderBy = cert_build_order_by('', $sortParams['col'], $sortParams['dir']);
$ReadSql = "SELECT * FROM r_certification WHERE $activeWhere ORDER BY $orderBy LIMIT $offset, $limit";
$sel = mysqli_query($link, $ReadSql);
if (!$sel) {
    die('Query Error: ' . mysqli_error($link));
}

$statusNames = cert_load_status_names($link);
$sn = $offset + 1;
$initialListFilter = isset($_GET['list']) ? cert_normalize_surveillance_filter((string) $_GET['list']) : '';
require_once __DIR__ . '/parts/cert_layout_start.php';
?>

<style>
.cert-page-wrap {
  max-width: 100%;
  margin: 0 auto;
  padding: 0 15px 30px;
}

.cert-add-btn-wrap {
  text-align: center;
  margin: 10px 0 24px;
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  justify-content: center;
  align-items: center;
}

.cert-add-btn {
  display: inline-block;
  background: #007dc5;
  color: #fff !important;
  font-size: 16px;
  font-weight: 600;
  padding: 14px 36px;
  border-radius: 999px;
  text-decoration: none !important;
  border: 0;
  cursor: pointer;
  box-shadow: 0 4px 14px rgba(0, 125, 197, 0.35);
  transition: background 0.2s ease, transform 0.2s ease;
}

.cert-add-btn:hover {
  background: #006aad;
  color: #fff !important;
  transform: translateY(-1px);
}

.cert-filter-card {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 2px 16px rgba(0, 0, 0, 0.08);
  padding: 24px 28px;
  margin-bottom: 24px;
}

.cert-search-wrap {
  position: relative;
  margin-bottom: 8px;
}

.cert-search-icon {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  color: #999;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  pointer-events: none;
}

.cert-search-input {
  width: 100%;
  padding: 14px 16px 14px 44px;
  border: 1px solid #ddd;
  border-radius: 10px;
  font-size: 15px;
  color: #333;
  outline: none;
  transition: border-color 0.2s ease;
}

.cert-search-input:focus {
  border-color: #007dc5;
}

.cert-search-hint {
  color: #888;
  font-size: 13px;
  margin: 0 0 22px;
}

.cert-search-summary {
  margin: -10px 0 16px;
  font-size: 13px;
  font-weight: 600;
  color: #555;
}

.cert-filter-group {
  margin-bottom: 18px;
}

.cert-filter-group:last-child {
  margin-bottom: 0;
}

.cert-filter-label {
  display: block;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.06em;
  color: #777;
  margin-bottom: 10px;
  text-transform: uppercase;
}

.cert-filter-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.cert-filter-pill {
  border: 1px solid #d8d8d8;
  background: #fff;
  color: #333;
  border-radius: 999px;
  padding: 8px 18px;
  font-size: 14px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.cert-filter-pill:hover {
  border-color: #999;
}

.cert-filter-pill.active {
  background: #4a4a4a;
  border-color: #4a4a4a;
  color: #fff;
}

.cert-table-panel {
  border: 0;
  box-shadow: none;
  background: transparent;
  overflow: visible !important;
}

.cert-table-heading {
  background: #007dc5;
  color: #fff;
  text-align: center;
  padding: 14px 16px;
  border-radius: 8px 8px 0 0;
  font-size: 15px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.cert-col-controls {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.cert-col-btn {
  border: 2px solid #007dc5;
  background: #007dc5;
  color: #fff;
  border-radius: 8px;
  padding: 8px 18px;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
}

.cert-col-btn.is-off {
  background: #fff;
  color: #666;
  border-color: #ccc;
  text-decoration: line-through;
}

.cert-col-btn:hover {
  opacity: 0.9;
}

.cert-table-scroll {
  width: 100%;
  overflow-x: auto;
  overflow-y: hidden;
  -webkit-overflow-scrolling: touch;
  border: 1px solid #e8e8e8;
  border-top: 0;
  background: #fff;
  cursor: grab;
}

.cert-table-scroll.is-dragging {
  cursor: grabbing;
  user-select: none;
}

.cert-table-scroll .table {
  background: #fff;
  margin-bottom: 0;
  border: 0;
  min-width: 1400px;
  white-space: nowrap;
}

.cert-table-scroll .table.is-col-address-hidden {
  min-width: 1080px;
}

.cert-table-scroll .table.is-col-scheme-hidden {
  min-width: 1220px;
}

.cert-table-scroll .table.is-col-company-hidden {
  min-width: 1180px;
}

.cert-table-scroll .table.is-col-address-hidden.is-col-scheme-hidden {
  min-width: 900px;
}

.cert-table-scroll .table.is-col-company-hidden [data-col="company"],
.cert-table-scroll .table.is-col-company-hidden th:nth-child(3),
.cert-table-scroll .table.is-col-company-hidden td:nth-child(3),
.cert-table-scroll .table.is-col-address-hidden [data-col="address"],
.cert-table-scroll .table.is-col-address-hidden th:nth-child(5),
.cert-table-scroll .table.is-col-address-hidden td:nth-child(5),
.cert-table-scroll .table.is-col-scheme-hidden [data-col="scheme"],
.cert-table-scroll .table.is-col-scheme-hidden th:nth-child(6),
.cert-table-scroll .table.is-col-scheme-hidden td:nth-child(6) {
  display: none !important;
}

.cert-table-scroll .table thead th {
  color: #333;
  background: #f8f9fa;
  border-bottom: 2px solid #e8e8e8;
  white-space: nowrap;
  vertical-align: middle;
}

.cert-sortable {
  cursor: pointer;
  user-select: none;
}

.cert-sortable:hover {
  background: #eef6fb !important;
}

.cert-sort-label {
  margin-right: 6px;
}

.cert-sort-icon-wrap {
  display: inline-flex;
  flex-direction: column;
  vertical-align: middle;
  line-height: 1;
  margin-left: 2px;
  gap: 1px;
}

.cert-sort-arrow {
  font-size: 9px;
  line-height: 1;
  color: #c5ced6;
  font-weight: 700;
}

.cert-sortable.is-sorted-asc .cert-sort-up,
.cert-sortable.is-sorted-desc .cert-sort-down {
  color: #007dc5;
}

.cert-table-scroll .table td {
  vertical-align: middle;
}

.cert-table-scroll .table td:nth-child(3),
.cert-table-scroll .table td:nth-child(5) {
  white-space: normal;
  min-width: 180px;
  max-width: 320px;
}

.cert-pagination-wrap {
  padding: 16px;
  text-align: center;
  border: 1px solid #e8e8e8;
  border-top: 0;
  background: #fafafa;
  border-radius: 0 0 8px 8px;
}

.cert-pagination-wrap.is-hidden {
  display: none;
}

.cert-pagination-wrap .pagination {
  margin: 0;
}

.cert-match-highlight {
  color: #d9534f;
  background: #fff1b8;
  border-radius: 3px;
  padding: 0 2px;
  font-weight: 700;
}

.cert-date-range {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: flex-end;
}

.cert-date-field {
  flex: 1 1 160px;
  min-width: 140px;
}

.cert-date-field label {
  display: block;
  font-size: 12px;
  font-weight: 600;
  color: #666;
  margin-bottom: 6px;
}

.cert-date-field select,
.cert-date-field input.icv-date-ddmmyyyy {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #ddd;
  border-radius: 8px;
  font-size: 14px;
}

.cert-date-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.cert-date-actions .btn {
  border-radius: 8px;
  font-weight: 600;
}

.cert-bulk-bar {
  display: none;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  background: #f4f8fc;
  border: 1px solid #d6e8f5;
  border-radius: 10px;
  padding: 14px 18px;
  margin-bottom: 16px;
}

.cert-bulk-bar.is-visible {
  display: flex;
}

.cert-bulk-left {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}

.cert-bulk-count {
  font-size: 14px;
  color: #555;
  font-weight: 600;
}

.cert-bulk-middle {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  flex: 1 1 auto;
  justify-content: center;
}

.cert-bulk-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}

.cert-bulk-bar .cert-col-btn {
  padding: 6px 14px;
  font-size: 13px;
}

.cert-select-cell {
  width: 42px;
  text-align: center;
}

.cert-select-cell input,
#cert_select_all {
  width: 16px;
  height: 16px;
  cursor: pointer;
}

.cert-download-wrap {
  position: relative;
  display: inline-block;
}

.cert-download-menu {
  display: none;
  position: absolute;
  right: 0;
  top: calc(100% + 6px);
  min-width: 160px;
  background: #fff;
  border: 1px solid #ddd;
  border-radius: 8px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
  z-index: 20;
  overflow: hidden;
}

.cert-download-menu.is-open {
  display: block;
}

.cert-download-menu button {
  display: block;
  width: 100%;
  border: 0;
  background: #fff;
  text-align: left;
  padding: 10px 14px;
  font-size: 14px;
  cursor: pointer;
}

.cert-download-menu button:hover {
  background: #f5f5f5;
}

</style>

<?php if (!empty($msg)) echo $msg; ?>

<div class="cert-page-wrap">
  <div class="cert-add-btn-wrap">
    <a href="add-products.php" class="cert-add-btn">Add ISO Certificate</a>
  </div>

  <div class="cert-filter-card">
    <div class="cert-search-wrap">
      <span class="cert-search-icon" aria-hidden="true">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
      </span>
      <input type="search"
             class="cert-search-input"
             id="search_certificate"
             placeholder="Search by company, cert no, scheme - or paste multiple cert nos (comma-separated)..."
             autocomplete="off">
    </div>
    <p class="cert-search-hint">Certificate number paste karte hi matching list khud filter ho jayegi. Multiple certificate numbers: comma-separated paste karke Select All se bulk delete/download kar sakte ho.</p>

    <div class="cert-search-summary" id="search_results_info"></div>

    <div class="cert-filter-group">
      <span class="cert-filter-label">Filter by Date Range</span>
      <div class="cert-date-range">
        <div class="cert-date-field">
          <label for="date_field">Date Type</label>
          <select id="date_field">
            <option value="expiry" selected>Expiry Date</option>
            <option value="issue">Issue Date</option>
          </select>
        </div>
        <div class="cert-date-field">
          <label for="date_from">From Date</label>
          <input type="text" class="icv-date-ddmmyyyy" id="date_from" placeholder="DD/MM/YYYY" autocomplete="off">
        </div>
        <div class="cert-date-field">
          <label for="date_to">To Date</label>
          <input type="text" class="icv-date-ddmmyyyy" id="date_to" placeholder="DD/MM/YYYY" autocomplete="off">
        </div>
        <div class="cert-date-actions">
          <button type="button" class="btn btn-primary" id="apply_date_filter">Apply Date Filter</button>
          <button type="button" class="btn btn-default" id="clear_date_filter">Clear</button>
        </div>
      </div>
      <p class="cert-search-hint" style="margin-top:10px;margin-bottom:0;">Expiry Date filter current records par bhi apply hota hai. Date range select karke filter karo, phir required records bulk delete ya download karo.</p>
    </div>

    <div class="cert-filter-group">
      <span class="cert-filter-label">Recertification (3-year cycle)</span>
      <div class="cert-filter-pills" id="list_filters">
        <button type="button" class="cert-filter-pill<?php echo $initialListFilter === 'recertification' ? ' active' : ''; ?>" data-list="recertification">Due Recertification</button>
      </div>
      <p class="cert-search-hint" style="margin-top:10px;margin-bottom:0;">Issue date se 35 mahine (3 saal se 1 mahina pehle) complete hote hi client yahan apne aap list mein aa jayega ? follow-up ke liye.</p>
    </div>

  </div>

  <section class="panel cert-table-panel">
    <div class="cert-table-heading" id="cert_table_heading">Existing ISO Certificates</div>

    <div class="cert-bulk-bar" id="cert_bulk_bar">
      <div class="cert-bulk-left">
        <label style="margin:0;font-weight:600;">
          <input type="checkbox" id="cert_select_all"> Select All
        </label>
        <span class="cert-bulk-count" id="cert_selected_count">0 selected</span>
      </div>
      <div class="cert-bulk-middle">
        <div class="cert-col-controls">
          <button type="button" class="cert-col-btn is-on" data-col="company">Company Name</button>
          <button type="button" class="cert-col-btn is-on" data-col="address">Address</button>
          <button type="button" class="cert-col-btn is-on" data-col="scheme">Scheme</button>
        </div>
      </div>
      <div class="cert-bulk-actions">
        <form method="post" id="bulk_delete_form" style="display:inline;" onsubmit="return confirmBulkDelete();">
          <div id="bulk_delete_ids"></div>
          <button type="submit" name="bulk_del" value="1" class="btn btn-danger btn-sm">Bulk Delete</button>
        </form>
        <div class="cert-download-wrap">
          <button type="button" class="btn btn-success btn-sm" id="cert_download_btn">Download</button>
          <div class="cert-download-menu" id="cert_download_menu">
            <button type="button" id="export_pdf">Download as PDF</button>
            <button type="button" id="export_excel">Download as Excel</button>
          </div>
        </div>
      </div>
    </div>

    <div class="cert-table-scroll" id="cert_table_scroll">
      <table class="table table-hover" width="100%">
        <thead>
          <tr>
            <th class="cert-select-cell"><input type="checkbox" id="cert_select_all_head" title="Select All"></th>
            <th>S. No</th>
            <th data-col="company">Company Name</th>
            <th>Certificate Number</th>
            <th data-col="address">Address</th>
            <th data-col="scheme">Scheme</th>
            <th class="cert-sortable" data-sort-col="issue" title="Sort by Issue Date">
              <span class="cert-sort-label">Issue Date</span>
              <span class="cert-sort-icon-wrap" aria-hidden="true">
                <span class="cert-sort-arrow cert-sort-up">&#9650;</span>
                <span class="cert-sort-arrow cert-sort-down">&#9660;</span>
              </span>
            </th>
            <th class="cert-sortable" data-sort-col="expiry" title="Sort by Expiry Date">
              <span class="cert-sort-label">Expiry Date</span>
              <span class="cert-sort-icon-wrap" aria-hidden="true">
                <span class="cert-sort-arrow cert-sort-up">&#9650;</span>
                <span class="cert-sort-arrow cert-sort-down">&#9660;</span>
              </span>
            </th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody id="search_result">
          <?php echo cert_render_table_rows($sel, $statusNames, $sn, ''); ?>
        </tbody>
      </table>
    </div>

    <div class="text-center cert-pagination-wrap<?php echo ($totalPages <= 1) ? ' is-hidden' : ''; ?>" id="cert_pagination">
      <?php echo cert_build_pagination_html($page, $totalPages); ?>
    </div>
  </section>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>

<script>
window.initCertProductPage = function () {
  var $ = window.jQuery;
  if (!$) {
    return;
  }

  var searchInput = $("#search_certificate");
  var statusFilter = "all";
  var surveillanceFilter = <?php echo json_encode($initialListFilter); ?>;
  var dateFrom = "";
  var dateTo = "";
  var dateField = "expiry";
  var sortCol = <?php echo json_encode($sortParams['col']); ?>;
  var sortDir = <?php echo json_encode(strtolower($sortParams['dir'])); ?>;
  var filterActive = false;
  var searchTimer = null;
  var searchRequest = null;
  var lastPage = 1;
  var selectedCertIds = new Set();
  var COL_STORAGE_KEY = "icv_cert_hidden_cols";
  var TOGGLEABLE_COLS = ["company", "address", "scheme"];

  function parseDdMmYyyy(value) {
    var raw = (value || "").trim();
    if (!raw) {
      return "";
    }
    if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) {
      return raw;
    }
    var parts = raw.split(/[\/\-.]/);
    if (parts.length !== 3) {
      return "";
    }
    var d = String(parts[0]).padStart(2, "0");
    var m = String(parts[1]).padStart(2, "0");
    var y = String(parts[2]).trim();
    if (!/^\d{4}$/.test(y)) {
      return "";
    }
    return y + "-" + m + "-" + d;
  }

  function isFiltering() {
    return filterActive
      || searchInput.val().trim() !== ""
      || statusFilter !== "all"
      || surveillanceFilter !== ""
      || dateFrom !== ""
      || dateTo !== ""
      || sortCol !== "";
  }

  function updateSortIcons() {
    $(".cert-sortable").each(function () {
      var $th = $(this);
      var col = $th.data("sort-col");
      $th.removeClass("is-sorted-asc is-sorted-desc");

      if (sortCol === col && sortDir === "asc") {
        $th.addClass("is-sorted-asc");
      } else if (sortCol === col && sortDir === "desc") {
        $th.addClass("is-sorted-desc");
      }
    });
  }

  function handleSortClick(col) {
    if (sortCol === col) {
      sortDir = sortDir === "asc" ? "desc" : "asc";
    } else {
      sortCol = col;
      sortDir = "asc";
    }

    updateSortIcons();
    clearSelection();
    runFilterSearch(1);
  }

  function getSelectedIds() {
    return Array.from(selectedCertIds);
  }

  function clearSelection() {
    selectedCertIds.clear();
    updateBulkBar();
  }

  function syncRowCheckboxesFromSelection() {
    $("#search_result .cert-row-check").each(function () {
      var id = String($(this).val());
      $(this).prop("checked", selectedCertIds.has(id));
    });
  }

  function updateBulkBar() {
    var ids = getSelectedIds();
    var count = ids.length;
    $("#cert_selected_count").text(count + " selected");
    $("#cert_bulk_bar").toggleClass("is-visible", $("#search_result .cert-row-check").length > 0);

    var hiddenHtml = "";
    ids.forEach(function (id) {
      hiddenHtml += '<input type="hidden" name="bulk_ids[]" value="' + id + '">';
    });
    $("#bulk_delete_ids").html(hiddenHtml);

    var totalRows = $("#search_result .cert-row-check").length;
    var pageChecked = 0;
    $("#search_result .cert-row-check").each(function () {
      if (selectedCertIds.has(String($(this).val()))) {
        pageChecked++;
      }
    });
    var allChecked = totalRows > 0 && pageChecked === totalRows;
    var someChecked = pageChecked > 0 && pageChecked < totalRows;
    $("#cert_select_all, #cert_select_all_head")
      .prop("checked", allChecked)
      .prop("indeterminate", someChecked);
  }

  function bindRowCheckboxes() {
    syncRowCheckboxesFromSelection();
    $("#search_result .cert-row-check").off("change.certSelect").on("change.certSelect", function () {
      var id = String($(this).val());
      if ($(this).is(":checked")) {
        selectedCertIds.add(id);
      } else {
        selectedCertIds.delete(id);
      }
      updateBulkBar();
    });
    updateBulkBar();
  }

  function runFilterSearch(page, options) {
    page = page || 1;
    options = options || {};
    var autoLocate = !!options.autoLocate;
    lastPage = page;
    filterActive = true;
    $("#cert_pagination").addClass("is-hidden");

    if (searchRequest && searchRequest.readyState !== 4) {
      searchRequest.abort();
    }

    searchRequest = $.ajax({
      type: "post",
      url: "search_ajax.php",
      data: {
        search_val: searchInput.val(),
        status_filter: statusFilter,
        surveillance_filter: surveillanceFilter,
        date_from: dateFrom,
        date_to: dateTo,
        date_field: dateField,
        sort_col: sortCol,
        sort_dir: sortDir,
        page: page,
        per_page: 50,
        auto_locate: autoLocate ? 1 : 0
      },
      dataType: "json",
      success: function (response) {
        if (response && response.auto_locate_applied) {
          statusFilter = response.status_filter || "all";
          surveillanceFilter = response.surveillance_filter || "";
          syncListFilterPills();
          if (response.cleared_date) {
            $("#date_from, #date_to").val("");
            dateFrom = "";
            dateTo = "";
            dateField = "expiry";
            $("#date_field").val("expiry");
          }
        }
        $("#search_result").html(response.rows_html);
        $("#search_results_info").text(response.summary_html || "");
        $("#cert_table_heading").text(response.table_heading || "Existing ISO Certificates");
        $("#cert_pagination").html(response.pagination_html || "").toggleClass("is-hidden", !response.pagination_html);
        bindRowCheckboxes();
        applyColumnVisibility();
      }
    });
  }

  function resetFiltersIfNeeded() {
    if (!isFiltering()) {
      window.location.reload();
    }
  }

  window.confirmBulkDelete = function () {
    var ids = getSelectedIds();
    if (ids.length === 0) {
      alert("Please select at least one certificate to delete.");
      return false;
    }
    return confirm("Move " + ids.length + " selected certificate(s) to Trash Bin?");
  };

  function exportSelected(format) {
    var ids = getSelectedIds();
    if (ids.length === 0) {
      alert("Please select at least one certificate to download.");
      return;
    }

    if (format === "excel") {
      var form = $("<form>", {
        method: "POST",
        action: "cert_export.php",
        target: "_blank"
      });
      form.append($("<input>", { type: "hidden", name: "format", value: "excel" }));
      ids.forEach(function (id) {
        form.append($("<input>", { type: "hidden", name: "ids[]", value: id }));
      });
      $("body").append(form);
      form.submit();
      form.remove();
      return;
    }

    $.ajax({
      type: "POST",
      url: "cert_export.php",
      data: {
        format: "json",
        ids: ids
      },
      dataType: "json",
      success: function (response) {
        if (!response.rows || !response.rows.length) {
          alert("No data available for export.");
          return;
        }

        var doc = new window.jspdf.jsPDF({ orientation: "landscape", unit: "pt", format: "a4" });
        doc.setFontSize(14);
        doc.text("Certification Export", 40, 30);
        doc.setFontSize(10);
        doc.text("Generated: " + new Date().toLocaleString(), 40, 48);

        var body = response.rows.map(function (row) {
          return [
            row.companyName,
            row.certificationNumber,
            row.address,
            row.scheme,
            row.issueDate,
            row.expiryDate,
            row.status
          ];
        });

        doc.autoTable({
          startY: 60,
          head: [[
            "Company Name",
            "Certificate Number",
            "Address",
            "Scheme",
            "Issue Date",
            "Expiry Date",
            "Status"
          ]],
          body: body,
          styles: { fontSize: 8, cellPadding: 4 },
          headStyles: { fillColor: [0, 125, 197] },
          margin: { left: 30, right: 30 }
        });

        doc.save("certifications_" + Date.now() + ".pdf");
      },
      error: function () {
        alert("Failed to generate PDF. Please try again.");
      }
    });
  }

  searchInput.on("input", function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      if (searchInput.val().trim() === "" && statusFilter === "all" && surveillanceFilter === "" && dateFrom === "" && dateTo === "" && sortCol === "") {
        filterActive = false;
        resetFiltersIfNeeded();
        return;
      }
      clearSelection();
      runFilterSearch(1, { autoLocate: true });
    }, 500);
  });

  function syncListFilterPills() {
    $("#list_filters .cert-filter-pill").removeClass("active");
    if (surveillanceFilter) {
      $("#list_filters .cert-filter-pill[data-list='" + surveillanceFilter + "']").addClass("active");
    }
  }

  $("#list_filters .cert-filter-pill").on("click", function () {
    var value = $(this).data("list") || "";
    if ($(this).hasClass("active") && value !== "") {
      surveillanceFilter = "";
      $(this).removeClass("active");
    } else if (value !== "") {
      surveillanceFilter = value;
      syncListFilterPills();
    }
    clearSelection();
    runFilterSearch(1);
  });

  if (surveillanceFilter) {
    $("#cert_table_heading").text("Due Recertification");
    runFilterSearch(1);
  }

  $("#apply_date_filter").on("click", function () {
    var fromRaw = $("#date_from").val();
    var toRaw = $("#date_to").val();
    dateFrom = parseDdMmYyyy(fromRaw);
    dateTo = parseDdMmYyyy(toRaw);
    dateField = $("#date_field").val();

    if (fromRaw === "" && toRaw === "") {
      alert("Please select at least one date (From or To).");
      return;
    }

    if (fromRaw !== "" && dateFrom === "") {
      alert("From Date must be in DD/MM/YYYY format.");
      return;
    }

    if (toRaw !== "" && dateTo === "") {
      alert("To Date must be in DD/MM/YYYY format.");
      return;
    }

    if (dateFrom !== "" && dateTo !== "" && dateFrom > dateTo) {
      alert("From Date cannot be later than To Date.");
      return;
    }

    clearSelection();
    runFilterSearch(1);
  });

  $("#clear_date_filter").on("click", function () {
    $("#date_from, #date_to").val("");
    $("#date_field").val("expiry");
    dateFrom = "";
    dateTo = "";
    dateField = "expiry";

    if (!isFiltering()) {
      window.location.href = "show-product.php";
      return;
    }

    clearSelection();
    runFilterSearch(1);
  });

  $(document).on("click", ".cert-sortable", function (e) {
    e.preventDefault();
    var col = $(this).data("sort-col");
    if (!col) {
      return;
    }
    handleSortClick(col);
  });

  function setSelectAll(checked) {
    $("#search_result .cert-row-check").each(function () {
      var id = String($(this).val());
      $(this).prop("checked", checked);
      if (checked) {
        selectedCertIds.add(id);
      } else {
        selectedCertIds.delete(id);
      }
    });
    updateBulkBar();
  }

  $("#cert_select_all, #cert_select_all_head").on("change", function () {
    setSelectAll($(this).is(":checked"));
  });

  $("#cert_download_btn").on("click", function (e) {
    e.stopPropagation();
    $("#cert_download_menu").toggleClass("is-open");
  });

  $(document).on("click", "#cert_pagination .cert-search-page-link", function (e) {
    e.preventDefault();
    var page = parseInt($(this).data("page"), 10);
    if (!page || page < 1) {
      return;
    }
    runFilterSearch(page);
  });

  function getHiddenCols() {
    try {
      var saved = JSON.parse(localStorage.getItem(COL_STORAGE_KEY) || "[]");
      if (!Array.isArray(saved)) {
        return [];
      }
      return saved.filter(function (col) {
        return TOGGLEABLE_COLS.indexOf(col) !== -1;
      });
    } catch (e) {
      return [];
    }
  }

  function setHiddenCols(hidden) {
    try {
      localStorage.setItem(COL_STORAGE_KEY, JSON.stringify(hidden));
    } catch (e) {}
  }

  function applyColumnVisibility() {
    var hidden = getHiddenCols();
    var $table = $("#cert_table_scroll table");
    var labels = { company: "Company Name", address: "Address", scheme: "Scheme" };
    TOGGLEABLE_COLS.forEach(function (col) {
      var isHidden = hidden.indexOf(col) !== -1;
      $table.toggleClass("is-col-" + col + "-hidden", isHidden);
      $(".cert-col-btn[data-col='" + col + "']")
        .toggleClass("is-off", isHidden)
        .toggleClass("is-on", !isHidden)
        .text(isHidden ? labels[col] + " (hidden)" : labels[col]);
    });
  }

  function toggleCertColumn(col) {
    if (TOGGLEABLE_COLS.indexOf(col) === -1) {
      return;
    }
    var hidden = getHiddenCols();
    var idx = hidden.indexOf(col);
    if (idx === -1) {
      hidden.push(col);
    } else {
      hidden.splice(idx, 1);
    }
    setHiddenCols(hidden);
    applyColumnVisibility();
  }

  $(document).on("click", ".cert-col-btn", function (e) {
    e.preventDefault();
    toggleCertColumn($(this).attr("data-col"));
  });

  applyColumnVisibility();
  updateSortIcons();

  (function bootFiltersFromQuery() {
    var params;
    try {
      params = new URLSearchParams(window.location.search);
    } catch (e) {
      return;
    }

    var expiryWithin = parseInt(params.get("expiry_within") || "0", 10);
    var shouldRun = false;

    if (expiryWithin > 0 && expiryWithin <= 365) {
      var start = new Date();
      var end = new Date();
      end.setDate(end.getDate() + expiryWithin);
      function pad(n) { return (n < 10 ? "0" : "") + n; }
      function iso(d) { return d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate()); }
      function dmy(d) { return pad(d.getDate()) + "/" + pad(d.getMonth() + 1) + "/" + d.getFullYear(); }
      dateField = "expiry";
      dateFrom = iso(start);
      dateTo = iso(end);
      $("#date_field").val("expiry");
      $("#date_from").val(dmy(start));
      $("#date_to").val(dmy(end));
      shouldRun = true;
    }

    if (shouldRun) {
      runFilterSearch(1);
    }
  })();

  (function enableCertTableDragScroll() {
    var el = document.getElementById("cert_table_scroll");
    if (!el) {
      return;
    }

    var isDown = false;
    var startX = 0;
    var scrollLeft = 0;

    el.addEventListener("mousedown", function (e) {
      if (e.button !== 0) {
        return;
      }
      if (e.target.closest("a, button, input, select, label, form, .cert-sortable")) {
        return;
      }
      isDown = true;
      el.classList.add("is-dragging");
      startX = e.pageX - el.offsetLeft;
      scrollLeft = el.scrollLeft;
    });

    function stopDrag() {
      isDown = false;
      el.classList.remove("is-dragging");
    }

    el.addEventListener("mouseleave", stopDrag);
    el.addEventListener("mouseup", stopDrag);
    el.addEventListener("mousemove", function (e) {
      if (!isDown) {
        return;
      }
      e.preventDefault();
      var x = e.pageX - el.offsetLeft;
      el.scrollLeft = scrollLeft - (x - startX);
    });
  })();

  $("#export_pdf").on("click", function () {
    $("#cert_download_menu").removeClass("is-open");
    exportSelected("pdf");
  });

  $("#export_excel").on("click", function () {
    $("#cert_download_menu").removeClass("is-open");
    exportSelected("excel");
  });

  $(document).on("click", function () {
    $("#cert_download_menu").removeClass("is-open");
  });

  bindRowCheckboxes();
};

(function () {
  function bootCertProductPage() {
    if (window.__icvCertPageBooted) {
      return;
    }
    if (typeof window.initCertProductPage !== "function") {
      return;
    }
    window.__icvCertPageBooted = true;
    window.initCertProductPage();
  }

  document.addEventListener("DOMContentLoaded", bootCertProductPage);
  window.addEventListener("load", bootCertProductPage);
})();
</script>

<?php require_once __DIR__ . '/parts/cert_layout_end.php'; ?>


<script>
(function () {
  function bootCertProductPage() {
    if (window.__icvCertPageBooted) {
      return;
    }
    if (typeof window.initCertProductPage !== "function") {
      return;
    }
    window.__icvCertPageBooted = true;
    window.initCertProductPage();
  }

  if (document.readyState === "complete" || document.readyState === "interactive") {
    setTimeout(bootCertProductPage, 0);
  } else {
    document.addEventListener("DOMContentLoaded", bootCertProductPage);
  }
  window.addEventListener("load", bootCertProductPage);
})();
</script>
