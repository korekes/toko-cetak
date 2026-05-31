<!-- ========== FOOTER ========== -->
    <footer class="bg-gray-900 text-gray-400 mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid md:grid-cols-3 gap-8">
                <!-- Brand -->
                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <div class="w-9 h-9 bg-primary rounded-full flex items-center justify-center">
                            <img src="images/logo.png" alt="Logo" class="w-8 h-8">
                        </div>
                        <span class="text-lg font-bold text-white">Arafah Printing</span>
                    </div>
                    <p class="text-sm leading-relaxed">Solusi percetakan online terpercaya. Cetak kapan saja, di mana saja, dengan kualitas terbaik.</p>
                </div>
                <!-- Link -->
                <div>
                    <h4 class="text-white font-semibold mb-3">Layanan</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="#" class="hover:text-primary transition-colors">Cetak Kartu Nama</a></li>
                        <li><a href="#" class="hover:text-primary transition-colors">Cetak Brosur</a></li>
                        <li><a href="#" class="hover:text-primary transition-colors">Cetak Undangan</a></li>
                        <li><a href="#" class="hover:text-primary transition-colors">Cetak Banner</a></li>
                    </ul>
                </div>
                <!-- Kontak -->
                <div>
                    <h4 class="text-white font-semibold mb-3">Kontak</h4>
                    <ul class="space-y-2 text-sm">
                        <li class="flex items-center gap-2"><i data-lucide="mail" class="w-4 h-4"></i> tokocetak84@gmail.com</li>
                        <li class="flex items-center gap-2"><i data-lucide="phone" class="w-4 h-4"></i> 
        				<a href='https://wa.me/085643826566'>+62 812-3456-7890</a></li>
                        <li class="flex items-center gap-2"><i data-lucide="map-pin" class="w-4 h-4"></i> Desa tempel, Kec. Wedung, Kab. Demak</li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800 mt-8 pt-6 text-center text-xs">
                &copy; <?= date('Y') ?> Arafah Printing. Seluruh hak cipta dilindungi.
            </div>
        </div>
    </footer>

    <!-- Inisialisasi ikon Lucide -->
    <script>lucide.createIcons();</script>

    <!--
    ================================================
    TAWK.TO LIVE CHAT
    ================================================
    CARA SETUP (5 menit):
    1. Daftar gratis di https://www.tawk.to
    2. Buat properti baru untuk toko Anda
    3. Tawk.to akan beri script seperti di bawah
    4. Ganti YOUR_PROPERTY_ID dan YOUR_WIDGET_ID
       dengan nilai dari dashboard Tawk.to Anda
    5. Admin bisa balas chat langsung dari:
       - App Tawk.to (Android/iOS)
       - Dashboard web tawk.to
       - Notifikasi email
    ================================================
    -->
    <?php if (isset($_SESSION['user_id'])): ?>
    <script>
    // Kirim info user ke Tawk.to agar admin tahu siapa yang chat
    var Tawk_API = Tawk_API || {};
    var Tawk_LoadStart = new Date();

    Tawk_API.onLoad = function() {
        Tawk_API.setAttributes({
            name  : <?= json_encode($_SESSION['nama'] ?? 'Customer') ?>,
            email : <?= json_encode($_SESSION['email'] ?? '') ?>,
            hash  : '<?= hash_hmac('sha256', $_SESSION['email'] ?? '', 'GANTI_DENGAN_API_KEY_TAWKTO') ?>'
        }, function(error) {});
    };
    </script>
    <?php endif; ?>

    <!--suppress JSUnresolvedVariable -->
    <script type="text/javascript">
    var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
    (function(){
        var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
        s1.async=true;
        s1.src='https://embed.tawk.to/YOUR_PROPERTY_ID/YOUR_WIDGET_ID';
        s1.charset='UTF-8';
        s1.setAttribute('crossorigin','*');
        s0.parentNode.insertBefore(s1,s0);
    })();
    </script>
</body>
</html>