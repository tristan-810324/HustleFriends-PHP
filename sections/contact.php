<?php
// Tiyakin na may aktibong session kung sakaling gagamitin, ngunit dahil kasama ito sa index.php, may session_start() na doon.
require_once("config/db.php"); // Siguraduhing tama ang path patungo sa iyong db.php mula sa root ng index.php

$status = '';

// Isasagawa lang ang database logic kapag may nag-submit ng form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Validation kung may kulang na required fields
    if (!empty($name) && !empty($email) && !empty($subject) && !empty($message)) {
        $stmt = $conn->prepare("INSERT INTO contacts (name, phone, email, subject, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $phone, $email, $subject, $message);

        if ($stmt->execute()) {
            $status = 'success';
        } else {
            $status = 'error';
        }
        $stmt->close();
    } else {
        $status = 'error';
    }
}
?>

<section id="contact" class="scroll-mt-24 border-t border-black/10 bg-[#FFFCF5] py-20 dark:border-white/10 dark:bg-background-dark md:py-28">
    <div class="mx-auto max-w-[1400px] px-6 md:px-16">

        <!-- Section header -->
        <div class="mb-14 text-center md:mb-16">
            <p class="mb-4 text-[11px] font-bold uppercase tracking-[0.3em] text-accent">Connect With Us</p>
            <h2 class="font-display text-6xl uppercase leading-[0.9] md:text-8xl">Start the <br /> <span class="text-stroke-dark">Conversation.</span></h2>
        </div>

        <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">

            <!-- Form column -->
            <div class="lg:col-span-7">
                <!-- Status alerts -->
                <?php if ($status === 'success'): ?>
                    <div role="status" class="mb-6 rounded-xl border border-green-500 bg-green-100 px-6 py-4 text-sm leading-relaxed text-green-800 dark:bg-green-900/30 dark:text-green-300">
                        Salamat, Ka-Hustle! Naisend nang maayos ang iyong mensahe sa Hustle Friends.
                    </div>
                <?php endif; ?>
                <?php if ($status === 'error'): ?>
                    <div role="alert" class="mb-6 rounded-xl border border-red-500 bg-red-100 px-6 py-4 text-sm leading-relaxed text-red-800 dark:bg-red-900/30 dark:text-red-300">
                        Oops! May kulang o mali sa pagpapadala. Pakisagutan lahat ng kinakailangang field.
                    </div>
                <?php endif; ?>

                <!-- Posts back to this same section -->
                <form action="#contact" method="POST" class="glass-card space-y-6 rounded-2xl border border-black/5 p-6 shadow-2xl dark:border-white/10 sm:p-8 md:p-10">
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div class="space-y-2">
                            <label for="contact-name" class="block text-[11px] font-bold uppercase tracking-[0.18em] text-black/70 dark:text-white/70">Your Name</label>
                            <input id="contact-name" type="text" name="name" required placeholder="Juan Dela Cruz" class="w-full rounded-lg border border-black/10 bg-black/5 px-4 py-3.5 font-body text-[15px] text-black placeholder:text-black/35 transition-colors focus:border-accent focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-white/35">
                        </div>
                        <div class="space-y-2">
                            <label for="contact-phone" class="block text-[11px] font-bold uppercase tracking-[0.18em] text-black/70 dark:text-white/70">Phone Number</label>
                            <input id="contact-phone" type="tel" name="phone" placeholder="0917 XXX XXXX" class="w-full rounded-lg border border-black/10 bg-black/5 px-4 py-3.5 font-body text-[15px] text-black placeholder:text-black/35 transition-colors focus:border-accent focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-white/35">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label for="contact-email" class="block text-[11px] font-bold uppercase tracking-[0.18em] text-black/70 dark:text-white/70">Email Address</label>
                        <input id="contact-email" type="email" name="email" required placeholder="example@email.com" class="w-full rounded-lg border border-black/10 bg-black/5 px-4 py-3.5 font-body text-[15px] text-black placeholder:text-black/35 transition-colors focus:border-accent focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-white/35">
                    </div>

                    <div class="space-y-2">
                        <label for="contact-subject" class="block text-[11px] font-bold uppercase tracking-[0.18em] text-black/70 dark:text-white/70">What is this about?</label>
                        <div class="relative">
                            <select id="contact-subject" name="subject" required class="w-full cursor-pointer appearance-none rounded-lg border border-black/10 bg-black/5 px-4 py-3.5 font-body text-[15px] text-black transition-colors focus:border-accent focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-white">
                                <option value="" disabled selected class="dark:bg-zinc-900">Choose a subject</option>
                                <option value="barber" class="dark:bg-zinc-900">Barber Booking / Inquiry (Cut)</option>
                                <option value="shop" class="dark:bg-zinc-900">Apparel &amp; Merch Inquiry (Wear)</option>
                                <option value="cafe" class="dark:bg-zinc-900">Cafe &amp; Coffee Orders (Brew)</option>
                                <option value="collab" class="dark:bg-zinc-900">Business Collaboration</option>
                                <option value="others" class="dark:bg-zinc-900">Other Matters</option>
                            </select>
                            <span class="material-symbols-outlined pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-black/50 dark:text-white/50">expand_more</span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label for="contact-message" class="block text-[11px] font-bold uppercase tracking-[0.18em] text-black/70 dark:text-white/70">Your Message</label>
                        <textarea id="contact-message" name="message" rows="5" required placeholder="Ano'ng atin, ka-hustle?" class="w-full resize-y rounded-lg border border-black/10 bg-black/5 px-4 py-3.5 font-body text-[15px] leading-relaxed text-black placeholder:text-black/35 transition-colors focus:border-accent focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-white/35"></textarea>
                    </div>

                    <button type="submit" name="submit_contact" class="group relative flex w-full items-center justify-center overflow-hidden rounded-lg bg-black py-5 shadow-lg transition-all duration-500 dark:bg-white">
                        <span class="relative z-10 text-[12px] font-bold uppercase tracking-[0.18em] text-white transition-colors duration-500 group-hover:text-black dark:text-black">Send Message to Hustle Friends</span>
                        <span class="absolute inset-0 translate-y-full bg-accent transition-transform duration-500 ease-out group-hover:translate-y-0"></span>
                    </button>
                </form>
            </div>

            <!-- Info column -->
            <div class="flex flex-col gap-6 lg:col-span-5">
                <div class="grid grid-cols-1 gap-4">

                    <div class="glass-card flex items-start gap-4 rounded-xl border border-black/5 p-6 shadow-xl transition-transform duration-300 hover:-translate-y-1 dark:border-white/10">
                        <span class="material-symbols-outlined text-2xl text-accent">call</span>
                        <div class="space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-black/60 dark:text-white/60">Mobile Number</p>
                            <p class="font-display text-3xl tracking-wide text-black dark:text-white">0917-123-4567</p>
                            <p class="text-sm leading-relaxed text-black/65 dark:text-white/65">Available 10AM – 8PM for priority bookings.</p>
                        </div>
                    </div>

                    <div class="glass-card flex items-start gap-4 rounded-xl border border-black/5 p-6 shadow-xl transition-transform duration-300 hover:-translate-y-1 dark:border-white/10">
                        <span class="material-symbols-outlined text-2xl text-accent">location_on</span>
                        <div class="space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-black/60 dark:text-white/60">Shop Address</p>
                            <p class="text-base font-semibold leading-relaxed text-black dark:text-white">KM. 38 National Road, Pulong Buhangin,<br> Santa Maria, 3022 Bulacan</p>
                        </div>
                    </div>

                    <div class="glass-card flex items-start gap-4 rounded-xl border border-black/5 p-6 shadow-xl transition-transform duration-300 hover:-translate-y-1 dark:border-white/10">
                        <span class="material-symbols-outlined text-2xl text-accent">diversity_3</span>
                        <div class="space-y-3">
                            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-black/60 dark:text-white/60">Follow the Culture</p>
                            <div class="flex flex-wrap gap-x-6 gap-y-3">
                                <a href="https://www.facebook.com/hustlefriendstreetwear" class="group flex items-center gap-2 text-black dark:text-white">
                                    <i class="bx bxl-facebook-square text-2xl transition-colors group-hover:text-accent"></i>
                                    <span class="text-[12px] font-bold uppercase tracking-[0.12em]">Facebook</span>
                                </a>
                                <a href="https://www.instagram.com/hustlefriendstreetwear/" class="group flex items-center gap-2 text-black dark:text-white">
                                    <i class="bx bxl-instagram-alt text-2xl transition-colors group-hover:text-accent"></i>
                                    <span class="text-[12px] font-bold uppercase tracking-[0.12em]">Instagram</span>
                                </a>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="group relative min-h-[260px] flex-grow overflow-hidden rounded-2xl border border-black/10 shadow-2xl dark:border-white/10">
                    <iframe
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3856.2039884151177!2d120.99850557489108!3d14.869867685649004!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3397a97fbc591e7d%3A0xee20b919ebfde8d0!2sHustleFriends%20Concept%20Store!5e0!3m2!1sen!2sph!4v1772260270874!5m2!1sen!2sph"
                        width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                        title="Hustle Friends concept store location"
                        class="h-full w-full border-0 grayscale contrast-125 dark:invert-[0.9] dark:hue-rotate-180">
                    </iframe>
                    <div class="absolute right-4 top-4">
                        <a href="#" target="_blank" rel="noopener" class="flex items-center gap-2 rounded-full bg-black px-4 py-2.5 text-[11px] font-bold uppercase tracking-[0.12em] text-white shadow-lg transition-colors hover:bg-accent hover:text-black">
                            Open in Waze <span class="material-symbols-outlined text-sm">navigation</span>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>
