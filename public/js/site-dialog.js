(function () {
    const dialog = document.getElementById('site-dialog');

    if (!dialog) {
        return;
    }

    const title = document.getElementById('site-dialog-title');
    const message = document.getElementById('site-dialog-message');
    const cancelButton = dialog.querySelector('[data-site-dialog-cancel]');
    const confirmButton = dialog.querySelector('[data-site-dialog-confirm]');
    let activeResolver = null;
    let previousFocus = null;

    function finishDialog(confirmed) {
        if (!dialog.open) {
            return;
        }

        dialog.close();

        const resolve = activeResolver;
        activeResolver = null;

        if (previousFocus instanceof HTMLElement && previousFocus.isConnected) {
            previousFocus.focus();
        }

        previousFocus = null;

        if (resolve) {
            resolve(confirmed);
        }
    }

    function showDialog(options) {
        if (dialog.open) {
            finishDialog(false);
        }

        title.textContent = options.title;
        message.textContent = options.message;
        cancelButton.hidden = !options.showCancel;
        cancelButton.textContent = options.cancelText;
        confirmButton.textContent = options.confirmText;
        confirmButton.classList.toggle('is-danger', options.danger);
        previousFocus = document.activeElement;

        return new Promise(function (resolve) {
            activeResolver = resolve;
            dialog.showModal();
            confirmButton.focus();
        });
    }

    window.showSiteAlert = function (text, heading) {
        return showDialog({
            title: heading || 'Notice',
            message: String(text),
            cancelText: 'Cancel',
            confirmText: 'OK',
            showCancel: false,
            danger: false,
        });
    };

    window.showSiteConfirm = function (text, options) {
        options = options || {};

        return showDialog({
            title: options.title || 'Confirm action',
            message: String(text),
            cancelText: options.cancelText || 'Cancel',
            confirmText: options.confirmText || 'Continue',
            showCancel: true,
            danger: options.danger === true,
        });
    };

    cancelButton.addEventListener('click', function () {
        finishDialog(false);
    });

    confirmButton.addEventListener('click', function () {
        finishDialog(true);
    });

    dialog.addEventListener('cancel', function (event) {
        event.preventDefault();
        finishDialog(false);
    });

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            finishDialog(false);
        }
    });

    document.addEventListener('submit', async function (event) {
        const form = event.target;

        if (
            !(form instanceof HTMLFormElement)
            || event.defaultPrevented
            || !form.dataset.siteConfirm
        ) {
            return;
        }

        if (form.dataset.siteConfirmConfirmed === 'true') {
            delete form.dataset.siteConfirmConfirmed;

            return;
        }

        event.preventDefault();
        const submitter = event.submitter;
        const confirmed = await window.showSiteConfirm(form.dataset.siteConfirm, {
            title: form.dataset.siteConfirmTitle,
            confirmText: form.dataset.siteConfirmButton,
            danger: form.dataset.siteConfirmDanger === 'true',
        });

        if (!confirmed) {
            return;
        }

        form.dataset.siteConfirmConfirmed = 'true';

        if (submitter instanceof HTMLElement && submitter.form === form) {
            form.requestSubmit(submitter);
        } else {
            form.requestSubmit();
        }

        delete form.dataset.siteConfirmConfirmed;
    });
})();
