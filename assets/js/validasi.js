document.addEventListener("DOMContentLoaded", function () {
    var daftarForm = document.querySelectorAll(".form-validasi-js");

    daftarForm.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            var inputsWajib = form.querySelectorAll("[data-wajib='true']");

            for (var i = 0; i < inputsWajib.length; i++) {
                var el = inputsWajib[i];
                var label = el.dataset.label || "Kolom";
                if (el.value.trim() === "") {
                    alert(label + " wajib diisi!");
                    el.focus();
                    event.preventDefault();
                    return;
                }
            }

            var inputsAngka = form.querySelectorAll("[data-angka='true']");
            for (var j = 0; j < inputsAngka.length; j++) {
                var elAngka = inputsAngka[j];
                var labelAngka = elAngka.dataset.label || "Angka";
                var nilai = elAngka.value.trim();
                if (nilai !== "" && !/^\d+$/.test(nilai)) {
                    alert(labelAngka + " hanya boleh berisi angka!");
                    elAngka.focus();
                    event.preventDefault();
                    return;
                }
            }
        });
    });
});
