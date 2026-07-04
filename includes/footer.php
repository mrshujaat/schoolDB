  </div><!-- /.content-area -->
</div><!-- /#main -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function(){
    if ($('.dt-table').length) {
        $('.dt-table').DataTable({
            pageLength: 20,
            language:{ search:'<i class="fa fa-search"></i>', searchPlaceholder:'Search...' }
        });
    }
});
function confirmDelete(url, name) {
    if(confirm('Delete ' + name + '? This cannot be undone.')) {
        window.location = url;
    }
}
</script>
</body>
</html>
