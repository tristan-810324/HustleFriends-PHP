<?php
// Shared brand panel (desktop). Same design as the login reference.
// Expects $brand = [
//   'eyebrow' => string,
//   'title'   => string (static HTML; wrap the gold part in <span class="text-accent">),
//   'text'    => string,
//   'chips'   => string[],
//   'foot'    => string,
// ]
?>
<aside class="relative hidden overflow-hidden bg-[#0A0A0A] lg:block">
    <img src="../public/assets/img/background.png" alt="" aria-hidden="true" class="absolute inset-0 h-full w-full object-cover opacity-45">
    <div class="absolute inset-0 bg-gradient-to-t from-[#0A0A0A] via-[#0A0A0A]/55 to-transparent"></div>
    <div class="absolute inset-0 bg-gradient-to-r from-[#0A0A0A]/85 via-[#0A0A0A]/25 to-transparent"></div>

    <div class="relative z-10 flex h-full flex-col justify-between p-12 xl:p-16">
        <a href="../index.php" class="inline-block w-fit" aria-label="Hustle Friends home">
            <img src="../public/assets/img/HustleLogoBlack.png" alt="Hustle Friends" class="h-16 w-auto invert xl:h-20">
        </a>

        <div class="max-w-xl">
            <p class="mb-6 flex items-center gap-3 text-[11px] font-bold uppercase tracking-[0.3em] text-accent">
                <span class="h-px w-10 bg-accent"></span>
                <?php echo htmlspecialchars($brand['eyebrow'], ENT_QUOTES, 'UTF-8'); ?>
            </p>
            <h1 class="font-display text-[clamp(4.5rem,8vw,8.5rem)] uppercase leading-[0.86] tracking-tight text-white">
                <?php echo $brand['title']; ?>
            </h1>
            <p class="mt-8 max-w-sm border-l-2 border-accent/60 pl-5 text-[15px] leading-7 text-white/65 xl:text-base">
                <?php echo htmlspecialchars($brand['text'], ENT_QUOTES, 'UTF-8'); ?>
            </p>

            <?php if (!empty($brand['chips'])): ?>
            <ul class="mt-10 flex flex-wrap gap-2.5" aria-label="What we do">
                <?php foreach ($brand['chips'] as $chip): ?>
                <li class="rounded-full border border-white/15 bg-white/[0.06] px-5 py-2 text-[11px] font-bold uppercase tracking-[0.2em] text-white/85 backdrop-blur-md"><?php echo htmlspecialchars($chip, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>

        <p class="text-[11px] font-bold uppercase tracking-[0.3em] text-white/45"><?php echo htmlspecialchars($brand['foot'], ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
</aside>
