// Function to toggle theme
function toggleTheme() {
    const body = document.body;
    const button = document.querySelector('.theme-toggle');

    // Toggle the dark theme class
    body.classList.toggle('dark-theme');

    // Update button icon
    if (body.classList.contains('dark-theme')) {
        button.textContent = '☀️'; // Light mode icon
        localStorage.setItem('theme', 'dark'); // Save preference
    } else {
        button.textContent = '🌙'; // Dark mode icon
        localStorage.setItem('theme', 'light'); // Save preference
    }
}

// Load saved theme on page load
window.addEventListener('DOMContentLoaded', () => {
    const savedTheme = localStorage.getItem('theme');
    const button = document.querySelector('.theme-toggle');

    if (savedTheme === 'dark') {
        document.body.classList.add('dark-theme');
        button.textContent = '☀️';
    } else {
        button.textContent = '🌙';
    }
});