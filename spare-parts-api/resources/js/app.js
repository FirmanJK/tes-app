/**
 * Dashboard Inventory Spare Parts - Main Application
 * PT Avia Avian Tbk - Divisi Manufaktur
 * Menggunakan jQuery dan AJAX untuk interaksi real-time
 */

(function ($) {
    "use strict";

    // ========================================
    // CONFIGURATION & VARIABLES
    // ========================================

    const API_BASE_URL = "/api/spare-parts";
    const DEBOUNCE_DELAY = 500; // ms untuk debounce search
    const AUTO_REFRESH_INTERVAL = 15000; // 15 detik

    let debounceTimer = null;
    let autoRefreshTimer = null;
    let currentFilters = {
        search: "",
        category: "",
        status: "",
    };
    let lastTableData = []; // Menyimpan data terakhir untuk comparison

    // ========================================
    // UTILITY FUNCTIONS
    // ========================================

    /**
     * Debounce function untuk mengurangi frekuensi API calls
     * @param {Function} func - Function yang akan di-debounce
     * @param {Number} delay - Delay dalam milliseconds
     */
    function debounce(func, delay) {
        return function () {
            const context = this;
            const args = arguments;
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                func.apply(context, args);
            }, delay);
        };
    }

    /**
     * Menampilkan toast notification (non-blocking)
     * @param {String} message - Pesan yang akan ditampilkan
     * @param {String} type - Tipe toast: success, error, info
     */
    function showToast(message, type) {
        const toast = $("<div>")
            .addClass("toast")
            .addClass(type || "info")
            .text(message);

        $("#toastContainer").append(toast);

        // Auto remove setelah 4 detik
        setTimeout(function () {
            toast.addClass("hiding");
            setTimeout(function () {
                toast.remove();
            }, 300);
        }, 4000);
    }

    /**
     * Show loading indicator
     */
    function showLoading() {
        $("#loadingIndicator").show();
        $("#sparePartsTable").css("opacity", "0.5");
        $("#emptyState").hide();
        $("#errorState").hide();
    }

    /**
     * Hide loading indicator
     */
    function hideLoading() {
        $("#loadingIndicator").hide();
        $("#sparePartsTable").css("opacity", "1");
    }

    /**
     * Show error state dengan retry button
     * @param {String} message - Error message
     */
    function showError(message) {
        hideLoading();
        $("#sparePartsTable tbody").empty();
        $("#emptyState").hide();
        $("#errorState").show();
        $("#errorState .error-message").text(message);
    }

    /**
     * Show empty state ketika tidak ada data
     */
    function showEmptyState() {
        hideLoading();
        $("#sparePartsTable tbody").empty();
        $("#errorState").hide();
        $("#emptyState").show();
    }

    // ========================================
    // TABLE FUNCTIONS
    // ========================================

    /**
     * Fetch spare parts data dari server dengan filter
     * @param {Boolean} isAutoRefresh - Apakah dipanggil dari auto-refresh
     */
    function fetchSparePartsData(isAutoRefresh) {
        // Jangan show loading jika auto-refresh agar tidak mengganggu user
        if (!isAutoRefresh) {
            showLoading();
        }

        $.ajax({
            url: API_BASE_URL + "/list",
            type: "GET",
            data: currentFilters,
            dataType: "json",
            success: function (response) {
                hideLoading();

                if (response.data && response.data.length > 0) {
                    $("#emptyState").hide();
                    $("#errorState").hide();

                    if (isAutoRefresh) {
                        updateTableData(response.data);
                    } else {
                        renderTable(response.data);
                    }

                    lastTableData = response.data;
                } else {
                    showEmptyState();
                    lastTableData = [];
                }
            },
            error: function (xhr, status, error) {
                hideLoading();
                let errorMessage = "Gagal mengambil data dari server.";

                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.status === 0) {
                    errorMessage =
                        "Tidak dapat terhubung ke server. Periksa koneksi internet Anda.";
                } else if (xhr.status === 404) {
                    errorMessage = "Endpoint tidak ditemukan.";
                } else if (xhr.status === 500) {
                    errorMessage = "Terjadi kesalahan pada server.";
                }

                if (isAutoRefresh) {
                    // Jangan tampilkan error state, tapi beri notifikasi
                    showToast(errorMessage, "error");
                } else {
                    showError(errorMessage);
                }
            },
        });
    }

    /**
     * Render seluruh tabel dengan data baru
     * @param {Array} data - Array of spare parts data
     */
    function renderTable(data) {
        const tbody = $("#tableBody");
        tbody.empty();

        data.forEach(function (item) {
            const row = createTableRow(item);
            tbody.append(row);
        });
    }

    /**
     * Update hanya data yang berubah (untuk auto-refresh)
     * @param {Array} newData - Data baru dari server
     */
    function updateTableData(newData) {
        // Cek apakah ada perubahan
        const hasChanges =
            JSON.stringify(newData) !== JSON.stringify(lastTableData);

        if (!hasChanges) {
            return; // Tidak ada perubahan, skip update
        }

        // Ada perubahan, update tabel
        const tbody = $("#tableBody");

        newData.forEach(function (newItem, index) {
            const existingRow = tbody.find('tr[data-id="' + newItem.id + '"]');

            if (existingRow.length > 0) {
                // Row sudah ada, cek apakah ada perubahan
                const oldItem = lastTableData.find(
                    (item) => item.id === newItem.id,
                );

                if (JSON.stringify(newItem) !== JSON.stringify(oldItem)) {
                    // Ada perubahan, update row dengan animasi
                    const newRow = createTableRow(newItem);
                    existingRow.fadeOut(200, function () {
                        $(this).replaceWith(newRow);
                        newRow.hide().fadeIn(200);
                    });
                }
            } else {
                // Row baru, tambahkan
                const newRow = createTableRow(newItem);
                tbody.append(newRow);
                newRow.hide().fadeIn(200);
            }
        });

        // Hapus row yang sudah tidak ada
        tbody.find("tr").each(function () {
            const rowId = $(this).data("id");
            const stillExists = newData.find((item) => item.id === rowId);

            if (!stillExists) {
                $(this).fadeOut(200, function () {
                    $(this).remove();
                });
            }
        });

        showToast("Data telah diperbarui", "info");
    }

    /**
     * Membuat table row element
     * @param {Object} item - Spare part data object
     * @returns {jQuery} - Table row element
     */
    function createTableRow(item) {
        const statusClass =
            item.status === "safe" ? "status-safe" : "status-critical";
        const statusText = item.status === "safe" ? "Safe" : "Critical";

        const row = $("<tr>").attr("data-id", item.id);
        row.append($("<td>").text(item.part_code));
        row.append($("<td>").text(item.part_name));
        row.append($("<td>").text(item.current_stock));
        row.append($("<td>").text(item.minimum_stock));
        row.append(
            $("<td>").html(
                '<span class="status-badge ' +
                    statusClass +
                    '">' +
                    statusText +
                    "</span>",
            ),
        );
        row.append(
            $("<td>").html(
                '<button class="btn btn-primary btn-action" onclick="openUsageModal(' +
                    item.id +
                    ')">Use</button>',
            ),
        );

        return row;
    }

    // ========================================
    // FILTER FUNCTIONS
    // ========================================

    /**
     * Handle perubahan filter dan trigger AJAX call
     */
    function handleFilterChange() {
        currentFilters.search = $("#searchInput").val().trim();
        currentFilters.category = $("#categoryFilter").val();
        currentFilters.status = $("#statusFilter").val();

        fetchSparePartsData(false);
    }

    /**
     * Setup event listeners untuk filter
     */
    function initializeFilters() {
        // Text search dengan debounce
        $("#searchInput").on(
            "input",
            debounce(handleFilterChange, DEBOUNCE_DELAY),
        );

        // Dropdown filters tanpa debounce
        $("#categoryFilter, #statusFilter").on("change", handleFilterChange);

        // Retry button
        $("#retryBtn").on("click", function () {
            fetchSparePartsData(false);
        });
    }

    // ========================================
    // AUTO-REFRESH FUNCTION
    // ========================================

    /**
     * Setup auto-refresh interval
     */
    function startAutoRefresh() {
        autoRefreshTimer = setInterval(function () {
            // Cek apakah user sedang fokus di filter atau form
            const isUserInteracting =
                $("#searchInput").is(":focus") ||
                $("#categoryFilter").is(":focus") ||
                $("#statusFilter").is(":focus") ||
                $("#usageModal").is(":visible");

            // Jangan auto-refresh jika user sedang berinteraksi
            if (!isUserInteracting) {
                fetchSparePartsData(true);
            }
        }, AUTO_REFRESH_INTERVAL);
    }

    /**
     * Stop auto-refresh
     */
    function stopAutoRefresh() {
        if (autoRefreshTimer) {
            clearInterval(autoRefreshTimer);
            autoRefreshTimer = null;
        }
    }

    // ========================================
    // MODAL FUNCTIONS
    // ========================================

    /**
     * Open modal dan load data untuk select options
     */
    function openModal() {
        $("#usageModal").fadeIn(300);
        loadMachineOptions();
        loadSparePartOptions();
        clearForm();
    }

    /**
     * Close modal
     */
    function closeModal() {
        $("#usageModal").fadeOut(300);
        clearForm();
    }

    /**
     * Load machine options dengan search feature (simulasi)
     */
    function loadMachineOptions() {
        $.ajax({
            url: API_BASE_URL + "/machines",
            type: "GET",
            dataType: "json",
            success: function (response) {
                const select = $("#machineSelect");
                select
                    .empty()
                    .append('<option value="">-- Pilih Machine --</option>');

                if (response.data) {
                    response.data.forEach(function (machine) {
                        select.append(
                            $("<option>")
                                .val(machine.id)
                                .text(
                                    machine.machine_code +
                                        " - " +
                                        machine.machine_name,
                                ),
                        );
                    });
                }
            },
            error: function () {
                showToast("Gagal memuat data machine", "error");
            },
        });
    }

    /**
     * Load spare part options dengan search feature (simulasi)
     */
    function loadSparePartOptions() {
        $.ajax({
            url: API_BASE_URL + "/list",
            type: "GET",
            dataType: "json",
            success: function (response) {
                const select = $("#sparePartSelect");
                select
                    .empty()
                    .append('<option value="">-- Pilih Spare Part --</option>');

                if (response.data) {
                    response.data.forEach(function (part) {
                        select.append(
                            $("<option>")
                                .val(part.id)
                                .text(part.part_code + " - " + part.part_name),
                        );
                    });
                }
            },
            error: function () {
                showToast("Gagal memuat data spare part", "error");
            },
        });
    }

    /**
     * Clear form dan error messages
     */
    function clearForm() {
        $("#usageForm")[0].reset();
        $(".error-msg").text("").hide();
        $("#submitBtn").prop("disabled", false);
    }

    /**
     * Client-side validation
     * @returns {Boolean} - True jika valid
     */
    function validateForm() {
        let isValid = true;

        // Clear previous errors
        $(".error-msg").text("").hide();

        // Validate machine
        const machineId = $("#machineSelect").val();
        if (!machineId) {
            $("#machineError").text("Machine harus dipilih").show();
            isValid = false;
        }

        // Validate spare part
        const sparePartId = $("#sparePartSelect").val();
        if (!sparePartId) {
            $("#sparePartError").text("Spare part harus dipilih").show();
            isValid = false;
        }

        // Validate quantity
        const quantity = $("#quantityInput").val();
        if (!quantity) {
            $("#quantityError").text("Quantity harus diisi").show();
            isValid = false;
        } else if (isNaN(quantity) || parseFloat(quantity) <= 0) {
            $("#quantityError")
                .text("Quantity harus berupa angka positif lebih dari 0")
                .show();
            isValid = false;
        }

        // Validate notes
        const notes = $("#notesInput").val().trim();
        if (!notes) {
            $("#notesError").text("Notes harus diisi").show();
            isValid = false;
        }

        // Validate recorded by
        const recordedBy = $("#recordedByInput").val().trim();
        if (!recordedBy) {
            $("#recordedByError").text("Recorded by harus diisi").show();
            isValid = false;
        }

        return isValid;
    }

    /**
     * Submit form via AJAX
     * @param {Event} e - Submit event
     */
    function handleFormSubmit(e) {
        e.preventDefault();

        // Validate form
        if (!validateForm()) {
            showToast("Mohon lengkapi semua field dengan benar", "error");
            return;
        }

        // Prepare data
        const formData = {
            machine_id: parseInt($("#machineSelect").val()),
            spare_part_id: parseInt($("#sparePartSelect").val()),
            quantity_used: parseFloat($("#quantityInput").val()),
            notes: $("#notesInput").val().trim(),
            recorded_by: $("#recordedByInput").val().trim(),
        };

        // Disable submit button dan tampilkan loading
        $("#submitBtn").prop("disabled", true).text("Submitting...");
        $("#formLoading").show();

        // Submit via AJAX
        $.ajax({
            url: API_BASE_URL + "/usage/record",
            type: "POST",
            contentType: "application/json",
            data: JSON.stringify(formData),
            dataType: "json",
            success: function (response) {
                // Hide loading
                $("#formLoading").hide();
                $("#submitBtn").prop("disabled", false).text("Submit");

                // Show success message
                showToast(
                    response.message || "Data berhasil disimpan",
                    "success",
                );

                // Clear form
                clearForm();

                // Close modal
                closeModal();

                // Refresh table
                fetchSparePartsData(false);
            },
            error: function (xhr, status, error) {
                // Hide loading
                $("#formLoading").hide();
                $("#submitBtn").prop("disabled", false).text("Submit");

                // Handle error
                let errorMessage = "Terjadi kesalahan saat menyimpan data";

                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }

                    // Tampilkan error per field jika ada
                    if (xhr.responseJSON.errors) {
                        const errors = xhr.responseJSON.errors;

                        if (errors.machine_id) {
                            $("#machineError")
                                .text(
                                    Array.isArray(errors.machine_id)
                                        ? errors.machine_id[0]
                                        : errors.machine_id,
                                )
                                .show();
                        }
                        if (errors.spare_part_id) {
                            $("#sparePartError")
                                .text(
                                    Array.isArray(errors.spare_part_id)
                                        ? errors.spare_part_id[0]
                                        : errors.spare_part_id,
                                )
                                .show();
                        }
                        if (errors.quantity_used) {
                            $("#quantityError")
                                .text(
                                    Array.isArray(errors.quantity_used)
                                        ? errors.quantity_used[0]
                                        : errors.quantity_used,
                                )
                                .show();
                        }
                        if (errors.notes) {
                            $("#notesError")
                                .text(
                                    Array.isArray(errors.notes)
                                        ? errors.notes[0]
                                        : errors.notes,
                                )
                                .show();
                        }
                        if (errors.recorded_by) {
                            $("#recordedByError")
                                .text(
                                    Array.isArray(errors.recorded_by)
                                        ? errors.recorded_by[0]
                                        : errors.recorded_by,
                                )
                                .show();
                        }
                    }
                }

                // Show toast notification
                showToast(errorMessage, "error");
            },
        });
    }

    /**
     * Setup modal event listeners
     */
    function initializeModal() {
        // Open modal button
        $("#openModalBtn").on("click", openModal);

        // Close button
        $(".close").on("click", closeModal);

        // Cancel button
        $("#cancelBtn").on("click", closeModal);

        // Click outside modal to close
        $(window).on("click", function (e) {
            if ($(e.target).is("#usageModal")) {
                closeModal();
            }
        });

        // Form submit
        $("#usageForm").on("submit", handleFormSubmit);

        // Add search feature untuk select elements (simulasi)
        $("#machineSelect, #sparePartSelect").select2
            ? $("#machineSelect, #sparePartSelect").select2()
            : null;
    }

    // ========================================
    // INITIALIZATION
    // ========================================

    /**
     * Initialize dashboard ketika document ready
     */
    $(document).ready(function () {
        // Initialize filters
        initializeFilters();

        // Initialize modal
        initializeModal();

        // Load initial data
        fetchSparePartsData(false);

        // Start auto-refresh
        startAutoRefresh();

        console.log("Dashboard initialized successfully");
    });

    // ========================================
    // GLOBAL FUNCTIONS (untuk dipanggil dari HTML)
    // ========================================

    /**
     * Open modal untuk spare part tertentu (dipanggil dari button Use)
     * @param {Number} sparePartId - ID dari spare part
     */
    window.openUsageModal = function (sparePartId) {
        openModal();

        // Pre-select spare part jika ada
        if (sparePartId) {
            $("#sparePartSelect").val(sparePartId);
        }
    };
})(jQuery);
// Prepare data
