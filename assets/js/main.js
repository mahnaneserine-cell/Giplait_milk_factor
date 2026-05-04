/* Password visibility toggle */
const togglePass = document.getElementById('togglePass');
const passInput  = document.getElementById('passInput');

if (togglePass) {
    togglePass.addEventListener('click', function () {
        if (passInput.type === 'password') {
            passInput.type = 'text';
            togglePass.classList.replace('fa-lock', 'fa-lock-open');
        } else {
            passInput.type = 'password';
            togglePass.classList.replace('fa-lock-open', 'fa-lock');
        }
    });
}
/* Confirm password toggle */
const toggleConfirm = document.getElementById('toggleConfirm');
const confirmInput  = document.getElementById('confirmInput');

if (toggleConfirm) {
    toggleConfirm.addEventListener('click', function () {
        if (confirmInput.type === 'password') {
            confirmInput.type = 'text';
            toggleConfirm.classList.replace('fa-lock', 'fa-lock-open');
        } else {
            confirmInput.type = 'password';
            toggleConfirm.classList.replace('fa-lock-open', 'fa-lock');
        }
    });
}