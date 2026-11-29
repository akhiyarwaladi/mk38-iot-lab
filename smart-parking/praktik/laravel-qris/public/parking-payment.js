'use strict';

const ticket = document.querySelector('[data-session-url]');
const syncForm = document.querySelector('#sync-payment');
const readMessage = document.querySelector('#read-status');
const qrImage = document.querySelector('#qris-image');
const copyButton = document.querySelector('#copy-qr-url');

if (qrImage) {
    const imageMessage = document.querySelector('#qris-image-state');
    const imageLoaded = () => { imageMessage.textContent = ''; };
    const imageFailed = () => {
        imageMessage.textContent = 'Gambar QRIS belum termuat. Pilih Buka gambar QRIS.';
        imageMessage.classList.add('is-error');
    };

    imageMessage.textContent = 'Memuat gambar QRIS…';
    qrImage.addEventListener('load', imageLoaded);
    qrImage.addEventListener('error', imageFailed);
    if (qrImage.complete) {
        if (qrImage.naturalWidth) imageLoaded();
        else imageFailed();
    }
}

if (copyButton) {
    const input = document.querySelector('#qr-url');
    const copyMessage = document.querySelector('#copy-message');
    copyButton.hidden = false;
    copyButton.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(input.value);
            copyMessage.textContent = 'URL disalin. Tempel di simulator Midtrans.';
        } catch {
            input.focus();
            input.select();
            copyMessage.textContent = 'URL dipilih. Salin dari kolom di atas.';
        }
    });
}

let reading = false;
let nextProviderCheck = Date.now();
const autoMessage = 'Status Midtrans diperiksa sekitar setiap 10 detik.';

async function readStatus() {
    if (reading) return;
    reading = true;
    try {
        const options = {headers: {Accept: 'application/json'}, cache: 'no-store'};
        const checkProvider = syncForm && Date.now() >= nextProviderCheck;
        if (checkProvider) nextProviderCheck = Date.now() + 10000;
        const response = checkProvider
            ? await fetch(syncForm.action, {...options, method: 'POST', body: new FormData(syncForm)})
            : await fetch(ticket.dataset.sessionUrl, options);
        if (!response.ok) throw new Error('Status belum tersedia');

        const data = await response.json();
        if (data.status !== ticket.dataset.status || data.payment_status !== ticket.dataset.paymentStatus) {
            location.reload();
            return;
        }
        if (checkProvider || !syncForm) {
            readMessage.textContent = syncForm ? autoMessage : '';
            readMessage.classList.remove('is-error');
        }
    } catch {
        readMessage.textContent = 'Status belum dapat dibaca. Pemeriksaan akan diulang.';
        readMessage.classList.add('is-error');
    } finally {
        reading = false;
    }
}

if (readMessage) {
    if (syncForm) readMessage.textContent = autoMessage;
    setInterval(readStatus, 5000);
}

document.querySelectorAll('[data-busy-label]').forEach(button => {
    const label = button.textContent;
    button.form.addEventListener('submit', () => {
        button.disabled = true;
        button.textContent = button.dataset.busyLabel;
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            button.disabled = false;
            button.textContent = label;
        }
    });
});
