document.addEventListener('DOMContentLoaded', () => {
    const packageForm = document.getElementById('destination-package-form');
    if (!packageForm) return;

    const setInputs = Array.from(document.querySelectorAll('input[name="package_choice"]'));
    const destinationInputs = Array.from(document.querySelectorAll('input[name="selected_destination_ids[]"][form="destination-package-form"]'));
    const customButton = document.getElementById('start-custom-package');
    const packageKey = document.getElementById('package-key');
    const selectedCount = document.getElementById('package-selection-count');
    const itineraryList = document.getElementById('package-itinerary-list');
    const itineraryEmpty = document.getElementById('package-itinerary-empty');
    const submitButton = document.getElementById('package-submit');
    const emailInput = document.getElementById('package-email');
    const phoneInput = document.getElementById('package-phone');
    const consentInput = packageForm.querySelector('input[name="privacy_consent"]');

    const getSelected = () => destinationInputs.filter(input => input.checked);

    function updateSummary() {
        const selected = getSelected();
        selectedCount.textContent = `${selected.length} selected`;
        itineraryList.replaceChildren();
        selected.forEach(input => {
            const item = document.createElement('li');
            item.textContent = input.dataset.destinationName || 'Destination';
            itineraryList.appendChild(item);
        });
        itineraryEmpty.hidden = selected.length > 0;

        const contactProvided = Boolean(emailInput.value.trim() || phoneInput.value.trim());
        submitButton.disabled = selected.length === 0 || !contactProvided || !consentInput.checked;
    }

    function setActivePackage(key) {
        packageKey.value = key;
        customButton.setAttribute('aria-pressed', key === 'custom' ? 'true' : 'false');
        setInputs.forEach(input => {
            input.checked = input.value === key;
        });
    }

    setInputs.forEach(input => {
        input.addEventListener('change', () => {
            if (!input.checked) return;
            const ids = new Set(JSON.parse(input.dataset.destinationIds || '[]').map(String));
            destinationInputs.forEach(destination => {
                destination.checked = ids.has(destination.value);
            });
            setActivePackage(input.value);
            updateSummary();
        });
    });

    customButton.addEventListener('click', () => {
        destinationInputs.forEach(input => { input.checked = false; });
        setActivePackage('custom');
        updateSummary();
        document.getElementById('package-builder').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    destinationInputs.forEach(input => {
        input.addEventListener('change', () => {
            const activeSet = setInputs.find(set => set.checked);
            if (activeSet) {
                const expected = new Set(JSON.parse(activeSet.dataset.destinationIds || '[]').map(String));
                const actual = new Set(getSelected().map(destination => destination.value));
                if (expected.size !== actual.size || Array.from(expected).some(id => !actual.has(id))) {
                    setActivePackage('custom');
                }
            }
            updateSummary();
        });
    });

    [emailInput, phoneInput, consentInput].forEach(input => {
        input.addEventListener('input', updateSummary);
        input.addEventListener('change', updateSummary);
    });

    packageForm.addEventListener('submit', event => {
        if (getSelected().length === 0) {
            event.preventDefault();
            document.getElementById('package-builder').scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else if (!emailInput.value.trim() && !phoneInput.value.trim()) {
            event.preventDefault();
            document.getElementById('package-contact-note').focus();
        }
    });

    const initialSet = setInputs.find(input => input.checked);
    if (initialSet) {
        const ids = new Set(JSON.parse(initialSet.dataset.destinationIds || '[]').map(String));
        destinationInputs.forEach(input => { input.checked = ids.has(input.value); });
        setActivePackage(initialSet.value);
    }
    updateSummary();
});