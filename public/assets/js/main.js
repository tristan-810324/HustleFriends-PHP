gsap.registerPlugin(ScrollTrigger);

// Mobile menu (stable na 'to, hindi binago)
const menuToggle = document.getElementById('menu-toggle');
const mobileMenu = document.getElementById('mobile-menu');

if (menuToggle && mobileMenu) {
  menuToggle.addEventListener('click', () => {
    mobileMenu.classList.toggle('open');
    const icon = menuToggle.querySelector('i');
    icon.classList.toggle('bx-menu');
    icon.classList.toggle('bx-x');
  });

  document.querySelectorAll('.mobile-nav').forEach(link => {
    link.addEventListener('click', () => {
      mobileMenu.classList.remove('open');
      const icon = menuToggle.querySelector('i');
      icon.classList.add('bx-menu');
      icon.classList.remove('bx-x');
    });
  });
}

window.addEventListener('load', () => {
  // Loader – simple exit
  gsap.timeline({
    onComplete: () => {
      document.getElementById('loader').style.display = 'none';
      document.getElementById('main').classList.remove('opacity-0');
    }
  })
  .to('#loader h1', { opacity: 0, duration: 0.9, ease: "power2.in" })
  .to('#loader',   { yPercent: -100, duration: 1.1, ease: "power2.inOut" }, "-=0.5");

  // Hero text reveal – mabilis at smooth
  gsap.from(".text-reveal-line", {
    y: 140, opacity: 0, duration: 1.2, stagger: 0.25, ease: "power3.out", delay: 0.8
  });

  // Parallax – light lang, hindi na masyadong heavy
  gsap.to(".parallax-bg", {
    yPercent: 20, ease: "none",
    scrollTrigger: { trigger: ".min-h-screen", start: "top top", end: "bottom top", scrub: true }
  });

  // Lahat ng sections – simple fade + lift
  gsap.utils.toArray("section").forEach(section => {
    gsap.from(section, {
      y: 40, opacity: 0, duration: 1, ease: "power2.out",
      scrollTrigger: { trigger: section, start: "top 90%", toggleActions: "play none none reverse" }
    });
  });

  // ── AYOSIN ANG APPAREL CARDS ──
  // Ginamit na natin ang batch + mas maingat na trigger + imagesLoaded check
  const apparelCards = document.querySelectorAll('.apparel-card');

  if (apparelCards.length > 0) {
    // Una, hintayin na ma-load ang images para hindi mag-jump
    const imagesLoaded = Array.from(apparelCards).map(card => {
      const img = card.querySelector('img');
      if (img.complete) return Promise.resolve();
      return new Promise(resolve => {
        img.onload = resolve;
        img.onerror = resolve; // kahit error, tuloy pa rin
      });
    });

    Promise.all(imagesLoaded).then(() => {
      // Pagkatapos ma-load ang images → ngayon lang i-animate
      gsap.from(apparelCards, {
        y: 60,
        opacity: 0,
        duration: 0.9,
        stagger: 0.14,          
        ease: "power3.out",
        scrollTrigger: {
          trigger: "#apparel",   // gamitin ang buong section bilang trigger
          start: "top 88%",      // medyo mas maaga para hindi biglaan
          end: "bottom 20%",     // mas mahabang scrub area
          toggleActions: "play none none reverse",
          once: false,           // pwede ulitin pag balik-scroll
          invalidateOnRefresh: true
        }
      });

      // Extra refresh para siguradong tama ang positions pagkatapos mag-animate
      ScrollTrigger.refresh();
    });
  }

  // Isang beses na final refresh pagkatapos ng lahat
  setTimeout(ScrollTrigger.refresh, 1200);
});