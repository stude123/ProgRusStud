<div class="logout-modal" id="logoutModal" aria-hidden="true">
    <div class="logout-modal__box" role="dialog" aria-modal="true" aria-labelledby="logoutModalTitle">
        <h2 id="logoutModalTitle">Выйти из системы?</h2>
        <p>Текущая сессия будет завершена, и вы вернётесь на экран входа.</p>
        <div class="logout-modal__actions">
            <button type="button" class="logout-modal__cancel" data-logout-cancel>Остаться</button>
            <a href="logout.php" class="logout-modal__confirm">Выйти</a>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById("logoutModal");
    const logoutLinks = document.querySelectorAll("[data-logout-confirm]");
    const cancelButton = modal ? modal.querySelector("[data-logout-cancel]") : null;

    function openLogoutModal(event) {
        event.preventDefault();
        modal.classList.add("is-open");
        modal.setAttribute("aria-hidden", "false");
    }

    function closeLogoutModal() {
        modal.classList.remove("is-open");
        modal.setAttribute("aria-hidden", "true");
    }

    if (!modal) {
        return;
    }

    logoutLinks.forEach(function (link) {
        link.addEventListener("click", openLogoutModal);
    });

    if (cancelButton) {
        cancelButton.addEventListener("click", closeLogoutModal);
    }

    modal.addEventListener("click", function (event) {
        if (event.target === modal) {
            closeLogoutModal();
        }
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && modal.classList.contains("is-open")) {
            closeLogoutModal();
        }
    });
})();
</script>
