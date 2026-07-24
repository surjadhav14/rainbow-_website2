    </div><!-- /admin-content -->
  </main>
</div><!-- /admin-wrap -->

<div class="toast" id="toast"><i class="fas fa-check-circle"></i> <span id="toastMsg">Saved!</span></div>

<script>
// Sidebar toggle (mobile)
const sidebar = document.getElementById('sidebar');
const sbOverlay = document.getElementById('sbOverlay');
const topbarMenu = document.getElementById('topbarMenu');
const sbClose = document.getElementById('sbClose');
function openSidebar() { sidebar.classList.add('open'); sbOverlay.classList.add('open'); }
function closeSidebar() { sidebar.classList.remove('open'); sbOverlay.classList.remove('open'); }
if (topbarMenu) topbarMenu.addEventListener('click', openSidebar);
if (sbClose) sbClose.addEventListener('click', closeSidebar);
if (sbOverlay) sbOverlay.addEventListener('click', closeSidebar);

// Toast
function showToast(msg, type='success') {
  const t = document.getElementById('toast');
  document.getElementById('toastMsg').textContent = msg;
  t.className = 'toast show ' + type;
  setTimeout(() => t.classList.remove('show'), 3000);
}

// Confirm delete
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm)) e.preventDefault();
  });
});
</script>
</body>
</html>
