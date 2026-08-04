document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("bookingForm");
    if (!form) return;

    const submitBtn = form.querySelector(".ticket-submit");
    const feedbackEl = form.querySelector(".ticket-feedback");

    form.addEventListener("submit", function (e) {
        e.preventDefault();

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        feedbackEl.textContent = "";
        feedbackEl.classList.remove("ticket-feedback--success", "ticket-feedback--error");

        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = "Booking…";

        fetch(form.getAttribute("action"), {
            method: "POST",
            body: new FormData(form),
            headers: { "X-Requested-With": "XMLHttpRequest" }
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                feedbackEl.textContent = data.message || (data.success ? "Booking received!" : "Something went wrong.");
                feedbackEl.classList.add(data.success ? "ticket-feedback--success" : "ticket-feedback--error");
                if (data.success) form.reset();
            })
            .catch(function () {
                feedbackEl.textContent = "Network error — please try again or call the dispatch desk.";
                feedbackEl.classList.add("ticket-feedback--error");
            })
            .finally(function () {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
    });
});
