// assets/js/main.js - Kisan Setu Core Scripts

document.addEventListener('DOMContentLoaded', function() {
    // 1. Dark Theme Toggle Setup
    const themeToggleBtn = document.getElementById('theme-toggle-btn');
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function() {
            document.body.classList.toggle('dark-theme');
            const icon = themeToggleBtn.querySelector('i');
            
            if (document.body.classList.contains('dark-theme')) {
                localStorage.setItem('theme', 'dark');
                if (icon) {
                    icon.classList.remove('fa-moon');
                    icon.classList.add('fa-sun');
                }
            } else {
                localStorage.setItem('theme', 'light');
                if (icon) {
                    icon.classList.remove('fa-sun');
                    icon.classList.add('fa-moon');
                }
            }
        });
    }

    // Apply saved theme on load
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        document.body.classList.add('dark-theme');
        const icon = document.getElementById('theme-toggle-btn')?.querySelector('i');
        if (icon) {
            icon.classList.remove('fa-moon');
            icon.classList.add('fa-sun');
        }
    }

    // 2. FAQ Accordion Action
    const faqQuestions = document.querySelectorAll('.faq-question');
    faqQuestions.forEach(q => {
        q.addEventListener('click', function() {
            const item = this.parentElement;
            item.classList.toggle('active');
        });
    });

    // 3. Search Suggestions Autocomplete
    const searchInput = document.getElementById('search-input');
    const suggestionsBox = document.getElementById('search-suggestions');
    const categories = ['Tractors', 'Harvesters', 'Seed Drills', 'Cultivators', 'Rotavators', 'Threshers'];
    
    if (searchInput && suggestionsBox) {
        searchInput.addEventListener('input', function() {
            const val = this.value.toLowerCase();
            suggestionsBox.innerHTML = '';
            if (!val) {
                suggestionsBox.style.display = 'none';
                return;
            }

            const filtered = categories.filter(c => c.toLowerCase().includes(val));
            if (filtered.length > 0) {
                filtered.forEach(item => {
                    const li = document.createElement('li');
                    li.textContent = item;
                    li.addEventListener('click', function() {
                        searchInput.value = item;
                        suggestionsBox.style.display = 'none';
                    });
                    suggestionsBox.appendChild(li);
                });
                suggestionsBox.style.display = 'block';
            } else {
                suggestionsBox.style.display = 'none';
            }
        });

        document.addEventListener('click', function(e) {
            if (e.target !== searchInput) {
                suggestionsBox.style.display = 'none';
            }
        });
    }

    // 4. Dynamic Rental Cost Calculator (Machine Details Page & Checkout)
    const startDateInput = document.getElementById('start-date');
    const endDateInput = document.getElementById('end-date');
    const pricePerDayInput = document.getElementById('price-per-day');
    const totalDaysDisplay = document.getElementById('total-days-display');
    const totalCostDisplay = document.getElementById('total-cost-display');
    const totalCostInput = document.getElementById('total-cost-input');

    function calculateCost() {
        if (startDateInput && endDateInput && startDateInput.value && endDateInput.value) {
            const start = new Date(startDateInput.value);
            const end = new Date(endDateInput.value);
            const price = parseFloat(pricePerDayInput.value) || 0;

            const timeDiff = end.getTime() - start.getTime();
            const days = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1; // inclusive of start day

            if (days > 0) {
                const total = days * price;
                if (totalDaysDisplay) totalDaysDisplay.textContent = days + " day(s)";
                if (totalCostDisplay) totalCostDisplay.textContent = "₹" + total.toFixed(2);
                if (totalCostInput) totalCostInput.value = total.toFixed(2);
            } else {
                if (totalDaysDisplay) totalDaysDisplay.textContent = "0 days";
                if (totalCostDisplay) totalCostDisplay.textContent = "₹0.00";
                if (totalCostInput) totalCostInput.value = "0.00";
            }
        }
    }

    if (startDateInput && endDateInput) {
        startDateInput.addEventListener('change', calculateCost);
        endDateInput.addEventListener('change', calculateCost);
        
        // Set minimum dates
        const today = new Date().toISOString().split('T')[0];
        startDateInput.setAttribute('min', today);
        startDateInput.addEventListener('change', function() {
            endDateInput.setAttribute('min', this.value);
        });
    }

    // 5. Toast System Implementation
    window.showToast = function(message, type = 'success') {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.className = 'toast-container';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        
        let iconClass = 'fa-check-circle';
        if (type === 'error') iconClass = 'fa-exclamation-circle';
        if (type === 'warning') iconClass = 'fa-exclamation-triangle';
        if (type === 'info') iconClass = 'fa-info-circle';

        toast.innerHTML = `
            <i class="fas ${iconClass}"></i>
            <span>${message}</span>
        `;
        
        container.appendChild(toast);
        
        // Remove toast after animation finishes (5s total in CSS)
        setTimeout(() => {
            toast.remove();
        }, 5000);
    };
});
