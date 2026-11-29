// Main JavaScript functions

document.addEventListener('DOMContentLoaded', function () {

  // Mobile sidebar toggle
  const sidebar  = document.querySelector('.sidebar');
  const overlay  = document.querySelector('.sidebar-overlay');
  const toggleBtn = document.querySelector('.topbar-toggle');

  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', function () {
      sidebar.classList.toggle('sidebar-open');
      overlay && overlay.classList.toggle('active');
    });
  }
  if (overlay) {
    overlay.addEventListener('click', function () {
      sidebar && sidebar.classList.remove('sidebar-open');
      overlay.classList.remove('active');
    });
  }

  // Auto-dismiss alerts after 5 seconds
  document.querySelectorAll('.alert.fade.show').forEach(function (alert) {
    setTimeout(function () {
      const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
      bsAlert && bsAlert.close();
    }, 5000);
  });

  // Confirmation dialogs
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      const message = el.dataset.confirm || 'Are you sure you want to proceed?';
      if (!confirm(message)) e.preventDefault();
    });
  });

  // Workshop time validation (end > start)
  const startTimeInput = document.getElementById('start_time');
  const endTimeInput   = document.getElementById('end_time');
  if (startTimeInput && endTimeInput) {
    endTimeInput.addEventListener('change', validateTimes);
    startTimeInput.addEventListener('change', validateTimes);
  }
  function validateTimes() {
    if (!startTimeInput.value || !endTimeInput.value) return;
    if (endTimeInput.value <= startTimeInput.value) {
      endTimeInput.setCustomValidity('End time must be later than start time.');
      endTimeInput.classList.add('is-invalid');
    } else {
      endTimeInput.setCustomValidity('');
      endTimeInput.classList.remove('is-invalid');
    }
  }

  // Bootstrap form validation
  document.querySelectorAll('.needs-validation').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    }, false);
  });

  // Password visibility toggle
  document.querySelectorAll('.toggle-password').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = this.dataset.target;
      const input    = document.getElementById(targetId);
      if (!input) return;
      const isPassword = input.type === 'password';
      input.type = isPassword ? 'text' : 'password';
      const icon = this.querySelector('i');
      if (icon) {
        icon.classList.toggle('bi-eye', !isPassword);
        icon.classList.toggle('bi-eye-slash', isPassword);
      }
    });
  });

});
