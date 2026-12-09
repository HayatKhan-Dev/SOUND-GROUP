const mediaTriggers = document.querySelectorAll(".media-modal-trigger");
const mediaModal = document.getElementById("media-modal");
const modalDialog = mediaModal.querySelector(".media-modal-dialog");
const modalCloseElements = mediaModal.querySelectorAll("[data-modal-close]");

const modalTitle = document.getElementById("media-modal-title");
const modalArtist = document.getElementById("media-modal-artist");
const modalDescription = document.getElementById("media-modal-description");
const modalYear = document.getElementById("media-modal-year");
const modalKind = document.getElementById("media-modal-kind");
const modalGenre = document.getElementById("media-modal-genre");
const modalAlbum = document.getElementById("media-modal-album");
const modalAdded = document.getElementById("media-modal-added");
const modalType = document.getElementById("media-modal-type");

const modalImage = document.getElementById("media-modal-image");
const modalArtFallback = document.getElementById("media-modal-art-fallback");
const modalArtIcon = document.getElementById("media-modal-art-icon");

let lastFocusedTrigger = null;

mediaTriggers.forEach(trigger => {

    trigger.addEventListener("click", () => {
        lastFocusedTrigger = trigger;

        const mediaData = trigger.dataset;
        const mediaType = mediaData.mediaType || "music";

        modalTitle.textContent = mediaData.title || "Untitled";
        modalArtist.textContent = mediaData.artist || "Unknown Artist";
        modalDescription.textContent = mediaData.description || "No description available.";
        modalYear.textContent = mediaData.year || "N/A";
        modalGenre.textContent = mediaData.genre || "Not specified";
        modalAlbum.textContent = mediaData.album || "Not specified";
        modalAdded.textContent = mediaData.added || "N/A";
        modalKind.textContent =  mediaType === "video" ? "Video" : "Music";
        modalType.textContent =  mediaType.toUpperCase();
        const thumbnail = mediaData.thumbnail?.trim();
        modalArtIcon.className = mediaType === "video" ? "fa-solid fa-video" : "fa-solid fa-wave-square";

        if (thumbnail) {
            modalImage.onerror = () => {
                modalImage.hidden = true;
                modalArtFallback.hidden = false;
                modalImage.onerror = null;
            };
            modalImage.src = thumbnail;
            modalImage.alt = `${mediaData.title || "Media"} artwork`;
            modalImage.hidden = false;
            modalArtFallback.hidden = true;
        } else {
            modalImage.onerror = null;
            modalImage.removeAttribute("src");
            modalImage.hidden = true;
            modalArtFallback.hidden = false;
        }

        mediaModal.hidden = false;
        mediaModal.setAttribute("aria-hidden", "false");
        document.body.style.overflow = "hidden";
        modalDialog.focus();
    });
});

function closeModal() {
    mediaModal.hidden = true;
    mediaModal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
    lastFocusedTrigger?.focus();
}

modalCloseElements.forEach(closeTrigger => {
    closeTrigger.addEventListener("click", () => {
        closeModal();
    });
});

document.addEventListener("keydown", e => {
    if (e.key === "Escape" && !mediaModal.hidden) {
        closeModal();
    }
});