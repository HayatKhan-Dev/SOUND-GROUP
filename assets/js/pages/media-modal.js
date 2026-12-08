const mediaTriggers = document.querySelectorAll(".media-modal-trigger");
const mediaModal = document.getElementById("media-modal");
const modalDialog = mediaModal.querySelector(".media-modal-dialog");
const modalCloseElements = mediaModal.querySelectorAll("[data-modal-close]");

mediaTriggers.forEach(trigger => {
    trigger.addEventListener("click" , () => {
        mediaModal.hidden = false;
        mediaModal.setAttribute("aria-hidden", 'false');
        document.body.style.overflow = 'hidden';
        modalDialog.focus();
    });
});

function closeModal() {
    mediaModal.hidden = true;
    mediaModal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
}

modalCloseElements.forEach(closeTrigger => {
    closeTrigger.addEventListener('click', () => {
        closeModal();
    });
});

document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && !mediaModal.hidden) {
        closeModal();
    }
})