// Button hover effects (SAMA PERSIS DENGAN ENTRY)
document.addEventListener('DOMContentLoaded', function() {
    const buttons = document.querySelectorAll('.btn-table, .btn-back, .nav-btn');

    buttons.forEach(btn => {
        btn.addEventListener('mousedown', function() {
            this.style.transform = 'translateY(2px)';
        });

        btn.addEventListener('mouseup', function() {
            this.style.transform = 'translateY(0)';
        });

        btn.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // Tambahkan efek hover untuk table rows (SAMA DENGAN ENTRY)
    const tableRows = document.querySelectorAll('.data-table tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transition = 'background-color 0.2s ease';
        });
    });

    // Simulasikan bahwa navbar tidak berubah
    function maintainNavbarConsistency() {
        const header = document.querySelector('.header');
        const brand = document.querySelector('.brand');
        const navButtons = document.querySelector('.nav-buttons');

        // Pastikan navbar tetap di posisi yang sama
        if (header) {
            header.style.position = 'sticky';
            header.style.top = '0';
            header.style.zIndex = '1000';
        }

        // Pastikan semua tombol navbar memiliki style yang sama
        const allNavButtons = document.querySelectorAll('.nav-btn');
        allNavButtons.forEach(btn => {
            btn.style.borderRadius = '0';
            btn.style.fontSize = '14px';
            btn.style.fontWeight = '600';
            btn.style.padding = '8px 20px';
        });
    }

    // Full screen table optimization
    function optimizeTableForFullScreen() {
        const tableContainer = document.querySelector('.table-container');
        const header = document.querySelector('.header');
        const sectionTitle = document.querySelector('.section-title');

        if (tableContainer && header && sectionTitle && window.innerWidth >= 768) {
            const headerHeight = header.offsetHeight;
            const titleHeight = sectionTitle.offsetHeight;
            const footerHeight = 100; // button back + margin
            const padding = 40;

            const availableHeight = window.innerHeight - headerHeight - titleHeight - footerHeight -
            padding;

            // Set height untuk layar besar
            if (availableHeight > 300) {
                tableContainer.style.maxHeight = availableHeight + 'px';
                tableContainer.style.height = 'auto';
            }
        }
    }

    // Panggil fungsi saat load dan resize
    maintainNavbarConsistency();
    optimizeTableForFullScreen();

    window.addEventListener('load', function() {
        maintainNavbarConsistency();
        optimizeTableForFullScreen();
    });

    window.addEventListener('resize', function() {
        optimizeTableForFullScreen();
    });
});