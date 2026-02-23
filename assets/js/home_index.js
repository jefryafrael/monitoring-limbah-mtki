// Button click effects
document.addEventListener('DOMContentLoaded', function() {
    const monitoringBtn = document.querySelector('.nav-btn[href="#monitoring"]');
    const loginBtn = document.querySelector('.nav-btn[href="<?= BASE_URL ?>/login.php"]');
    const logoutBtn = document.querySelector('.nav-btn[href="<?= BASE_URL ?>/modules/auth/logout.php"]');

    // Monitoring button effects
    if (monitoringBtn) {
        monitoringBtn.addEventListener('mousedown', function() {
            this.style.backgroundColor = '#ffb400';
            this.style.borderColor = '#ffb400';
            this.style.color = '#000';
            this.style.transform = 'translateY(1px)';
        });

        monitoringBtn.addEventListener('mouseup', function() {
            this.style.backgroundColor = '#198754';
            this.style.borderColor = '#198754';
            this.style.color = 'white';
            this.style.transform = '';

            // Smooth scroll to monitoring section
            const monitoringSection = document.getElementById('monitoring');
            if (monitoringSection) {
                const headerHeight = document.querySelector('.header').offsetHeight;
                const targetPosition = monitoringSection.offsetTop - headerHeight - 20;

                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'
                });
            }
        });

        monitoringBtn.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '#198754';
            this.style.borderColor = '#198754';
            this.style.color = 'white';
            this.style.transform = '';
        });

        // Prevent default click behavior for scroll
        monitoringBtn.addEventListener('click', function(e) {
            e.preventDefault();
        });
    }

    // Login/Logout button effects
    const authBtn = loginBtn || logoutBtn;
    if (authBtn) {
        authBtn.addEventListener('mousedown', function() {
            this.style.backgroundColor = '#ffb400';
            this.style.borderColor = '#ffb400';
            this.style.color = '#000';
            this.style.transform = 'translateY(1px)';
        });

        authBtn.addEventListener('mouseup', function() {
            this.style.backgroundColor = '#198754';
            this.style.borderColor = '#198754';
            this.style.color = 'white';
            this.style.transform = '';
        });

        authBtn.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '#198754';
            this.style.borderColor = '#198754';
            this.style.color = 'white';
            this.style.transform = '';
        });
    }

    // Card hover effects
    const cards = document.querySelectorAll('.monitoring-card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });

        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // Table row hover effects
    const tableRows = document.querySelectorAll('.final-table tbody tr, .histori-table tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.backgroundColor = 'rgba(25, 135, 84, 0.08)';
        });

        row.addEventListener('mouseleave', function() {
            this.style.backgroundColor = '';
        });
    });

    // Histori table scroll functionality
    const historiTableContainer = document.getElementById('histori-table-container');
    const scrollUpBtn = document.getElementById('scroll-up');
    const scrollDownBtn = document.getElementById('scroll-down');
    const scrollIndicator = document.getElementById('scroll-indicator');

    if (historiTableContainer && scrollUpBtn && scrollDownBtn) {
        const scrollStep = 100; // Jarak scroll per klik
        const maxHeight = historiTableContainer.scrollHeight - historiTableContainer.clientHeight;

        // Update scroll buttons state
        function updateScrollButtons() {
            const currentScroll = historiTableContainer.scrollTop;

            if (currentScroll <= 0) {
                scrollUpBtn.disabled = true;
            } else {
                scrollUpBtn.disabled = false;
            }

            if (currentScroll >= maxHeight - 10) { // Margin error kecil
                scrollDownBtn.disabled = true;
            } else {
                scrollDownBtn.disabled = false;
            }

            // Update indicator dengan posisi scroll
            if (maxHeight > 0) {
                const percentage = Math.round((currentScroll / maxHeight) * 100);
                scrollIndicator.textContent = `Total: <?= $totalHistoriData ?> data | ${percentage}%`;
            }
        }

        // Scroll up button
        scrollUpBtn.addEventListener('click', function() {
            if (!this.disabled) {
                historiTableContainer.scrollBy({
                    top: -scrollStep,
                    behavior: 'smooth'
                });
                setTimeout(updateScrollButtons, 300);
            }
        });

        // Scroll down button
        scrollDownBtn.addEventListener('click', function() {
            if (!this.disabled) {
                historiTableContainer.scrollBy({
                    top: scrollStep,
                    behavior: 'smooth'
                });
                setTimeout(updateScrollButtons, 300);
            }
        });

        // Update buttons saat user scroll manual
        historiTableContainer.addEventListener('scroll', updateScrollButtons);

        // Update buttons awal
        updateScrollButtons();

        // Tambahkan event listener untuk wheel scroll
        historiTableContainer.addEventListener('wheel', function(e) {
            // Biarkan wheel scroll natural
            setTimeout(updateScrollButtons, 100);
        });

    if (<?= $totalHistoriData ?> <= 5) {
            scrollUpBtn.style.display = 'none';
            scrollDownBtn.style.display = 'none';
            scrollIndicator.style.display = 'none';
        }
    }       // Auto-disable tombol jika tidak ada data banyak
     

    // Tambahkan keyboard navigation untuk tabel histori
    if (historiTableContainer) {
        document.addEventListener('keydown', function(e) {
            if (e.target.closest('#histori-table-container')) {
                if (e.key === 'ArrowUp' && scrollUpBtn && !scrollUpBtn.disabled) {
                    e.preventDefault();
                    scrollUpBtn.click();
                } else if (e.key === 'ArrowDown' && scrollDownBtn && !scrollDownBtn.disabled) {
                    e.preventDefault();
                    scrollDownBtn.click();
                }
            }
        });
    }
});