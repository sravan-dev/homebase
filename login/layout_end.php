  </div></div><!-- /content-wrap -->

  <footer class="main-footer">
    <?= htmlspecialchars($appName ?? 'Homebase') ?> Admin &copy; <?= date('Y') ?> &nbsp;·&nbsp; All rights reserved
  </footer>
</div><!-- /main-wrap -->

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('sidebarOverlay').classList.toggle('show');
}
</script>
</body>
</html>
