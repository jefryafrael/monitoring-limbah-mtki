document.addEventListener('DOMContentLoaded', function () {

    console.log('JS READY');

    const btnMonitoring = document.getElementById('btnMonitoring');
    const section = document.getElementById('monitoring');

    const cardVendor = document.getElementById('cardVendor');
    const cardPress  = document.getElementById('cardPress');
    const cardDrying = document.getElementById('cardDrying');
    const cardFinal  = document.getElementById('cardFinal');

    if (!btnMonitoring) {
        console.error('BUTTON MONITORING TIDAK DITEMUKAN');
        return;
    }

    btnMonitoring.addEventListener('click', function (e) {
        e.preventDefault();

        console.log('MONITORING CLICKED');

        section.scrollIntoView({ behavior: 'smooth' });

        cardVendor.innerText = '...';
        cardPress.innerText  = '...';
        cardDrying.innerText = '...';
        cardFinal.innerText  = '...';

        fetch(`${BASE_URL}/modules/monitoring/card_data.php`)
            .then(res => {
                console.log('FETCH STATUS:', res.status);
                return res.json();
            })
            .then(data => {
                console.log('DATA:', data);

                cardVendor.innerText = data.total_vendor;
                cardPress.innerText  = data.belum_press;
                cardDrying.innerText = data.belum_drying;
                cardFinal.innerText  = data.final_drying + ' kg';
            })
            .catch(err => {
                console.error('FETCH ERROR:', err);
            });
    });

});
