// Header flottant
document.addEventListener('DOMContentLoaded', () => {
    const header = document.querySelector('.header');
    let lastScroll = 0;
    let ticking = false;

    window.addEventListener('scroll', () => {
        if (!ticking) {
            window.requestAnimationFrame(() => {
                const currentScroll = window.pageYOffset;
                
                // Ajoute la classe scrolled quand on descend
                if (currentScroll > 50) {
                    header.classList.add('scrolled');
                } else {
                    header.classList.remove('scrolled');
                }
                
                lastScroll = currentScroll;
                ticking = false;
            });

            ticking = true;
        }
    });
});

// Animation des liens du menu
document.querySelectorAll('.header nav a').forEach(link => {
    link.addEventListener('mouseenter', (e) => {
        e.target.style.transform = 'translateY(-2px)';
    });
    
    link.addEventListener('mouseleave', (e) => {
        e.target.style.transform = 'translateY(0)';
    });
});

// Effet parallaxe sur la hero section
const hero = document.querySelector('.hero');
window.addEventListener('scroll', () => {
    const scrolled = window.pageYOffset;
    hero.style.backgroundPositionY = `${scrolled * 0.5}px`;
});

// Carrousel
class Carousel {
    constructor(element) {
        this.carousel = element;
        this.slides = Array.from(this.carousel.querySelectorAll('.carousel-slide'));
        this.currentSlide = 0;
        this.interval = null;
        
        this.init();
    }

    init() {
        this.slides[0].classList.add('active');
        this.startAutoPlay();
    }

    nextSlide() {
        this.slides[this.currentSlide].classList.remove('active');
        this.currentSlide = (this.currentSlide + 1) % this.slides.length;
        this.slides[this.currentSlide].classList.add('active');
    }

    startAutoPlay() {
        this.interval = setInterval(() => this.nextSlide(), 5000);
    }
}

// Animation au défilement
const observeElements = () => {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.food-section').forEach(section => {
        observer.observe(section);
    });
};

// Initialisation
document.addEventListener('DOMContentLoaded', () => {
    // Initialiser le carrousel
    const carousel = new Carousel(document.querySelector('.carousel'));
    
    // Initialiser les animations au défilement
    observeElements();
});
