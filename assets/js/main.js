// Main JavaScript for Car Rental System

document.addEventListener('DOMContentLoaded', function() {
    
    // Initialize theme
    initializeTheme();
    
    // Initialize components
    initializeBackToTop();
    initializeNewsletterForm();
    initializeDatePickers();
    initializeCarFilters();
    initializeImageGallery();
    initializeFormValidation();
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            if (alert.classList.contains('alert-dismissible')) {
                const bsAlert = new mdb.Alert(alert);
                bsAlert.close();
            }
        });
    }, 5000);
});

// Theme Management
function initializeTheme() {
    const themeToggle = document.getElementById('theme-toggle');
    const themeIcon = document.getElementById('theme-icon');
    const currentTheme = localStorage.getItem('theme') || 'light';
    
    // Set initial theme
    document.documentElement.setAttribute('data-theme', currentTheme);
    updateThemeIcon(currentTheme);
    
    // Theme toggle event
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
        });
    }
}

function updateThemeIcon(theme) {
    const themeIcon = document.getElementById('theme-icon');
    if (themeIcon) {
        themeIcon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }
}

// Back to Top Button
function initializeBackToTop() {
    const backToTopBtn = document.getElementById('back-to-top');
    
    if (backToTopBtn) {
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                backToTopBtn.style.display = 'block';
            } else {
                backToTopBtn.style.display = 'none';
            }
        });
        
        backToTopBtn.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
}

// Newsletter Form
function initializeNewsletterForm() {
    const newsletterForm = document.getElementById('newsletter-form');
    
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = this.querySelector('input[type="email"]').value;
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<span class="loading-spinner"></span> Subscribing...';
            submitBtn.disabled = true;
            
            // Simulate API call
            setTimeout(function() {
                showAlert('success', 'Thank you for subscribing to our newsletter!');
                newsletterForm.reset();
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 2000);
        });
    }
}

// Date Pickers
function initializeDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    const today = new Date().toISOString().split('T')[0];
    
    dateInputs.forEach(function(input) {
        input.min = today;
        
        // Set pickup date change handler
        if (input.name === 'pickup_date') {
            input.addEventListener('change', function() {
                const returnDateInput = document.querySelector('input[name="return_date"]');
                if (returnDateInput) {
                    returnDateInput.min = this.value;
                    if (returnDateInput.value && returnDateInput.value < this.value) {
                        returnDateInput.value = this.value;
                    }
                }
                calculateTotalDays();
            });
        }
        
        // Set return date change handler
        if (input.name === 'return_date') {
            input.addEventListener('change', function() {
                calculateTotalDays();
            });
        }
    });
}

// Calculate total days and price
function calculateTotalDays() {
    const pickupDate = document.querySelector('input[name="pickup_date"]');
    const returnDate = document.querySelector('input[name="return_date"]');
    const pricePerDay = document.querySelector('[data-price-per-day]');
    
    if (pickupDate && returnDate && pickupDate.value && returnDate.value) {
        const pickup = new Date(pickupDate.value);
        const returnD = new Date(returnDate.value);
        const timeDiff = returnD.getTime() - pickup.getTime();
        const daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24));
        
        if (daysDiff > 0) {
            const totalDaysElement = document.getElementById('total-days');
            if (totalDaysElement) {
                totalDaysElement.textContent = daysDiff;
            }
            
            if (pricePerDay) {
                const price = parseFloat(pricePerDay.dataset.pricePerDay);
                const subtotal = price * daysDiff;
                const tax = subtotal * 0.18; // 18% GST
                const total = subtotal + tax;
                
                updatePricingSummary(daysDiff, price, subtotal, tax, total);
            }
        }
    }
}

function updatePricingSummary(days, pricePerDay, subtotal, tax, total) {
    const elements = {
        'rental-days': days,
        'price-per-day': '₹' + pricePerDay.toFixed(2),
        'subtotal-amount': '₹' + subtotal.toFixed(2),
        'tax-amount': '₹' + tax.toFixed(2),
        'total-amount': '₹' + total.toFixed(2)
    };
    
    Object.keys(elements).forEach(function(id) {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = elements[id];
        }
    });
}

