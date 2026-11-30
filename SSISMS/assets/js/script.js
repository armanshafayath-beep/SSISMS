
// SSISMS - Global JavaScript

document.addEventListener("DOMContentLoaded", function () {

    // Confirm before deleting a record
    const deleteButtons = document.querySelectorAll("[data-confirm-delete]");

    deleteButtons.forEach(function (button) {
        button.addEventListener("click", function (event) {
            const confirmed = confirm("Are you sure you want to delete this record?");

            if (!confirmed) {
                event.preventDefault();
            }
        });
    });

    // Automatically hide success and error messages
    const alerts = document.querySelectorAll(".auto-dismiss");

    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = "opacity 0.4s ease";
            alert.style.opacity = "0";

            setTimeout(function () {
                alert.remove();
            }, 400);

        }, 4000);
    });

});
