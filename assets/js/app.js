// JavaScript Native - Teman Setia Surabaya
document.addEventListener('DOMContentLoaded', () => {
    // Auto-hide alert setelah 4 detik
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(el => {
        setTimeout(() => {
            el.style.opacity = '0';
            el.style.transition = 'opacity 0.5s';
            setTimeout(() => el.remove(), 500);
        }, 4000);
    });
});
