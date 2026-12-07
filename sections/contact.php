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

<section id="contact" class="scroll-mt-24 py-24 bg-white dark:bg-background-dark border-t border-black/10 dark:border-white/10">
        <div class="max-w-[1400px] mx-auto px-10 md:px-16">
            <div class="mb-16 text-center">
                <span class="text-accent font-sub font-bold uppercase tracking-[0.3em] text-[11px] mb-4 block">Connect With Us</span>
                <h2 class="text-6xl md:text-8xl font-display uppercase leading-[0.9]">Start the <br/> <span class="text-stroke-dark dark:text-stroke">Conversation.</span></h2>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
                <div class="lg:col-span-7">
                    <!-- DISPLAY STATUS ALERTS -->
                    <?php if ($status === 'success'): ?>
                        <div class="mb-6 bg-green-100 dark:bg-green-900/30 border border-green-500 text-green-700 dark:text-green-300 px-6 py-4 rounded-xl font-body text-sm">
                            Salamat, Ka-Hustle! Naisend nang maayos ang iyong mensahe sa Hustle Friends.
                        </div>
                    <?php endif; ?>
                    <?php if ($status === 'error'): ?>
                        <div class="mb-6 bg-red-100 dark:bg-red-900/30 border border-red-500 text-red-700 dark:text-red-300 px-6 py-4 rounded-xl font-body text-sm">
                            Oops! May kulang o mali sa pagpapadala. Pakisagutan lahat ng kinakailangang field.
                        </div>
                    <?php endif; ?>

                    <!-- Binago ang action para mag-POST sa sarili nitong page at mag-stay sa contact anchor tag -->
                    <form action="#contact" method="POST" class="glass-card p-8 md:p-10 rounded-2xl space-y-6 border border-black/5 dark:border-white/10 shadow-2xl">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <label class="font-sub font-bold text-[10px] uppercase tracking-widest opacity-50">Your Name</label>
                                <input type="text" name="name" required placeholder="Juan Dela Cruz" class="w-full bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 rounded-lg px-4 py-3 focus:outline-none focus:border-accent transition-colors font-body text-sm text-black dark:text-white">
                            </div>
                            <div class="space-y-2">
                                <label class="font-sub font-bold text-[10px] uppercase tracking-widest opacity-50">Phone Number</label>
                                <input type="text" name="phone" placeholder="0917 XXX XXXX" class="w-full bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 rounded-lg px-4 py-3 focus:outline-none focus:border-accent transition-colors font-body text-sm text-black dark:text-white">
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="font-sub font-bold text-[10px] uppercase tracking-widest opacity-50">Email Address</label>
                            <input type="email" name="email" required placeholder="example@email.com" class="w-full bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 rounded-lg px-4 py-3 focus:outline-none focus:border-accent transition-colors font-body text-sm text-black dark:text-white">
                        </div>

                        <div class="space-y-2">
                            <label class="font-sub font-bold text-[10px] uppercase tracking-widest opacity-50">What is this about? (Subject)</label>
                            <div class="relative">
                                <select name="subject" required class="w-full bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 rounded-lg px-4 py-3 focus:outline-none focus:border-accent transition-colors font-body text-sm appearance-none cursor-pointer text-black dark:text-white">
                                    <option value="" disabled selected class="dark:bg-zinc-900 dark:text-white/50">Choose a Subject</option>
                                    <option value="barber" class="dark:bg-zinc-900 dark:text-white">Barber Booking / Inquiry (Cut)</option>
                                    <option value="shop" class="dark:bg-zinc-900 dark:text-white">Apparel & Merch Inquiry (Wear)</option>
                                    <option value="cafe" class="dark:bg-zinc-900 dark:text-white">Cafe & Coffee Orders (Brew)</option>
                                    <option value="collab" class="dark:bg-zinc-900 dark:text-white">Business Collaboration</option>
                                    <option value="others" class="dark:bg-zinc-900 dark:text-white">Other Matters</option>
                                </select>
                                <div class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none">
                                    <span class="material-symbols-outlined text-sm opacity-50 text-black dark:text-white">expand_more</span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="font-sub font-bold text-[10px] uppercase tracking-widest opacity-50">Your Message</label>
                            <textarea name="message" rows="4" required placeholder="Ano'ng atin, ka-hustle?" class="w-full bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10 rounded-lg px-4 py-3 focus:outline-none focus:border-accent transition-colors font-body text-sm resize-none text-black dark:text-white"></textarea>
                        </div>

                        <!-- Idinagdag ang name="submit_contact" para ma-trigger ang PHP validation sa itaas -->
                        <button type="submit" name="submit_contact" class="group relative w-full py-5 bg-black dark:bg-white rounded-lg overflow-hidden transition-all duration-500 flex justify-center items-center">
                            <span class="relative z-10 font-sub font-bold uppercase tracking-[0.2em] text-[11px] text-white dark:text-black group-hover:text-black transition-colors duration-500">
                                Send Message to Hustle Friends
                            </span>
                            <div class="absolute inset-0 bg-accent translate-y-full group-hover:translate-y-0 transition-transform duration-500 ease-out"></div>
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-5 flex flex-col gap-6">
                    <div class="grid grid-cols-1 gap-4">
                        <div class="glass-card flex items-start gap-5 p-6 rounded-xl border border-black/5 dark:border-white/10 shadow-xl transition-transform duration-300 hover:-translate-y-1">
                            <span class="material-symbols-outlined text-accent">verified</span>
                            <div>
                                <p class="font-sub font-bold text-[10px] uppercase tracking-widest opacity-50 mb-1">Mobile Number</p>
                                <p class="font-display text-2xl tracking-wide text-black dark:text-white">0917-123-4567</p>
                                <p class="font-body text-[10px] opacity-40 leading-relaxed text-black dark:text-white">Available 10AM - 8PM for priority bookings.</p>
                            </div>
                        </div>

                        <div class="glass-card flex items-start gap-5 p-6 rounded-xl border border-black/5 dark:border-white/10 shadow-xl transition-transform duration-300 hover:-translate-y-1">
                            <span class="material-symbols-outlined text-accent">verified</span>
                            <div>
                                <p class="font-sub font-bold text-[10px] uppercase tracking-widest opacity-50 mb-1">Shop Address</p>
                                <p class="font-body text-sm font-semibold leading-relaxed text-black dark:text-white">KM. 38 National Road, Pulong Buhangin,<br> Santa Maria, 3022 Bulacan</p>
                            </div>
                        </div>

                        <div class="glass-card flex items-start gap-5 p-6 rounded-xl border border-black/5 dark:border-white/10 shadow-xl transition-transform duration-300 hover:-translate-y-1">
                            <span class="material-symbols-outlined text-accent">verified</span>
                            <div>
                                <p class="font-sub font-bold text-[10px] uppercase tracking-widest opacity-50 mb-2">Follow the Culture</p>
                                <div class="flex gap-6">
                                    <a href="https://www.facebook.com/hustlefriendstreetwear" class="flex items-center gap-2 group text-black dark:text-white">
                                        <i class="bx bxl-facebook-square text-2xl group-hover:text-accent transition-colors"></i>
                                        <span class="font-sub font-bold text-[10px] uppercase tracking-widest">Facebook</span>
                                    </a>
                                    <a href="https://www.instagram.com/hustlefriendstreetwear/" class="flex items-center gap-2 group text-black dark:text-white">
                                        <i class="bx bxl-instagram-alt text-2xl group-hover:text-accent transition-colors"></i>
                                        <span class="font-sub font-bold text-[10px] uppercase tracking-widest">Instagram</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex-grow min-h-[250px] rounded-2xl overflow-hidden border border-black/10 dark:border-white/10 grayscale contrast-125 group relative shadow-2xl">
                        <iframe 
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3856.2039884151177!2d120.99850557489108!3d14.869867685649004!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3397a97fbc591e7d%3A0xee20b919ebfde8d0!2sHustleFriends%20Concept%20Store!5e0!3m2!1sen!2sph!4v1772260270874!5m2!1sen!2sph" 
                            width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                            class="w-full h-full border-0 dark:invert-[0.9] dark:hue-rotate-180">
                        </iframe>
                        <div class="absolute top-4 right-4">
                            <a href="#" target="_blank" class="bg-black text-white px-4 py-2 rounded-full font-sub font-bold text-[9px] uppercase tracking-widest flex items-center gap-2 hover:bg-accent hover:text-black transition-all shadow-lg">
                                Open in Waze <span class="material-symbols-outlined text-xs">navigation</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>