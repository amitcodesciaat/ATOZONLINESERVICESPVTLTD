// ===== NAVBAR SCROLL =====
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => {
  navbar.classList.toggle('scrolled', window.scrollY > 30);
});

// ===== HAMBURGER MENU =====
const hamburger = document.getElementById('hamburger');
const navLinks = document.getElementById('navLinks');
hamburger.addEventListener('click', () => {
  navLinks.classList.toggle('open');
  hamburger.classList.toggle('active');
});
document.querySelectorAll('.nav-links a').forEach(link => {
  link.addEventListener('click', () => {
    navLinks.classList.remove('open');
    hamburger.classList.remove('active');
  });
});

// ===== FAQ ACCORDION =====
document.querySelectorAll('.faq-question').forEach(btn => {
  btn.addEventListener('click', () => {
    const item = btn.closest('.faq-item');
    const isOpen = item.classList.contains('open');
    document.querySelectorAll('.faq-item').forEach(i => i.classList.remove('open'));
    if (!isOpen) item.classList.add('open');
  });
});

// ===== CONTACT FORM =====
const form = document.getElementById('contactForm');
const formSuccess = document.getElementById('formSuccess');

if (form) {
  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const btn = form.querySelector('button[type="submit"]');
    btn.textContent = 'Sending...';
    btn.disabled = true;

    const data = new FormData(form);

    // Build absolute URL so it works on both localhost and live server
    const phpUrl = window.location.origin + window.location.pathname.replace(/\/[^/]*$/, '/') + 'contact.php';

    try {
      const res = await fetch(phpUrl, {
        method: 'POST',
        body: data
      });

      // Check if server returned a valid response
      if (!res.ok) {
        throw new Error('Server returned HTTP ' + res.status);
      }

      const text = await res.text();

      let json;
      try {
        json = JSON.parse(text);
      } catch (parseErr) {
        // PHP returned an error page instead of JSON — show it in console
        console.error('PHP response (not JSON):', text);
        throw new Error('PHP error — check browser console for details');
      }

      if (json.success) {
        form.reset();
        if (formSuccess) {
          formSuccess.style.display = 'block';
          setTimeout(() => formSuccess.style.display = 'none', 5000);
        }
      } else {
        // Show exact error message from PHP
        const errMsg = json.debug_errors
          ? json.debug_errors.join('\n')
          : (json.message || 'Unknown error');
        alert('Form error:\n\n' + errMsg);
        console.error('PHP errors:', json);
      }

    } catch (err) {
      // Real error — do NOT silently succeed
      alert('Could not send message.\n\nError: ' + err.message + '\n\nPlease check:\n1. XAMPP Apache is running\n2. File is in htdocs folder\n3. You opened via http://localhost/ not file://');
      console.error('Fetch error:', err);
    }

    btn.textContent = 'Send Message';
    btn.disabled = false;
  });
}

// ===== SCROLL REVEAL =====
const revealEls = document.querySelectorAll(
  '.service-card, .portfolio-card, .testimonial-card, .process-step, .value-item, .proof-item, .faq-item, .contact-item, .about-content, .about-img-frame'
);
revealEls.forEach(el => el.classList.add('reveal'));

const observer = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('visible');
      observer.unobserve(entry.target);
    }
  });
}, { threshold: 0.12 });

document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

// ===== TRUST BAR DUPLICATE FOR SEAMLESS SCROLL =====
const trustBarInner = document.querySelector('.trust-bar-inner');
if (trustBarInner) {
  trustBarInner.innerHTML += trustBarInner.innerHTML;
}

// ===== SMOOTH ACTIVE NAV =====
const sections = document.querySelectorAll('section[id]');
const navAnchorLinks = document.querySelectorAll('.nav-links a[href^="#"]');
window.addEventListener('scroll', () => {
  let current = '';
  sections.forEach(section => {
    if (window.scrollY >= section.offsetTop - 100) current = section.getAttribute('id');
  });
  navAnchorLinks.forEach(a => {
    a.style.color = a.getAttribute('href') === `#${current}` ? 'var(--blue-bright)' : '';
  });
});
