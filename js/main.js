// ============================================
// UNIVOTE - MAIN JAVASCRIPT
// ============================================

// Hamburger nav toggle
const hamburger = document.getElementById('hamburger');
const navLinks = document.getElementById('navLinks');
if (hamburger && navLinks) {
  hamburger.addEventListener('click', () => {
    const isOpen = navLinks.classList.toggle('open');
    hamburger.setAttribute('aria-expanded', isOpen);
  });
  // Close nav on outside click
  document.addEventListener('click', (e) => {
    if (!hamburger.contains(e.target) && !navLinks.contains(e.target)) {
      navLinks.classList.remove('open');
    }
  });
}

// ============================================
// ANIMATED COUNTERS
// ============================================
function animateCounter(el, target, duration = 1500) {
  const start = performance.now();
  const startValue = 0;
  
  function update(time) {
    const elapsed = time - start;
    const progress = Math.min(elapsed / duration, 1);
    // Ease out cubic
    const eased = 1 - Math.pow(1 - progress, 3);
    const current = Math.round(startValue + (target - startValue) * eased);
    el.textContent = current.toLocaleString();
    if (progress < 1) requestAnimationFrame(update);
  }
  requestAnimationFrame(update);
}

// Intersection observer for counters
const counterEls = document.querySelectorAll('[data-count]');
if (counterEls.length > 0) {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting && !entry.target.dataset.animated) {
        entry.target.dataset.animated = 'true';
        animateCounter(entry.target, parseInt(entry.target.dataset.count));
      }
    });
  }, { threshold: 0.3 });
  counterEls.forEach(el => observer.observe(el));
}

// ============================================
// COUNTDOWN TIMER
// ============================================
const countdownEl = document.getElementById('countdown');
if (countdownEl) {
  const endDate = new Date(countdownEl.dataset.end).getTime();
  const daysEl = document.getElementById('days');
  const hoursEl = document.getElementById('hours');
  const minutesEl = document.getElementById('minutes');
  const secondsEl = document.getElementById('seconds');
  
  function updateCountdown() {
    const now = Date.now();
    const diff = endDate - now;
    
    if (diff <= 0) {
      if (daysEl) daysEl.textContent = '00';
      if (hoursEl) hoursEl.textContent = '00';
      if (minutesEl) minutesEl.textContent = '00';
      if (secondsEl) secondsEl.textContent = '00';
      return;
    }
    
    const days = Math.floor(diff / 86400000);
    const hours = Math.floor((diff % 86400000) / 3600000);
    const minutes = Math.floor((diff % 3600000) / 60000);
    const seconds = Math.floor((diff % 60000) / 1000);
    
    const pad = n => String(n).padStart(2, '0');
    if (daysEl) daysEl.textContent = pad(days);
    if (hoursEl) hoursEl.textContent = pad(hours);
    if (minutesEl) minutesEl.textContent = pad(minutes);
    if (secondsEl) secondsEl.textContent = pad(seconds);
  }
  
  updateCountdown();
  setInterval(updateCountdown, 1000);
}

// ============================================
// PASSWORD STRENGTH METER
// ============================================
const pwInput = document.getElementById('password');
const strengthEl = document.getElementById('passwordStrength');
if (pwInput && strengthEl) {
  pwInput.addEventListener('input', () => {
    const val = pwInput.value;
    let score = 0;
    const checks = {
      length: val.length >= 8,
      upper: /[A-Z]/.test(val),
      lower: /[a-z]/.test(val),
      number: /[0-9]/.test(val),
      special: /[^a-zA-Z0-9]/.test(val)
    };
    score = Object.values(checks).filter(Boolean).length;
    
    const labels = ['', 'Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'];
    const colors = ['', '#ef4444', '#f97316', '#eab308', '#22c55e', '#059669'];
    
    if (val.length === 0) { strengthEl.innerHTML = ''; return; }
    
    strengthEl.innerHTML = `
      <div style="display:flex;align-items:center;gap:8px;margin-top:4px;">
        ${[1,2,3,4,5].map(i => `<div style="height:4px;flex:1;border-radius:4px;background:${i<=score?colors[score]:'#e2e8f0'};transition:all .3s;"></div>`).join('')}
        <span style="font-size:.78rem;font-weight:600;color:${colors[score]};min-width:70px;">${labels[score]}</span>
      </div>
    `;
  });
}

// ============================================
// FORM VALIDATION (Register)
// ============================================
const registerForm = document.getElementById('registerForm');
if (registerForm) {
  registerForm.addEventListener('submit', (e) => {
    let valid = true;
    const clearErrors = () => registerForm.querySelectorAll('.client-error').forEach(el => el.remove());
    clearErrors();
    
    const showError = (field, msg) => {
      const el = document.getElementById(field);
      if (!el) return;
      el.classList.add('is-invalid');
      const err = document.createElement('div');
      err.className = 'field-error client-error';
      err.innerHTML = '⚠ ' + msg;
      el.parentNode.appendChild(err);
      valid = false;
    };
    
    const idx = document.getElementById('index_number')?.value.trim();
    if (idx) {
      const n = parseFloat(idx);
      if (isNaN(n) || n < 5230100800 || n > 5230100899) {
        showError('index_number', 'Index number must be between 5230100800 and 5230100899.');
      }
    }
    
    const pw = document.getElementById('password')?.value;
    const cpw = document.getElementById('confirm_password')?.value;
    if (pw && cpw && pw !== cpw) {
      showError('confirm_password', 'Passwords do not match.');
    }
    
    if (!valid) e.preventDefault();
  });
  
  // Remove invalid class on input
  registerForm.querySelectorAll('.form-control').forEach(el => {
    el.addEventListener('input', () => el.classList.remove('is-invalid'));
  });
}

// ============================================
// PROGRESS BARS ANIMATION (Results)
// ============================================
const progressFills = document.querySelectorAll('.progress-fill');
if (progressFills.length > 0) {
  const widths = Array.from(progressFills).map(el => el.style.width);
  progressFills.forEach(el => el.style.width = '0');
  
  const observer2 = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const idx = Array.from(progressFills).indexOf(entry.target);
        setTimeout(() => {
          entry.target.style.width = widths[idx];
        }, 200);
        observer2.unobserve(entry.target);
      }
    });
  });
  progressFills.forEach(el => observer2.observe(el));
}

// ============================================
// SCROLL REVEAL
// ============================================
const revealEls = document.querySelectorAll('.feature-card, .results-card, .announcement-card, .stat-card');
if (revealEls.length > 0) {
  revealEls.forEach((el, i) => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = `opacity .5s ease ${i * 0.07}s, transform .5s ease ${i * 0.07}s`;
  });
  
  const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.opacity = '1';
        entry.target.style.transform = 'translateY(0)';
        revealObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });
  revealEls.forEach(el => revealObserver.observe(el));
}

// ============================================
// AUTO-DISMISS ALERTS
// ============================================
document.querySelectorAll('.alert').forEach(alert => {
  if (alert.classList.contains('alert-success')) {
    setTimeout(() => {
      alert.style.transition = 'opacity .5s, max-height .5s';
      alert.style.opacity = '0';
      alert.style.maxHeight = '0';
      alert.style.overflow = 'hidden';
    }, 5000);
  }
});