// Car Filters
function initializeCarFilters() {
    const filterForm = document.getElementById('car-filters');
    const sortSelect = document.getElementById('sort-cars');
    
    if (filterForm) {
        const filterInputs = filterForm.querySelectorAll('input, select');
        
        filterInputs.forEach(function(input) {
            input.addEventListener('change', function() {
                applyFilters();
            });
        });
    }
    
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            applyFilters();
        });
    }
}

function applyFilters() {
    const formData = new FormData(document.getElementById('car-filters'));
    const sortValue = document.getElementById('sort-cars')?.value;
    
    if (sortValue) {
        formData.append('sort', sortValue);
    }
    
    // Show loading state
    showLoadingState();
    
    // Build query string
    const params = new URLSearchParams(formData);
    const currentUrl = new URL(window.location);
    currentUrl.search = params.toString();
    
    // Update URL and reload
    window.history.pushState({}, '', currentUrl);
    location.reload();
}

function showLoadingState() {
    const carGrid = document.getElementById('car-grid');
    if (carGrid) {
        carGrid.innerHTML = '<div class="col-12 text-center py-5"><div class="loading-spinner"></div><p class="mt-3">Loading cars...</p></div>';
    }
}

// Image Gallery
function initializeImageGallery() {
    const galleryImages = document.querySelectorAll('.gallery-image');
    
    galleryImages.forEach(function(image) {
        image.addEventListener('click', function() {
            const src = this.src;
            const alt = this.alt;
            
            // Create modal
            const modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.innerHTML = `
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">${alt}</h5>
                            <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
                        </div>
                        <div class="modal-body text-center">
                            <img src="${src}" alt="${alt}" class="img-fluid">
                        </div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            const bsModal = new mdb.Modal(modal);
            bsModal.show();
            
            // Remove modal after hiding
            modal.addEventListener('hidden.mdb.modal', function() {
                document.body.removeChild(modal);
            });
        });
    });
}

// Form Validation
function initializeFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        });
    });
    
    // Custom validation for specific fields
    const emailInputs = document.querySelectorAll('input[type="email"]');
    emailInputs.forEach(function(input) {
        input.addEventListener('blur', function() {
            validateEmail(this);
        });
    });
    
    const phoneInputs = document.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(function(input) {
        input.addEventListener('blur', function() {
            validatePhone(this);
        });
    });
}

function validateEmail(input) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const isValid = emailRegex.test(input.value);
    
    if (!isValid && input.value) {
        input.setCustomValidity('Please enter a valid email address');
    } else {
        input.setCustomValidity('');
    }
}

function validatePhone(input) {
    const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
    const isValid = phoneRegex.test(input.value.replace(/\s/g, ''));
    
    if (!isValid && input.value) {
        input.setCustomValidity('Please enter a valid phone number');
    } else {
        input.setCustomValidity('');
    }
}

// Utility Functions
function showAlert(type, message) {
    const alertContainer = document.createElement('div');
    alertContainer.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertContainer.style.cssText = 'top: 100px; right: 20px; z-index: 9999; min-width: 300px;';
    alertContainer.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-circle' : 'info-circle'} me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertContainer);
    
    // Auto remove after 5 seconds
    setTimeout(function() {
        if (alertContainer.parentNode) {
            alertContainer.parentNode.removeChild(alertContainer);
        }
    }, 5000);
}

function formatCurrency(amount) {
    return '₹' + parseFloat(amount).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Search functionality
function initializeSearch() {
    const searchInput = document.getElementById('search-input');
    
    if (searchInput) {
        const debouncedSearch = debounce(function(query) {
            performSearch(query);
        }, 300);
        
        searchInput.addEventListener('input', function() {
            debouncedSearch(this.value);
        });
    }
}

function performSearch(query) {
    if (query.length < 2) return;
    
    // Implement search logic here
    console.log('Searching for:', query);
}

// Booking form enhancements
function initializeBookingForm() {
    const bookingForm = document.getElementById('booking-form');
    
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validate form
            if (!this.checkValidity()) {
                this.classList.add('was-validated');
                return;
            }
            
            // Show confirmation modal
            showBookingConfirmation();
        });
    }
}

function showBookingConfirmation() {
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Booking</h5>
                    <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Please review your booking details before proceeding to payment.</p>
                    <div id="booking-summary"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="proceedToPayment()">Proceed to Payment</button>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    const bsModal = new mdb.Modal(modal);
    bsModal.show();
    
    // Remove modal after hiding
    modal.addEventListener('hidden.mdb.modal', function() {
        document.body.removeChild(modal);
    });
}

function proceedToPayment() {
    // Implement payment processing
    showAlert('info', 'Redirecting to payment gateway...');
    
    // Submit the actual form
    setTimeout(function() {
        document.getElementById('booking-form').submit();
    }, 1000);
}

// Initialize additional features when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    initializeSearch();
    initializeBookingForm();
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-mdb-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new mdb.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-mdb-toggle="popover"]'));
    popoverTriggerList.map(function(popoverTriggerEl) {
        return new mdb.Popover(popoverTriggerEl);
    });
});

// Service Worker Registration (for PWA features)
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('/sw.js')
            .then(function(registration) {
                console.log('ServiceWorker registration successful');
            })
            .catch(function(err) {
                console.log('ServiceWorker registration failed');
            });
    });
}

// Enhanced UI Animations
function initializeAnimations() {
    // Intersection Observer for fade-in animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in-up');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    // Observe elements for animation
    document.querySelectorAll('.car-card, .stat-card, .testimonial-card').forEach(el => {
        observer.observe(el);
    });
}

// Enhanced Loading States
function showLoading(element) {
    const originalContent = element.innerHTML;
    element.innerHTML = '<div class="loading-spinner mx-auto"></div>';
    element.disabled = true;
    
    return function hideLoading() {
        element.innerHTML = originalContent;
        element.disabled = false;
    };
}

// Smooth Page Transitions
function initializePageTransitions() {
    // Add loading overlay for page transitions
    const links = document.querySelectorAll('a[href^="/"]:not([target="_blank"])');
    
    links.forEach(link => {
        link.addEventListener('click', function(e) {
            if (this.hostname === window.location.hostname) {
                document.body.style.opacity = '0.8';
                document.body.style.transition = 'opacity 0.3s ease';
            }
        });
    });
}

// Enhanced Form Interactions
function enhanceFormInteractions() {
    // Floating labels effect
    const formGroups = document.querySelectorAll('.form-floating');
    
    formGroups.forEach(group => {
        const input = group.querySelector('input, select, textarea');
        const label = group.querySelector('label');
        
        if (input && label) {
            input.addEventListener('focus', () => {
                label.style.transform = 'translateY(-1.5rem) scale(0.85)';
                label.style.color = 'var(--primary-color)';
            });
            
            input.addEventListener('blur', () => {
                if (!input.value) {
                    label.style.transform = '';
                    label.style.color = '';
                }
            });
        }
    });
}

// Enhanced Car Card Interactions
function enhanceCarCards() {
    const carCards = document.querySelectorAll('.car-card');
    
    carCards.forEach(card => {
        // Add ripple effect on click
        card.addEventListener('click', function(e) {
            const ripple = document.createElement('div');
            ripple.classList.add('ripple');
            
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
        
        // Enhanced hover effects
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = '';
        });
    });
}

// Initialize enhanced features
document.addEventListener('DOMContentLoaded', function() {
    initializeAnimations();
    initializePageTransitions();
    enhanceFormInteractions();
    enhanceCarCards();
});

// Add CSS for ripple effect
const rippleCSS = `
.ripple {
    position: absolute;
    border-radius: 50%;
    background: rgba(18, 102, 241, 0.3);
    transform: scale(0);
    animation: ripple-animation 0.6s linear;
    pointer-events: none;
}

@keyframes ripple-animation {
    to {
        transform: scale(4);
        opacity: 0;
    }
}
`;

// Inject ripple CSS
const style = document.createElement('style');
style.textContent = rippleCSS;
document.head.appendChild(style);
