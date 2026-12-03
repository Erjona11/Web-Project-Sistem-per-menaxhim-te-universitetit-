const slides = document.querySelectorAll(".hero-slideshow .hero-image");
const dots = document.querySelectorAll(".video-dots .dot");
const prevButton = document.querySelector(".slide-arrow.prev");
const nextButton = document.querySelector(".slide-arrow.next");

let currentSlide = 0;
let slideInterval;

function showSlide(index) {
    if (slides.length === 0) {
        return;
    }

    currentSlide = (index + slides.length) % slides.length;

    slides.forEach((slide, i) => {
        slide.classList.toggle("active", i === currentSlide);
    });

    dots.forEach((dot, i) => {
        dot.classList.toggle("active", i === currentSlide);
        dot.setAttribute("aria-pressed", i === currentSlide);
    });
}

function startSlideshow() {
    clearInterval(slideInterval);

    if (slides.length > 1) {
        slideInterval = setInterval(() => {
            showSlide(currentSlide + 1);
        }, 5000);
    }
}

dots.forEach((dot, index) => {
    dot.addEventListener("click", () => {
        showSlide(index);
        startSlideshow();
    });
});

if (prevButton) {
    prevButton.addEventListener("click", () => {
        showSlide(currentSlide - 1);
        startSlideshow();
    });
}

if (nextButton) {
    nextButton.addEventListener("click", () => {
        showSlide(currentSlide + 1);
        startSlideshow();
    });
}

showSlide(0);
startSlideshow();