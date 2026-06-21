const navToggle = document.querySelector('.nav-toggle');
const navMenu = document.getElementById('primary-navigation');

if (navToggle && navMenu) {
  navToggle.addEventListener('click', () => {
    const isExpanded = navToggle.getAttribute('aria-expanded') === 'true';
    navToggle.setAttribute('aria-expanded', String(!isExpanded));
    navMenu.classList.toggle('nav-open');
  });
}
