import './bootstrap';

// Forms/buttons with data-confirm="..." ask for confirmation before submitting.
document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
