<?php
$page_title = "HUSTLE FRIENDS ® – Wear. Cut. Brew.";
?>

<!DOCTYPE html>
<html class="scroll-smooth" lang="en">

<?php include 'includes/head.php'; ?>

<body>
    
    <?php
    include 'includes/nav.php';
    ?>

   

    <?php
    include 'sections/hero.php';
    include 'sections/shop.php'; 
    include 'sections/barber.php'; 
    include 'sections/coffee.php';
    include 'sections/contact.php';
    include 'includes/footer.php';
    ?>

</body>

<script>
    const nav = document.getElementById('mainNav');
    const mobileMenu = document.getElementById('mobileMenu');
    const menuContent = document.getElementById('menuContent');
    const menuToggle = document.getElementById('menuToggle');
    const sectionIds = ['home', 'shop', 'barber', 'coffee', 'contact'];
    const sectionLinks = document.querySelectorAll('[data-section-link]');

    function toggleMenu() {
        const isOpening = mobileMenu.classList.contains('invisible');
        mobileMenu.classList.toggle('invisible', !isOpening);
        mobileMenu.classList.toggle('opacity-0', !isOpening);
        mobileMenu.setAttribute('aria-hidden', String(!isOpening));
        menuContent.classList.toggle('-translate-x-full', !isOpening);
        menuToggle.setAttribute('aria-expanded', String(isOpening));
        menuToggle.setAttribute('aria-label', isOpening ? 'Close navigation menu' : 'Open navigation menu');
        document.body.classList.toggle('overflow-hidden', isOpening);
    }

    menuToggle.addEventListener('click', toggleMenu);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !mobileMenu.classList.contains('invisible')) {
            toggleMenu();
        }
    });

    function toggleDarkMode() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('color-theme', isDark ? 'dark' : 'light');
    }

    function updateActiveSection() {
        const activationPoint = window.innerHeight * 0.35;
        let activeSection = 'home';

        sectionIds.forEach((sectionId) => {
            const section = document.getElementById(sectionId);
            if (section && section.getBoundingClientRect().top <= activationPoint) {
                activeSection = sectionId;
            }
        });

        sectionLinks.forEach((link) => {
            if (link.dataset.sectionLink === activeSection) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    let navigationFramePending = false;
    function updateNavigationOnScroll() {
        if (navigationFramePending) return;

        navigationFramePending = true;
        window.requestAnimationFrame(() => {
            const isScrolled = window.scrollY > 50;
            nav.classList.toggle('nav-scrolled', isScrolled);
            nav.classList.toggle('nav-at-top', !isScrolled);
            updateActiveSection();
            navigationFramePending = false;
        });
    }

    window.addEventListener('scroll', updateNavigationOnScroll, { passive: true });
    window.addEventListener('resize', updateNavigationOnScroll);
    updateNavigationOnScroll();
</script>

</html>