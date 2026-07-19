/**
 * Perhitungan total dan validasi visual pada form pembayaran SPP.
 */
document.addEventListener('DOMContentLoaded', function () {
    var paymentForm = document.getElementById('paymentForm');
    if (!paymentForm) {
        return;
    }

    var nominal = Number(paymentForm.getAttribute('data-nominal') || 0);
    var dendaInput = document.getElementById('denda');
    var totalInput = document.getElementById('total_display');
    var methodInput = document.getElementById('metode_pembayaran');
    var proofInput = document.getElementById('bukti_pembayaran');
    var statusInput = document.getElementById('status');
    var dateInput = document.getElementById('tanggal_bayar');

    function formatRupiah(value) {
        return new Intl.NumberFormat('id-ID').format(Math.max(0, value || 0));
    }

    function updateTotal() {
        var denda = Number(dendaInput && dendaInput.value !== '' ? dendaInput.value : 0);
        if (Number.isNaN(denda) || denda < 0) {
            denda = 0;
        }

        if (totalInput) {
            totalInput.value = formatRupiah(nominal + denda);
        }
    }

    function updateProofRequirement() {
        if (!methodInput || !proofInput) {
            return;
        }

        var needsProof = methodInput.value === 'transfer_bank' || methodInput.value === 'qris';
        proofInput.required = needsProof;
    }

    function updateDateState() {
        if (!statusInput || !dateInput) {
            return;
        }

        var isPending = statusInput.value === 'pending';
        dateInput.disabled = isPending;
        dateInput.closest('.col-md-6').classList.toggle('field-muted', isPending);
    }

    if (dendaInput) {
        dendaInput.addEventListener('input', updateTotal);
    }
    if (methodInput) {
        methodInput.addEventListener('change', updateProofRequirement);
    }
    if (statusInput) {
        statusInput.addEventListener('change', updateDateState);
    }

    updateTotal();
    updateProofRequirement();
    updateDateState();
});
