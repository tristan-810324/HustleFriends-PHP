<?php
require_once('config/db.php');

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$query = "SELECT * FROM products ORDER BY id DESC LIMIT 4";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("SQL Error: " . mysqli_error($conn));
}
?>

<section id="shop" class="py-12 sm:py-16 bg-background-light dark:bg-background-dark">
    <div class="max-w-[1400px] mx-auto px-4 sm:px-10 md:px-16">
        <div class="flex items-end justify-between mb-8 sm:mb-10 border-b border-black/5 dark:border-white/5 pb-4 sm:pb-6">
            <div>
                <span class="text-accent font-sub font-bold uppercase tracking-[0.3em] text-[8px] sm:text-[10px] mb-1 sm:mb-2 block">Premium Collection</span>
                <h2 class="text-3xl sm:text-4xl md:text-6xl font-display uppercase leading-none">New <span class="text-stroke-dark dark:text-stroke opacity-100">Apparel</span></h2>
            </div>
            <a href="sections/products.php" class="group hidden sm:flex items-center gap-3 font-sub font-bold uppercase tracking-widest text-[10px] hover:text-accent transition-all duration-300">
                Collections
                <span class="material-symbols-outlined text-sm group-hover:translate-x-2 transition-transform">arrow_forward</span>
            </a>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-6">
            <?php 
            if(mysqli_num_rows($result) > 0):
                while($product = mysqli_fetch_assoc($result)): 
                    $imagePath = !empty($product['image_path']) ? $product['image_path'] : 'public/assets/img/placeholder.png';
                    $category = !empty($product['section']) ? $product['section'] : 'General';
            ?>
                <div class="group relative cursor-pointer flex flex-col">
                    
                    <a href="ecomerce/product_details.php?id=<?php echo $product['id']; ?>" class="absolute inset-0 z-20"></a>

                    <div class="relative aspect-square sm:aspect-[4/5] overflow-hidden bg-[#F2F2F2] dark:bg-white/5 mb-3 sm:mb-4 rounded-xl flex-shrink-0">
                        <img src="<?php echo $imagePath; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
                        
                        <div class="absolute top-2 left-2 sm:top-3 sm:left-3 bg-black text-white text-[6px] sm:text-[8px] font-bold px-1.5 sm:px-2 py-0.5 sm:py-1 uppercase tracking-widest rounded-sm">New Drop</div>
                        
                    </div>

                    <div class="space-y-0.5 sm:space-y-1 px-1 flex-grow flex flex-col justify-start">
                        <h3 class="font-sub font-bold text-[11px] sm:text-[13px] uppercase tracking-tight group-hover:text-accent transition-colors line-clamp-2 leading-snug"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="font-body text-[9px] sm:text-[11px] text-black/50 dark:text-white/40 italic line-clamp-1"><?php echo htmlspecialchars($category); ?></p>
                        <p class="font-sub font-bold text-accent pt-1 text-[12px] sm:text-[14px]">₱<?php echo number_format($product['price'], 2); ?></p>
                    </div>
                </div>
            <?php 
                endwhile; 
            else:
            ?>
                <p class="col-span-2 md:col-span-3 lg:col-span-4 text-center py-10 opacity-50 uppercase tracking-widest text-[10px] font-bold">No products available in the shop yet.</p>
            <?php endif; ?>
        </div>

        <div class="mt-12 sm:mt-16 flex justify-center">
            <a href="sections/products.php" class="group relative inline-flex items-center gap-3 sm:gap-4 px-8 sm:px-12 py-3 sm:py-4 bg-black/5 dark:bg-white/10 border border-black/10 dark:border-white/20 rounded-full overflow-hidden transition-all duration-500 hover:border-accent">
                <span class="relative z-10 font-sub font-bold uppercase tracking-[0.2em] text-[9px] sm:text-[11px] text-black dark:text-white group-hover:text-black transition-colors duration-500">View All Products</span>
                <span class="material-symbols-outlined relative z-10 text-xs sm:text-sm text-black dark:text-white group-hover:translate-x-1 group-hover:text-black transition-all duration-500">arrow_right_alt</span>
                <div class="absolute inset-0 bg-accent translate-y-full group-hover:translate-y-0 transition-transform duration-500 ease-out"></div>
            </a>
        </div>
    </div>
</section>