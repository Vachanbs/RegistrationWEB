$(function () {
  const form = $('#registrationForm');

  function setError(id, message) {
    const el = $(`.error[data-for="${id}"]`);
    el.text(message || '');
  }

  function validateEmail(v) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
  }

  function validatePhone(v) {
    return /^[+]?\d[\d\s-]{7,}$/.test(v);
  }

  $('#phone').on('input', function () {
    const v = $(this).val();
    const cleaned = v.replace(/[^\d+\s-]/g, '');
    if (cleaned !== v) $(this).val(cleaned);
  });

  form.on('submit', function (e) {
    let ok = true;

    const requiredIds = ['firstName','lastName','email','phone','dob','gender','address','city','state','zip','program','intake','agree'];
    requiredIds.forEach(id => setError(id, ''));

    requiredIds.forEach(id => {
      const input = $(`#${id}`);
      const val = input.is(':checkbox') ? input.is(':checked') : input.val();
      if (!val) {
        ok = false;
        setError(id, 'This field is required');
      }
    });

    const email = $('#email').val();
    if (email && !validateEmail(email)) {
      ok = false;
      setError('email', 'Enter a valid email');
    }

    const phone = $('#phone').val();
    if (phone && !validatePhone(phone)) {
      ok = false;
      setError('phone', 'Enter a valid phone number');
    }

    const zip = $('#zip').val();
    if (zip && !/^\w[\w\s-]{2,}$/.test(zip)) {
      ok = false;
      setError('zip', 'Enter a valid ZIP/PIN');
    }

    if (!ok) e.preventDefault();
  });
});
