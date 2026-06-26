    </div>
    <!-- End Content Area -->

    <?php if (!isset($hide_footer) || !$hide_footer): ?>
    <footer class="footer-bar mt-auto">
        &copy; <?= date('Y'); ?> SMS (School Management System). <br> Powered by <a href="https://www.instagram.com/afweb.id" target="_blank">afweb.id</a>
    </footer>
    <?php endif; ?>
</div>
<!-- End Main Content Wrapper -->
</div> <!-- End d-flex -->

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<!-- DataTables Buttons JS -->
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

<script>
    $(document).ready(function() {
        // Matikan popup alert error DataTables
        $.fn.dataTable.ext.errMode = 'none';
        
        // Inisialisasi DataTables untuk semua tabel dengan class 'table' (kecuali yang memiliki class no-datatable)
        var table = $('.table:not(.no-datatable)').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
            },
            "lengthMenu": [ [10, 25, 50, 100, -1], [10, 25, 50, 100, "Semua"] ],
            "pageLength": 10,
            "ordering": true,
            "info": true,
            "autoWidth": false,
            "columnDefs": [
                { "orderable": false, "targets": "no-sort" }
            ],
            "dom": "<'row mb-3'<'col-md-6'l><'col-md-6'f>>" +
                   "<'row'<'col-sm-12'tr>>" +
                   "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
        });

        // Handler global untuk Hapus Massal (Bulk Delete Checkbox)
        if ($('#check-all').length) {
            // Ketika Check All di-klik
            $('#check-all').on('click', function() {
                var rows = table.rows({ 'search': 'applied' }).nodes();
                $('input.row-checkbox', rows).prop('checked', this.checked);
                updateSelectedIds(table);
            });

            // Ketika individual checkbox di-klik (menggunakan event delegation agar bekerja di semua halaman DataTables)
            $('.table').on('change', 'input.row-checkbox', function() {
                if (!this.checked) {
                    var el = $('#check-all').get(0);
                    if (el) {
                        el.checked = false;
                    }
                }
                updateSelectedIds(table);
            });

            // Jalankan inisialisasi awal (jika browser me-remember state checkbox)
            updateSelectedIds(table);
        }
    });

    function updateSelectedIds(table) {
        var ids = [];
        table.$('input.row-checkbox:checked').each(function() {
            ids.push($(this).val());
        });
        $('#selected-ids').val(ids.join(','));
        $('#selected-count').text(ids.length);
        if (ids.length > 0) {
            $('#form-bulk-delete').show();
        } else {
            $('#form-bulk-delete').hide();
        }
    }
</script>
</body>
</html>
