const themeToggle = document.querySelector('[data-theme-toggle]');
const syncThemeIcon = () => {
  if (themeToggle) {
    themeToggle.textContent = document.documentElement.getAttribute('data-theme') === 'dark' ? '☀️' : '🌙';
  }
};

syncThemeIcon();

themeToggle?.addEventListener('click', () => {
  const dark = document.documentElement.getAttribute('data-theme') === 'dark';
  if (dark) {
    document.documentElement.removeAttribute('data-theme');
    localStorage.setItem('theme', 'light');
  } else {
    document.documentElement.setAttribute('data-theme', 'dark');
    localStorage.setItem('theme', 'dark');
  }
  syncThemeIcon();
});

document.querySelector('[data-menu-toggle]')?.addEventListener('click', () => {
  document.querySelector('[data-menu]')?.classList.toggle('open');
});

document.querySelectorAll('[data-auth-tab]').forEach((tabButton) => {
  tabButton.addEventListener('click', () => {
    const target = tabButton.getAttribute('data-auth-tab');
    document.querySelectorAll('[data-auth-tab]').forEach((button) => {
      button.classList.toggle('active', button === tabButton);
    });
    document.querySelectorAll('[data-auth-panel]').forEach((panel) => {
      panel.classList.toggle('active', panel.getAttribute('data-auth-panel') === target);
    });
  });
});

const carousel = document.querySelector('[data-carousel]');
if (carousel) {
  const slides = Array.from(carousel.querySelectorAll('[data-slide]'));
  const dots = Array.from(carousel.querySelectorAll('[data-carousel-dot]'));
  let currentSlide = 0;

  const showSlide = (index) => {
    currentSlide = (index + slides.length) % slides.length;
    slides.forEach((slide, slideIndex) => {
      slide.classList.toggle('active', slideIndex === currentSlide);
    });
    dots.forEach((dot, dotIndex) => {
      dot.classList.toggle('active', dotIndex === currentSlide);
    });
  };

  carousel.querySelector('[data-carousel-prev]')?.addEventListener('click', () => showSlide(currentSlide - 1));
  carousel.querySelector('[data-carousel-next]')?.addEventListener('click', () => showSlide(currentSlide + 1));
  dots.forEach((dot, index) => dot.addEventListener('click', () => showSlide(index)));
  setInterval(() => showSlide(currentSlide + 1), 7000);
}
