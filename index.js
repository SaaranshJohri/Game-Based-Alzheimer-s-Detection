// index.js - session check for "Take MMSE Test" button

async function checkLogin(e) {
  if (e && typeof e.preventDefault === 'function') e.preventDefault();

  try {
    const res = await fetch('session_check.php', { cache: 'no-store' });
    if (!res.ok) throw new Error('Network response not ok: ' + res.status);
    const data = await res.json();

    if (data && data.loggedIn) {
      // user is logged in -> go to MMSE test
      window.location.href = 'mmse.html';
    } else {
      // not logged in -> ask user then redirect to login
      const go = confirm('You must be logged in to take the MMSE test. Go to login page now?');
      if (go) window.location.href = 'login.html';
    }
  } catch (err) {
    console.error('Session check error:', err);
    // fail-safe: redirect to login if session cannot be verified
    alert('Could not verify login status. Redirecting to login page.');
    window.location.href = 'login.html';
  }
}

// Attach handler to button(s) once DOM is ready
document.addEventListener('DOMContentLoaded', function () {
  const btn = document.querySelector('[data-action="take-mmse"]');
  if (btn) btn.addEventListener('click', checkLogin);
});
