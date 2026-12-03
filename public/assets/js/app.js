document.addEventListener('DOMContentLoaded', () => {
    // Mobile sidebar toggle
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (toggleBtn && sidebar && backdrop) {
        const closeSidebar = () => {
            sidebar.classList.remove('open');
            backdrop.classList.remove('show');
        };
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            backdrop.classList.toggle('show');
        });
        backdrop.addEventListener('click', closeSidebar);
    }

    // Confirmation prompts for destructive forms
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const msg = form.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // Auto-dismiss alerts after 6 seconds
    document.querySelectorAll('.alert-auto-dismiss').forEach((el) => {
        setTimeout(() => {
            if (window.bootstrap && bootstrap.Alert) {
                const alert = bootstrap.Alert.getOrCreateInstance(el);
                alert.close();
            } else {
                el.remove();
            }
        }, 6000);
    });

    // Auto-format Malaysian IC number (xxxxxx-xx-xxxx)
    document.querySelectorAll('input[name="ic_number"]').forEach((input) => {
        const formatIc = (val) => {
            const digits = val.replace(/\D/g, '').slice(0, 12);
            if (digits.length > 8) {
                return `${digits.slice(0, 6)}-${digits.slice(6, 8)}-${digits.slice(8)}`;
            }
            if (digits.length > 6) {
                return `${digits.slice(0, 6)}-${digits.slice(6)}`;
            }
            return digits;
        };
        input.addEventListener('input', () => {
            input.value = formatIc(input.value);
        });
    });

    // Auto-format Malaysian phone number (019-4090980)
    document.querySelectorAll('input[name="phone"]').forEach((input) => {
        const formatPhone = (val) => {
            let digits = val.replace(/\D/g, '').slice(0, 11);
            if (digits.startsWith('60')) {
                digits = '0' + digits.slice(2);
            }
            if (digits.length > 3) {
                return `${digits.slice(0, 3)}-${digits.slice(3)}`;
            }
            return digits;
        };
        input.addEventListener('input', () => {
            input.value = formatPhone(input.value);
        });
    });
});
