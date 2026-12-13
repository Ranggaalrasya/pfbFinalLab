</main> <!-- penutup main-container -->

<!-- Footer bagian bawah halaman -->
<footer class="footer">
  <div class="footer-container">
    <div class="footer-left">
      <p class="footer-copy">DocHelp &copy; <?php echo date('Y'); ?></p>
      <p class="footer-tagline">Trusted Online Doctor Appointment &amp; Payment Platform</p>
    </div>
    <div class="footer-links">
      <a href="index.php">Home</a>
      <a href="doctors.php">Doctors</a>
      <?php if (isMember()): ?>
        <a href="book-appointment.php">Book Appointment</a>
        <a href="dashboard.php">Dashboard</a>
      <?php elseif (isAdmin()): ?>
        <a href="manage-doctors.php">Manage Doctors</a>
        <a href="manage-appointments.php">Appointments</a>
        <a href="manage-payments.php">Payments</a>
      <?php else: ?>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
      <?php endif; ?>
    </div>
  </div>
</footer>

<!-- Modal konfirmasi hapus custom -->
<div id="confirmModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle" hidden>
  <div class="modal-box">
    <div class="modal-header">
      <h3 id="confirmModalTitle" class="modal-title">Confirm Action</h3>
      <button type="button" class="modal-close" data-modal-close="confirmModal" aria-label="Close">&times;</button>
    </div>
    <p id="confirmModalMessage" class="modal-body-text">Are you sure you want to delete this item?</p>
    <div class="modal-actions">
      <button type="button" class="btn btn-outline" data-modal-close="confirmModal">Cancel</button>
      <a href="#" id="confirmModalAction" class="btn btn-danger">Confirm Delete</a>
    </div>
  </div>
</div>

<!-- Modal lightbox untuk pratinjau bukti pembayaran -->
<div id="lightboxModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="lightboxModalTitle" hidden>
  <div class="modal-box modal-box-lg">
    <div class="modal-header">
      <h3 id="lightboxModalTitle" class="modal-title">Payment Proof Preview</h3>
      <button type="button" class="modal-close" data-modal-close="lightboxModal" aria-label="Close">&times;</button>
    </div>
    <div class="lightbox-body">
      <img id="lightboxImg" src="" alt="Payment Proof" class="lightbox-img">
    </div>
    <div class="modal-actions">
      <a id="lightboxFullLink" href="#" target="_blank" rel="noopener" class="btn btn-outline">Open Full Image</a>
      <button type="button" class="btn btn-primary" data-modal-close="lightboxModal">Close</button>
    </div>
  </div>
</div>

<!-- Script JavaScript untuk interaksi & validasi UI -->
<script src="script.js"></script>
</body>
</html>
