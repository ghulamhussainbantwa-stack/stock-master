$(document).ready(function () {
    // Top Navbar Toggle
    $('#sidebarCollapse').on('click', function () {
        $('#sidebar').toggleClass('collapsed');
        $('#content').toggleClass('expanded');
    });

    // Dark Mode Toggle Logic
    const themeToggleButton = $('#theme-toggle');
    const htmlElement = $('html');
    const iconElement = themeToggleButton.find('i');

    const currentTheme = localStorage.getItem('theme') || 'dark'; // default to dark
    setTheme(currentTheme);

    themeToggleButton.on('click', function () {
        const newTheme = htmlElement.attr('data-bs-theme') === 'dark' ? 'light' : 'dark';
        setTheme(newTheme);
    });

    function setTheme(theme) {
        htmlElement.attr('data-bs-theme', theme);
        localStorage.setItem('theme', theme);
        if (theme === 'dark') {
            iconElement.removeClass('fa-moon').addClass('fa-sun');
        } else {
            iconElement.removeClass('fa-sun').addClass('fa-moon');
        }
        // Redraw charts if they exist (Chart.js instance)
        if (typeof window.salesChart !== 'undefined') {
            updateChartTheme(theme);
        }
    }

    // Initialize Tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Globally strictly prevent negative numbers on all number inputs
    $(document).on('input', 'input[type="number"]', function () {
        if ($(this).val() < 0) {
            $(this).val(Math.abs($(this).val()));
        }
    });

    // Prevent typing the minus sign (-) or 'e' character
    $(document).on('keydown', 'input[type="number"]', function (e) {
        if (e.key === '-' || e.key === 'e' || e.key === 'E') {
            e.preventDefault();
        }
    });

    // Ensure all number inputs have min="0"
    $('input[type="number"]').each(function() {
        if (!$(this).attr('min')) {
            $(this).attr('min', '0');
        }
    });
});

// SweetAlert Helper Function
function confirmDelete(url, message = "You won't be able to revert this!") {
    Swal.fire({
        title: 'Are you sure?',
        text: message,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = url;
        }
    });
}

// Global AJAX Setup for loading overlay
$(document).ajaxStart(function () {
    $('#loadingOverlay').css('display', 'flex');
});
$(document).ajaxStop(function () {
    $('#loadingOverlay').hide();
});

// Animate Numbers functionality
function animateValue(obj, start, end, duration) {
    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        obj.innerHTML = Math.floor(progress * (end - start) + start);
        if (progress < 1) {
            window.requestAnimationFrame(step);
        } else {
            // Apply formatting if needed (e.g., currency)
            if ($(obj).data('currency')) {
                obj.innerHTML = '₹' + parseInt(end).toLocaleString('en-IN');
            } else {
                obj.innerHTML = end;
            }
        }
    };
    window.requestAnimationFrame(step);
}

$('.animate-number').each(function() {
    let target = $(this).data('target');
    animateValue(this, 0, target, 1500);
});
