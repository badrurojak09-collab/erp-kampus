<style>
    /* Di HP, baris tabel jadi kartu bertumpuk supaya semua kolom terbaca tanpa digeser. */
    @media screen and (max-width: 767px) {
        .overflow-x-auto > table.tabel-kartu {
            display: block;
            width: 100%;
            min-width: 0;
        }

        .overflow-x-auto > table.tabel-kartu thead {
            display: none;
        }

        .overflow-x-auto > table.tabel-kartu tbody,
        .overflow-x-auto > table.tabel-kartu tbody tr {
            display: block;
        }

        .overflow-x-auto > table.tabel-kartu tbody tr {
            padding: 0.7rem 1rem;
            border-bottom: 1px solid var(--tema-garis);
        }

        .overflow-x-auto > table.tabel-kartu tbody tr:last-child {
            border-bottom: 0;
        }

        .overflow-x-auto > table.tabel-kartu tbody td {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 0.75rem;
            width: auto;
            padding: 0.2rem 0;
            border: 0;
            text-align: right;
        }

        .overflow-x-auto > table.tabel-kartu tbody td::before {
            content: attr(data-label);
            flex: 0 0 auto;
            max-width: 48%;
            text-align: left;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.075em;
            text-transform: uppercase;
            color: var(--tema-teks-lembut);
        }

        .overflow-x-auto > table.tabel-kartu tbody td.tabel-kartu-judul {
            display: block;
            padding: 0 0 0.3rem;
            text-align: left;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--tema-teks);
        }

        .overflow-x-auto > table.tabel-kartu tbody td.tabel-kartu-judul::before,
        .overflow-x-auto > table.tabel-kartu tbody td[colspan]::before {
            display: none;
        }

        .overflow-x-auto > table.tabel-kartu tbody td[colspan] {
            display: block;
            padding: 0.6rem 0;
            text-align: center;
        }

        .overflow-x-auto > table.tabel-kartu tbody td.tabel-kartu-aksi {
            display: block;
            padding-top: 0.5rem;
            text-align: left;
        }

        .overflow-x-auto > table.tabel-kartu tbody td.tabel-kartu-aksi::before {
            display: none;
        }
    }
</style>
