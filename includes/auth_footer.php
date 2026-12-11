<?php
/**
 * ============================================================
 * WAVERESERVE — Shared Auth Shell Footer ("Lagoon Editorial")
 * ============================================================
 * Closes the credential card and wires the password visibility
 * toggles. Page-specific scripts can be passed as $authScripts
 * (raw HTML) and are emitted before </body>.
 * ============================================================
 */
?>
    </div>
  </main>
</div>

<script>
/* Prevent "Resubmit the form? (ERR_CACHE_MISS)" on Refresh / Back */
if (window.history && window.history.replaceState) {
  window.history.replaceState(null, '', window.location.href);
}
/* Any [data-pw-toggle] button reveals the field named by aria-controls. */
document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
  var input = document.getElementById(btn.getAttribute('aria-controls'));
  if (!input) return;
  btn.addEventListener('click', function () {
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    var icon = btn.querySelector('i');
    if (icon) icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    input.focus();
  });
});
</script>
<?= $authScripts ?? '' ?>
</body>
</html>
