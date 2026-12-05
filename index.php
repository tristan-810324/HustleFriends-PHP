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

    // Function para sa Mobile Menu
    function toggleMenu() {
        mobileMenu.classList.toggle('invisible');
        mobileMenu.classList.toggle('opacity-0');
        menuContent.classList.toggle('-translate-x-full');
        document.body.classList.toggle('overflow-hidden');
    }

       const burgerBtn = document.querySelector('button.material-symbols-outlined');
    if(burgerBtn && burgerBtn.innerText === 'menu') {
        burgerBtn.onclick = toggleMenu;
    }

    function toggleDarkMode() {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('color-theme', isDark ? 'dark' : 'light');
    }

    window.addEventListener('scroll', () => {
        if (window.scrollY > 50) {
            nav.classList.replace('nav-at-top', 'nav-scrolled');
        } else {
            nav.classList.replace('nav-scrolled', 'nav-at-top');
        }
    });
</script>

</html>