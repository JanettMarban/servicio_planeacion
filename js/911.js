document.addEventListener('DOMContentLoaded', function () {
    const currentYear = new Date().getFullYear();
    document.getElementById('year-span').textContent = currentYear;
    document.getElementById('footer-year').textContent = currentYear;

    const links = document.querySelectorAll('a');
    links.forEach(link => {
        if (link.hostname !== window.location.hostname && link.hostname !== "") {
            link.setAttribute('target', '_blank');
        }
    });
});