@extends('layout')

@section('content')

    <div class="row">
        <div class="col-md-12">
            <section class="panel">
                <header class="panel-heading"
                    style="text-transform: uppercase; font-weight: 600; color: #767676; font-size: 13px; letter-spacing: 0.5px;">
                    CONSENT AUDIT LOGS
                </header>
                <div class="panel-body" style="padding: 25px;">

                    <!-- Date Filter Form -->
                    <form method="GET" action="" onsubmit="return validateDateRange()">
                        <div class="row" style="margin-bottom: 20px;">
                            <div class="col-md-7">
                                <label style="color: #666; font-weight: normal; font-size: 13px;">Select date range</label>
                                <div class="input-group">
                                    <input type="date" id="from_date" name="from_date" class="form-control" value="{{ $from_date }}"
                                        style="height: 38px; border-radius: 4px 0 0 4px;">
                                    <span class="input-group-addon"
                                        style="background: #eee; border-color: #ccc; font-weight: 500; color: #555;">To</span>
                                    <input type="date" id="to_date" name="to_date" class="form-control" value="{{ $to_date }}"
                                        style="height: 38px; border-radius: 0 4px 4px 0;">
                                </div>
                            </div>
                            <div class="col-md-5" style="padding-top: 25px;">
                                <button type="submit" class="btn"
                                    style="background: #1fb5ad; border-color: #1fb5ad; color: #fff; padding: 8px 22px; font-weight: 500; font-size: 14px; border-radius: 4px;">
                                    Get Report
                                </button>
                                @if(!empty($from_date) || !empty($to_date))
                                    <a href="admin-consent-logs.php" class="btn btn-default" style="padding: 8px 18px; font-size: 14px; border-radius: 4px; margin-left: 5px;">
                                        Reset
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>

                    {{-- Export CSV Button (Displayed when Date Filter is Applied) --}}
                    @if(!empty($from_date) || !empty($to_date))
                        <a href="admin-export-consent-csv.php?from_date={{ urlencode($from_date) }}&to_date={{ urlencode($to_date) }}" 
                           class="btn btn-warning" 
                           style="background-color: #ffc107; border-color: #ffc107; color: #fff; height: 34px; line-height: 20px; font-weight: bold; margin-bottom: 20px;">
                           <i class="fa fa-file-excel-o"></i> Export CSV
                        </a>
                    @endif

                    <hr style="border-top: 1px solid #eee; margin: 20px 0;">

                    <!-- DataTable Controls Header -->
                    <div class="row" style="margin-bottom: 15px;">
                        <div class="col-sm-6" style="margin-bottom: 10px;">
                            <div class="form-inline">
                                <label style="font-weight: normal; color: #777;">
                                    <select id="recordsPerPage" class="form-control input-sm"
                                        style="width: 70px; display: inline-block;" onchange="changePageSize()">
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                        <option value="50" selected>50</option>
                                        <option value="100">100</option>
                                    </select> records per page
                                </label>
                            </div>
                        </div>
                        <div class="col-sm-6 text-right">
                            <div class="form-inline">
                                <label style="font-weight: normal; color: #777;">
                                    Search:
                                    <input type="text" id="tableSearch" class="form-control input-sm" placeholder="Search Mobile, Version, MAC, IP..."
                                        style="width: 250px; display: inline-block; margin-left: 5px;"
                                        onkeyup="filterTable()">
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Responsive Data Table -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-middle" id="consentLogsTable"
                            style="margin-bottom: 15px;">
                            <thead>
                                <tr style="background: #fcfcfc;">
                                    <th style="color: #555; font-weight: 600;">Consent ID <span class="text-muted"
                                            style="font-size:10px;">⇅</span></th>
                                    <th style="color: #555; font-weight: 600;">Accepted Date <span class="text-muted"
                                            style="font-size:10px;">⇅</span></th>
                                    <th style="color: #555; font-weight: 600;">User Name <span class="text-muted"
                                            style="font-size:10px;">⇅</span></th>
                                    <th style="color: #555; font-weight: 600;">Mobile <span class="text-muted"
                                            style="font-size:10px;">⇅</span></th>
                                    <th style="color: #555; font-weight: 600;">IP Address <span class="text-muted"
                                            style="font-size:10px;">⇅</span></th>
                                    <th style="color: #555; font-weight: 600;">MAC Address <span class="text-muted"
                                            style="font-size:10px;">⇅</span></th>
                                    <th style="color: #555; font-weight: 600;">Auth Method <span class="text-muted"
                                            style="font-size:10px;">⇅</span></th>
                                    <th style="color: #555; font-weight: 600;">Version <span class="text-muted"
                                            style="font-size:10px;">⇅</span></th>
                                    <th style="color: #555; font-weight: 600;">Status <span class="text-muted"
                                            style="font-size:10px;">⇅</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($logs) && count($logs) > 0) { ?>
                                <?php    foreach ($logs as $log) { ?>
                                <tr class="log-row">
                                    <td><code><?php        echo $log->consent_id; ?></code></td>
                                    <td><?php        echo $log->accepted_at_formatted; ?></td>
                                    <td><strong><?php        echo $log->username_display; ?></strong></td>
                                    <td><?php        echo $log->mobile_display; ?></td>
                                    <td><code><?php        echo $log->ip_display; ?></code></td>
                                    <td><code><?php        echo $log->mac_display; ?></code></td>
                                    <td><?php        echo $log->auth_display; ?></td>
                                    <td><span class="label label-info"><?php        echo $log->policy_version; ?></span></td>
                                    <td>
                                        <?php        if ($log->status_upper === 'ACCEPTED') { ?>
                                        <span class="label label-success">ACCEPTED</span>
                                        <?php        } else if ($log->status_upper === 'REVOKED') { ?>
                                        <span class="label label-danger">REVOKED</span>
                                        <?php            } else { ?>
                                        <span class="label label-default"><?php                echo $log->status_upper; ?></span>
                                        <?php            } ?>
                                    </td>
                                </tr>
                                <?php    } ?>
                                <?php } else { ?>
                                <tr id="noDataRow">
                                    <td colspan="9" class="text-center text-muted" style="padding: 25px;">
                                        No data available in table
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- DataTable Footer Pagination Bar -->
                    <div class="row" style="margin-top: 10px;">
                        <div class="col-sm-6" style="margin-bottom: 10px;">
                            <span id="entriesInfo" style="color: #777; font-size: 13px;">
                                Showing 1 to <?php echo min(count($logs), 50); ?> of <?php echo count($logs); ?> entries
                            </span>
                        </div>
                        <div class="col-sm-6 text-right">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-default" id="prevBtn" onclick="prevPage()">&larr;
                                    Previous</button>
                                <button type="button" class="btn btn-default" id="nextBtn" onclick="nextPage()">Next
                                    &rarr;</button>
                            </div>
                        </div>
                    </div>

                </div>
            </section>
        </div>
    </div>

    <script>
        var currentPage = 1;
        var pageSize = 50;

        function validateDateRange() {
            var fromVal = document.getElementById("from_date").value;
            var toVal = document.getElementById("to_date").value;

            if (fromVal && toVal) {
                if (new Date(fromVal) > new Date(toVal)) {
                    alert("To date Should be greater than From date");
                    return false;
                }
            }
            return true;
        }

        function filterTable() {
            var input = document.getElementById("tableSearch");
            var filter = input.value.toLowerCase();
            var table = document.getElementById("consentLogsTable");
            var tr = table.getElementsByTagName("tr");
            var visibleCount = 0;

            for (var i = 1; i < tr.length; i++) {
                if (tr[i].id === "noDataRow") continue;
                var text = tr[i].innerText.toLowerCase();
                if (text.indexOf(filter) > -1) {
                    tr[i].style.display = "";
                    visibleCount++;
                } else {
                    tr[i].style.display = "none";
                }
            }

            var info = document.getElementById("entriesInfo");
            if (info) {
                info.innerText = "Showing " + (visibleCount > 0 ? 1 : 0) + " to " + visibleCount + " of " + visibleCount + " entries";
            }
        }

        function changePageSize() {
            var select = document.getElementById("recordsPerPage");
            pageSize = parseInt(select.value);
            currentPage = 1;
            updatePagination();
        }

        function updatePagination() {
            var rows = document.querySelectorAll(".log-row");
            var totalRows = rows.length;
            var totalPages = Math.ceil(totalRows / pageSize);

            if (currentPage < 1) currentPage = 1;
            if (currentPage > totalPages && totalPages > 0) currentPage = totalPages;

            var start = (currentPage - 1) * pageSize;
            var end = start + pageSize;

            rows.forEach(function (row, index) {
                if (index >= start && index < end) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });

            var info = document.getElementById("entriesInfo");
            if (info) {
                var showingStart = totalRows > 0 ? start + 1 : 0;
                var showingEnd = Math.min(end, totalRows);
                info.innerText = "Showing " + showingStart + " to " + showingEnd + " of " + totalRows + " entries";
            }

            var prevBtn = document.getElementById("prevBtn");
            var nextBtn = document.getElementById("nextBtn");
            if (prevBtn) prevBtn.disabled = (currentPage <= 1);
            if (nextBtn) nextBtn.disabled = (currentPage >= totalPages || totalPages === 0);
        }

        function prevPage() {
            if (currentPage > 1) {
                currentPage--;
                updatePagination();
            }
        }

        function nextPage() {
            var rows = document.querySelectorAll(".log-row");
            var totalPages = Math.ceil(rows.length / pageSize);
            if (currentPage < totalPages) {
                currentPage++;
                updatePagination();
            }
        }

        document.addEventListener("DOMContentLoaded", function () {
            updatePagination();
        });
    </script>

@endsection