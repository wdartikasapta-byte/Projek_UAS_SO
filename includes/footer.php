        </div><!-- /.page-body -->
    </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebarOverlay');
const toggleBtn = document.getElementById('sidebarToggle');

function openSidebar() {
    sidebar.classList.add('show');
    overlay.classList.add('show');
}
function closeSidebar() {
    sidebar.classList.remove('show');
    overlay.classList.remove('show');
}
if (toggleBtn) toggleBtn.addEventListener('click', () => {
    sidebar.classList.contains('show') ? closeSidebar() : openSidebar();
});
if (overlay) overlay.addEventListener('click', closeSidebar);
</script>
</body>
</html>
