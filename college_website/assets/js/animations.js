/* --- FILE: college_website/assets/js/animations.js --- */
document.addEventListener("DOMContentLoaded", function() {

    // --- CELEBRATION POPUP MODAL LOGIC ---
    const celebrationModal = document.getElementById('celebrationModal');
    const closeCelebration = document.getElementById('closeCelebration');
    
    const isNavigatingToDistincts = window.location.hash === '#distincts';
    const navigationEntries = performance.getEntriesByType("navigation");
    const isPageRefresh = navigationEntries.length > 0 && 
                          (navigationEntries[0].type === 'reload' || 
                           (navigationEntries[0].type === 'navigate' && 
                            sessionStorage.getItem('pageLoaded') === 'true'));
    const isExternalEntry = document.referrer === '' || !document.referrer.includes(window.location.hostname);
    const clickedHomeButton = sessionStorage.getItem('clickedHomeButton') === 'true';
    const shouldSkipPopup = sessionStorage.getItem('skipPopup') === 'true';
    const isBackNavigation = sessionStorage.getItem('isBackNavigation') === 'true';
    const isHomePage = true;
    
    if (!isNavigatingToDistincts && !shouldSkipPopup && !isBackNavigation && (isPageRefresh || isExternalEntry || clickedHomeButton)) {
        if (celebrationModal) {
            celebrationModal.classList.add('show-popup');
            document.body.classList.add('modal-active');
        }
    }
    
    sessionStorage.setItem('pageLoaded', 'true');
    sessionStorage.removeItem('clickedHomeButton');
    sessionStorage.removeItem('isBackNavigation');
    sessionStorage.removeItem('skipPopup');
    
    if (closeCelebration) {
        closeCelebration.addEventListener('click', function() {
            if (celebrationModal) {
                celebrationModal.classList.remove('show-popup');
                document.body.classList.remove('modal-active');
            }
        });
    }
    
    if (celebrationModal) {
        celebrationModal.addEventListener('click', function(e) {
            if (e.target === celebrationModal) {
                celebrationModal.classList.remove('show-popup');
                document.body.classList.remove('modal-active');
            }
        });
    }
    
    // --- SCROLL ANIMATION LOGIC ---
    const scrollOptions = {
        threshold: 0.1,
        rootMargin: "0px 0px -50px 0px"
    };
    const scrollObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                scrollObserver.unobserve(entry.target);
            }
        });
    }, scrollOptions);

    document.querySelectorAll('.animate-on-scroll').forEach(el => {
        scrollObserver.observe(el);
    });

    // --- Counter Animation ---
    const counters = document.querySelectorAll('.counter');
    const speed = 200;
    let counted = false;

    const animateCounters = () => {
        counters.forEach(counter => {
            const updateCount = () => {
                const target = +counter.getAttribute('data-target');
                const count = +counter.innerText.replace('%', '');
                const inc = target / speed;
                if (count < target) {
                    counter.innerText = Math.ceil(count + inc) + '%';
                    setTimeout(updateCount, 20);
                } else {
                    counter.innerText = target + '%';
                }
            };
            updateCount();
        });
    };
    
    const statsSection = document.querySelector('.institute-stats-section');
    if(statsSection) {
        const observer = new IntersectionObserver((entries) => {
            if(entries[0].isIntersecting && !counted) {
                animateCounters();
                counted = true;
            }
        }, { threshold: 0.5 });
        observer.observe(statsSection);
    }

    // --- Testimonial Slider ---
    let currentTestimonialIndex = 1;
    showTestimonials(currentTestimonialIndex);

    function plusTestimonials(n) {
        showTestimonials(currentTestimonialIndex += n);
    }
    function currentTestimonial(n) {
        showTestimonials(currentTestimonialIndex = n);
    }
    function showTestimonials(n) {
        let i;
        let slides = document.getElementsByClassName("testimonial-slide");
        let dots = document.getElementsByClassName("dot");
        if (n > slides.length) {currentTestimonialIndex = 1}    
        if (n < 1) {currentTestimonialIndex = slides.length}
        for (i = 0; i < slides.length; i++) {
            slides[i].classList.remove("active");  
        }
        for (i = 0; i < dots.length; i++) {
            dots[i].classList.remove("active");  
        }
        if(slides[currentTestimonialIndex-1]) slides[currentTestimonialIndex-1].classList.add("active");  
        if(dots[currentTestimonialIndex-1]) dots[currentTestimonialIndex-1].classList.add("active");  
    }
    setInterval(function() { plusTestimonials(1); }, 3000);

    // --- Successes Slider ---
    const successSlides = document.querySelectorAll('.success-slide');
    const sliderDots = document.querySelectorAll('.slider-dot');
    let currentSuccessSlideIndex = 0;

    function showSuccessSlide(index) {
        successSlides.forEach((slide, i) => {
            slide.classList.toggle('active', i === index);
        });
        sliderDots.forEach((dot, i) => {
            dot.classList.toggle('active', i === index);
        });
    }
    function changeSlide(index) {
        showSuccessSlide(index);
    }
    function nextSlide() {
        const nextIndex = (currentSuccessSlideIndex + 1) % successSlides.length;
        showSuccessSlide(nextIndex);
    }
    setInterval(nextSlide, 4000);
    showSuccessSlide(currentSuccessSlideIndex);

    // --- Lightbox for Gallery ---
    const lightbox = document.getElementById('lightbox');
    const lightboxImage = document.getElementById('lightboxImage');
    const lightboxClose = document.getElementById('lightboxClose');
    const galleryItems = document.querySelectorAll('.campus-gallery-item');

    galleryItems.forEach(item => {
        item.addEventListener('click', () => {
            const imgSrc = item.querySelector('img').src;
            if(lightboxImage) lightboxImage.src = imgSrc;
            if(lightbox) lightbox.classList.add('active');
        });
    });

    if (lightboxClose) {
        lightboxClose.addEventListener('click', () => {
            if(lightbox) lightbox.classList.remove('active');
        });
    }

    if (lightbox) {
        lightbox.addEventListener('click', (e) => {
            if (e.target === lightbox) {
                lightbox.classList.remove('active');
            }
        });
    }
});