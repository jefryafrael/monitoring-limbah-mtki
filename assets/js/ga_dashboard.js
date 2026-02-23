// Modal functions
function openImage(src) {
    document.getElementById('previewImage').src = src;
    document.getElementById('imageModal').style.display = 'flex';
}

function closeImage() {
    document.getElementById('imageModal').style.display = 'none';
}

function openPressAwal(id) {
    document.getElementById('pressAwalId').value = id;
    document.getElementById('modalPressAwal').style.display = 'flex';
}

function closePressAwal() {
    document.getElementById('modalPressAwal').style.display = 'none';
}

function openPressAkhir(id) {
    document.getElementById('pressAkhirId').value = id;
    document.getElementById('modalPressAkhir').style.display = 'flex';
}

function closePressAkhir() {
    document.getElementById('modalPressAkhir').style.display = 'none';
}

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const modals = ['imageModal', 'modalPressAwal', 'modalPressAkhir'];
    modals.forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (event.target === modal) {
            if (modalId === 'imageModal') closeImage();
            if (modalId === 'modalPressAwal') closePressAwal();
            if (modalId === 'modalPressAkhir') closePressAkhir();
        }
    });
});

// Handle keyboard events
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeImage();
        closePressAwal();
        closePressAkhir();
    }
});

// Set tanggal selesai default ke hari ini jika kosong
document.addEventListener('DOMContentLoaded', function() {
    const tglSelesaiInput = document.querySelector('input[name="tgl_selesai"]');
    if (tglSelesaiInput && !tglSelesaiInput.value) {
        const today = new Date().toISOString().split('T')[0];
        tglSelesaiInput.value = today;
    }

    // Set tanggal mulai default ke 30 hari yang lalu jika kosong
    const tglMulaiInput = document.querySelector('input[name="tgl_mulai"]');
    if (tglMulaiInput && !tglMulaiInput.value) {
        const thirtyDaysAgo = new Date();
        thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
        tglMulaiInput.value = thirtyDaysAgo.toISOString().split('T')[0];
    }

    // Button effects
    const buttons = document.querySelectorAll(
        '.btn-action, .btn-filter, .btn-reset, .btn-submit, .btn-cancel, .btn-view');

    buttons.forEach(btn => {
        btn.addEventListener('mousedown', function() {
            this.style.transform = 'translateY(1px)';
            this.style.opacity = '0.9';
        });

        btn.addEventListener('mouseup', function() {
            this.style.transform = 'translateY(0)';
            this.style.opacity = '1';
        });

        btn.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.opacity = '1';
        });
    });
});

// Functions to scroll to specific status rows
function scrollToFirstUnconfirmed() {
    const rows = document.querySelectorAll('tbody tr[data-status="unconfirmed"]');
    if (rows.length > 0) {
        rows[0].scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });
        highlightRow(rows[0]);
    } else {
        alert('Tidak ada data yang belum dikonfirmasi');
    }
}

function scrollToFirstUnpressed() {
    const rows = document.querySelectorAll('tbody tr[data-status="unpressed"]');
    if (rows.length > 0) {
        rows[0].scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });
        highlightRow(rows[0]);
    } else {
        alert('Tidak ada data yang belum di-press');
    }
}

function scrollToFirstUndried() {
    const rows = document.querySelectorAll('tbody tr[data-status="undried"]');
    if (rows.length > 0) {
        rows[0].scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });
        highlightRow(rows[0]);
    } else {
        alert('Tidak ada data yang belum drying');
    }
}

function scrollToFirstUntracked() {
    const rows = document.querySelectorAll('tbody tr[data-status="untracked"]');
    if (rows.length > 0) {
        rows[0].scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });
        highlightRow(rows[0]);
    } else {
        alert('Tidak ada data yang belum di-tracking');
    }
}

function highlightRow(row) {
    // Remove previous highlights
    document.querySelectorAll('tbody tr').forEach(r => {
        r.style.backgroundColor = '';
        r.style.boxShadow = '';
    });

    // Add highlight to selected row
    row.style.backgroundColor = '#fef3c7';
    row.style.boxShadow = '0 0 0 1px #d97706';

    // Remove highlight after 3 seconds
    setTimeout(() => {
        row.style.backgroundColor = '';
        row.style.boxShadow = '';
    }, 3000);
}