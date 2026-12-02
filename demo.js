for (const form of document.querySelectorAll('form[data-project]')) {
    const button = form.querySelector('button');
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        form.querySelector('output').textContent =
            `Demo-Vormerkung für ${form.dataset.project} bestätigt.`;
        button.disabled = true;
    });
    button.disabled = false;
}

const reservation = document.querySelector('#reservation');
const reserveButton = reservation.querySelector('button');
const seats = document.querySelector('#available-seats');
reservation.addEventListener('submit', (event) => {
    event.preventDefault();
    const quantity = reservation.querySelector('input[type="number"]').valueAsNumber;
    seats.textContent = String(Number(seats.textContent) - quantity);
    reservation.querySelector('output').textContent =
        'Demo-Reservierung bestätigt. Buchungsnummer DEMO-KAUZ-001.';
    reserveButton.disabled = true;
});
reserveButton.disabled = false;
