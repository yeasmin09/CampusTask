/**
 * CampusTask — Modern Motion & UI Interaction Script
 * Midnight Navy + Champagne Gold Theme (Vanilla JS + IntersectionObserver)
 */

document.addEventListener('DOMContentLoaded', () => {
  const isTouchDevice = 'ontouchstart' in window || navigator.maxTouchPoints > 0;
  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1. Page Load Fade-in
  document.body.classList.add('page-entering');
  setTimeout(() => {
    document.body.classList.remove('page-entering');
  }, 400);

  // 2. Scroll Progress Bar & Sticky Navbar State
  const scrollProgress = document.getElementById('scrollProgress');
  const navbar = document.querySelector('.navbar');

  const handleScroll = () => {
    const scrollTop = window.scrollY || document.documentElement.scrollTop;
    const scrollHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    const progress = scrollHeight > 0 ? (scrollTop / scrollHeight) * 100 : 0;

    if (scrollProgress) {
      scrollProgress.style.width = `${progress}%`;
    }

    if (navbar) {
      if (scrollTop > 20) {
        navbar.classList.add('scrolled');
      } else {
        navbar.classList.remove('scrolled');
      }
    }
  };

  window.addEventListener('scroll', handleScroll, { passive: true });
  handleScroll();

  // 3. Mobile Hamburger Menu Toggle
  const hamburger = document.querySelector('.nav-hamburger') || document.querySelector('.navbar-toggle');
  const navMenu = document.querySelector('.nav-menu');

  if (hamburger && navMenu) {
    hamburger.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = navMenu.classList.toggle('open');
      hamburger.classList.toggle('active', isOpen);
      hamburger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      document.body.style.overflow = isOpen ? 'hidden' : '';
    });

    // Close when clicking outside
    document.addEventListener('click', (e) => {
      if (navMenu.classList.contains('open') && !navMenu.contains(e.target) && !hamburger.contains(e.target)) {
        navMenu.classList.remove('open');
        hamburger.classList.remove('active');
        hamburger.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
      }
    });

    // Close when clicking a link
    navMenu.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        navMenu.classList.remove('open');
        hamburger.classList.remove('active');
        hamburger.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
      });
    });
  }

  // 4. Scroll Reveal via IntersectionObserver
  const srElements = document.querySelectorAll('.sr, .ct-task-card, .ct-stat-card, .card-creative, .ct-glass-card');
  if ('IntersectionObserver' in window && !prefersReduced) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('revealed');
          observer.unobserve(entry.target);
        }
      });
    }, {
      root: null,
      threshold: 0.12,
      rootMargin: '0px 0px -40px 0px'
    });

    srElements.forEach((el, idx) => {
      if (!el.classList.contains('sr')) {
        el.classList.add('sr');
      }
      revealObserver.observe(el);
    });
  } else {
    srElements.forEach(el => el.classList.add('revealed'));
  }

  // 5. Stat Counter Count-up Animation
  const countElements = document.querySelectorAll('[data-count], .ct-stat-number, .stat-value');
  const animateCount = (el) => {
    if (el.dataset.counted === 'true') return;
    el.dataset.counted = 'true';

    const rawTarget = el.getAttribute('data-count') || el.innerText.replace(/[^0-9.]/g, '');
    const target = parseFloat(rawTarget);
    if (isNaN(target)) return;

    const prefix = el.innerText.match(/^[^\d]*/) ? el.innerText.match(/^[^\d]*/)[0] : '';
    const suffix = el.innerText.match(/[^\d]*$/) ? el.innerText.match(/[^\d]*$/)[0] : '';
    const isDecimal = rawTarget.includes('.');
    const duration = 1200;
    const startTime = performance.now();

    const updateCounter = (now) => {
      const elapsed = now - startTime;
      const progress = Math.min(elapsed / duration, 1);
      // easeOutExpo
      const ease = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);
      const current = target * ease;

      el.innerText = prefix + (isDecimal ? current.toFixed(1) : Math.floor(current)) + suffix;

      if (progress < 1) {
        requestAnimationFrame(updateCounter);
      } else {
        el.innerText = prefix + (isDecimal ? target.toFixed(1) : target) + suffix;
      }
    };

    requestAnimationFrame(updateCounter);
  };

  if ('IntersectionObserver' in window && !prefersReduced) {
    const countObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          animateCount(entry.target);
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.2 });

    countElements.forEach(el => countObserver.observe(el));
  } else {
    countElements.forEach(el => animateCount(el));
  }

  // 6. Mouse Parallax for Hero Art (Disabled on Touch)
  const heroArt = document.querySelector('.ct-hero-art') || document.querySelector('.hero-composition');
  if (heroArt && !isTouchDevice && !prefersReduced) {
    const parallaxItems = heroArt.querySelectorAll('[data-parallax-depth]');
    
    window.addEventListener('mousemove', (e) => {
      const rect = heroArt.getBoundingClientRect();
      // Check if hero is in or near viewport
      if (rect.bottom < 0 || rect.top > window.innerHeight) return;

      const centerX = rect.left + rect.width / 2;
      const centerY = rect.top + rect.height / 2;
      const deltaX = (e.clientX - centerX) / (window.innerWidth / 2);
      const deltaY = (e.clientY - centerY) / (window.innerHeight / 2);

      parallaxItems.forEach(item => {
        const depth = parseFloat(item.getAttribute('data-parallax-depth')) || 15;
        const moveX = deltaX * depth;
        const moveY = deltaY * depth;
        item.style.transform = `translate3d(${moveX}px, ${moveY}px, 0)`;
      });
    }, { passive: true });
  }

  // 7. Button Ripple Feedback
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.btn, .ct-pill, .btn-circle-gold');
    if (!btn) return;

    const rect = btn.getBoundingClientRect();
    const circle = document.createElement('span');
    const diameter = Math.max(rect.width, rect.height);
    const radius = diameter / 2;

    circle.style.width = circle.style.height = `${diameter}px`;
    circle.style.left = `${e.clientX - rect.left - radius}px`;
    circle.style.top = `${e.clientY - rect.top - radius}px`;
    circle.classList.add('ripple-circle');

    const existingRipple = btn.querySelector('.ripple-circle');
    if (existingRipple) existingRipple.remove();

    btn.appendChild(circle);
    setTimeout(() => circle.remove(), 650);
  });

  // 8. Form Submit Loading Feedback (Visual spinner only, never block submit)
  document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', () => {
      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.classList.add('btn-loading');
      }
    });
  });

  // 9. Password Visibility Toggle
  document.querySelectorAll('.password-toggle, .toggle-password').forEach(toggle => {
    toggle.addEventListener('click', function(e) {
      e.preventDefault();
      const targetId = this.dataset.target || 'password';
      const input = document.getElementById(targetId) || this.closest('.form-group, .input-group')?.querySelector('input[type="password"], input[type="text"]');
      if (!input) return;

      if (input.type === 'password') {
        input.type = 'text';
        this.innerHTML = '👁️';
        this.setAttribute('aria-label', 'Hide password');
        this.classList.add('active');
      } else {
        input.type = 'password';
        this.innerHTML = '👁️‍🗨️';
        this.setAttribute('aria-label', 'Show password');
        this.classList.remove('active');
      }
    });
  });

  // 10. Toast Notification System (Auto-dismiss 4s, Progress Bar, Close)
  const flashAlerts = document.querySelectorAll('.flash-alert');
  let toastContainer = document.querySelector('.toast-container');

  if (flashAlerts.length > 0) {
    if (!toastContainer) {
      toastContainer = document.createElement('div');
      toastContainer.className = 'toast-container';
      document.body.appendChild(toastContainer);
    }

    flashAlerts.forEach(alert => {
      // Create new toast element
      const toast = document.createElement('div');
      const isSuccess = alert.classList.contains('flash-success');
      const isError = alert.classList.contains('flash-error') || alert.classList.contains('flash-danger');
      const toastType = isSuccess ? 'success' : isError ? 'error' : 'info';

      toast.className = `ct-toast ct-toast--${toastType}`;
      
      const icon = isSuccess ? '✓' : isError ? '✕' : 'ℹ';
      const message = alert.innerText.trim();

      toast.innerHTML = `
        <span style="font-weight:700; font-size:1.1rem; color:${isSuccess ? '#10B981' : isError ? '#EF4444' : 'var(--gold)'};">${icon}</span>
        <div style="flex:1;">${message}</div>
        <button class="ct-toast-close" aria-label="Close notification">&times;</button>
        <div class="ct-toast-progress"></div>
      `;

      // Hide inline original alert to prevent duplication
      alert.style.display = 'none';
      toastContainer.appendChild(toast);

      // Dismiss handler
      const dismiss = () => {
        toast.classList.add('dismissing');
        setTimeout(() => toast.remove(), 350);
      };

      const closeBtn = toast.querySelector('.ct-toast-close');
      if (closeBtn) closeBtn.addEventListener('click', dismiss);

      // Auto dismiss after 4 seconds
      const timer = setTimeout(dismiss, 4000);

      // Pause on hover
      toast.addEventListener('mouseenter', () => {
        clearTimeout(timer);
        const bar = toast.querySelector('.ct-toast-progress');
        if (bar) bar.style.animationPlayState = 'paused';
      });
      toast.addEventListener('mouseleave', () => {
        setTimeout(dismiss, 1500);
      });
    });
  }

  // 11. Smooth Page Transitions for Internal Links
  if (!prefersReduced) {
    document.querySelectorAll('a[href]').forEach(link => {
      const href = link.getAttribute('href');
      // Only internal navigation, avoid hashes, mailto, downloads, new tabs, js
      if (
        !href ||
        href.startsWith('#') ||
        href.startsWith('javascript:') ||
        href.startsWith('mailto:') ||
        href.startsWith('tel:') ||
        link.target === '_blank' ||
        link.hasAttribute('download')
      ) {
        return;
      }

      link.addEventListener('click', (e) => {
        // Allow middle clicks / cmd clicks / already handled clicks
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.defaultPrevented) return;
        
        // Don't intercept if link is confirm dialog or custom click
        if (link.dataset.confirm && !confirm(link.dataset.confirm)) {
          e.preventDefault();
          return;
        }

        e.preventDefault();
        document.body.classList.add('page-leaving');
        setTimeout(() => {
          window.location.href = href;
        }, 180);
      });
    });
  }
});
