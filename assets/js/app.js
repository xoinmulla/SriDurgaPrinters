
document.addEventListener('DOMContentLoaded', function () {

    // Mobile sidebar
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');

    if (menuToggle && sidebar) {

        menuToggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });

        document.addEventListener('click', function (event) {

            if (
                window.innerWidth <= 992 &&
                !sidebar.contains(event.target) &&
                !menuToggle.contains(event.target)
            ) {
                sidebar.classList.remove('open');
            }

        });
    }

    // Table search
    const searchInputs = document.querySelectorAll('[data-table-search]');

    searchInputs.forEach(function (input) {

        input.addEventListener('input', function () {

            const table = document.querySelector(
                input.dataset.tableSearch
            );

            if (!table) return;

            const searchValue = input.value.toLowerCase();

            table.querySelectorAll('tbody tr').forEach(function (row) {

                const rowText = row.textContent.toLowerCase();

                row.style.display = rowText.includes(searchValue)
                    ? ''
                    : 'none';

            });

        });

    });


    // Customer city filter
    const cityFilter = document.getElementById('cityFilter');

    if (cityFilter) {

        cityFilter.addEventListener('change', function () {

            filterCustomers();

        });

    }

    // Customer status filter
    const statusFilter = document.getElementById('statusFilter');

    if (statusFilter) {

        statusFilter.addEventListener('change', function () {

            filterCustomers();

        });

    }

    function filterCustomers() {

        const city = cityFilter?.value || '';
        const status = statusFilter?.value || '';

        document.querySelectorAll('#customerTable tbody tr')
            .forEach(function (row) {

                const cityMatch =
                    !city || row.dataset.city === city;

                const statusMatch =
                    !status || row.dataset.status === status;

                row.style.display =
                    cityMatch && statusMatch ? '' : 'none';

            });

    }


});

