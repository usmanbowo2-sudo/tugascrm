const menuButton = document.querySelector('[data-menu-toggle]');
const sidebar = document.querySelector('.sidebar');

if (menuButton && sidebar) {
    menuButton.addEventListener('click', () => {
        sidebar.classList.toggle('open');
    });

    document.addEventListener('click', (event) => {
        if (!sidebar.classList.contains('open')) return;
        if (sidebar.contains(event.target) || menuButton.contains(event.target)) return;
        sidebar.classList.remove('open');
    });
}

const memberSelect = document.querySelector('[data-member-select]');
const voucherSelect = document.querySelector('[data-voucher-select]');

if (memberSelect && voucherSelect) {
    const options = [...voucherSelect.options];
    const filterVoucherOptions = () => {
        const selectedUser = memberSelect.value;
        voucherSelect.value = '';

        options.forEach((option) => {
            const owner = option.dataset.user;
            option.hidden = Boolean(owner && owner !== selectedUser);
        });
    };

    memberSelect.addEventListener('change', filterVoucherOptions);
    filterVoucherOptions();
}
