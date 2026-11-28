import './bootstrap';

let odontogramLoading = false;
const loadOdontogramWhenNeeded = () => {
    if (odontogramLoading || !document.querySelector('[data-odontogram]')) return;
    odontogramLoading = true;
    import('./odontogram').catch(error => {
        odontogramLoading = false;
        console.error('Unable to load the medical odontogram', error);
    });
};

loadOdontogramWhenNeeded();
new MutationObserver(loadOdontogramWhenNeeded).observe(document.body, {
    childList: true,
    subtree: true,
});
