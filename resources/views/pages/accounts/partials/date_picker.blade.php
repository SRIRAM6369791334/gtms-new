{{--
    Pop-up calendar for the date filters of an accounts list page.
    Every <input type="date"> inside the page's filter forms gets a calendar
    that opens on click. It shows dd-mm-yyyy and still sends yyyy-mm-dd,
    so the controllers need no change.
--}}
@once
@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
<style>
    input.gtms-date-alt {
        cursor: pointer;
        background-color: #fff !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 448 512'%3E%3Cpath fill='%23334155' d='M128 0c17.7 0 32 14.3 32 32v32h128V32c0-17.7 14.3-32 32-32s32 14.3 32 32v32h48c26.5 0 48 21.5 48 48v48H0v-48c0-26.5 21.5-48 48-48h48V32c0-17.7 14.3-32 32-32zM0 192h448v272c0 26.5-21.5 48-48 48H48c-26.5 0-48-21.5-48-48V192z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
        background-size: 14px;
        padding-right: 32px !important;
    }
    body[data-theme-version="dark"] input.gtms-date-alt { background-color: transparent !important; }
    .flatpickr-calendar { z-index: 1065 !important; }
</style>
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof flatpickr === 'undefined') return; // CDN unreachable: native date box stays
    document.querySelectorAll('.content-body form input[type="date"]').forEach(function (el) {
        flatpickr(el, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd-m-Y',
            altInputClass: el.className + ' gtms-date-alt',
            allowInput: true,
            disableMobile: true,
            onReady: function (_, __, fp) { fp.altInput.placeholder = 'dd-mm-yyyy'; }
        });
    });
});
</script>
@endpush
@endonce
