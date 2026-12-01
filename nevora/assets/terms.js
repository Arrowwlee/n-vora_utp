(() => {
    const checkbox = document.getElementById('acceptTerms');
    const button = document.getElementById('acceptTermsButton');

    if (!checkbox || !button) {
        return;
    }

    const updateButton = () => {
        button.disabled = !checkbox.checked;
    };

    checkbox.addEventListener('change', updateButton);
    updateButton();
})();
