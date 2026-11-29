// validation.js – Client-side validation helpers

document.addEventListener('DOMContentLoaded', function () {

  // Password strength indicator
  const pwField = document.getElementById('password');
  const pwStrength = document.getElementById('passwordStrength');

  if (pwField && pwStrength) {
    pwField.addEventListener('input', function () {
      const val = pwField.value;
      let strength = 0;
      if (val.length >= 8) strength++;
      if (/[A-Z]/.test(val)) strength++;
      if (/[0-9]/.test(val)) strength++;
      if (/[^A-Za-z0-9]/.test(val)) strength++;

      const labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];
      const colors = ['', 'danger', 'warning', 'info', 'success'];
      pwStrength.textContent = strength > 0 ? 'Password strength: ' + labels[strength] : '';
      pwStrength.className   = 'form-text text-' + (colors[strength] || 'muted');
    });
  }

  // Confirm password match
  const pwConfirm = document.getElementById('confirm_password');
  if (pwField && pwConfirm) {
    function checkMatch() {
      if (pwConfirm.value && pwField.value !== pwConfirm.value) {
        pwConfirm.setCustomValidity('Passwords do not match.');
        pwConfirm.classList.add('is-invalid');
      } else {
        pwConfirm.setCustomValidity('');
        pwConfirm.classList.remove('is-invalid');
      }
    }
    pwConfirm.addEventListener('input', checkMatch);
    pwField.addEventListener('input', checkMatch);
  }

  // Capacity: enforce positive integer
  const capacityField = document.getElementById('capacity');
  if (capacityField) {
    capacityField.addEventListener('input', function () {
      const val = parseInt(this.value, 10);
      if (isNaN(val) || val < 1) {
        this.setCustomValidity('Capacity must be a positive whole number.');
      } else {
        this.setCustomValidity('');
      }
    });
  }
});
